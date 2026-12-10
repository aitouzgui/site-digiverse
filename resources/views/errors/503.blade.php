@php(app()->setLocale(Locales::fromUrl()))
@include('errors.layout', [
    'code'    => 503,
    'safe'    => true,
    'tone'    => 'warn',
    'title'   => __('Maintenance en cours'),
    'hint'    => __('Le site est momentanément indisponible.'),
    'message' => __('Nous mettons le site à jour. Il sera de retour dans quelques minutes ; merci de votre patience.'),
    'actions' => [[url()->current(), __('Réessayer'), true]],
])
