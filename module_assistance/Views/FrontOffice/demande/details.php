
<?php
require __DIR__ . '/../../Shared/header.php';

$assistanceUrl = BASE_URL . '/views/FrontOffice/assistance.php';
$assetsUrl = BASE_URL . '/module_assistance/Views/assets';
$uploadsUrl = BASE_URL . '/module_assistance/uploads';

$demandeId = (int)($demande['iddemande'] ?? 0);

$st = $demande['statut'] ?? 'En attente';
$stClass = $st === 'Traitée' ? 'success' : ($st === 'Refusée' ? 'alert' : 'pending');

$prio = $demande['priorite'] ?? 'Faible';
$prioClass = $prio === 'Élevé' ? 'alert' : ($prio === 'Moyen' ? 'pending' : 'neutral');

$trackingCode = 'MED-' . str_pad((string)$demandeId, 5, '0', STR_PAD_LEFT);

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

if (preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/i', $host, $hm)) {
    $ips = @gethostbynamel(gethostname()) ?: [];
    $bestIp = null;

    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) continue;
        if (strpos($ip, '127.') === 0 || strpos($ip, '169.254.') === 0) continue;

        if (preg_match('/^(192\.168\.56\.|192\.168\.99\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $ip)) continue;

        $bestIp = $ip;

        if (strpos($ip, '192.168.') === 0) break;
    }

    if ($bestIp === null) {
        $lanIp = @gethostbyname(gethostname());

        if (is_string($lanIp) && filter_var($lanIp, FILTER_VALIDATE_IP) && strpos($lanIp, '127.') !== 0) {
            $bestIp = $lanIp;
        }
    }

    if ($bestIp !== null) {
        $host = $bestIp . ($hm[2] ?? '');
    }
}

/*
 * Le QR code utilise le gateway MEDLink.
 * L'accès reste protégé par la session utilisateur.
 */
$trackingUrl = $scheme . '://' . $host . $assistanceUrl
    . '?entity=demande&action=show&id=' . $demandeId;

$sync = $sync ?? null;

$wfStatus = $sync['workflow_status'] ?? 'Nouvelle demande';

$aiAnalysis = !empty($sync['ai_analysis_json'])
    ? json_decode($sync['ai_analysis_json'], true)
    : [];

$matchedPros = !empty($sync['professionals_json'])
    ? json_decode($sync['professionals_json'], true)
    : [];

if (!is_array($aiAnalysis)) $aiAnalysis = [];
if (!is_array($matchedPros)) $matchedPros = [];

// Confirmation du rendez-vous : « En attente », « Confirmé » ou « Non confirmé ».
$rdvState = (string)($sync['rdv_statut'] ?? '');
$refusedPros = json_decode((string)($sync['pros_refuses'] ?? ''), true) ?: [];
$matchedPros = array_values(array_filter($matchedPros, static fn($p) => !in_array(
    (($p['profession'] ?? '') === 'Médecin' ? 'medecin:' : 'role:') . ($p['id'] ?? ''), $refusedPros, true)));

$rawDetails = DemandeAssistance::decodeDetails($demande['details_json'] ?? null);

$displayLocalisation = trim((string)($demande['localisation'] ?? ''));

if ($displayLocalisation === '') {
    foreach (['adresse_intervention', 'adresse_livraison', 'adresse_personne', 'destination', 'adresse_depart'] as $lk) {
        if (!empty($rawDetails[$lk])) {
            $displayLocalisation = trim((string)$rawDetails[$lk]);
            break;
        }
    }
}
?>

<div class="module-title">
  <div>
    <span class="eyebrow"><?= htmlspecialchars(__('det_eyebrow')) ?></span>
    <h1><?= htmlspecialchars(__('det_title')) ?></h1>
    <p><?= htmlspecialchars(__('det_sub')) ?></p>
  </div>
</div>

