<?php
/** Sprint 13 - public routes: API info, cities, cars, one car, one agency. No token needed. */

route('GET', '/', function () {
    api_json(['nom' => APP_NAME . ' API', 'version' => API_VERSION, 'documentation' => 'docs/09-api.md']);
});

route('GET', '/villes', function () use ($pdo) {
    api_json(villes_disponibles($pdo));
});

/**
 * GET /vehicules?ville=&debut=AAAA-MM-JJ&fin=AAAA-MM-JJ&boite=&carburant=&places=&prix_max=&tri=&page=
 * With dates: only cars free on the whole period, each with its total price.
 */
route('GET', '/vehicules', function () use ($pdo) {
    $villes = villes_disponibles($pdo);
    $f = lire_filtres($_GET, $villes);
    $ville = is_string($_GET['ville'] ?? null) ? trim($_GET['ville']) : '';
    if ($ville !== '' && !in_array($ville, $villes, true)) {
        // A city with no visible agency: nothing to show (the website falls back to every city)
        api_json([], 200, ['total' => 0, 'page' => 1, 'pages' => 1, 'par_page' => CATALOGUE_PAR_PAGE, 'filtres' => ['ville' => $ville]]);
    }
    if ($f['erreur'] !== null) {
        api_erreur(422, 'dates', $f['erreur'], ['debut' => $f['erreur']]);
    }
    $r = rechercher_vehicules($pdo, $f);
    api_json(
        array_map(fn($v) => api_vehicule($v, $f['debut'], $f['fin']), $r['vehicules']),
        200,
        ['total' => $r['total'], 'page' => $r['page'], 'pages' => $r['pages'], 'par_page' => CATALOGUE_PAR_PAGE,
         'filtres' => array_filter(array_intersect_key($f, array_flip(['ville', 'boite', 'carburant', 'places', 'prix_max', 'debut', 'fin', 'tri'])), fn($x) => $x !== null)]
    );
});

/** GET /vehicules/{id}?debut=&fin= : details, agency contact, and availability when dates are given. */
route('GET', '/vehicules/(?<id>[0-9]{1,10})', function (array $p) use ($pdo) {
    $v = trouver_vehicule_public($pdo, (int)$p['id']);
    if (!$v) {
        api_erreur(404, 'introuvable', 'Cette voiture n\'est pas (ou plus) proposée.');
    }
    [$debut, $fin, $err] = valider_periode($_GET['debut'] ?? null, $_GET['fin'] ?? null);
    if ($err !== null) {
        api_erreur(422, 'dates', $err, ['debut' => $err]);
    }
    $out = api_vehicule($v, $debut, $fin, true);
    if ($debut !== null) {
        $out['periode']['disponible'] = vehicule_disponible($pdo, (int)$v['id'], $debut, $fin);
    }
    api_json($out);
});

/** GET /agences/{slug}?page= : public agency card and its cars. */
route('GET', '/agences/(?<slug>[a-z0-9-]{2,140})', function (array $p) use ($pdo) {
    $a = trouver_agence_publique($pdo, $p['slug']);
    if (!$a) {
        api_erreur(404, 'introuvable', 'Cette agence n\'est pas (ou plus) sur FleetConnect.');
    }
    $f = lire_filtres(['page' => $_GET['page'] ?? 1], []);
    $f['agence'] = (int)$a['id'];
    $r = rechercher_vehicules($pdo, $f);
    api_json([
        'nom' => $a['nom'], 'slug' => $a['slug'], 'ville' => $a['ville'], 'adresse' => $a['adresse'],
        'telephone' => $a['telephone'], 'whatsapp' => $a['whatsapp'], 'description' => $a['description'] ?? null,
        'horaires' => $a['horaires'] ?? null, 'logo' => api_url_fichier($a['logo_url'] ?? null),
        'nb_vehicules' => (int)$a['nb_vehicules'],
        'vehicules' => array_map(fn($v) => api_vehicule($v), $r['vehicules']),
    ], 200, ['total' => $r['total'], 'page' => $r['page'], 'pages' => $r['pages'], 'par_page' => CATALOGUE_PAR_PAGE]);
});
