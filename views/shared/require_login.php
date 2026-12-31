<?php
/** Services réservés aux personnes connectées : un visiteur est envoyé vers la page de connexion. */
if (!function_exists('medlink_require_login')) {
    function medlink_require_login()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name('MEDLINKSESSID');
            session_start();
        }
        if ((int) ($_SESSION['user_id'] ?? 0) > 0) {
            return;
        }
        $views = str_replace('\\', '/', dirname(__DIR__));
        $doc = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        $url = $doc !== '' && stripos($views, $doc) === 0 ? substr($views, strlen($doc)) : '';
        header('Location: ' . $url . '/FrontOffice/login.php');
        exit;
    }
}
