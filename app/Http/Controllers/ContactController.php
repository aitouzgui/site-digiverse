<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Support\LeadNotifier;
use App\Support\Locales;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

use function Illuminate\Support\defer;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        // Honeypot anti-spam : si ce champ caché est rempli, c'est un bot.
        // On simule un succès pour ne pas lui signaler le rejet.
        if ($request->filled('website')) {
            return redirect()->to(Locales::route('home'))->with('contact_success', true)->withFragment('contact');
        }

        $validator = Validator::make($request->all(), [
            'name'    => 'required|string|max:255',
            'email'   => 'required|email|max:255',
            'phone'   => 'nullable|string|max:30',
            'subject' => 'required|string|max:100',
            'message' => 'required|string|min:10|max:3000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator, 'contact')
                ->withInput()
                ->withFragment('contact');
        }

        $validated = $validator->validated();

        // Sauvegardé en base pour le back office, indépendamment de l'envoi de l'email.
        $contactMessage = ContactMessage::create([...$validated, 'locale' => app()->getLocale()]);

        // Notifications envoyées après la réponse (le visiteur n'attend pas) ; un échec
        // est journalisé et le message reste consultable dans le back office.
        defer(fn () => LeadNotifier::contactMessage($contactMessage));

        return redirect()->to(Locales::route('home'))
            ->with('contact_success', true)
            ->withFragment('contact');
    }
}
