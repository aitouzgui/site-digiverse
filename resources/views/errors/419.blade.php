@php
    app()->setLocale(Locales::fromUrl());
    // Formulaire envoyé après expiration de la session : on renvoie sur la page d'origine (même site uniquement).
    $previous = url()->previous();
    $back = str_starts_with($previous, url('/')) && $previous !== url()->current() ? $previous : null;
@endphp
@include('errors.layout', [
    'code'    => 419,
    'tone'    => 'warn',
    'title'   => __('Page expirée'),
    'hint'    => __('La session de sécurité du formulaire a expiré.'),
    'message' => __('La page est restée ouverte trop longtemps : par sécurité, le formulaire n’a pas été envoyé. Revenez à la page, puis renvoyez-le.'),
    'actions' => array_values(array_filter([
        $back ? [$back, __('Revenir à la page'), true] : null,
        [Locales::route('home'), __('Retour à l\'accueil'), ! $back],
    ])),
])