<div class="module-panel details">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:20px;flex-wrap:wrap;">

    <div style="flex:1;min-width:260px;">

      <p>
        <b><?= htmlspecialchars(__('det_tracking')) ?></b>
        <span class="module-status neutral"><?= htmlspecialchars($trackingCode) ?></span>
      </p>

      <p>
        <b><?= htmlspecialchars(__('th_type')) ?></b>
        <?= htmlspecialchars(__v($demande['type_assistance'])) ?>
      </p>

      <p>
        <b><?= htmlspecialchars(__('dem_desc_lbl')) ?></b>
        <?= nl2br(htmlspecialchars($demande['description'] ?? '')) ?>
      </p>

      <p>
        <b><?= htmlspecialchars(__('lbl_location')) ?></b>
        <?= htmlspecialchars($displayLocalisation !== '' ? $displayLocalisation : 'Non renseignée') ?>
      </p>

      <p>
        <b><?= htmlspecialchars(__('lbl_date')) ?></b>
        <?= htmlspecialchars($demande['date_demande'] ?? '') ?>
      </p>

      <p>
        <b><?= htmlspecialchars(__('dem_prio_lbl')) ?></b>
        <span class="module-status <?= $prioClass ?>"><?= htmlspecialchars(__v($prio)) ?></span>
      </p>

      <p>
        <b><?= htmlspecialchars(__('th_status')) ?></b>
        <span class="module-status <?= $stClass ?>"><?= htmlspecialchars(__v($st)) ?></span>
      </p>

      <p>
        <b>Suivi IA & Rendez-vous</b>
        <span class="module-status neutral"><?= htmlspecialchars($wfStatus) ?></span>
      </p>

      <?php if (!empty($demande['piece_jointe'])): ?>
        <p>
          <b><?= htmlspecialchars(__('dem_step_5')) ?></b>
          <a class="small"
             href="<?= htmlspecialchars($uploadsUrl . '/demandes/' . rawurlencode($demande['piece_jointe'])) ?>"
             target="_blank"
             rel="noopener">
            <?= htmlspecialchars(__('dem_view_doc')) ?>
          </a>
        </p>
      <?php endif; ?>

      <?php $dynamicDetails = DemandeAssistance::formatDetails($demande); ?>

      <?php if (!empty($dynamicDetails)): ?>
        <div style="margin-top:14px;padding:14px 16px;border-radius:12px;background:#f3f2eb;border:1px solid rgba(35, 51, 39,0.11);">

          <div style="font-weight:700;color:#233327;margin-bottom:8px;font-size:14px;">
            Détails spécifiques (<?= htmlspecialchars(__v($demande['type_assistance'])) ?>)
          </div>

          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px 16px;">

            <?php foreach ($dynamicDetails as $dd): ?>
              <div style="font-size:13px;">

                <span style="color:#526163;display:block;font-size:11.5px;">
                  <?= htmlspecialchars($dd['label']) ?>
                </span>

                <?php if ($dd['type'] === 'file'): ?>
                  <a class="small"
                     href="<?= htmlspecialchars($uploadsUrl . '/demandes/' . rawurlencode($dd['value'])) ?>"
                     target="_blank"
                     rel="noopener">
                    <?= htmlspecialchars(__('dem_view_doc')) ?>
                  </a>
                <?php else: ?>
                  <strong style="color:#233327;">
                    <?= nl2br(htmlspecialchars($dd['value'])) ?>
                  </strong>
                <?php endif; ?>

              </div>
            <?php endforeach; ?>

          </div>
        </div>
      <?php endif; ?>

    </div>

    <div style="text-align:center;padding:16px;border:1px solid rgba(35, 51, 39,0.11);border-radius:14px;background:#f3f2eb;min-width:190px;">

      <a href="<?= htmlspecialchars($trackingUrl) ?>"
         target="_blank"
         rel="noopener"
         title="<?= htmlspecialchars($trackingUrl) ?>"
         class="qr-cadre"
         style="display:inline-block;padding:14px;background:#FFFFFF;border-radius:10px;border:1px solid rgba(35, 51, 39,0.11);">
        <div id="demande-qrcode" style="width:148px;height:148px;display:flex;align-items:center;justify-content:center;"></div>
      </a>

      <div style="margin-top:8px;font-size:12px;font-weight:700;color:#233327;">
        <?= htmlspecialchars($trackingCode) ?>
      </div>

      <div style="font-size:11px;color:#526163;margin-bottom:8px;">
        <?= htmlspecialchars(__('det_scan_qr')) ?>
      </div>

      <div style="display:flex;gap:6px;justify-content:center;flex-wrap:wrap;">

        <button type="button"
                id="copy-tracking-url"
                class="small"
                style="cursor:pointer;">
          <?= htmlspecialchars(__('btn_copy_link') !== 'btn_copy_link' ? __('btn_copy_link') : 'Copier le lien') ?>
        </button>

        <a href="<?= htmlspecialchars($trackingUrl) ?>"
           target="_blank"
           rel="noopener"
           class="small">↗ Ouvrir</a>

      </div>
    </div>

  </div>

  <div class="form-actions" style="margin-top:20px;">

    <button type="button" class="module-btn" onclick="window.print()">
      <?= htmlspecialchars(__('det_print')) ?>
    </button>

    <a class="module-btn module-btn-coral"
       href="<?= htmlspecialchars($assistanceUrl) ?>?entity=demande&action=update&id=<?= $demandeId ?>">
      <?= htmlspecialchars(__('btn_edit')) ?>
    </a>

    <a class="module-btn module-btn-light"
       href="<?= htmlspecialchars($assistanceUrl) ?>?entity=demande">
      <?= htmlspecialchars(__('det_back_demandes')) ?>
    </a>

  </div>

  <div style="margin-top:20px;padding-top:16px;border-top:1px solid rgba(35, 51, 39,0.11);">

    <h3 style="margin:0 0 10px;font-size:15px;color:#233327;">
      <?= htmlspecialchars(__('geo_demande_map_title')) ?>
    </h3>

    <div id="demande-detail-map" class="geo-map-box" style="height:280px;min-height:260px;"></div>

  </div>
