<?php
/**
 * Copy to config/config.local.php on each server (this copy is ignored by Git) and adjust.
 * Without this file the defaults are used: development on WampServer at /fleetconnect.
 */
return [
    'env'      => 'prod',   // 'prod' hides PHP errors from visitors ; 'dev' shows them
    'base_url' => '',       // '' when the site is at the root of the domain (https://fleetconnect.ma/)
    'site_url' => 'https://votre-domaine.ma', // scheme + domain, no trailing slash: used for the links in emails
    'api_cors' => [],        // browser origins allowed to call the API (e.g. 'https://app.votre-domaine.ma'); the mobile app needs none
    'mail'     => [
        'transport' => 'mail',                     // 'mail' (PHP mail() of the host), 'fichier' (storage/emails, for tests) or 'aucun'
        'from'      => 'no-reply@votre-domaine.ma', // an address of YOUR domain, or the host may reject the emails
        'from_nom'  => 'FleetConnect',
    ],
];
