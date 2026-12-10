{{--
    Logo Digiverse optimisé : WebP (≈5 Ko) avec repli PNG, dimensions déclarées
    pour éviter le décalage de mise en page. Ratio de l'image : 404 × 112.
    $class : classes de hauteur (ex. « h-14 w-auto »).
--}}
<picture>
    <source type="image/webp" srcset="{{ asset('assets/images/logo-404.webp') }} 1x, {{ asset('assets/images/logo-808.webp') }} 2x">
    <img src="{{ asset('assets/images/logo-404.png') }}"
         srcset="{{ asset('assets/images/logo-404.png') }} 1x, {{ asset('assets/images/logo-808.png') }} 2x"
         width="404" height="112" alt="{{ config('site.name') }}" decoding="async" @if (! empty($eager)) fetchpriority="high" @endif
         class="{{ $class ?? 'h-10 w-auto' }} max-w-none object-contain">
</picture>
