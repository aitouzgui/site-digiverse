{{-- Sélecteur de langue : un lien par langue autre que la langue courante.
     $switch (facultatif, défini par la page) : [locale => URL] quand la cible n'est pas
     la même route (ex. un article de blog n'existe que dans sa langue). --}}
@foreach (Locales::SUPPORTED as $code => $lang)
    @continue($code === app()->getLocale())
    <a href="{{ $switch[$code] ?? Locales::switchUrl($code) }}" hreflang="{{ $code }}" lang="{{ $code }}"
       class="{{ $class ?? 'inline-flex items-center gap-1.5 text-sm font-medium text-gray-600 hover:text-primary-700 transition' }}"
       aria-label="{{ __('Changer de langue') }} : {{ $lang['label'] }}">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21a9 9 0 100-18 9 9 0 000 18zM3.6 9h16.8M3.6 15h16.8M12 3a15 15 0 010 18M12 3a15 15 0 000 18"/></svg>
        <span>{{ $lang['label'] }}</span>
    </a>
@endforeach
