<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Back office review moderation list action.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Models/Avis.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';

if (!class_exists('ReadAvis')) {
    final class ReadAvis
    {
        public function run(): void
        {
            $avis = Avis::allWithProduit();

            $noteMoyenne = 0.0;
            if ($avis !== []) {
                $noteMoyenne = round(
                    array_sum(array_map(static fn (array $a): int => (int) $a['note'], $avis)) / count($avis),
                    1
                );
            }

            marketplace_render(
                __DIR__ . '/../../Views/Back Office/ReadAvis.php',
                'Modération des avis',
                'admin-avis',
                [
                    'avis' => $avis,
                    'noteMoyenne' => $noteMoyenne,
                ]
            );
        }
    }
}