</div>

<!-- Espace Orientation IA & Professionnels proposés (Module Rendez-vous) -->

<div class="module-panel" id="rdv-proposals" style="margin-top:22px;">

  <?php
  $isWaitingPatient = in_array(
      $wfStatus,
      ['Hors module Rendez-vous', 'Gestion interne Admin', 'Validation humaine requise'],
      true
  );
  ?>

  <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">

    <div>
      <span class="eyebrow">Suivi de votre demande MEDLink</span>

      <h3 style="margin:4px 0 0;color:#233327;">
        <?= $isWaitingPatient ? 'Prise en charge de votre demande' : 'Professionnels recommandés pour votre demande' ?>
      </h3>
    </div>

    <span class="module-status neutral">
      <?= htmlspecialchars($isWaitingPatient ? 'En attente de réponse' : $wfStatus) ?>
    </span>

  </div>

  <?php if (!empty($_SESSION['flash_booking'])): ?>
    <div role="alert" style="padding:14px 16px;border-radius:12px;background:#FDECEC;border:1px solid #c8d2b6;color:#B3261E;font-size:14px;margin-bottom:14px;">
      <?= htmlspecialchars($_SESSION['flash_booking']) ?>
    </div>
    <?php unset($_SESSION['flash_booking']); ?>
  <?php endif; ?>

  <?php if (!empty($sync['id_rdv']) && $rdvState === 'En attente'): ?>

    <div style="padding:16px;border-radius:14px;background:#f6f4ee;border:1px solid #619e96;color:#8A5A00;margin-bottom:16px;">
      <strong>⏳ En attente de confirmation</strong>
      <div style="margin-top:6px;font-size:14px;color:#233327;">
        Professionnel : <b><?= htmlspecialchars((string)($sync['professionnel_nom'] ?? '')) ?></b> ·
        Date : <b><?= htmlspecialchars((string)($sync['date_rdv'] ?? '')) ?></b> ·
        Heure : <b><?= htmlspecialchars((string)($sync['heure_rdv'] ?? '')) ?></b>
        <?php if ($limit = (new AssistanceRdvSync())->confirmationDeadline((int)$sync['id_rdv'])): ?>
          <br>Réponse attendue avant le <b><?= htmlspecialchars($limit) ?></b>.
        <?php endif; ?>
      </div>
    </div>

  <?php elseif ($rdvState === 'Non confirmé'): ?>

    <div style="padding:16px;border-radius:14px;background:#FDECEC;border:1px solid #c8d2b6;color:#B3261E;margin-bottom:16px;">
      <strong>✗ Rendez-vous non confirmé</strong>
      <div style="margin-top:6px;font-size:14px;color:#233327;">
        <b><?= htmlspecialchars((string)($sync['professionnel_nom'] ?? 'Le professionnel')) ?></b> n'a pas confirmé.
        <?= $matchedPros ? 'Choisissez un autre professionnel ci-dessous.' : "Aucun autre professionnel n'est proposé pour le moment ; notre équipe va vous recontacter." ?>
      </div>
    </div>

  <?php elseif (!empty($sync['id_rdv']) && $rdvState === 'Confirmé'): ?>

    <div style="padding:16px;border-radius:14px;background:#ebf1ec;border:1px solid #acc6b3;color:#3e5844;margin-bottom:16px;">

      <strong>✓ Rendez-vous confirmé</strong>

      <div style="margin-top:6px;font-size:14px;color:#233327;">

        <?php if (!empty($sync['professionnel_nom'])): ?>
          Professionnel : <b><?= htmlspecialchars($sync['professionnel_nom']) ?></b> ·
        <?php endif; ?>

        Date : <b><?= htmlspecialchars((string)($sync['date_rdv'] ?? '')) ?></b> ·
        Heure : <b><?= htmlspecialchars((string)($sync['heure_rdv'] ?? '')) ?></b> ·
        Référence RDV : <b>#<?= htmlspecialchars((string)$sync['id_rdv']) ?></b>

      </div>
    </div>

  <?php elseif ($isWaitingPatient): ?>

    <div style="padding:16px 18px;border-radius:12px;background:#f3f2eb;border:1px solid rgba(35, 51, 39,0.12);color:#233327;font-size:14px;">

      <strong>⏳ Demande bien enregistrée — Attendez notre réponse</strong>

      <p style="margin:6px 0 0;color:#526163;">
        Merci pour votre confiance ! Notre équipe examine votre demande
        (<?= htmlspecialchars(__v($demande['type_assistance'])) ?>)
        et vous répondra très bientôt.
      </p>

    </div>

  <?php elseif ($wfStatus === 'Coordonnées envoyées par Admin'): ?>

    <div style="padding:14px 16px;border-radius:12px;background:#ebf1ec;border:1px solid #acc6b3;color:#3e5844;font-size:14px;">

      <strong>✓ Demande acceptée — Coordonnées transmises</strong>

      <p style="margin:6px 0 0;color:#233327;">
        Vous pouvez contacter directement l'intervenant ci-dessous le jour J
        (<?= htmlspecialchars((string)($sync['date_rdv'] ?? '')) ?>
        <?= !empty($sync['heure_rdv']) ? 'à ' . htmlspecialchars((string)$sync['heure_rdv']) : '' ?>).
      </p>

    </div>

  <?php elseif ($wfStatus === 'Aucun professionnel disponible'): ?>

    <div style="padding:14px 16px;border-radius:12px;background:#f3f2eb;border:1px solid rgba(35, 51, 39,0.12);color:#526163;font-size:14px;">

      <strong>Aucun professionnel disponible pour le moment</strong>

      <p style="margin:6px 0 0;">
        Aucun créneau correspondant n'a été trouvé immédiatement dans le module Rendez-vous.
        Notre équipe médicale va vous recontacter.
      </p>

    </div>

  <?php endif; ?>

  <?php if (!empty($matchedPros)): ?>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:16px;margin-top:14px;">

      <?php foreach ($matchedPros as $pro):

        $pId = (string)($pro['id'] ?? '');

        $pName = trim((string)(
            ($pro['prenom'] ?? '') . ' ' . ($pro['nom'] ?? '')
        ));

        $pIni = mb_strtoupper(
            mb_substr((string)($pro['prenom'] ?? 'P'), 0, 1, 'UTF-8')
            . mb_substr((string)($pro['nom'] ?? 'R'), 0, 1, 'UTF-8'),
            'UTF-8'
        );

        $bookUrl = RendezVousApiClient::buildBookingUrl(
            $pId,
            $demandeId,
            $aiAnalysis
        ) . '&type=' . (($pro['profession'] ?? '') === 'Médecin' ? 'medecin' : 'role');

        $disposText = is_array($pro['disponibilites'] ?? null)
            ? implode(' · ', array_slice(array_map('strval', $pro['disponibilites']), 0, 3))
            : (string)($pro['disponibilites'] ?? 'Voir créneaux');

      ?>

        <article style="background:#FFFFFF;border:1px solid rgba(35, 51, 39,0.12);border-radius:16px;padding:18px;display:flex;flex-direction:column;justify-content:space-between;gap:14px;box-shadow:0 6px 20px rgba(35, 51, 39,0.05);">

          <div>

            <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">

              <?php if (!empty($pro['photo'])): ?>

                <img src="<?= htmlspecialchars((string)$pro['photo']) ?>"
                     alt="<?= htmlspecialchars($pName) ?>"
                     style="width:54px;height:54px;border-radius:50%;object-fit:cover;border:2px solid #52857e;">

              <?php else: ?>

                <span style="width:54px;height:54px;border-radius:50%;background:#233327;color:#FFFFFF;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:17px;flex-shrink:0;">
                  <?= htmlspecialchars($pIni) ?>
                </span>

              <?php endif; ?>

              <div style="min-width:0;">

                <h4 style="margin:0;color:#233327;font-size:16px;">
                  <?= htmlspecialchars($pName) ?>
                </h4>

                <div style="color:#52857e;font-weight:700;font-size:13px;">

                  <?= htmlspecialchars((string)($pro['profession'] ?? '')) ?>

                  <?php if (!empty($pro['specialite'])): ?>
                    · <?= htmlspecialchars((string)$pro['specialite']) ?>
                  <?php endif; ?>

                </div>

                <?php if (isset($pro['match_score'])): ?>

                  <span style="display:inline-block;margin-top:4px;font-size:11px;font-weight:700;padding:2px 8px;border-radius:999px;background:#ebf1ec;color:#3e5844;">
                    Pertinence <?= (int)$pro['match_score'] ?>%
                  </span>

                <?php endif; ?>

              </div>
            </div>

            <?php if (!empty($pro['presentation'])): ?>

              <p style="margin:0 0 10px;font-size:13px;color:#526163;line-height:1.45;">
                <?= htmlspecialchars((string)$pro['presentation']) ?>
              </p>

            <?php endif; ?>

            <div style="display:flex;flex-direction:column;gap:5px;font-size:12.5px;color:#233327;background:#f3f2eb;padding:10px 12px;border-radius:10px;">

              <?php if (!empty($pro['zone_intervention'])): ?>
                <div>
                  <span style="color:#526163;">Zone :</span>
                  <b><?= htmlspecialchars((string)$pro['zone_intervention']) ?></b>
                </div>
              <?php endif; ?>

              <?php if (!empty($pro['type_service'])): ?>
                <div>
                  <span style="color:#526163;">Service :</span>
                  <b><?= htmlspecialchars((string)$pro['type_service']) ?></b>
                </div>
              <?php endif; ?>

              <div>
                <span style="color:#526163;">Disponibilités :</span>
                <b><?= htmlspecialchars($disposText) ?></b>
              </div>

              <?php if (!empty($pro['coordonnees'])): ?>
                <div>
                  <span style="color:#526163;">Contact pro :</span>
                  <b><?= htmlspecialchars((string)$pro['coordonnees']) ?></b>
                </div>
              <?php endif; ?>

            </div>
          </div>

          <?php if (empty($pro['is_internal']) && ($rdvState === 'En attente' || $rdvState === 'Confirmé')): ?>

          <?php elseif (empty($pro['is_internal'])): ?>

            <a href="<?= htmlspecialchars($bookUrl) ?>"
               class="module-btn module-btn-coral"
               style="text-align:center;width:100%;">
              📅 Prendre rendez-vous
            </a>

          <?php else: ?>

            <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', (string)($pro['coordonnees'] ?? ''))) ?>"
               class="module-btn module-btn-coral"
               style="text-align:center;width:100%;">
              📞 Appeler : <?= htmlspecialchars((string)($pro['coordonnees'] ?? '')) ?>
            </a>

          <?php endif; ?>

        </article>

      <?php endforeach; ?>

    </div>

  <?php elseif (
      $wfStatus !== 'Validation humaine requise'
      && $wfStatus !== 'Aucun professionnel disponible'
      && $wfStatus !== 'Hors module Rendez-vous'
      && $wfStatus !== 'Gestion interne Admin'
      && $wfStatus !== 'Coordonnées envoyées par Admin'
      && empty($sync['id_rdv'])
  ): ?>

    <p style="color:#526163;font-size:14px;margin:0;">
      L'analyse de votre demande est en cours.
      Les professionnels disponibles apparaîtront ici dès réception depuis le module Rendez-vous.
    </p>

  <?php endif; ?>

