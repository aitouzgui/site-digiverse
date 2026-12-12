{{-- Lien vers le suivi du dépouillement (décompte personnel), sur fond sombre : candidats et annonce du dépouillement. --}}
<a href="{{ Locales::route('vote.counter') }}" class="cand-notice group reveal mt-4 flex items-center gap-4 transition hover:border-white/30" style="--d:4">
    <span class="cand-notice-icon" aria-hidden="true">@include('partials.icon', ['name' => 'plus', 'class' => 'w-5 h-5', 'stroke' => 2.5])</span>
    <span class="min-w-0 flex-1">
        <span class="block font-semibold text-white">{{ __('Suivre le dépouillement de votre candidat') }}</span>
        <span class="mt-1 block text-sm text-ink-300">{{ __('Comptez ses voix au fil de la lecture des bulletins, sur votre téléphone.') }}</span>
    </span>
    @include('partials.icon', ['name' => 'arrow', 'class' => 'btn-arrow w-5 h-5 shrink-0 text-signal', 'stroke' => 2])
</a>
