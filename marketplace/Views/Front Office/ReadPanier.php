<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Cart page with its price calculator.
 *
 * Expected from the controller: $items, $totals, $promo, $flash.
 */

$items = isset($items) && is_array($items) ? $items : [];
$totals = isset($totals) && is_array($totals) ? $totals : [];
$promo = $promo ?? null;
$flash = $flash ?? null;

$totalHt = (float) ($totals['total_ht'] ?? 0);
?>
<section class="cart-page" aria-labelledby="titre-panier">
    <div class="container">
        <div class="fo-page-header">
            <div>
                <h1 class="page-title module-title" id="titre-panier">Mon panier</h1>
                <p class="fo-page-subtitle">Vérifiez vos articles, appliquez un code promo et finalisez votre commande.</p>
            </div>
        </div>

        <?php if ($totalHt >= MARKETPLACE_SEUIL_LIVRAISON_GRATUITE): ?>
            <div class="fo-hero-banner" role="region" aria-label="Information livraison">
                <div class="fo-hero-icon" aria-hidden="true">
                    <svg><use href="#i-cart"></use></svg>
                </div>
                <p class="fo-hero-text">Bonne nouvelle : votre panier bénéficie de la livraison offerte !</p>
            </div>
        <?php endif; ?>

        <?php if ($flash !== null): ?>
            <div class="alert alert-<?php echo ($flash['type'] ?? '') === 'success' ? 'success' : 'error'; ?>" role="status">
                <?php echo e($flash['message'] ?? ''); ?>
            </div>
        <?php endif; ?>

        <?php if ($items === []): ?>
            <div class="empty">
                <p class="empty-title">Votre panier est vide</p>
                <p>Parcourez le catalogue pour ajouter du matériel médical.</p>
                <a class="btn btn-primary" href="<?php echo e(marketplace_url('index.php?page=produit')); ?>">Voir le catalogue</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div class="cart-main">
                    <form action="<?php echo e(marketplace_url('index.php?page=panier&action=update')); ?>" method="post" id="cart-update">
                        <div class="table-wrap">
                            <table class="table cart-table">
                                <caption class="sr-only">Produits de votre panier</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Produit</th>
                                        <th scope="col">Prix unitaire</th>
                                        <th scope="col">Quantité</th>
                                        <th scope="col">Sous-total</th>
                                        <th scope="col"><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                        <?php $idProduit = (int) $item['id_prod']; ?>
                                        <tr>
                                            <td>
                                                <div class="cart-product">
                                                    <?php echo marketplace_render_media_thumb($item['image'] ?? null, 64, 48); ?>
                                                    <div>
                                                        <a href="<?php echo e(marketplace_url('index.php?page=produit&action=show&id=' . $idProduit)); ?>">
                                                            <?php echo e($item['nom_prod'] ?? 'Produit'); ?>
                                                        </a>
                                                        <?php if (empty($item['disponible'])): ?>
                                                            <span class="badge badge-cancelled">Stock insuffisant</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo e(formatPrix($item['prix'] ?? 0)); ?></td>
                                            <td>
                                                <label class="sr-only" for="qte-<?php echo $idProduit; ?>">Quantité pour <?php echo e($item['nom_prod'] ?? ''); ?></label>
                                                <input class="input input--qty" type="number"
                                                       id="qte-<?php echo $idProduit; ?>"
                                                       name="qte[<?php echo $idProduit; ?>]"
                                                       value="<?php echo (int) ($item['quantite'] ?? 1); ?>"
                                                       min="0" max="<?php echo min(99, max((int) ($item['stock'] ?? 0), (int) ($item['quantite'] ?? 1))); ?>">
                                            </td>
                                            <td><?php echo e(formatPrix($item['sous_total'] ?? 0)); ?></td>
                                            <td>
                                                <button type="submit" form="remove-<?php echo $idProduit; ?>"
                                                        class="btn btn-small btn-outline"
                                                        aria-label="Retirer <?php echo e($item['nom_prod'] ?? 'ce produit'); ?> du panier">
                                                    Retirer
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="cart-actions">
                            <button type="submit" class="btn btn-outline">Mettre à jour les quantités</button>
                            <a class="btn btn-outline" href="<?php echo e(marketplace_url('index.php?page=produit')); ?>">Continuer mes achats</a>
                        </div>
                    </form>

                    <?php foreach ($items as $item): ?>
                        <form id="remove-<?php echo (int) $item['id_prod']; ?>"
                              action="<?php echo e(marketplace_url('index.php?page=panier&action=remove')); ?>" method="post">
                            <input type="hidden" name="id_prod" value="<?php echo (int) $item['id_prod']; ?>">
                        </form>
                    <?php endforeach; ?>

                    <?php
                    $saisie = $_SESSION['commande_saisie'] ?? [];
                    $val = static fn (string $k, string $d = ''): string => (string) ($saisie[$k] ?? $d);
                    $modeLiv = $val('mode_livraison', 'livraison');
                    $modePay = $val('mode_paiement', 'especes');
                    $typePay = $val('type_paiement', 'visa');
                    require_once __DIR__ . '/../../Models/Paiement.php';
                    ?>
                    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
                    <style>
                        .choix-ligne{display:flex;gap:12px;flex-wrap:wrap;margin:8px 0 14px}
                        .choix-ligne label{flex:1;min-width:190px;display:flex;gap:8px;align-items:center;border:1px solid rgba(35, 51, 39,.18);border-radius:12px;padding:12px 14px;cursor:pointer;background:#fff}
                        .choix-ligne label:has(input:checked){border-color:#233327;background:#ebefec;font-weight:700}
                        .bloc-choix{border:0;padding:0;margin:0;min-width:0}
                        .champs{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}
                        #carte-livraison{height:320px;border-radius:14px;margin:8px 0;z-index:0}
                        [hidden]{display:none!important}
                    </style>
                    <form action="<?php echo e(marketplace_url('index.php?page=panier&action=checkout')); ?>" method="post" id="checkout-form" class="step-card">
                        <input type="hidden" name="csrf_token" value="<?php echo e(marketplace_csrf_token()); ?>">
                        <h2 id="livraison-paiement" style="scroll-margin-top:80px;">Réception de la commande</h2>
                        <div class="choix-ligne">
                            <label><input type="radio" name="mode_livraison" value="livraison"<?php echo $modeLiv === 'livraison' ? ' checked' : ''; ?>> 🚚 Livraison à domicile</label>
                            <label><input type="radio" name="mode_livraison" value="retrait"<?php echo $modeLiv === 'retrait' ? ' checked' : ''; ?>> 🏬 Retrait sur place</label>
                        </div>
                        <fieldset class="bloc-choix" id="bloc-livraison">
                            <p class="muted small">Cliquez sur la carte pour placer le lieu de livraison, ou utilisez votre position.</p>
                            <button type="button" class="btn btn-small btn-outline" id="ma-position">📍 Ma position</button>
                            <span class="small" id="etat-carte" role="status"></span>
                            <div id="carte-livraison"></div>
                            <input type="hidden" name="latitude" id="latitude" value="<?php echo e($val('latitude')); ?>">
                            <input type="hidden" name="longitude" id="longitude" value="<?php echo e($val('longitude')); ?>">
                            <label>Adresse de livraison
                                <input class="input" type="text" name="adresse_livraison" id="adresse-livraison" maxlength="255" minlength="5" required
                                       value="<?php echo e($val('adresse_livraison')); ?>" placeholder="Rue, numéro, ville">
                            </label>
                        </fieldset>
                        <p class="muted small" id="info-retrait" hidden>
                            Retrait gratuit à notre point MedLink<?php echo defined('MARKETPLACE_COMPANY_ADDRESS') && MARKETPLACE_COMPANY_ADDRESS !== '' ? ' : ' . e(MARKETPLACE_COMPANY_ADDRESS) : ''; ?>.
                        </p>

                        <h2 style="margin-top:18px;">Paiement</h2>
                        <div class="choix-ligne">
                            <label><input type="radio" name="mode_paiement" value="especes"<?php echo $modePay === 'especes' ? ' checked' : ''; ?>> 💵 Espèces</label>
                            <label><input type="radio" name="mode_paiement" value="carte"<?php echo $modePay === 'carte' ? ' checked' : ''; ?>> 💳 Carte / paiement en ligne</label>
                        </div>
                        <fieldset class="bloc-choix" id="bloc-carte">
                            <div class="champs">
                                <label>Type de paiement
                                    <select class="input" name="type_paiement" id="type-paiement">
                                        <?php foreach (Paiement::TYPES as $code => $libelle): ?>
                                            <option value="<?php echo e($code); ?>"<?php echo $typePay === $code ? ' selected' : ''; ?>><?php echo e($libelle); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label>Nom du titulaire
                                    <input class="input" type="text" name="titulaire" maxlength="80" minlength="3" required value="<?php echo e($val('titulaire')); ?>" autocomplete="cc-name">
                                </label>
                                <label data-types="visa">Numéro de carte Visa
                                    <input class="input" type="text" name="numero_visa" inputmode="numeric" maxlength="23" required placeholder="4XXX XXXX XXXX XXXX" autocomplete="cc-number">
                                </label>
                                <label data-types="mastercard">Numéro de carte Mastercard
                                    <input class="input" type="text" name="numero_mastercard" inputmode="numeric" maxlength="23" required placeholder="5XXX XXXX XXXX XXXX" autocomplete="cc-number">
                                </label>
                                <label data-types="edinar">Numéro de carte e-Dinar
                                    <input class="input" type="text" name="numero_edinar" inputmode="numeric" maxlength="23" required placeholder="16 chiffres">
                                </label>
                                <label data-types="d17">Numéro de téléphone D17
                                    <input class="input" type="tel" name="numero_d17" inputmode="numeric" maxlength="10" required placeholder="8 chiffres">
                                </label>
                                <label data-types="rib">RIB (20 chiffres)
                                    <input class="input" type="text" name="numero_rib" inputmode="numeric" maxlength="28" required placeholder="XX XXX XXXXXXXXXXXXX XX">
                                </label>
                                <label data-types="visa mastercard edinar">Expiration (MM/AA)
                                    <input class="input" type="text" name="expiration" maxlength="5" pattern="(0[1-9]|1[0-2])/[0-9]{2}" required placeholder="MM/AA" autocomplete="cc-exp">
                                </label>
                                <label data-types="visa mastercard">Code de sécurité (CVV)
                                    <input class="input" type="password" name="cvv" inputmode="numeric" maxlength="3" pattern="[0-9]{3}" required autocomplete="off">
                                </label>
                            </div>
                            <p class="muted small">Paiement de démonstration : aucun montant n'est débité. Seuls les 4 derniers chiffres sont enregistrés.</p>
                        </fieldset>
                    </form>

                    <form action="<?php echo e(marketplace_url('index.php?page=panier&action=clear')); ?>" method="post"
                          data-confirm="Vider tout le panier ?">
                        <button type="submit" class="btn btn-small btn-danger">Vider le panier</button>
                    </form>
                </div>

                <aside class="cart-summary" aria-labelledby="titre-recapitulatif">
                    <h2 id="titre-recapitulatif">Récapitulatif</h2>

                    <?php if ($totalHt >= MARKETPLACE_SEUIL_LIVRAISON_GRATUITE): ?>
                        <p class="cart-shipping-note is-free">Livraison offerte ✔</p>
                    <?php endif; ?>

                    <dl class="totals">
                        <div>
                            <dt>Sous-total</dt>
                            <dd><?php echo e(formatPrix($totals['sous_total'] ?? 0)); ?></dd>
                        </div>
                        <?php if ((float) ($totals['remise'] ?? 0) > 0): ?>
                            <div class="is-discount">
                                <dt>Remise <?php echo $promo !== null ? '(' . e($promo['code']) . ')' : ''; ?></dt>
                                <dd>-<?php echo e(formatPrix($totals['remise'] ?? 0)); ?></dd>
                            </div>
                        <?php endif; ?>
                        <div>
                            <dt>Total HT</dt>
                            <dd><?php echo e(formatPrix($totals['total_ht'] ?? 0)); ?></dd>
                        </div>
                        <div>
                            <dt>TVA <?php echo e((string) (MARKETPLACE_TVA * 100)); ?> %</dt>
                            <dd><?php echo e(formatPrix($totals['tva'] ?? 0)); ?></dd>
                        </div>
                        <div>
                            <dt>Livraison</dt>
                            <dd id="recap-livraison" data-avec="<?php echo e(((float) ($totals['livraison'] ?? 0) > 0) ? formatPrix($totals['livraison']) : 'Offerte'); ?>"><?php echo ((float) ($totals['livraison'] ?? 0) > 0) ? e(formatPrix($totals['livraison'])) : 'Offerte'; ?></dd>
                        </div>
                        <div class="is-total">
                            <dt>Total TTC</dt>
                            <dd id="recap-total" data-avec="<?php echo e(formatPrix($totals['total_ttc'] ?? 0)); ?>" data-sans="<?php echo e(formatPrix((float) ($totals['total_ttc'] ?? 0) - (float) ($totals['livraison'] ?? 0))); ?>"><?php echo e(formatPrix($totals['total_ttc'] ?? 0)); ?></dd>
                        </div>
                    </dl>

                    <form action="<?php echo e(marketplace_url('index.php?page=panier&action=promo')); ?>" method="post" class="promo-form">
                        <label for="code">Code promo</label>
                        <div class="promo-row">
                            <input class="input" type="text" id="code" name="code"
                                   value="<?php echo $promo !== null ? e($promo['code']) : ''; ?>"
                                   placeholder="Tapez votre code ici" maxlength="50" required>
                            <button type="submit" class="btn btn-outline">Appliquer</button>
                        </div>
                    </form>

                    <?php $codesActifs = array_filter(CodePromo::all(), static fn (array $c): bool => !empty($c['actif'])); ?>
                    <?php if ($promo === null && $codesActifs !== []): ?>
                        <form action="<?php echo e(marketplace_url('index.php?page=panier&action=promo')); ?>" method="post" class="promo-codes" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:12px;">
                            <span class="muted small">Codes disponibles :</span>
                            <?php foreach ($codesActifs as $c): ?>
                                <button type="submit" name="code" value="<?php echo e($c['code']); ?>" class="btn btn-small btn-outline notranslate" translate="no"><?php echo e($c['code']); ?> (-<?php echo (int) $c['pourcentage']; ?> %)</button>
                            <?php endforeach; ?>
                        </form>
                    <?php endif; ?>

                    <?php if ($promo !== null): ?>
                        <form action="<?php echo e(marketplace_url('index.php?page=panier&action=promo')); ?>" method="post">
                            <input type="hidden" name="remove" value="1">
                            <button type="submit" class="btn btn-small btn-outline">Retirer le code promo</button>
                        </form>
                    <?php endif; ?>

                    <button type="submit" form="checkout-form" class="btn btn-primary btn-block">Valider ma commande</button>

                    <?php if (marketplace_current_user_id() === null): ?>
                        <p class="muted small">
                            Vous devrez vous connecter pour finaliser la commande.
                        </p>
                    <?php endif; ?>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($items !== []): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
  var form = document.getElementById('checkout-form');
  if (!form) return;
  var lat = document.getElementById('latitude'), lng = document.getElementById('longitude');
  var etat = document.getElementById('etat-carte'), adresse = document.getElementById('adresse-livraison');
  var carte = null, repere = null;

  function placer(la, lo, chercherAdresse) {
    lat.value = la.toFixed(6); lng.value = lo.toFixed(6);
    if (repere) repere.setLatLng([la, lo]); else repere = L.marker([la, lo]).addTo(carte);
    etat.textContent = 'Lieu choisi ✔';
    if (!chercherAdresse) return;
    fetch('https://nominatim.openstreetmap.org/reverse?format=json&accept-language=fr&lat=' + la + '&lon=' + lo)
      .then(function (r) { return r.json(); })
      .then(function (d) { if (d.display_name) adresse.value = d.display_name.slice(0, 255); })
      .catch(function () {});
  }

  function ouvrirCarte() {
    if (!window.L) { etat.textContent = 'La carte ne peut pas être chargée (connexion Internet requise).'; return; }
    if (!carte) {
      carte = L.map('carte-livraison').setView([36.8065, 10.1815], 11);
      L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, attribution: 'Tiles &copy; Esri' }).addTo(carte);
      carte.on('click', function (e) { placer(e.latlng.lat, e.latlng.lng, true); });
      if (lat.value && lng.value) { placer(+lat.value, +lng.value, false); carte.setView([+lat.value, +lng.value], 15); }
    }
    setTimeout(function () { carte.invalidateSize(); }, 80);
  }

  function actualiser() {
    var livraison = form.elements.mode_livraison.value === 'livraison';
    var parCarte = form.elements.mode_paiement.value === 'carte';
    var bloc = document.getElementById('bloc-livraison');
    bloc.hidden = bloc.disabled = !livraison;
    document.getElementById('info-retrait').hidden = livraison;
    var blocCarte = document.getElementById('bloc-carte');
    blocCarte.hidden = blocCarte.disabled = !parCarte;
    var type = document.getElementById('type-paiement').value;
    Array.prototype.forEach.call(form.querySelectorAll('[data-types]'), function (label) {
      var actif = label.getAttribute('data-types').split(' ').indexOf(type) !== -1;
      label.hidden = !actif;
      label.querySelector('input').disabled = !actif;
    });
    var total = document.getElementById('recap-total'), frais = document.getElementById('recap-livraison');
    total.textContent = livraison ? total.dataset.avec : total.dataset.sans;
    frais.textContent = livraison ? frais.dataset.avec : 'Retrait sur place (0 TND)';
    if (livraison) ouvrirCarte();
  }

  document.getElementById('ma-position').addEventListener('click', function () {
    if (!navigator.geolocation) { etat.textContent = 'Position indisponible : cliquez sur la carte.'; return; }
    etat.textContent = 'Recherche de votre position…';
    navigator.geolocation.getCurrentPosition(function (p) {
      placer(p.coords.latitude, p.coords.longitude, true);
      carte.setView([p.coords.latitude, p.coords.longitude], 16);
    }, function () { etat.textContent = 'Position refusée ou indisponible : cliquez sur la carte.'; },
    { enableHighAccuracy: true, timeout: 10000 });
  });

  form.addEventListener('change', actualiser);
  // Sans lieu choisi, on ramène l'utilisateur à la carte avant l'envoi.
  form.addEventListener('submit', function (e) {
    if (form.elements.mode_livraison.value === 'livraison' && !lat.value) {
      e.preventDefault();
      etat.textContent = 'Choisissez d\'abord le lieu de livraison sur la carte.';
      document.getElementById('carte-livraison').scrollIntoView({ block: 'center' });
    }
  });
  actualiser();
})();
</script>
<?php endif; ?>
