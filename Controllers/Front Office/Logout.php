<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Front office logout action.
 */

require_once __DIR__ . '/../../config.php';

if (!class_exists('Logout')) {
    final class Logout
    {
        public function run(): void
        {
            if (class_exists('UserController')) {
                (new UserController())->logout();
                exit;
            }

            header('Location: index.php');
            exit;
        }
    }
}
