<?php
declare(strict_types=1);

/**
 * Générateur de fichiers PDF 1.4 autonome (sans dépendance externe) pour les bilans publiés.
 */
final class PdfGenerator
{
    private const PAGE_WIDTH = 595.28;
    private const PAGE_HEIGHT = 841.89;
    private const MARGIN_LEFT = 48.0;
    private const MARGIN_RIGHT = 48.0;

    private const FREQ_LABELS = [
        0 => 'Jamais (0/3)',
        1 => 'Rarement (1/3)',
        2 => 'Souvent (2/3)',
        3 => 'Très souvent (3/3)',
    ];

    /**
     * Génère le fichier PDF du bilan publié et retourne son chemin relatif sécurisé.
     */
    public function generateForBilan(array $bilan, array $test): string
    {
        if (!is_dir(APPLE_PDF_STORAGE_DIR)) {
            if (!mkdir(APPLE_PDF_STORAGE_DIR, 0750, true) && !is_dir(APPLE_PDF_STORAGE_DIR)) {
                throw new RuntimeException('Impossible de créer le dossier de stockage des PDF.');
            }
        }

        $bilanId = (int)$bilan['idbilan'];
        $filename = sprintf('bilan_%d_%s.pdf', $bilanId, date('YmdHis'));
        $fullPath = APPLE_PDF_STORAGE_DIR . DIRECTORY_SEPARATOR . $filename;

        $pdfBytes = $this->buildPdfBytes($bilan, $test);
        if (file_put_contents($fullPath, $pdfBytes) === false) {
            throw new RuntimeException('Impossible d’enregistrer le fichier PDF sur le disque.');
        }

        return 'storage/bilans/' . $filename;
    }

