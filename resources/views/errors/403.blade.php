@php(app()->setLocale(Locales::fromUrl()))
@include('errors.layout', [
    'code'    => 403,
    'title'   => __('Accès refusé'),
    'hint'    => __('Cette adresse n’est pas accessible avec votre compte.'),
    'message' => __('Vous n’avez pas l’autorisation d’ouvrir cette page. Si vous pensez qu’il s’agit d’une erreur, contactez-nous.'),
])
