<?php
/**
 * FleetConnect - Sprint 19: journal of who did what in an agency or on the platform.
 * Rule: never write a CIN, a licence number, a client name or free text typed by staff in 'details' (loi 09-08).
 */

const JOURNAL_PAR_PAGE = 50;

const JOURNAL_ACTIONS = [
    'reservation.accepter'  => 'Réservation confirmée',
    'reservation.refuser'   => 'Demande refusée',
    'reservation.terminer'  => 'Voiture marquée comme rendue',
    'reservation.annuler'   => 'Réservation annulée',
    'reservation.avancer'   => 'Départ avancé à aujourd\'hui',
    'reservation.voiture'   => 'Voiture d\'une réservation remplacée',
    'reservation.comptoir'  => 'Location au comptoir enregistrée',
    'reservation.prix'      => 'Prix d\'une location au comptoir modifié',
    'planning.bloquer'      => 'Dates bloquées',
    'planning.debloquer'    => 'Blocage de dates retiré',
    'contrat.conducteur'    => 'Conducteur du contrat enregistré',
    'caution.encaisser'     => 'Caution encaissée',
    'caution.restituer'     => 'Caution rendue',
    'caution.retenir'       => 'Caution retenue en partie',
    'etat.depart'           => 'État des lieux de départ',
    'etat.retour'           => 'État des lieux de retour',
    'flotte.ajouter'        => 'Voiture ajoutée',
    'flotte.modifier'       => 'Voiture modifiée',
    'flotte.maintenance'    => 'Voiture mise en maintenance',
    'flotte.activer'        => 'Voiture remise en location',
    'flotte.retirer'        => 'Voiture retirée du parc',
    'page.modifier'         => 'Page publique modifiée',
    'statistiques.exporter' => 'Réservations exportées',
    'equipe.inviter'        => 'Membre invité',
    'equipe.renvoyer'       => 'Invitation renvoyée',
    'equipe.annuler'        => 'Invitation annulée',
    'equipe.accepter'       => 'Invitation acceptée',
    'equipe.role'           => 'Rôle modifié',
    'equipe.desactiver'     => 'Membre désactivé',
    'equipe.reactiver'      => 'Membre réactivé',
    'agence.creer'          => 'Agence créée',
    'abonnement.modifier'   => 'Abonnement modifié',
    'plateforme.entrer'     => 'Consultation de l\'agence par FluxCore Labs : début',
    'plateforme.quitter'    => 'Consultation de l\'agence par FluxCore Labs : fin',
];

/**
 * Record one action. The author is the logged-in user, unless $idAuteur is given.
 * An error is logged and returned as false: it never blocks the action itself.
 */
function journaliser(PDO $pdo, string $action, ?int $idAgence, ?string $objetType = null, ?int $objetId = null, ?string $details = null, ?int $idAuteur = null): bool
{
    try {
        $pdo->prepare('INSERT INTO journal (id_agence, id_utilisateur, action, objet_type, objet_id, details) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$idAgence, $idAuteur ?? current_user()['id'] ?? null, $action, $objetType, $objetId,
                       $details !== null ? mb_substr($details, 0, 500) : null]);
        return true;
    } catch (Throwable $e) {
        error_log('journaliser: ' . $e->getMessage());
        return false;
    }
}

/** One page of the journal, newest first. $idAgence null = every agency (platform only). Returns [rows, has a next page]. */
function journal_lire(PDO $pdo, ?int $idAgence, int $page = 1, ?int $idAuteur = null): array
{
    $ou = [];
    $params = [];
    if ($idAgence !== null) {
        $ou[] = 'j.id_agence = :agence';
        $params[':agence'] = $idAgence;
    }
    if ($idAuteur !== null) {
        $ou[] = 'j.id_utilisateur = :auteur';
        $params[':auteur'] = $idAuteur;
    }
    $stmt = $pdo->prepare('SELECT j.*, u.nom AS auteur_nom, u.role AS auteur_role, a.nom AS agence_nom
                           FROM journal j LEFT JOIN utilisateurs u ON u.id = j.id_utilisateur LEFT JOIN agences a ON a.id = j.id_agence'
                          . ($ou ? ' WHERE ' . implode(' AND ', $ou) : '') . ' ORDER BY j.id DESC LIMIT :n OFFSET :o');
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, PDO::PARAM_INT);
    }
    $stmt->bindValue(':n', JOURNAL_PAR_PAGE + 1, PDO::PARAM_INT);
    $stmt->bindValue(':o', (max(1, $page) - 1) * JOURNAL_PAR_PAGE, PDO::PARAM_INT);
    $stmt->execute();
    $lignes = $stmt->fetchAll();
    return [array_slice($lignes, 0, JOURNAL_PAR_PAGE), count($lignes) > JOURNAL_PAR_PAGE];
}

/** What the vehicle form changed, for the journal: the price with both values, the other fields by name. */
function journal_vehicule_diff(array $avant, array $apres): string
{
    $txt = [];
    foreach (['prix_jour' => 'prix par jour', 'caution' => 'caution'] as $k => $label) {
        if (round((float)$avant[$k], 2) !== round((float)$apres[$k], 2)) {
            $txt[] = $label . ' de ' . money((float)$avant[$k]) . ' à ' . money((float)$apres[$k]);
        }
    }
    $champs = ['marque' => 'marque', 'modele' => 'modèle', 'immatriculation' => 'immatriculation', 'annee' => 'année', 'carburant' => 'carburant',
               'boite_vitesse' => 'boîte', 'nb_places' => 'places', 'statut' => 'statut', 'image_url' => 'photo', 'kilometrage' => 'kilométrage',
               'assurance_fin' => 'assurance', 'visite_technique_fin' => 'visite technique', 'vignette_annee' => 'vignette'];
    foreach ($champs as $k => $label) {
        if ((string)($avant[$k] ?? '') !== (string)($apres[$k] ?? '')) {
            $txt[] = $label;
        }
    }
    return $txt ? implode(', ', $txt) : 'aucun changement';
}
