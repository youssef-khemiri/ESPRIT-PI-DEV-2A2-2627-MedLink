<?php
// Copiez ce fichier en « config.local.php » puis renseignez votre clé Gemini.
// config.local.php n'est jamais servi par Apache (voir .htaccess) : ne le partagez pas et ne le publiez pas.
//
// Créez une clé sur https://aistudio.google.com/apikey
// Sans clé, l'assistant fonctionne quand même avec son moteur local (réponses tirées de la base).
// Cette clé sert aux deux assistants : celui du module Nutrition et le chatbot du site MEDLINK.

define('GEMINI_API_KEY', '');
define('GEMINI_MODEL', 'gemini-3.5-flash-lite');
// Facultatif : modèles essayés quand le principal est saturé (HTTP 503 « high demand »).
// define('GEMINI_FALLBACK_MODELS', 'gemini-3.6-flash,gemini-3.5-flash,gemini-3.8-flash,gemini-3.7-flash,gemini-flash-latest,gemini-3.1-flash-lite,gemini-flash-lite-latest');
