<?php

/**
 * Gestion de la configuration de Clara (Secrétaire Virtuelle, WhatsApp Automatique & Gemini AI)
 * et du suivi des réclamations envoyées depuis le Chatbot IA.
 * Stockage local JSON (storage/) afin de respecter strictement les 3 tables SQL principales :
 *   medecins, roles_medicaux, consultations.
 */
class Reclamation
{
    private string $configFile;
    private string $reclamationsFile;
    private string $dispatchLogsFile;

    public function __construct()
    {
        $dir = defined('STORAGE_DIR') ? STORAGE_DIR : (__DIR__ . '/../storage');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $this->configFile       = $dir . '/secretaire_config.json';
        $this->reclamationsFile = $dir . '/reclamations.json';
        $this->dispatchLogsFile = $dir . '/dispatch_logs.json';
    }

    public function getSecretaireConfig(): array
    {
        $defaults = [
            'nom_secretaire'        => 'Clara — Secrétaire Médicale MEDLINK',
            'instructions_globales' => 'Merci de vous présenter 10 minutes avant votre rendez-vous muni(e) de votre carte d\'identité, de votre carnet de soins ou de vos dernières analyses médicales.',
            'whatsapp_clinique'     => '71000100',
            // Envoi automatique direct WhatsApp (sans ouvrir l'application ni cliquer)
            'whatsapp_api_provider' => 'none', // none | greenapi | ultramsg | local_bridge | meta_cloud | callmebot | webhook
            'whatsapp_api_instance' => '',
            'whatsapp_api_token'    => '',
            // Clé Google Gemini API pour le Chatbot IA intelligent
            'gemini_api_key'        => defined('GEMINI_API_KEY') ? GEMINI_API_KEY : '',
            'gemini_model'          => 'gemini-2.5-flash',
        ];

        if (!file_exists($this->configFile)) {
            return $defaults;
        }

        $decoded = json_decode((string) file_get_contents($this->configFile), true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        return array_merge($defaults, $decoded);
    }

    public function updateSecretaireConfig(array $data): bool
    {
        $current = $this->getSecretaireConfig();
        $merged  = array_merge($current, $data);
        $merged['updated_at'] = date('Y-m-d H:i:s');

        return file_put_contents(
            $this->configFile,
            json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        ) !== false;
    }

    public function getAllReclamations(): array
    {
        if (!file_exists($this->reclamationsFile)) {
            return [];
        }
        $items = json_decode((string) file_get_contents($this->reclamationsFile), true);
        if (!is_array($items)) {
            return [];
        }
        usort($items, static fn($a, $b) => strcmp($b['created_at'] ?? '', $a['created_at'] ?? ''));
        return $items;
    }

    public function createReclamation(array $data): int
    {
        $items = $this->getAllReclamations();
        $maxId = 0;
        foreach ($items as $it) {
            if ((int) ($it['id'] ?? 0) > $maxId) {
                $maxId = (int) $it['id'];
            }
        }
        $newId = $maxId + 1;

        $items[] = [
            'id'                   => $newId,
            'patient_nom'          => $data['patient_nom'],
            'patient_email'        => $data['patient_email'],
            'patient_localisation' => !empty($data['patient_localisation']) ? $data['patient_localisation'] : 'Non précisée',
            'sujet'                => $data['sujet'],
            'description'          => $data['description'],
            'reponse_ia'           => $data['reponse_ia'] ?? '',
            'statut'               => 'nouvelle',
            'created_at'           => date('Y-m-d H:i:s'),
        ];

        file_put_contents(
            $this->reclamationsFile,
            json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
        return $newId;
    }

    public function updateReclamationStatut(int $id, string $statut): bool
    {
        $allowed = ['nouvelle', 'en_cours', 'resolue'];
        if (!in_array($statut, $allowed, true)) {
            return false;
        }
        $items = $this->getAllReclamations();
        $found = false;
        foreach ($items as &$it) {
            if ((int) ($it['id'] ?? 0) === $id) {
                $it['statut'] = $statut;
                $found = true;
                break;
            }
        }
        unset($it);

        if (!$found) {
            return false;
        }

        file_put_contents(
            $this->reclamationsFile,
            json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
        return true;
    }

    public function countNouvellesReclamations(): int
    {
        $count = 0;
        foreach ($this->getAllReclamations() as $it) {
            if (($it['statut'] ?? 'nouvelle') === 'nouvelle') {
                $count++;
            }
        }
        return $count;
    }

    public function logDispatch(array $entry): void
    {
        $logs = $this->getDispatchLogs(50);
        array_unshift($logs, array_merge([
            'created_at' => date('Y-m-d H:i:s'),
        ], $entry));
        $logs = array_slice($logs, 0, 25);

        file_put_contents(
            $this->dispatchLogsFile,
            json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    public function getDispatchLogs(int $limit = 10): array
    {
        if (!file_exists($this->dispatchLogsFile)) {
            return [];
        }
        $items = json_decode((string) file_get_contents($this->dispatchLogsFile), true);
        if (!is_array($items)) {
            return [];
        }
        return array_slice($items, 0, $limit);
    }

    public function getDemandesModules(): array
    {
        $file = dirname($this->configFile) . '/demandes_modules.json';
        if (!file_exists($file)) {
            return [];
        }
        $items = json_decode((string) file_get_contents($file), true);
        if (!is_array($items)) {
            return [];
        }
        usort($items, static fn($a, $b) => strcmp($b['created_at'] ?? '', $a['created_at'] ?? ''));
        return $items;
    }

    public function addDemandeModule(array $data): int
    {
        $file  = dirname($this->configFile) . '/demandes_modules.json';
        $items = $this->getDemandesModules();
        $maxId = 0;
        foreach ($items as $it) {
            if ((int) ($it['id'] ?? 0) > $maxId) {
                $maxId = (int) $it['id'];
            }
        }
        $newId = $maxId + 1;

        $items[] = array_merge([
            'id'         => $newId,
            'statut'     => 'repondue_clara',
            'created_at' => date('Y-m-d H:i:s'),
        ], $data);

        file_put_contents($file, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return $newId;
    }
}