</div>

<!-- Chat de la demande -->

<div class="module-panel dm-chat-box" id="chat-demande" style="margin-top:22px;">

  <div class="dm-chat-head">

    <h3><?= htmlspecialchars(__('det_chat_title')) ?></h3>

    <span class="module-status neutral">#<?= $demandeId ?></span>

  </div>

  <div class="dm-chat-thread">

    <?php if (empty($messages)): ?>

      <p class="dm-chat-empty"><?= htmlspecialchars(__('det_chat_empty')) ?></p>

    <?php else: ?>

      <?php foreach ($messages as $m): ?>

        <?php $isClient = (($m['sender_role'] ?? '') === 'client'); ?>

        <div class="dm-bubble-row <?= $isClient ? 'is-me' : 'is-other' ?>">

          <div class="dm-bubble">

            <div class="dm-bubble-meta">

              <b>
                <?= $isClient
                    ? htmlspecialchars(__('det_chat_you'))
                    : htmlspecialchars(__('admin_role')) . ' MEDLINK' ?>
              </b>

              <span><?= htmlspecialchars($m['created_at'] ?? '') ?></span>

            </div>

            <div class="dm-bubble-text">
              <?= nl2br(htmlspecialchars($m['message'] ?? '')) ?>
            </div>

          </div>
        </div>

      <?php endforeach; ?>

    <?php endif; ?>

  </div>

  <form class="dm-chat-form"
        method="post"
        action="<?= htmlspecialchars($assistanceUrl) ?>?entity=demande&action=sendMessage&id=<?= $demandeId ?>">

    <input type="text"
           name="message"
           required
           maxlength="1000"
           placeholder="<?= htmlspecialchars(__('det_chat_ph')) ?>">

    <button type="submit" class="module-btn module-btn-coral">
      <?= htmlspecialchars(__('det_chat_send')) ?>
    </button>

  </form>

