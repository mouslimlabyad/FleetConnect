<?php
/**
 * Privacy policy (loi 09-08, Google Play, App Store). Plain language, matches what the code really does.
 * Before going live: fill the CNDP number and the contact address in config/config.local.php
 * ('cndp' => 'D-…-2027', 'contact' => 'contact@…'), and have a lawyer read it.
 */
require_once __DIR__ . '/config/config.php';
$pageTitle = 'Confidentialité et données personnelles';
$metaDescription = 'Quelles données FleetConnect garde, pourquoi, combien de temps, avec qui elles sont partagées, et comment les consulter, les corriger ou les effacer.';
$contact = CONFIDENTIALITE['contact'];
$cndp = CONFIDENTIALITE['cndp'];
require __DIR__ . '/includes/header.php';
?>
<article class="container py-5 legal">
    <h1>Confidentialité et données personnelles</h1>
    <p class="lead">FleetConnect met en relation des clients et des agences de location de voitures au Maroc. Cette page dit, simplement, ce que nous gardons sur vous et pourquoi. Elle vaut pour le site et pour l'application mobile.</p>
    <p class="text-muted small">Responsable du traitement : <?= e(APP_VENDOR) ?>. Contact : <?= $contact ? '<a href="mailto:' . e($contact) . '">' . e($contact) . '</a>' : '<em>adresse à compléter</em>' ?>.
        Traitement déclaré à la CNDP (loi 09-08) : <?= $cndp ? e($cndp) : '<em>numéro à compléter</em>' ?>. Mise à jour : <?= e(CONFIDENTIALITE['date']) ?>.</p>

    <h2>Les données que nous gardons</h2>
    <ul>
        <li><strong>Votre compte</strong> : nom, email, téléphone (facultatif), mot de passe enregistré sous forme chiffrée (personne ne peut le relire).</li>
        <li><strong>Vos réservations</strong> : voiture, dates, prix, statut, messages de l'agence.</li>
        <li><strong>Au départ de la location</strong>, saisis par l'agence : nom du conducteur, numéros de permis et de pièce d'identité (jamais de copie scannée), état des lieux et photos de la voiture.</li>
        <li><strong>Si vous louez au comptoir ou par téléphone</strong>, sans compte : votre nom et votre téléphone, saisis par l'agence.</li>
        <li><strong>Sécurité</strong> : adresse IP des tentatives de connexion pendant 15 minutes, pour bloquer les attaques ; appareils connectés à votre compte.</li>
        <li><strong>Application mobile</strong> : un jeton de connexion propre à votre téléphone et, si vous les acceptez, un identifiant de notifications. Pas de géolocalisation, pas de contacts, pas de publicité, pas d'outil de suivi.</li>
    </ul>

    <h2>Pourquoi</h2>
    <ul>
        <li>Envoyer votre demande à l'agence et vous donner sa réponse (application, email, notification).</li>
        <li>Permettre à l'agence d'établir le contrat de location, comme la loi l'y oblige.</li>
        <li>Protéger votre compte et la plateforme.</li>
    </ul>
    <p>Nous ne vendons aucune donnée et n'en faisons aucun usage publicitaire.</p>

    <h2>Avec qui elles sont partagées</h2>
    <ul>
        <li><strong>L'agence à qui vous envoyez une demande</strong> : votre nom, votre téléphone et votre email, pour cette réservation seulement.</li>
        <li><strong><?= e(APP_VENDOR) ?></strong> peut consulter l'espace d'une agence, sans rien modifier, pour l'aider. Chaque consultation est notée dans le journal de l'agence.</li>
        <li><strong>Prestataires techniques</strong> : l'hébergeur du site, le service d'envoi des emails, et le service de notifications d'Expo (qui passe par Google pour Android et Apple pour l'iPhone) pour faire arriver les alertes sur votre téléphone.</li>
    </ul>

    <h2>Combien de temps</h2>
    <ul>
        <li>Compte : tant que vous le gardez. Connexion de l'application : 90 jours sans utilisation, puis elle expire.</li>
        <li>Réservations et contrats : gardés par l'agence pour sa comptabilité, même après la suppression de votre compte, mais sans votre nom, vos coordonnées, ni le nom, la pièce d'identité et le permis du conducteur.</li>
        <li>Liens « mot de passe oublié » : valables 1 heure, effacés après 7 jours. Invitations dans une équipe d'agence : 72 heures.</li>
        <li>Équipe des agences : un journal garde qui a fait quoi (nom du membre, action, date), sans donnée sur les clients.</li>
    </ul>

    <h2 id="suppression">Vos droits, et comment supprimer votre compte</h2>
    <p>Vous pouvez consulter et corriger vos informations à tout moment dans <strong>Mon compte</strong> (site) ou l'onglet <strong>Compte</strong> (application).</p>
    <p><strong>Supprimer votre compte</strong> :</p>
    <ol>
        <li>dans l'application : Compte → « Supprimer mon compte », puis votre mot de passe ;</li>
        <li>ou sur le site : <a href="<?= BASE_URL ?>/profil.php#supprimer">Mon compte</a> → « Supprimer mon compte » ;</li>
        <li>ou en écrivant à <?= $contact ? e($contact) : 'l\'adresse de contact ci-dessus' ?> depuis l'email de votre compte.</li>
    </ol>
    <p>Votre nom, votre email, votre téléphone, vos alertes, vos appareils connectés, et le nom, la pièce d'identité et le permis du conducteur inscrits sur vos contrats sont alors effacés. La suppression est refusée tant qu'une demande est en attente, qu'une location est en cours ou à venir, ou qu'une voiture n'est pas rendue.</p>
    <p>Pour toute question ou réclamation : <?= $contact ? e($contact) : 'l\'adresse de contact ci-dessus' ?>. Vous pouvez aussi saisir la CNDP (<a href="https://www.cndp.ma" rel="noopener">cndp.ma</a>).</p>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
