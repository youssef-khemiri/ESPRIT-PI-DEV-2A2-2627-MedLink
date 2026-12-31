<?php
/**
 * Notifications de l'utilisateur, tous modules confondus, lues directement dans leurs tables.
 * « Non lue » = plus récente que la dernière visite de la page Notifications.
 */

function mlc_pdo_notif()
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=localhost;dbname=gestion_utilisateurs;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $pdo->exec('CREATE TABLE IF NOT EXISTS notification_vue (user_id INT NOT NULL PRIMARY KEY, vu_at DATETIME NOT NULL)');
    }
    return $pdo;
}

/** @return array<int, array{date:string, module:string, icon:string, title:string, text:string, url:string}> la plus récente d'abord */
function mlc_notifications($uid, $base)
{
    $items = [];
    // Une table absente (module pas encore installé) ne doit pas vider toute la liste.
    $run = function ($sql, array $args, callable $map) use (&$items) {
        try {
            $q = mlc_pdo_notif()->prepare($sql);
            $q->execute($args);
            foreach ($q->fetchAll() as $r) {
                [$module, $icon, $title, $text, $url] = $map($r);
                $items[] = ['date' => (string) $r['d'], 'module' => $module, 'icon' => $icon, 'title' => $title, 'text' => trim((string) $text), 'url' => $url];
            }
        } catch (Throwable $e) {
            error_log('MEDLINK notifications : ' . $e->getMessage());
        }
    };

    $run('SELECT COALESCE(c.updated_at, c.created_at) d, c.statut, c.date_rdv, c.heure_rdv,
                 COALESCE(CONCAT("Dr ", m.prenom, " ", m.nom), CONCAT(r.prenom, " ", r.nom)) pro
          FROM consultations c LEFT JOIN medecins m ON m.id = c.medecin_id LEFT JOIN roles_medicaux r ON r.id = c.role_medical_id
          WHERE c.user_id = ? ORDER BY d DESC LIMIT 30', [$uid], fn($r) => [
        'Rendez-vous', 'fa-calendar-check',
        ['confirmee' => 'Votre rendez-vous est confirmé', 'annulee' => "Votre rendez-vous n'a pas été confirmé"][$r['statut']] ?? 'Votre demande de rendez-vous est en attente',
        trim($r['pro'] . ' — ' . date('d/m/Y', strtotime($r['date_rdv'])) . ' ' . substr((string) $r['heure_rdv'], 0, 5), ' —'),
        $base . '/module_rendezvous/index.php?space=front&controller=consultation&action=index#mes-rendez-vous',
    ]);

    $run('SELECT created_at d, id_cmd, numero, status, montant_totale FROM commande WHERE id_user = ? ORDER BY d DESC LIMIT 30', [$uid], fn($r) => [
        'Marketplace', 'fa-shopping-bag',
        ['En attente' => 'Votre commande est enregistrée', 'Confirmée' => 'Votre commande est confirmée', 'Expédiée' => 'Votre commande est expédiée', 'Livrée' => 'Votre commande est livrée', 'Annulée' => 'Votre commande est annulée'][$r['status']] ?? 'Votre commande est enregistrée',
        $r['numero'] . ' — ' . number_format((float) $r['montant_totale'], 3, ',', ' ') . ' TND',
        $base . '/marketplace/index.php?page=commande&action=show&id=' . (int) $r['id_cmd'],
    ]);

    $run('SELECT created_at d, nom, statut FROM annonce WHERE user_id = ? ORDER BY d DESC LIMIT 20', [$uid], fn($r) => [
        'Marketplace', 'fa-tag',
        ['publiee' => 'Votre produit est publié', 'refusee' => 'Votre publication a été refusée'][$r['statut']] ?? 'Votre publication attend la validation',
        $r['nom'], $base . '/marketplace/index.php?page=vendre',
    ]);

    $run('SELECT COALESCE(b.date_publication, b.date) d, t.nomtest FROM bilan b JOIN testmental t ON t.idtest = b.idtest
          WHERE t.iduser = ? AND b.statut = "publie" ORDER BY d DESC LIMIT 20', [$uid], fn($r) => [
        'Santé mentale', 'fa-brain', 'Votre bilan de santé mentale est disponible', $r['nomtest'],
        $base . '/santementale/index.php?space=front&page=front.bilans',
    ]);

    $run('SELECT n.created_at d, n.titre, n.message FROM notification n JOIN patient p ON p.idpatient = n.idpatient WHERE p.iduser = ? ORDER BY d DESC LIMIT 30', [$uid], fn($r) => [
        "Demande d'assistance", 'fa-life-ring', $r['titre'], $r['message'],
        $base . '/views/FrontOffice/assistance.php?entity=notification',
    ]);

    $run('SELECT d.created_at d, d.type_assistance FROM demande_assistance d JOIN patient p ON p.idpatient = d.idpatient WHERE p.iduser = ? ORDER BY d DESC LIMIT 20', [$uid], fn($r) => [
        "Demande d'assistance", 'fa-life-ring', "Votre demande d'assistance est enregistrée", $r['type_assistance'],
        $base . '/views/FrontOffice/assistance.php?entity=notification',
    ]);

    $run('SELECT m.created_at d, m.message FROM demande_message m JOIN demande_assistance d ON d.iddemande = m.iddemande JOIN patient p ON p.idpatient = d.idpatient
          WHERE p.iduser = ? AND m.sender_role = "admin" ORDER BY d DESC LIMIT 20', [$uid], fn($r) => [
        "Demande d'assistance", 'fa-comment-medical', "Nouveau message de l'équipe", $r['message'],
        $base . '/views/FrontOffice/assistance.php?entity=notification',
    ]);

    $run('SELECT date_bilan d, poids_cible_kg FROM bilan_objectif WHERE id_utilisateur = ? ORDER BY d DESC LIMIT 10', [$uid], fn($r) => [
        'Nutrition', 'fa-apple-alt', 'Votre bilan objectif poids est enregistré', $r['poids_cible_kg'] ? (float) $r['poids_cible_kg'] . ' kg' : '',
        $base . '/module-nutrition/objectif',
    ]);

    $run('SELECT n.date_creation d, n.message, n.lien_url FROM notifications n JOIN users u ON u.id = ?
          WHERE n.id_user_dest = u.id OR n.email_dest COLLATE utf8mb4_unicode_ci = u.email COLLATE utf8mb4_unicode_ci ORDER BY d DESC LIMIT 30', [$uid], fn($r) => [
        'Dons', 'fa-hand-holding-heart', 'Nouveauté sur vos dons', $r['message'],
        $r['lien_url'] ?: $base . '/module-don/public/?page=notification&action=index',
    ]);

    // Message par défaut de Santé mentale : chaque compte l'a, daté de sa création.
    $run('SELECT created_at d FROM users WHERE id = ?', [$uid], fn($r) => [
        'Santé mentale', 'fa-brain', 'Prenez un moment pour vous',
        'Comment vous sentez-vous aujourd’hui ? Passez un test de bien-être : quelques minutes suffisent.',
        $base . '/santementale/index.php?space=front&page=front.home',
    ]);

    usort($items, fn($a, $b) => strcmp($b['date'], $a['date']));
    return array_slice($items, 0, 60);
}

function mlc_notif_seen_at($uid)
{
    try {
        $q = mlc_pdo_notif()->prepare('SELECT vu_at FROM notification_vue WHERE user_id = ?');
        $q->execute([$uid]);
        return (string) ($q->fetchColumn() ?: '');
    } catch (Throwable $e) {
        return '';
    }
}

function mlc_notif_unread($uid, $base)
{
    $seen = mlc_notif_seen_at($uid);
    return count(array_filter(mlc_notifications($uid, $base), fn($n) => $n['date'] > $seen));
}

function mlc_notif_mark_seen($uid)
{
    mlc_pdo_notif()->prepare('INSERT INTO notification_vue (user_id, vu_at) VALUES (?, NOW()) ON DUPLICATE KEY UPDATE vu_at = NOW()')->execute([$uid]);
}