</div>

<!-- Ombre intérieure : le recoloriage sombre du site ne la touche pas. --><style>html body .qr-cadre { box-shadow: inset 0 0 0 200px #fff !important; }</style>

<script src="<?= htmlspecialchars($assetsUrl . '/js/tunisia-map.js') ?>?v=<?= @filemtime(__DIR__ . '/../../assets/js/tunisia-map.js') ?: 1 ?>"></script>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>

<script>
if (window.medlinkGeo) {
  window.medlinkGeo.initReadOnlyMap({
    mapId: 'demande-detail-map',
    lat: <?= json_encode($demande['lat'] ?? null) ?>,
    lon: <?= json_encode($demande['lon'] ?? null) ?>,
    localisation: <?= json_encode($displayLocalisation) ?>,
    popupHtml: <?= json_encode('<strong>' . htmlspecialchars($trackingCode) . '</strong><br>' . htmlspecialchars($displayLocalisation)) ?>
  });
}

(function () {

  const qrBox = document.getElementById('demande-qrcode');
  const qrUrl = <?= json_encode($trackingUrl) ?>;
  const copyBtn = document.getElementById('copy-tracking-url');

  if (copyBtn) {

    copyBtn.addEventListener('click', function () {

      if (navigator.clipboard && navigator.clipboard.writeText) {

        navigator.clipboard.writeText(qrUrl).then(function () {

          const old = copyBtn.textContent;
          copyBtn.textContent = '✓ Copié';

          setTimeout(function () {
            copyBtn.textContent = old;
          }, 1800);

        }).catch(function () {
          window.prompt('Lien de suivi :', qrUrl);
        });

      } else {
        window.prompt('Lien de suivi :', qrUrl);
      }

    });

  }

  function renderQr() {

    if (!qrBox) return false;
    if (typeof QRCode === 'undefined') return false;

    try {

      qrBox.innerHTML = '';

      new QRCode(qrBox, {
        text: qrUrl,
        width: 148,
        height: 148,
        colorDark: '#233327',
        colorLight: '#FFFFFF',
        correctLevel: QRCode.CorrectLevel ? QRCode.CorrectLevel.M : 0
      });

      const cv = qrBox.querySelector('canvas');
      const im = qrBox.querySelector('img');
      if (cv && im && (!im.getAttribute('src') || im.style.display === 'none')) {
        cv.style.display = 'block';
        im.style.display = 'none';
      }
      return qrBox.children.length > 0;

    } catch (e) {
      return false;
    }
  }

  if (!renderQr()) {

    const cdns = [
      'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js',
      'https://unpkg.com/qrcodejs@1.0.0/qrcode.min.js'
    ];

    let idx = 0;

    function showQrImageFallback() {

      if (!qrBox) return;

      const img = document.createElement('img');

      img.src = 'https://api.qrserver.com/v1/create-qr-code/?size=148x148&color=173B3F&bgcolor=FFFFFF&data=' + encodeURIComponent(qrUrl);
      img.alt = 'QR Code';
      img.width = 148;
      img.height = 148;
      img.style.display = 'block';

      img.onerror = function () {
        qrBox.textContent = 'QR indisponible hors ligne';
      };

      qrBox.innerHTML = '';
      qrBox.appendChild(img);
    }

    function tryNext() {

      if (idx >= cdns.length) {
        showQrImageFallback();
        return;
      }

      const s = document.createElement('script');

      s.src = cdns[idx++];

      s.onload = function () {
        if (!renderQr()) tryNext();
      };

      s.onerror = tryNext;

      document.head.appendChild(s);
    }

    tryNext();
  }

})();
</script>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
