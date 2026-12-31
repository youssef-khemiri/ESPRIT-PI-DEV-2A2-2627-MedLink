<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/** En-tête du Front Office : en-tête MEDLINK puis sous-navbar du module Marketplace. */

$uc = class_exists('UserController') ? new UserController() : null;
$me = $uc ? $uc->currentUser() : null;
$views = defined('BASE_URL') ? BASE_URL . '/views' : MARKETPLACE_USER_BASE_URL . '/views';
$pages = [
    ['Nutrition', $views . '/FrontOffice/nutrition.php'],
    ['Marketplace', marketplace_url('index.php?page=accueil')],
    ['Santé mentale', $views . '/FrontOffice/sante-mentale.php'],
    ['Dons', $views . '/FrontOffice/dons.php'],
    ["Demande d'assistance", $views . '/FrontOffice/assistance.php'],
    ['Rendez-vous', $views . '/FrontOffice/rendez-vous.php'],
];
$subnav = [
    ['Accueil Marketplace', 'fa-home', 'accueil', $isAccueil, 0],
    ['Catalogue', 'fa-th-large', 'produit', $isCatalogue, 0],
    ['Vendre', 'fa-tag', 'vendre', $isVendre, 0],
    ['Mon panier', 'fa-shopping-cart', 'panier', $isCart, $cartCount],
    ['Mes commandes', 'fa-clipboard-list', 'commande', $isCommandes, $orderCount],
    ['Mes factures', 'fa-file-invoice', 'facture', $isFactures, 0],
];
?>
<?php
require_once dirname(__DIR__, 3) . '/views/shared/chrome.php';
mlc_header(['bell_href' => marketplace_url('index.php?page=commande')]);
mlc_subnav(array_map(function ($n) {
    [$label, $icon, $slug, $active, $count] = $n;
    return ['label' => $label, 'icon' => 'fas ' . $icon, 'url' => marketplace_url('index.php?page=' . $slug), 'active' => $active, 'badge' => $count];
}, $subnav), 'Navigation Marketplace');
?>
<div class="fo-shell fo-main">
    <main id="contenu" class="module-main fo-main-content">
