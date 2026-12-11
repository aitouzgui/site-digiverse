<?php

namespace App\Http\Controllers;

use App\Models\DemoRequest;
use App\Support\FormGuard;
use App\Support\LeadNotifier;
use App\Support\Locales;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

use function Illuminate\Support\defer;

class DemoRequestController extends Controller
{
    public function store(Request $request)
    {
        // Anti-spam (champ piège, jeton d'affichage, délai minimal) : on simule un succès
        // pour ne pas signaler le rejet au robot.
        if (FormGuard::isSpam($request)) {
            return redirect()->to(Locales::route('home'))->with('demo_success', true)->withFragment('demo');
        }

        $validator = Validator::make($request->all(), [
            'name'    => 'required|string|max:255',
            'email'   => 'required|email|max:255',
            'phone'   => 'nullable|string|max:30',
            'company' => 'required|string|max:255',
            'product' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys(DemoRequest::PRODUCTS))],
            'message' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator, 'demo')
                ->withInput()
                ->withFragment('demo');
        }

        $validated = $validator->validated();

        // Envoi identique déjà reçu (double clic, rejeu) : même réponse, rien de plus en base.
        if (FormGuard::isDuplicate('demo', $validated['email'], $validated['company']."\n".($validated['message'] ?? ''))) {
            return redirect()->to(Locales::route('home'))->with('demo_success', true)->withFragment('demo');
        }

        $demoRequest = DemoRequest::create([...$validated, 'locale' => app()->getLocale()]);

        // Le lead est sauvegardé en base. Les notifications (email, Telegram) partent
        // après l'envoi de la réponse : le visiteur n'attend pas le serveur SMTP.
        defer(fn () => LeadNotifier::demoRequest($demoRequest));

        return redirect()->to(Locales::route('home'))->with('demo_success', true)->withFragment('demo');
    }
}
