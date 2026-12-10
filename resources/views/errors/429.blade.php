@php
    app()->setLocale(Locales::fromUrl());
    $retry = (int) ($exception->getHeaders()['Retry-After'] ?? 0);
    $minutes = max(1, (int) ceil($retry / 60));
@endphp
@include('errors.layout', [
    'code'    => 429,
    'tone'    => 'warn',
    'title'   => __('Trop de tentatives'),
    'hint'    => __('Trop de requêtes en peu de temps.'),
    'message' => trans_choice('Par sécurité, les envois sont limités. Réessayez dans :count minute.|Par sécurité, les envois sont limités. Réessayez dans :count minutes.', $minutes),
])
