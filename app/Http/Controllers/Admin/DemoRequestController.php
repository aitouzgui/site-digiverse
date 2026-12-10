<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DemoRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DemoRequestController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->filtered($request);
        // « À relancer » : les plus urgentes d'abord ; sinon les plus récentes.
        $request->query('status') === 'follow_up'
            ? $query->orderBy('next_action_at')
            : $query->latest();

        $demoRequests = $query->paginate(20)->withQueryString();

        $counts = DemoRequest::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $followUpCount = DemoRequest::followUpDue()->count();

        return view('admin.demo-requests.index', compact('demoRequests', 'counts', 'followUpCount'));
    }

    public function show(DemoRequest $demoRequest)
    {
        $demoRequest->load('activities.user');

        return view('admin.demo-requests.show', compact('demoRequest'));
    }

    public function update(Request $request, DemoRequest $demoRequest)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(DemoRequest::STATUSES))],
        ]);

        $from = $demoRequest->status;
        if ($validated['status'] === $from) {
            return back();
        }

        // Date du premier contact : posée au premier passage hors de « Nouveau ».
        if ($validated['status'] !== 'new' && $demoRequest->contacted_at === null) {
            $validated['contacted_at'] = now();
        }

        // Une demande gagnée ou perdue n'a plus de relance à faire.
        $clearedFollowUp = in_array($validated['status'], DemoRequest::CLOSED, true) && $demoRequest->next_action_at !== null;
        if ($clearedFollowUp) {
            $validated += ['next_action_at' => null, 'next_action' => null];
        }

        $demoRequest->update($validated);
        $demoRequest->log('status', ['from' => $from, 'to' => $validated['status']]);
        if ($clearedFollowUp) {
            $demoRequest->log('follow_up_cleared');
        }

        return back()->with('status', 'Statut mis à jour.');
    }

    public function storeNote(Request $request, DemoRequest $demoRequest)
    {
        $text = $request->validateWithBag('note', ['text' => 'required|string|max:5000'])['text'];

        $demoRequest->log('note', ['text' => trim($text)]);
        $demoRequest->touch();

        return back()->with('status', 'Note ajoutée.');
    }

    /** Planifier, marquer comme faite ou annuler la prochaine relance. */
    public function followUp(Request $request, DemoRequest $demoRequest)
    {
        $action = $request->validate(['action' => 'required|in:save,done,clear'])['action'];

        if ($action === 'save') {
            $validated = $request->validateWithBag('followUp', [
                'next_action_at' => 'required|date',
                'next_action'    => 'nullable|string|max:255',
            ], [
                'next_action_at.required' => 'Choisissez la date de relance.',
            ]);

            $demoRequest->update($validated);
            $demoRequest->log('follow_up_set', [
                'at'   => $demoRequest->next_action_at->toIso8601String(),
                'text' => $validated['next_action'] ?? null,
            ]);

            return back()->with('status', 'Relance planifiée.');
        }

        if ($demoRequest->next_action_at === null) {
            return back();
        }

        $demoRequest->log($action === 'done' ? 'follow_up_done' : 'follow_up_cleared', array_filter([
            'text' => $demoRequest->next_action,
        ]));
        $demoRequest->update(['next_action_at' => null, 'next_action' => null]);

        return back()->with('status', $action === 'done' ? 'Relance marquée comme faite.' : 'Relance annulée.');
    }

    public function destroy(DemoRequest $demoRequest)
    {
        $demoRequest->delete();

        return redirect()->route('admin.demo-requests.index')->with('status', 'Demande supprimée.');
    }

    public function export(Request $request): StreamedResponse
    {
        // lazy() charge par paquets : les notes peuvent être chargées avec chaque paquet.
        $query = $this->filtered($request)->latest()
            ->with(['activities' => fn ($q) => $q->where('type', 'note')->reorder('created_at')]);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM : accents corrects à l'ouverture dans Excel
            fputcsv($out, ['ID', 'Date', 'Nom', 'Email', 'Téléphone', 'Organisation', 'Produit', 'Message', 'Statut', 'Notes', 'Contacté le', 'Prochaine relance', 'Action prévue'], ';');
            foreach ($query->lazy(200) as $d) {
                fputcsv($out, array_map([self::class, 'csvSafe'], [
                    $d->id,
                    $d->created_at->format('Y-m-d H:i'),
                    $d->name,
                    $d->email,
                    $d->phone,
                    $d->company,
                    $d->productLabel(),
                    $d->message,
                    $d->statusLabel(),
                    $d->activities->map(fn ($n) => $n->created_at->format('Y-m-d').' : '.($n->data['text'] ?? ''))->implode("
"),
                    $d->contacted_at?->format('Y-m-d H:i'),
                    $d->next_action_at?->format('Y-m-d H:i'),
                    $d->next_action,
                ]), ';');
            }
            fclose($out);
        }, 'demandes-demo-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Neutralise l'injection de formules (CSV injection) : les champs viennent du
     * formulaire public, et Excel exécute une cellule commençant par = + - @.
     * Les numéros (« +212 6… », « -5 ») restent intacts.
     */
    public static function csvSafe(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        $risky = in_array($value[0], ['=', '@', "\t", "\r"], true)
            || (in_array($value[0], ['+', '-'], true) && ! preg_match('/^[+-][\d\s().\/-]*$/', $value));

        return $risky ? "'".$value : $value;
    }

    /** Recherche (?q=) et filtre de statut (?status=) communs à la liste et à l'export. */
    private function filtered(Request $request): Builder
    {
        $status = $request->query('status');

        return DemoRequest::query()
            ->search(is_string($request->query('q')) ? trim($request->query('q')) : null)
            ->when(is_string($status) && isset(DemoRequest::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->when($status === 'follow_up', fn ($q) => $q->followUpDue());
    }
}
