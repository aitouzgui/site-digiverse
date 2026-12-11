<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Support\FormGuard;
use App\Support\LeadNotifier;
use App\Support\Locales;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

use function Illuminate\Support\defer;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        // Anti-spam (champ piège, jeton d'affichage, délai minimal) : on simule un succès
        // pour ne pas signaler le rejet au robot.
        if (FormGuard::isSpam($request)) {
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

        // Envoi identique déjà reçu (double clic, rejeu) : même réponse, rien de plus en base.
        if (FormGuard::isDuplicate('contact', $validated['email'], $validated['message'])) {
            return redirect()->to(Locales::route('home'))->with('contact_success', true)->withFragment('contact');
        }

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
