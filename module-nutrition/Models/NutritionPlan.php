<?php
namespace Models;

/**
 * Calcul des besoins nutritionnels (déterministe, sans IA) à partir des réponses du questionnaire.
 *
 * Méthodes : Mifflin-St Jeor (adultes) et équations de l'OMS/Schofield (3-17 ans) pour le métabolisme de base,
 * facteur d'activité (PAL), 7 700 kcal ≈ 1 kg de masse corporelle pour le rythme de perte ou de prise.
 * Ce sont des estimations : elles ne remplacent pas l'avis d'un médecin ou d'un diététicien.
 * Garde-fous : pas de régime pour les enfants/adolescents, la grossesse/allaitement ou un IMC bas ;
 * apport minimal (1 200 kcal femmes, 1 500 kcal hommes) ; déficit limité à 25 % de la dépense.
 */
class NutritionPlan {
    private const PAL = [1 => 1.2, 2 => 1.375, 3 => 1.55, 4 => 1.725, 5 => 1.9];
    private const KCAL_PER_KG = 7700;

    /**
     * @param array $in sexe 'F'|'M', age, taille (cm), poids (kg), cible (kg|null), objectif 'perdre'|'maintenir'|'prendre',
     *                  rythme 'doux'|'soutenu', activite 1..5, grossesse (bool), repas 3..5, etats (noms des états de santé)
     */
    public static function compute(array $in): array {
        $sexe = $in['sexe'] === 'M' ? 'M' : 'F';
        $age = (int)$in['age'];
        $taille = (float)$in['taille'];
        $poids = (float)$in['poids'];
        $cible = isset($in['cible']) && $in['cible'] !== null ? (float)$in['cible'] : null;
        $objectif = $in['objectif'];
        $rythme = $in['rythme'] === 'soutenu' ? 'soutenu' : 'doux';
        $activite = max(1, min(5, (int)$in['activite']));
        $grossesse = !empty($in['grossesse']) && $sexe === 'F' && $age >= 15 && $age <= 50;
        $repas = in_array((int)$in['repas'], [3, 4, 5], true) ? (int)$in['repas'] : 3;
        $etats = array_map(fn($s) => mb_strtolower(trim((string)$s)), $in['etats'] ?? []);
        $has = fn(string $needle) => (bool)array_filter($etats, fn($s) => str_contains($s, $needle));

        $alerts = [];
        $h = $taille / 100;
        $imc = $poids / ($h * $h);
        $categorie = $age < 12 ? 'enfant' : ($age < 18 ? 'adolescent' : ($age < 65 ? 'adulte' : 'senior'));
        $young = $age < 18;
        $categorieLabel = [
            'enfant' => 'Enfant', 'adolescent' => 'Adolescent' . ($sexe === 'F' ? 'e' : ''),
            'adulte' => $sexe === 'F' ? 'Femme adulte' : 'Homme adulte',
            'senior' => $sexe === 'F' ? 'Femme senior' : 'Homme senior',
        ][$categorie];

        // ---- Métabolisme de base ----
        if (!$young) {
            $bmr = 10 * $poids + 6.25 * $taille - 5 * $age + ($sexe === 'M' ? 5 : -161);
        } elseif ($sexe === 'M') {
            $bmr = $age < 10 ? 22.7 * $poids + 495 : 17.5 * $poids + 651;
        } else {
            $bmr = $age < 10 ? 22.5 * $poids + 499 : 12.2 * $poids + 746;
        }
        $pal = self::PAL[$activite];
        $tdee = $bmr * $pal;

        // ---- IMC et poids de référence (adultes) ----
        $imcLabel = null; $imcTone = 'ok'; $poidsMin = $poidsMax = null;
        if (!$young) {
            [$lo, $hi] = $categorie === 'senior' ? [22.0, 27.0] : [18.5, 24.9];
            $poidsMin = round($lo * $h * $h, 1);
            $poidsMax = round($hi * $h * $h, 1);
            if ($imc < 16) { $imcLabel = 'Maigreur sévère'; $imcTone = 'stop'; }
            elseif ($imc < $lo) { $imcLabel = $categorie === 'senior' ? 'Poids insuffisant (risque de dénutrition)' : 'Insuffisance pondérale'; $imcTone = 'warn'; }
            elseif ($imc <= $hi) { $imcLabel = 'Poids dans la zone santé'; }
            elseif ($imc < 30) { $imcLabel = 'Surpoids'; $imcTone = 'warn'; }
            elseif ($imc < 40) { $imcLabel = 'Obésité'; $imcTone = 'warn'; }
            else { $imcLabel = 'Obésité sévère'; $imcTone = 'stop'; }
        } else {
            $imcLabel = 'À situer sur les courbes de croissance (percentiles) par le pédiatre';
            $imcTone = 'info';
        }

        // ---- Mode et objectif calorique ----
        $mode = 'maintien'; $ajust = 0; $rateKg = 0.0; $blocked = false;
        $floor = $sexe === 'M' ? 1500 : 1200;

        if ($young) {
            $mode = 'croissance';
            $blocked = true;
            $alerts[] = ['info', 'Chez l\'enfant et l\'adolescent, on ne fait pas de régime : l\'alimentation doit soutenir la croissance. Les calories ci-dessous sont des besoins estimés pour maintenir un poids stable pendant la croissance.'];
            if ($objectif !== 'maintenir') {
                $alerts[] = ['warn', 'Un objectif de perte ou de prise de poids chez un mineur doit être fixé par un pédiatre ou un médecin, à partir des courbes de croissance. Parlez-en à votre médecin avant tout changement.'];
            }
        } elseif ($grossesse) {
            $mode = 'maintien'; $blocked = true;
            $alerts[] = ['warn', 'Grossesse ou allaitement : pas de régime amaigrissant. Vos besoins augmentent (environ +350 à +500 kcal/j selon le trimestre ou l\'allaitement) : votre médecin ou votre sage-femme doit les préciser.'];
        } elseif ($objectif === 'perdre' && (($categorie !== 'senior' && $imc < 18.5) || ($categorie === 'senior' && $imc < 22))) {
            $mode = 'maintien'; $blocked = true;
            $alerts[] = ['warn', 'Avec votre IMC, perdre du poids n\'est pas recommandé. L\'objectif proposé est de maintenir (ou de reprendre) un poids stable. Parlez-en à votre médecin.'];
        } elseif ($objectif === 'perdre') {
            $mode = 'perte';
            $rateKg = $rythme === 'soutenu' ? 0.5 : 0.25;
            if ($categorie === 'senior') {
                $rateKg = 0.25;
                $alerts[] = ['warn', 'Après 65 ans, la perte de poids doit rester lente et garder les muscles : rythme doux imposé, protéines élevées et activité physique adaptée. Un avis médical est conseillé avant de commencer.'];
            }
            if ($imc < 25) {
                $rateKg = 0.25;
                $alerts[] = ['info', 'Votre IMC est déjà dans la zone santé : seul un rythme très doux est proposé. Perdre du poids n\'est pas forcément nécessaire.'];
            }
            $rateKg = min($rateKg, $poids * 0.01);
            $ajust = -(int)round($rateKg * self::KCAL_PER_KG / 7);
            if (-$ajust > 0.25 * $tdee) { $ajust = -(int)round(0.25 * $tdee); }
            if ($tdee + $ajust < $floor) {
                $ajust = (int)round($floor - $tdee);
                $alerts[] = ['warn', 'L\'apport a été relevé à ' . $floor . ' kcal/j : en dessous, il devient difficile de couvrir les besoins en vitamines et minéraux sans suivi médical.'];
            }
            $rateKg = round(-$ajust * 7 / self::KCAL_PER_KG, 2);
            if ($ajust >= 0) { $mode = 'maintien'; $ajust = 0; $rateKg = 0.0; $blocked = true; }
        } elseif ($objectif === 'prendre') {
            $mode = 'prise';
            $rateKg = $rythme === 'soutenu' ? 0.5 : 0.25;
            if ($categorie === 'senior') $rateKg = 0.25;
            $ajust = (int)round($rateKg * self::KCAL_PER_KG / 7);
            if ($imc >= 25) {
                $alerts[] = ['warn', 'Votre IMC est déjà au-dessus de la zone santé : une prise de poids n\'est en général pas conseillée, sauf gain de muscle encadré. Demandez conseil à un professionnel.'];
            }
        }
        if ($imcTone === 'stop') {
            $alerts[] = ['warn', 'Votre IMC (' . number_format($imc, 1, ',', '') . ') justifie un avis médical avant tout changement important de l\'alimentation.'];
        }
        if ($has('diab') && $mode === 'perte') {
            $alerts[] = ['warn', 'Diabète : si vous prenez de l\'insuline ou des médicaments qui baissent la glycémie, une perte de poids peut nécessiter d\'adapter le traitement (risque d\'hypoglycémie). Parlez-en à votre médecin avant de réduire vos apports.'];
        }
        if ($has('hypertension') && $mode === 'perte') {
            $alerts[] = ['info', 'Hypertension : perdre du poids peut faire baisser la tension ; faites suivre votre tension si vous êtes sous traitement.'];
        }
        if ($has('anémie') || $has('anemie')) {
            $alerts[] = ['info', 'Anémie : évitez les régimes restrictifs, surveillez votre fer (bilan sanguin) et associez les aliments riches en fer à de la vitamine C.'];
        }
        if ($has('cœliaque') || $has('coeliaque')) {
            $alerts[] = ['info', 'Maladie cœliaque : tous les aliments doivent rester strictement sans gluten (blé, orge, seigle et dérivés), y compris dans les produits transformés.'];
        }

        $kcal = (int)(round(($tdee + $ajust) / 10) * 10);

        // ---- Cible de poids et durée estimée ----
        $cibleInfo = null;
        if ($cible !== null && !$blocked && $rateKg > 0) {
            $ok = ($mode === 'perte' && $cible < $poids) || ($mode === 'prise' && $cible > $poids);
            if (!$ok) {
                $alerts[] = ['info', 'Le poids visé ne correspond pas à votre objectif : il a été ignoré.'];
            } else {
                if ($mode === 'perte' && !$young) {
                    $floorW = $categorie === 'senior' ? 22.0 * $h * $h : 18.5 * $h * $h;
                    if ($cible < $floorW) {
                        $cible = round($floorW, 1);
                        $alerts[] = ['warn', 'Le poids visé était sous la zone santé : il a été relevé à ' . number_format($cible, 1, ',', '') . ' kg.'];
                    }
                }
                $weeks = (int)ceil(abs($cible - $poids) / $rateKg);
                $cibleInfo = ['cible' => $cible, 'ecart' => round(abs($cible - $poids), 1), 'semaines' => $weeks, 'long' => $weeks > 104];
            }
        }

        // ---- Macronutriments ----
        $poids25 = 25 * $h * $h;
        $refW = ($imc > 30 && !$young) ? $poids25 + 0.25 * ($poids - $poids25) : $poids;
        $gkg = match (true) {
            $young => $age < 14 ? 1.0 : 0.9,
            $grossesse => 1.1,
            $categorie === 'senior' => 1.3,
            $mode === 'perte', $mode === 'prise' => 1.6,
            default => 1.0,
        };
        $protG = min(max($gkg * $refW, 0.10 * $kcal / 4), 0.35 * $kcal / 4); // entre 10 et 35 % des calories
        $fatPct = $young ? 0.32 : 0.30;
        $satMax = 0.10;
        if ($has('diab')) $fatPct = 0.33;
        if ($has('cholest')) { $fatPct = 0.28; $satMax = 0.07; }
        $fatG = $fatPct * $kcal / 9;
        $carbG = ($kcal - 4 * $protG - 9 * $fatG) / 4;
        $minCarb = $young ? 100 : 130;
        if ($carbG < $minCarb) { $carbG = $minCarb; $fatG = max(0.2 * $kcal / 9, ($kcal - 4 * $protG - 4 * $carbG) / 9); }
        $pct = fn(float $g, int $k) => (int)round($g * $k / max(1, $kcal) * 100);
        $macros = [
            ['nom' => 'Protéines', 'g' => (int)round($protG), 'pct' => $pct($protG, 4), 'cle' => 'prot'],
            ['nom' => 'Glucides', 'g' => (int)round($carbG), 'pct' => $pct($carbG, 4), 'cle' => 'carb'],
            ['nom' => 'Lipides', 'g' => (int)round($fatG), 'pct' => $pct($fatG, 9), 'cle' => 'fat'],
        ];
        $macros[1]['pct'] = max(0, 100 - $macros[0]['pct'] - $macros[2]['pct']); // somme exacte à 100 %

        // ---- Autres repères ----
        $fibres = (int)max($young ? 15 : 20, round(14 * $kcal / 1000));
        if ($has('digest')) $fibres = (int)max(15, $fibres - 5);
        $eau = $young ? ($age < 9 ? 1.3 : ($age < 14 ? 1.7 : 2.0))
             : ($categorie === 'senior' ? max(1.5, round(0.03 * $poids, 1)) : min(3.0, max(1.5, round(0.035 * $poids, 1))));
        $sodium = $has('hypertension') ? 1500 : 2000;
        $fer = match (true) {
            $grossesse => 27,
            $age < 4 => 7,
            $age < 9 => 10,
            $age < 14 => 8,
            $age < 19 => $sexe === 'F' ? 15 : 11,
            $sexe === 'M' => 8,
            default => $age < 51 ? 18 : 8,
        };
        $calcium = match (true) {
            $age < 4 => 700,
            $age < 9 => 1000,
            $age < 19 => 1300,
            ($sexe === 'F' && $age >= 51) || ($sexe === 'M' && $age >= 71) => 1200,
            default => 1000,
        };
        $vitD = $age >= 71 ? 20 : 15;

        $splits = [
            3 => [['Petit-déjeuner', 30], ['Déjeuner', 40], ['Dîner', 30]],
            4 => [['Petit-déjeuner', 25], ['Déjeuner', 35], ['Collation', 10], ['Dîner', 30]],
            5 => [['Petit-déjeuner', 25], ['Collation', 10], ['Déjeuner', 30], ['Goûter', 10], ['Dîner', 25]],
        ][$repas];
        $meals = array_map(fn($s) => ['nom' => $s[0], 'pct' => $s[1], 'kcal' => (int)(round($kcal * $s[1] / 100 / 10) * 10)], $splits);

        return [
            'categorie' => $categorie, 'categorie_label' => $categorieLabel, 'jeune' => $young,
            'imc' => round($imc, 1), 'imc_label' => $imcLabel, 'imc_tone' => $imcTone,
            'poids_min' => $poidsMin, 'poids_max' => $poidsMax,
            'bmr' => (int)round($bmr), 'pal' => $pal, 'tdee' => (int)round($tdee),
            'mode' => $mode, 'ajustement' => $ajust, 'rythme_kg' => $rateKg, 'kcal' => $kcal, 'bloque' => $blocked,
            'cible' => $cibleInfo,
            'macros' => $macros,
            'fibres_g' => $fibres, 'eau_l' => $eau, 'sodium_mg' => $sodium, 'sel_g' => round($sodium * 2.5 / 1000, 1),
            'ag_satures_g' => (int)round($satMax * $kcal / 9), 'ag_satures_pct' => (int)round($satMax * 100),
            'sucres_ajoutes_g' => (int)round(0.10 * $kcal / 4),
            'fer_mg' => $fer, 'calcium_mg' => $calcium, 'vitd_ug' => $vitD,
            'repas' => $meals,
            'alertes' => $alerts,
        ];
    }
}
