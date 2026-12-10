@php(app()->setLocale(Locales::fromUrl()))
@include('errors.layout', [
    'code'    => 500,
    'safe'    => true,
    'title'   => __('Erreur technique'),
    'hint'    => __('Un incident inattendu s’est produit.'),
    'message' => __('Un incident technique nous empêche d’afficher cette page. L’équipe en est informée ; réessayez dans quelques instants.'),
    'actions' => [[url()->current(), __('Réessayer'), true], [Locales::route('home'), __('Retour à l\'accueil'), false]],
])
