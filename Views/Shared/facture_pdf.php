<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * PDF invoice template (FPDF, no Composer).
 *
 * Expected from the controller: $facture, $commande, $lignes, $client.
 * The document is produced on the fly and streamed as a download; nothing is
 * written to disk.
 */

require_once dirname(__DIR__) . '/assets/lib/fpdf/fpdf.php';
require_once dirname(__DIR__) . '/Shared/functions.php';
require_once dirname(__DIR__, 2) . '/Models/Paiement.php';

/**
 * Invoice layout: MedLink header, customer block, lines and totals.
 */
if (!class_exists('MedLinkFacturePDF')) {
final class MedLinkFacturePDF extends FPDF
{
    /** @var array<string, mixed> */
    private array $facture;

    /** @var array<string, mixed> */
    private array $client;

    private string $numeroCommande;

    /**
     * @param array<string, mixed> $facture
     * @param array<string, mixed> $client
     */
    public function __construct(array $facture, array $client, string $numeroCommande)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->facture = $facture;
        $this->client = $client;
        $this->numeroCommande = $numeroCommande;

        $this->SetMargins(15, 15, 15);
        $this->SetAutoPageBreak(true, 28);
        $this->AliasNbPages();
    }

    /**
     * Convert a UTF-8 string to the Windows-1252 encoding used by the core fonts.
     */
    public function txt(?string $value): string
    {
        $value = trim(strip_tags((string) $value));
        $prevSub = mb_substitute_character();
        mb_substitute_character('none');
        $converted = mb_convert_encoding($value, 'Windows-1252', 'UTF-8');
        mb_substitute_character($prevSub);

        return is_string($converted) ? $converted : '';
    }

    public function Header(): void
    {
        $logo = dirname(__DIR__) . '/assets/img/logo.png';
        if (is_file($logo)) {
            $this->Image($logo, 15, 12, 22);
        }

        $companyAddress = defined('MARKETPLACE_COMPANY_ADDRESS') ? trim((string) MARKETPLACE_COMPANY_ADDRESS) : '';
        $companyPhone = defined('MARKETPLACE_COMPANY_PHONE') ? trim((string) MARKETPLACE_COMPANY_PHONE) : '';

        $this->SetXY(42, 13);
        $this->SetFont('Helvetica', 'B', 15);
        $this->SetTextColor(23, 59, 63);
        $this->Cell(80, 7, 'MedLink Marketplace', 0, 2, 'L');

        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(82, 97, 99);
        $this->Cell(80, 5, $this->txt('Matériel médical & suivi'), 0, 2, 'L');
        if ($companyAddress !== '') {
            $this->Cell(80, 5, $this->txt($companyAddress), 0, 2, 'L');
        }
        if ($companyPhone !== '') {
            $this->Cell(80, 5, $this->txt($companyPhone), 0, 2, 'L');
        }

        // Invoice identity, right aligned.
        $emissionTs = strtotime((string) ($this->facture['date_emission'] ?? ''));
        $emissionDate = $emissionTs !== false ? date('d/m/Y', $emissionTs) : date('d/m/Y');

        $this->SetXY(120, 13);
        $this->SetFont('Helvetica', 'B', 22);
        $this->SetTextColor(197, 139, 101);
        $this->Cell(75, 9, 'FACTURE', 0, 2, 'R');

        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(23, 59, 63);
        $this->Cell(75, 5, $this->txt('N° ' . (string) ($this->facture['numero'] ?? '')), 0, 2, 'R');
        $this->Cell(75, 5, $this->txt('Émise le ' . $emissionDate), 0, 2, 'R');
        $this->Cell(75, 5, $this->txt('Commande ' . $this->numeroCommande), 0, 2, 'R');

        $this->SetDrawColor(23, 59, 63);
        $this->SetLineWidth(0.6);
        $this->Line(15, 44, 195, 44);
        $this->SetLineWidth(0.2);

        $this->SetY(50);
    }

    public function Footer(): void
    {
        $this->SetY(-20);
        $this->SetDrawColor(213, 229, 222);
        $this->Line(15, $this->GetY(), 195, $this->GetY());

        $taxId = defined('MARKETPLACE_COMPANY_TAX_ID') ? trim((string) MARKETPLACE_COMPANY_TAX_ID) : '';
        $footerLabel = 'MedLink Marketplace' . ($taxId !== '' ? ' — Matricule fiscal : ' . $taxId : '');

        $this->SetY(-17);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(82, 97, 99);
        $this->Cell(120, 5, $this->txt($footerLabel), 0, 0, 'L');
        $this->Cell(60, 5, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'R');
    }

    /**
     * Render the customer block, the lines and the totals.
     *
     * @param array<int, array<string, mixed>> $lignes
     */
    public function render(array $lignes): void
    {
        // --- Customer -------------------------------------------------------
        $this->SetFont('Helvetica', 'B', 9);
        $this->SetTextColor(82, 97, 99);
        $this->Cell(90, 5, 'FACTURE A', 0, 1, 'L');

        $nomComplet = trim((string) ($this->client['nom'] ?? ''));

        $this->SetFont('Helvetica', 'B', 11);
        $this->SetTextColor(23, 59, 63);
        $this->Cell(90, 6, $this->txt($nomComplet !== '' ? $nomComplet : 'Client'), 0, 1, 'L');

        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(41, 54, 56);
        $this->Cell(90, 5, $this->txt((string) ($this->client['email'] ?? '')), 0, 1, 'L');
        if (!empty($this->client['id'])) {
            $this->Cell(90, 5, $this->txt('Client n° ' . (int) $this->client['id']), 0, 1, 'L');
        }

        $this->Ln(4);

        // --- Lines ----------------------------------------------------------
        $this->SetFillColor(23, 59, 63);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Helvetica', 'B', 9);
        $this->Cell(95, 8, 'Designation', 0, 0, 'L', true);
        $this->Cell(15, 8, 'Qte', 0, 0, 'C', true);
        $this->Cell(30, 8, 'PU HT', 0, 0, 'R', true);
        $this->Cell(40, 8, 'Total HT', 0, 1, 'R', true);

        $this->SetTextColor(23, 59, 63);
        $this->SetFont('Helvetica', '', 9);

        $sousTotal = 0.0;
        $alternate = false;

        foreach ($lignes as $ligne) {
            $quantite = (int) ($ligne['quantite'] ?? 0);
            $prixUnitaire = (float) ($ligne['prix_unitaire'] ?? 0);
            $totalLigne = $quantite * $prixUnitaire;
            $sousTotal += $totalLigne;

            // Product names wrap on several lines: grow the row instead of
            // letting the name run over the quantity/price columns.
            $nomProduit = $this->txt((string) ($ligne['nom_produit'] ?? 'Produit'));
            $lineHeight = 5.0;
            $lignesNom = max(1, $this->countLines(95, $nomProduit));
            $hauteurLigne = max(8.0, $lignesNom * $lineHeight);

            // Never split a row across two pages.
            if ($this->GetY() + $hauteurLigne > $this->PageBreakTrigger) {
                $this->AddPage();
            }

            $y = $this->GetY();
            $this->SetFillColor(245, 241, 233);

            if ($alternate) {
                $this->Rect(15, $y, 180, $hauteurLigne, 'F');
            }

            $this->SetXY(15, $y + ($hauteurLigne - $lignesNom * $lineHeight) / 2);
            $this->MultiCell(95, $lineHeight, $nomProduit, 0, 'L');

            $textY = $y + ($hauteurLigne - 8) / 2;
            $this->SetXY(110, $textY);
            $this->Cell(15, 8, (string) $quantite, 0, 0, 'C');
            $this->Cell(30, 8, $this->money($prixUnitaire), 0, 0, 'R');
            $this->Cell(40, 8, $this->money($totalLigne), 0, 1, 'R');

            $this->SetY($y + $hauteurLigne);
            $alternate = !$alternate;
        }

        if ($lignes === []) {
            $this->Cell(180, 8, 'Aucun article', 0, 1, 'C');
        }

        $this->SetDrawColor(213, 229, 222);
        $this->Line(15, $this->GetY() + 1, 195, $this->GetY() + 1);
        $this->Ln(6);

        // --- Totals ---------------------------------------------------------
        $totalHt = (float) ($this->facture['total_ht'] ?? 0);
        $tva = (float) ($this->facture['tva'] ?? 0);
        $totalTtc = (float) ($this->facture['total_ttc'] ?? 0);
        $remise = (float) ($this->facture['remise'] ?? 0);
        $livraison = (float) ($this->facture['frais_livraison'] ?? 0);

        $totalsHeight = ($remise > 0 ? 5 : 4) * 7 + 10;
        if ($this->GetY() + $totalsHeight > $this->PageBreakTrigger) {
            $this->AddPage();
        }

        $labelWidth = 110;
        $valueWidth = 40;
        $x = 15 + (180 - $labelWidth - $valueWidth);

        $this->SetX($x);
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(41, 54, 56);
        $this->Cell($labelWidth, 7, $this->txt('Sous-total'), 0, 0, 'R');
        $this->Cell($valueWidth, 7, $this->money($sousTotal), 0, 1, 'R');

        if ($remise > 0) {
            $this->SetX($x);
            $code = (string) ($this->facture['code_promo'] ?? '');
            $this->Cell($labelWidth, 7, $this->txt('Remise' . ($code !== '' ? ' (' . $code . ')' : '')), 0, 0, 'R');
            $this->Cell($valueWidth, 7, '-' . $this->money($remise), 0, 1, 'R');
        }

        $this->SetX($x);
        $this->Cell($labelWidth, 7, $this->txt('Total HT'), 0, 0, 'R');
        $this->Cell($valueWidth, 7, $this->money($totalHt), 0, 1, 'R');

        $this->SetX($x);
        $this->Cell($labelWidth, 7, $this->txt('TVA 19 %'), 0, 0, 'R');
        $this->Cell($valueWidth, 7, $this->money($tva), 0, 1, 'R');

        $this->SetX($x);
        $retrait = ($this->facture['mode_livraison'] ?? '') === 'retrait';
        $this->Cell($labelWidth, 7, $this->txt($retrait ? 'Frais de livraison (retrait sur place)' : 'Frais de livraison'), 0, 0, 'R');
        $this->Cell($valueWidth, 7, $livraison > 0 ? $this->money($livraison) : ($retrait ? $this->money(0) : 'Offerte'), 0, 1, 'R');

        $this->SetX($x);
        $this->SetFont('Helvetica', 'B', 11);
        $this->SetTextColor(23, 59, 63);
        $this->SetFillColor(255, 90, 78);
        $this->Cell($labelWidth, 10, 'Total TTC', 0, 0, 'R');
        $this->Cell($valueWidth, 10, $this->money($totalTtc), 0, 1, 'R', true);

        $this->Ln(10);

        if ($this->GetY() + 28 > $this->PageBreakTrigger) {
            $this->AddPage();
        }

        // --- Notes ----------------------------------------------------------
        $this->SetFont('Helvetica', 'B', 9);
        $this->SetTextColor(23, 59, 63);
        $this->Cell(180, 6, $this->txt('Livraison et paiement'), 0, 1, 'L');

        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(41, 54, 56);
        foreach (Paiement::resume($this->facture) as $libelle => $valeur) {
            $this->Cell(30, 5, $this->txt($libelle . ' :'), 0, 0, 'L');
            $this->MultiCell(150, 5, $this->txt($valeur), 0, 'L');
        }
        $this->Ln(3);

        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(82, 97, 99);
        $this->MultiCell(
            180,
            5,
            $this->txt('TVA 19 % appliquée sur le total HT. '
                . 'Livraison offerte à partir de ' . formatPrix(MARKETPLACE_SEUIL_LIVRAISON_GRATUITE) . ' HT. Merci de conserver ce document.'),
            0,
            'L'
        );

        $this->Ln(6);
        $this->SetFont('Helvetica', 'I', 8);
        $this->Cell(180, 5, $this->txt('Document généré automatiquement par la Marketplace MedLink.'), 0, 1, 'L');
    }

    /**
     * Number of lines MultiCell() will use for a text in a given width.
     *
     * Mirrors FPDF's word wrapping (default 1 mm cell margin on each side) so
     * the invoice can reserve the right row height before rendering.
     */
    private function countLines(float $width, string $text): int
    {
        $maxWidth = $width - 2.0;
        $text = rtrim(str_replace("\r", '', $text), "\n");

        if ($text === '') {
            return 1;
        }

        $lines = 0;
        foreach (explode("\n", $text) as $paragraph) {
            $lines++;
            $current = '';
            foreach (explode(' ', $paragraph) as $word) {
                $candidate = $current === '' ? $word : $current . ' ' . $word;
                if ($current !== '' && $this->GetStringWidth($candidate) > $maxWidth) {
                    $lines++;
                    $current = $word;
                } else {
                    $current = $candidate;
                }
            }
        }

        return max(1, $lines);
    }

    /**
     * Format an amount in Tunisian Dinar (TND).
     */
    private function money(float $amount): string
    {
        return formatPrix($amount);
    }
}
}

$facture = isset($facture) && is_array($facture) ? $facture : [];
$commande = isset($commande) && is_array($commande) ? $commande : [];
$lignes = isset($lignes) && is_array($lignes) ? $lignes : [];
$client = isset($client) && is_array($client) ? $client : [];

$numeroCommande = (string) ($commande['numero'] ?? $facture['numero_commande'] ?? '');

if ($facture === []) {
    http_response_code(404);
    echo 'Facture introuvable';
    exit;
}

$facture += array_intersect_key($commande, array_flip(
    ['mode_livraison', 'adresse_livraison', 'latitude', 'longitude', 'mode_paiement', 'type_paiement', 'paiement_reference']
));

$pdf = new MedLinkFacturePDF($facture, $client, $numeroCommande);
$pdf->SetTitle('Facture ' . (string) ($facture['numero'] ?? ''));
$pdf->SetAuthor('MedLink Marketplace');
$pdf->AddPage();
$pdf->render($lignes);

$filename = 'facture-' . preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) ($facture['numero'] ?? 'medlink')) . '.pdf';
$pdf->Output('D', $filename);
exit;
