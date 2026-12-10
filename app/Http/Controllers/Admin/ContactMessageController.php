<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function index(Request $request)
    {
        $box = in_array($request->query('box'), ['unread', 'archived'], true) ? $request->query('box') : 'inbox';

        $messages = ContactMessage::query()
            ->search(is_string($request->query('q')) ? trim($request->query('q')) : null)
            ->when($box === 'archived', fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'))
            ->when($box === 'unread', fn ($q) => $q->unread())
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'inbox'    => ContactMessage::whereNull('archived_at')->count(),
            'unread'   => ContactMessage::whereNull('archived_at')->unread()->count(),
            'archived' => ContactMessage::whereNotNull('archived_at')->count(),
        ];

        return view('admin.contact-messages.index', compact('messages', 'counts', 'box'));
    }

    public function show(ContactMessage $contactMessage)
    {
        if (! $contactMessage->isRead()) {
            $contactMessage->update(['read_at' => now()]);
        }

        return view('admin.contact-messages.show', ['message' => $contactMessage]);
    }

    public function update(Request $request, ContactMessage $contactMessage)
    {
        $action = $request->validate(['action' => 'required|in:unread,archive,unarchive'])['action'];

        $contactMessage->update(match ($action) {
            'unread'    => ['read_at' => null],
            'archive'   => ['archived_at' => now()],
            'unarchive' => ['archived_at' => null],
        });

        $label = match ($action) {
            'unread'    => 'Message marqué comme non lu.',
            'archive'   => 'Message archivé.',
            'unarchive' => 'Message restauré.',
        };

        // Rester sur la fiche la marquerait aussitôt comme lue : retour à la liste.
        return $action === 'unread'
            ? redirect()->route('admin.contact-messages.index')->with('status', $label)
            : back()->with('status', $label);
    }

    public function destroy(ContactMessage $contactMessage)
    {
        $contactMessage->delete();

        return redirect()->route('admin.contact-messages.index')->with('status', 'Message supprimé.');
    }
}
