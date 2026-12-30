<?php
/**
 * Fiche PDF d'une demande ou d'un patient.
 * Attendu : $titre, $retour (URL), $patient (ligne PATIENT ou null), $demandes (liste).
 */
$h = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$code = static fn($d) => 'MED-' . str_pad((string)$d['iddemande'], 5, '0', STR_PAD_LEFT);
$ligne = static function (string $label, $valeur) use ($h) {
    if (trim((string)$valeur) !== '') {
        echo '<tr><th>' . $h($label) . '</th><td>' . nl2br($h($valeur)) . '</td></tr>';
    }
};
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>MEDLINK · <?= $h($titre) ?></title>
  <style>
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    body { margin: 0; padding: 28px; font: 13px/1.5 'Segoe UI', Arial, sans-serif; color: #233327; background: #f3f2eb; }
    .feuille, .outils { max-width: 800px; margin: 0 auto; }
    .feuille { background: #fff; border: 1px solid rgba(35,51,39,.12); border-radius: 14px; padding: 28px 32px; }
    .outils { display: flex; gap: 10px; justify-content: flex-end; margin-bottom: 14px; }
    .outils button, .outils a { border: 0; border-radius: 8px; padding: 10px 16px; font: 700 13px inherit; cursor: pointer; text-decoration: none; background: #233327; color: #fff; }
    .outils button { background: #52857e; }
    .haut { display: flex; gap: 14px; align-items: center; border-bottom: 2px solid #233327; padding-bottom: 14px; margin-bottom: 18px; }
    .haut img { height: 44px; }
    h1 { font-size: 20px; margin: 0; }
    h2 { font-size: 15px; margin: 20px 0 8px; break-after: avoid; }
    .date { margin-left: auto; font-size: 12px; color: #526163; text-align: right; }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; vertical-align: top; padding: 7px 10px; border-bottom: 1px solid rgba(35,51,39,.11); }
    th { width: 34%; color: #526163; font-weight: 600; }
    section { break-inside: avoid; }
    @media print { body { background: #fff; padding: 0; } .outils { display: none; } .feuille { border: 0; border-radius: 0; padding: 0; } }
  </style>
</head>
<body>
  <div class="outils">
    <button type="button" onclick="window.print()">Enregistrer en PDF / Imprimer</button>
    <a href="<?= $h($retour) ?>">← Retour</a>
  </div>

  <div class="feuille">
    <div class="haut">
      <img src="<?= BASE_URL ?>/module_assistance/Views/assets/img/medlink-logo.png" alt="MEDLINK">
      <h1><?= $h($titre) ?></h1>
      <div class="date">Généré le <?= date('d/m/Y à H:i') ?></div>
    </div>

    <?php if ($patient): ?>
    <section>
      <h2>Patient</h2>
      <table>
        <?php
          $ligne('Nom', trim(($patient['prenom'] ?? '') . ' ' . ($patient['nom'] ?? '')));
          $ligne('Dossier', '#' . (int)$patient['idpatient']);
          $ligne('Date de naissance', $patient['date_naissance'] ?? '');
          $ligne('Téléphone', $patient['tel'] ?? '');
          $ligne('Adresse', $patient['adresse'] ?? '');
          $ligne("Contact d'urgence", $patient['contact_urgence'] ?? '');
        ?>
      </table>
    </section>
    <h2>Demandes d'assistance (<?= count($demandes) ?>)</h2>
    <?php if (!$demandes): ?><p>Aucune demande pour ce patient.</p><?php endif; ?>
    <?php endif; ?>

    <?php foreach ($demandes as $d): ?>
    <section>
      <h2><?= $h($code($d)) ?> · <?= $h($d['type_assistance']) ?></h2>
      <table>
        <?php
          if (!$patient) {
              $ligne('Patient', trim(($d['prenom'] ?? '') . ' ' . ($d['nom'] ?? '')));
          }
          $ligne('Description', $d['description'] ?? '');
          $ligne('Date', $d['date_demande'] ?? '');
          $ligne('Priorité', $d['priorite'] ?? '');
          $ligne('Statut', $d['statut'] ?? '');
          $ligne('Localisation', $d['localisation'] ?? '');
          $ligne('Point de service', $d['point_service'] ?? '');
          foreach (DemandeAssistance::formatDetails($d) as $detail) {
              $ligne($detail['label'], $detail['type'] === 'file' ? 'Document joint' : $detail['value']);
          }
        ?>
      </table>
    </section>
    <?php endforeach; ?>
  </div>
</body>
</html>
