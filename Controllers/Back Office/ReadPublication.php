<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/** Liste des publications de vente à modérer. */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Annonce.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('ReadPublication')) {
    final class ReadPublication
    {
        public function run(): void
        {
            $flash = $_SESSION['publication_flash'] ?? '';
            unset($_SESSION['publication_flash']);

            marketplace_render(
                __DIR__ . '/../../Views/Back Office/ReadPublication.php',
                'Publications',
                'admin-publication',
                ['annonces' => Annonce::all(), 'flash' => $flash]
            );
        }
    }
}
