@php(app()->setLocale(Locales::fromUrl()))
@include('errors.layout', [
    'code'    => 404,
    'title'   => __('Page introuvable'),
    'hint'    => __('Aucun résultat pour cette adresse.'),
    'message' => __('La page que vous recherchez n\'existe pas ou a été déplacée.').' '.__('Retournez à l\'accueil pour continuer.'),
])
