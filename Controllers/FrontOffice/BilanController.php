<?php
declare(strict_types=1);

class FrontBilanController
{
    public function __construct(private Bilan $bilans) {}

    public function index(): void
    {
        $bilans = $this->bilans->allForPatient(
            Security::currentPatientId(),
            Security::ownedTestIds()
        );
        require __DIR__ . '/../../Views/FrontOffice/bilan/index.php';
    }

    public function show(int $id): void
    {
        $bilan = $this->bilans->findPublishedForPatient(
            $id,
            Security::currentPatientId(),
            Security::ownedTestIds()
        );
        if (!$bilan) {
            http_response_code(404);
            exit('Bilan introuvable ou non publié.');
        }
        require __DIR__ . '/../../Views/FrontOffice/bilan/details.php';
    }

    public function downloadPdf(int $id): void
    {
        $bilan = $this->bilans->findPublishedForPatient(
            $id,
            Security::currentPatientId(),
            Security::ownedTestIds()
        );
        if (!$bilan) {
            http_response_code(403);
            exit('Accès refusé ou bilan non publié.');
        }

        $path = PdfGenerator::resolveSafePath($bilan['fichier_pdf'] ?? null);
        if ($path === null) {
            http_response_code(404);
            exit('Le document PDF n’est pas encore disponible pour ce bilan.');
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="bilan-medlink-' . (int)$bilan['idbilan'] . '.pdf"');
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    // Les actions d'écriture d'un bilan sont réservées au Back Office.
    public function create(): void { http_response_code(403); exit('Action réservée à l’administration.'); }
    public function update(int $id): void { http_response_code(403); exit('Action réservée à l’administration.'); }
    public function delete(int $id): void { http_response_code(403); exit('Action réservée à l’administration.'); }
}
