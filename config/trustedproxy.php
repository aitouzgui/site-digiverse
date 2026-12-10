<?php

/*
 * Proxys de confiance (lu par le middleware TrustProxies de Laravel).
 *
 * Derrière Cloudflare, un load balancer ou un reverse proxy, sans ce réglage Laravel voit
 * l'IP du proxy à la place de celle du visiteur : la limite d'envois des formulaires
 * (throttle) serait alors partagée par tous les visiteurs, et le HTTPS mal détecté.
 *
 *   TRUSTED_PROXIES=*                      le serveur n'est joignable que via le proxy
 *   TRUSTED_PROXIES=10.0.0.1,10.0.0.2      liste d'IP ou de plages CIDR
 *   (vide)                                 accès direct, aucun proxy
 *
 * Passe par un fichier de config (et non env() dans bootstrap/app.php) pour rester
 * valable après « php artisan config:cache ».
 */
return [
    'proxies' => env('TRUSTED_PROXIES'),
];
