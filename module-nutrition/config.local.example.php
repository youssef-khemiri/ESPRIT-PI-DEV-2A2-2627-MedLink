<?php
// Copiez ce fichier en « config.local.php » puis renseignez votre clé Gemini.
// config.local.php n'est jamais servi par Apache (voir .htaccess) : ne le partagez pas et ne le publiez pas.
//
// Créez une clé sur https://aistudio.google.com/apikey
// Sans clé, l'assistant fonctionne quand même avec son moteur local (réponses tirées de la base).

define('GEMINI_API_KEY', '');
define('GEMINI_MODEL', 'gemini-3.5-flash-lite');
