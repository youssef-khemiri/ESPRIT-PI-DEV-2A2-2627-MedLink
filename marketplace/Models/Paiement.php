<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Choix de livraison et de paiement d'une commande.
 * Le paiement est simulé : rien n'est débité, et seuls les 4 derniers chiffres du moyen
 * de paiement sont conservés (jamais le numéro complet, la date ni le code de sécurité).
 */
final class Paiement
{
    public const TYPES = [
        'visa' => 'Carte Visa',
        'mastercard' => 'Carte Mastercard',
        'edinar' => 'Carte e-Dinar (Poste)',
        'd17' => 'D17',
        'rib' => 'Virement bancaire (RIB)',
    ];

    /**
     * @param array<string, mixed> $post
     * @return array{data: array<string, mixed>, errors: array<int, string>}
     */
    public static function lire(array $post): array
    {
        $champ = static fn (string $k): string => trim((string) ($post[$k] ?? ''));
        $errors = [];
        $data = [
            'mode_livraison' => $champ('mode_livraison'),
            'adresse_livraison' => null,
            'latitude' => null,
            'longitude' => null,
            'mode_paiement' => $champ('mode_paiement'),
            'type_paiement' => null,
            'paiement_reference' => null,
        ];

        if ($data['mode_livraison'] === 'livraison') {
            $adresse = $champ('adresse_livraison');
            $lat = $champ('latitude');
            $lng = $champ('longitude');
            if (!is_numeric($lat) || !is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
                $errors[] = 'Choisissez le lieu de livraison sur la carte.';
            } else {
                $data['latitude'] = round((float) $lat, 6);
                $data['longitude'] = round((float) $lng, 6);
            }
            if (mb_strlen($adresse) < 5 || mb_strlen($adresse) > 255) {
                $errors[] = 'Indiquez l\'adresse de livraison (rue, numéro, ville).';
            }
            $data['adresse_livraison'] = mb_substr($adresse, 0, 255);
        } elseif ($data['mode_livraison'] !== 'retrait') {
            $errors[] = 'Choisissez la livraison ou le retrait sur place.';
        }

        if ($data['mode_paiement'] === 'carte') {
            $type = $champ('type_paiement');
            $numero = preg_replace('/[\s-]+/', '', $champ('numero_' . $type)) ?? '';
            if (!isset(self::TYPES[$type])) {
                $errors[] = 'Choisissez le type de paiement.';
            } else {
                if (mb_strlen($champ('titulaire')) < 3) {
                    $errors[] = 'Indiquez le nom du titulaire.';
                }
                $valide = match ($type) {
                    'visa' => preg_match('/^4\d{15}$/', $numero) === 1 && self::luhn($numero),
                    'mastercard' => preg_match('/^(5[1-5]|2[2-7])\d{14}$/', $numero) === 1 && self::luhn($numero),
                    'edinar' => preg_match('/^\d{16}$/', $numero) === 1,
                    'd17' => preg_match('/^\d{8}$/', $numero) === 1,
                    'rib' => preg_match('/^\d{20}$/', $numero) === 1,
                };
                if (!$valide) {
                    $errors[] = [
                        'visa' => 'Numéro de carte Visa invalide (16 chiffres, commence par 4).',
                        'mastercard' => 'Numéro de carte Mastercard invalide (16 chiffres).',
                        'edinar' => 'Le numéro e-Dinar doit contenir 16 chiffres.',
                        'd17' => 'Le numéro D17 est votre numéro de téléphone (8 chiffres).',
                        'rib' => 'Le RIB doit contenir 20 chiffres.',
                    ][$type];
                }
                if (in_array($type, ['visa', 'mastercard', 'edinar'], true)) {
                    if (!preg_match('#^(0[1-9]|1[0-2])/(\d{2})$#', $champ('expiration'), $m) || '20' . $m[2] . $m[1] < date('Ym')) {
                        $errors[] = 'Date d\'expiration invalide ou dépassée (MM/AA).';
                    }
                    if ($type !== 'edinar' && !preg_match('/^\d{3}$/', $champ('cvv'))) {
                        $errors[] = 'Le code de sécurité (CVV) contient 3 chiffres.';
                    }
                }
                $data['type_paiement'] = $type;
                $data['paiement_reference'] = '•••• ' . substr($numero, -4);
            }
        } elseif ($data['mode_paiement'] !== 'especes') {
            $errors[] = 'Choisissez le paiement par carte ou en espèces.';
        }

        return ['data' => $data, 'errors' => $errors];
    }

    /** @return array<string, string> lignes à afficher sur la commande et la facture */
    public static function resume(array $commande): array
    {
        $lignes = [];
        $retrait = ($commande['mode_livraison'] ?? '') === 'retrait';
        if (($commande['mode_livraison'] ?? '') === 'livraison') {
            $lignes['Réception'] = 'Livraison à domicile';
            $lignes['Adresse'] = (string) ($commande['adresse_livraison'] ?? '');
            $lignes['Position'] = ($commande['latitude'] ?? '') . ', ' . ($commande['longitude'] ?? '');
        } elseif ($retrait) {
            $lignes['Réception'] = 'Retrait sur place';
        }
        if (($commande['mode_paiement'] ?? '') === 'especes') {
            $lignes['Paiement'] = 'Espèces, ' . ($retrait ? 'au retrait' : 'à la livraison');
        } elseif (($commande['mode_paiement'] ?? '') === 'carte') {
            $lignes['Paiement'] = (self::TYPES[$commande['type_paiement'] ?? ''] ?? 'Carte') . ' ' . ($commande['paiement_reference'] ?? '');
        }

        return $lignes;
    }

    private static function luhn(string $numero): bool
    {
        $somme = 0;
        foreach (str_split(strrev($numero)) as $i => $c) {
            $n = (int) $c * ($i % 2 === 1 ? 2 : 1);
            $somme += $n > 9 ? $n - 9 : $n;
        }

        return $somme % 10 === 0;
    }
}