    /**
     * Supprime en toute sécurité un ancien fichier PDF appartenant au dossier de stockage.
     */
    public function deleteStoredFile(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }
        $base = basename($relativePath);
        if ($base === '' || $base === '.' || $base === '..') {
            return;
        }
        $target = APPLE_PDF_STORAGE_DIR . DIRECTORY_SEPARATOR . $base;
        if (is_file($target)) {
            @unlink($target);
        }
    }

    /**
     * Résout le chemin réel d'un fichier PDF stocké en bloquant toute traversée de répertoire.
     */
    public static function resolveSafePath(?string $relativePath): ?string
    {
        if (!$relativePath) {
            return null;
        }
        $base = basename($relativePath);
        if ($base === '' || !preg_match('/^bilan_\d+_\d{14}\.pdf$/', $base)) {
            return null;
        }
        $full = APPLE_PDF_STORAGE_DIR . DIRECTORY_SEPARATOR . $base;
        return is_file($full) ? $full : null;
    }

    private function buildPdfBytes(array $bilan, array $test): string
    {
        $pages = [];
        $commands = '';
        $y = self::PAGE_HEIGHT;

        // Bandeau d'en-tête Bleu encre (#141B2D) + barre Corail (#FF5A4E)
        $commands .= "0.078 0.106 0.176 rg\n0 742 595.28 100 re f\n";
        $commands .= "1.000 0.353 0.306 rg\n0 738 595.28 4 re f\n";

        // Emblème vectoriel simple MEDLINK / APPLE
        $commands .= "1.000 0.353 0.306 rg\n54 786 16 16 re f\n";
        $commands .= "1 1 1 rg\n60.5 789 3 10 re f\n57 792.5 10 3 re f\n";

        $commands .= $this->textCmd(80, 797, 'F2', 17, [1, 1, 1], 'MEDLINK  |  Santé mentale');
        $commands .= $this->textCmd(80, 777, 'F1', 10, [0.85, 0.88, 0.94], 'Bilan psychologique publié (document informatif non diagnostique)');
        $commands .= $this->textCmd(80, 761, 'F1', 9, [1.0, 0.65, 0.60], 'Bilan #' . (int)$bilan['idbilan'] . '  •  Test #' . (int)$test['idtest'] . '  •  Origine : ' . ($bilan['origine'] ?? 'ADMIN'));

        // Carte métadonnées Blanc perle (#F4F1EA)
        $commands .= "0.957 0.945 0.918 rg\n48 656 499.28 66 re f\n";
        $commands .= "0.86 0.84 0.80 RG\n0.8 w\n48 656 499.28 66 re S\n";

        $patientLabel = $this->patientName($test);
        $pubDate = (string)($bilan['date_publication'] ?? ($bilan['date'] ?? date('Y-m-d H:i:s')));

        $commands .= $this->textCmd(60, 704, 'F2', 10, [0.078, 0.106, 0.176], 'Test : ' . $this->truncate((string)($test['nomtest'] ?? ''), 56));
        $commands .= $this->textCmd(60, 688, 'F1', 9.5, [0.22, 0.26, 0.34], 'Patient : ' . $patientLabel . '   |   Date du test : ' . (string)($test['date'] ?? ''));
        $commands .= $this->textCmd(60, 672, 'F1', 9.5, [0.22, 0.26, 0.34], 'Date de publication : ' . $pubDate . '   |   Origine : ' . (string)($bilan['origine'] ?? 'ADMIN'));

        // Score encadré à droite
        $commands .= "0.078 0.106 0.176 rg\n442 666 94 46 re f\n";
        $commands .= $this->textCmd(454, 696, 'F1', 8.5, [0.85, 0.88, 0.94], 'SCORE TOTAL');
        $commands .= $this->textCmd(462, 676, 'F2', 16, [1.0, 0.45, 0.40], (int)$bilan['scoretotal'] . ' / 18');

        $y = 636.0;

        // Section Réponses au questionnaire
        $commands .= $this->textCmd(self::MARGIN_LEFT, $y, 'F2', 11.5, [0.078, 0.106, 0.176], 'Réponses enregistrées au questionnaire');
        $y -= 6;
        $commands .= "1.000 0.353 0.306 RG\n1.2 w\n48 {$y} m 195 {$y} l S\n";
        $y -= 16;

        $questions = [
            'État mental' => (int)$test['etatmental'],
            'Idées noires' => (int)$test['ideenoir'],
            'Estime de soi' => (int)$test['estimesoi'],
            'Isolement' => (int)$test['isolement'],
            'Désespoir' => (int)$test['desepoir'],
            'Souffrance psychologique' => (int)$test['souffrance'],
        ];
        foreach ($questions as $label => $val) {
            $freq = self::FREQ_LABELS[$val] ?? ($val . '/3');
            $commands .= $this->textCmd(54, $y, 'F2', 9.5, [0.18, 0.22, 0.30], $label . ' :');
            $commands .= $this->textCmd(220, $y, 'F1', 9.5, [0.22, 0.26, 0.34], $freq);
            $y -= 15;
        }

        $y -= 8;
        $commands .= $this->textCmd(self::MARGIN_LEFT, $y, 'F2', 11.5, [0.078, 0.106, 0.176], 'Synthèse du bilan');
        $y -= 6;
        $commands .= "1.000 0.353 0.306 RG\n1.2 w\n48 {$y} m 155 {$y} l S\n";
        $y -= 18;

        $commands .= $this->textCmd(54, $y, 'F2', 10, [0.18, 0.22, 0.30], 'Niveau de stress :');
        $commands .= $this->textCmd(175, $y, 'F1', 10, [0.15, 0.19, 0.26], (string)$bilan['niveaustress']);
        $y -= 16;

        $commands .= $this->textCmd(54, $y, 'F2', 10, [0.18, 0.22, 0.30], 'État psychologique :');
        foreach ($this->wrapText((string)$bilan['etatpsychologique'], 64) as $line) {
            $commands .= $this->textCmd(175, $y, 'F1', 10, [0.15, 0.19, 0.26], $line);
            $y -= 14;
        }

        $y -= 6;
        $sections = [
            'Interprétation' => (string)$bilan['interpretation'],
            'Recommandation' => (string)$bilan['recommandation'],
        ];

        foreach ($sections as $title => $bodyText) {
            if ($y < 120) {
                $pages[] = $commands;
                $commands = $this->newContinuationHeader($bilan);
                $y = 755.0;
            }
            $commands .= $this->textCmd(self::MARGIN_LEFT, $y, 'F2', 11, [0.078, 0.106, 0.176], $title);
            $y -= 15;

            foreach ($this->wrapParagraphs($bodyText, 88) as $line) {
                if ($y < 85) {
                    $pages[] = $commands;
                    $commands = $this->newContinuationHeader($bilan);
                    $y = 755.0;
                }
                if ($line === '') {
                    $y -= 7;
                    continue;
                }
                $commands .= $this->textCmd(54, $y, 'F1', 10, [0.16, 0.20, 0.27], $line);
                $y -= 14;
            }
            $y -= 10;
        }

        // Pied de page légal sur la dernière page
        $commands .= "0.957 0.945 0.918 rg\n48 34 499.28 38 re f\n";
        $commands .= $this->textCmd(56, 56, 'F2', 8.5, [0.078, 0.106, 0.176], 'Avertissement : ce bilan est informatif et ne constitue pas un diagnostic médical.');
        $commands .= $this->textCmd(56, 43, 'F1', 8.5, [0.28, 0.32, 0.40], 'En cas de détresse ou de danger immédiat, contactez un professionnel de santé ou les urgences (15 / 112 / 3114).');

        $pages[] = $commands;
        return $this->assemblePdf($pages);
    }

    private function newContinuationHeader(array $bilan): string
    {
        $cmd = "0.078 0.106 0.176 rg\n0 792 595.28 50 re f\n";
        $cmd .= $this->textCmd(48, 812, 'F2', 11, [1, 1, 1], 'MEDLINK  |  Santé mentale (suite Bilan #' . (int)$bilan['idbilan'] . ')');
        return $cmd;
    }

    /**
     * @param string[] $pageStreams
     */
    private function assemblePdf(array $pageStreams): string
    {
        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";

        $pageObjectIds = [];
        $nextId = 5; // 1=Catalog, 2=Pages, 3=Font F1, 4=Font F2

        foreach ($pageStreams as $stream) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageObjectIds[] = $pageId;

            $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 " . self::PAGE_WIDTH . " " . self::PAGE_HEIGHT . "] "
                . "/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentId} 0 R >>";
        }

        $kids = implode(' ', array_map(static fn(int $id): string => "{$id} 0 R", $pageObjectIds));
        $objects[2] = "<< /Type /Pages /Kids [ {$kids} ] /Count " . count($pageObjectIds) . " >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    /** Prénom et nom du patient, tels qu'enregistrés dans son compte. */
    private function patientName(array $test): string
    {
        $id = (int)($test['iduser'] ?? 0);
        if ($id <= 0) {
            return 'Anonyme (test sans compte)';
        }
        return $this->truncate(patient_name($id), 40);
    }

    private function textCmd(float $x, float $y, string $font, float $size, array $rgb, string $text): string
    {
        $encoded = $this->toWinAnsi($text);
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded);
        return sprintf(
            "BT /%s %.1f Tf %.3f %.3f %.3f rg %.2f %.2f Td (%s) Tj ET\n",
            $font,
            $size,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $escaped
        );
    }

    private function toWinAnsi(string $text): string
    {
        $replacements = [
            '’' => "'",
            '‘' => "'",
            '“' => '"',
            '”' => '"',
            '—' => '-',
            '–' => '-',
            '•' => '-',
            '…' => '...',
            'œ' => 'oe',
            'Œ' => 'OE',
            "\r\n" => "\n",
            "\r" => "\n",
        ];
        $text = strtr($text, $replacements);
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        return $converted !== false ? $converted : preg_replace('/[^\x20-\x7E]/', ' ', $text);
    }

    /**
     * @return string[]
     */
    private function wrapParagraphs(string $text, int $maxChars): array
    {
        $lines = [];
        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", trim($text))) as $para) {
            $para = trim($para);
            if ($para === '') {
                $lines[] = '';
                continue;
            }
            foreach ($this->wrapText($para, $maxChars) as $wrapped) {
                $lines[] = $wrapped;
            }
        }
        return $lines;
    }

    /**
     * @return string[]
     */
    private function wrapText(string $text, int $maxChars): array
    {
        $words = preg_split('/\s+/u', trim($text)) ?: [];
        $lines = [];
        $current = '';
        foreach ($words as $word) {
            if ($current === '') {
                $current = $word;
            } elseif (mb_strlen($current . ' ' . $word) <= $maxChars) {
                $current .= ' ' . $word;
            } else {
                $lines[] = $current;
                $current = $word;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }
        return $lines ?: [''];
    }

    private function truncate(string $text, int $max): string
    {
        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 3) . '...' : $text;
    }
}
