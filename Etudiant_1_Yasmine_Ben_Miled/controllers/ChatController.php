<?php
require_once __DIR__ . '/UserController.php';

header('Content-Type: application/json; charset=UTF-8');

$controller = new UserController();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Veuillez vous connecter pour utiliser l\'assistant.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée.']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
$message = trim((string) ($data['message'] ?? $_POST['message'] ?? ''));

if ($message === '') {
    http_response_code(400);
    echo json_encode(['reply' => 'Veuillez saisir une question.']);
    exit;
}

// Si une clé API Gemini est définie dans l'environnement, on l'utilise en priorité
$geminiKey = getenv('GEMINI_API_KEY') ?: '';
if ($geminiKey !== '' && function_exists('curl_init')) {
    $aiReply = callGemini($geminiKey, $message);
    if ($aiReply !== null) {
        echo json_encode(['reply' => $aiReply]);
        exit;
    }
}

echo json_encode(['reply' => localMedlinkAssistant($message)]);
exit;

function callGemini(string $apiKey, string $userMessage): ?string
{
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . urlencode($apiKey);
    $payload = json_encode([
        'contents' => [
            [
                'parts' => [
                    ['text' => "Tu es l'assistant IA de la plateforme médicale MEDLINK (modules : Accueil, Nutrition, Marketplace, Dons, Santé mentale, Demande d'assistance, Rendez-vous, Mon profil). Réponds en français de façon claire, bienveillante et concise. Pour tout symptôme grave, rappelle de consulter un médecin ou d'appeler les urgences.\n\nQuestion de l'utilisateur : " . $userMessage]
                ]
            ]
        ]
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 12,
    ]);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 200 && $res) {
        $json = json_decode($res, true);
        $text = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if (is_string($text) && trim($text) !== '') {
            return trim($text);
        }
    }
    return null;
}

function localMedlinkAssistant(string $msg): string
{
    $m = mb_strtolower($msg, 'UTF-8');

    if (preg_match('/\b(bonjour|salut|hello|bonsoir|coucou)\b/u', $m)) {
        return "Bonjour ! Je suis l'assistant IA MEDLINK. Posez-moi n'importe quelle question sur notre site (comment faire un don, prendre un rendez-vous, utiliser la nutrition, la marketplace, la santé mentale, demander de l'aide ou gérer votre profil).";
    }
    if (preg_match('/(don|dons|faire un don|donner|campagne|solidaire)/u', $m)) {
        return "Pour faire un don sur MEDLINK :\n1. Cliquez sur le module « Dons » dans la barre latérale gauche ou sur la carte « Dons » de la page d'accueil.\n2. Choisissez la campagne médicale solidaire que vous souhaitez soutenir.\n3. Indiquez le montant de votre contribution et validez votre don en ligne.";
    }
    if (preg_match('/(rendez-vous|rdv|horaire|consulter|médecin|docteur)/u', $m)) {
        return "Pour prendre un rendez-vous sur MEDLINK :\n1. Ouvrez le module « Rendez-vous » depuis l'accueil ou le menu latéral.\n2. Sélectionnez la spécialité ou le praticien souhaité.\n3. Choisissez votre créneau horaire disponible et confirmez votre réservation.";
    }
    if (preg_match('/(nutrition|régime|manger|aliment|diététique|poids)/u', $m)) {
        return "Pour accéder au suivi nutritionnel :\n1. Cliquez sur le module « Nutrition » dans le menu de gauche ou sur l'accueil.\n2. Consultez les plans alimentaires personnalisés et les conseils diététiques adaptés à vos objectifs.";
    }
    if (preg_match('/(santé mentale|stress|anxiété|sommeil|psychologue|déprime|moral)/u', $m)) {
        return "Pour accéder au module « Santé mentale » :\n1. Cliquez sur « Santé mentale » dans la barre latérale ou sur la carte dédiée.\n2. Vous y trouverez des ressources de bien-être et un accompagnement psychologique.\nEn cas de détresse urgente, contactez immédiatement un professionnel de santé ou les urgences (15 / 112).";
    }
    if (preg_match('/(marketplace|acheter|produit|équipement|complément|boutique|commande)/u', $m)) {
        return "Pour commander sur la Marketplace MEDLINK :\n1. Ouvrez le module « Marketplace » depuis l'accueil ou le menu.\n2. Parcourez nos produits de santé, compléments alimentaires et équipements médicaux.\n3. Ajoutez vos articles au panier et finalisez votre commande.";
    }
    if (preg_match('/(assistance|aide|support|problème|urgence|contacter)/u', $m)) {
        return "Pour demander de l'assistance sur MEDLINK :\n1. Cliquez sur « Demande d'assistance » dans le menu ou sur l'accueil.\n2. Décrivez votre besoin (aide médicale ou technique) et envoyez votre demande à notre équipe.\nEn cas d'urgence médicale vitale, appelez immédiatement le 15 / 112.";
    }
    if (preg_match('/(profil|mot de passe|photo|email|compte|modifier|supprimer)/u', $m)) {
        return "Pour gérer votre compte :\n1. Cliquez sur « Mon profil » dans la barre latérale gauche.\n2. Vous pouvez y changer votre photo de profil, mettre à jour vos coordonnées (prénom, nom, e-mail, téléphone, âge) ou modifier votre mot de passe.";
    }
    if (preg_match('/(déconnexion|déconnecter|quitter|sortir)/u', $m)) {
        return "Pour vous déconnecter, cliquez sur le bouton corail « Déconnexion » situé tout en bas de la barre latérale gauche.";
    }

    return "Je suis l'assistant MEDLINK. Voici ce que vous pouvez faire sur notre site : faire un don (« Dons »), prendre un rendez-vous (« Rendez-vous »), suivre votre alimentation (« Nutrition »), acheter des produits de santé (« Marketplace »), consulter des ressources bien-être (« Santé mentale »), demander de l'aide (« Demande d'assistance ») ou gérer votre compte (« Mon profil »). Que souhaitez-vous savoir précisément ?";
}
