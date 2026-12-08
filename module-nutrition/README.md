# Module Nutrition — Front Office, Back Office et MySQL

## Ce que fait le module
- `etat_sante` est le catalogue central des états de santé.
- `conseil` contient les conseils nutritionnels, reliés à un état de santé (`type_maladie`).
- Le Back Office crée, modifie et supprime les états de santé et les conseils dans MySQL. Il comporte une carte de navigation en haut (onglets, mode senior, recherche de conseils, cloche des points d'attention), puis un tableau de bord. La barre latérale sombre (modules MEDLINK) est celle du Front Office.
- Le Front Office lit ces mêmes enregistrements : le visiteur choisit ses états de santé (stockés en session, jamais dans le catalogue) et voit les conseils associés.
- Un assistant de discussion (bulle en bas à droite du Front Office) répond aux questions **uniquement à partir des conseils enregistrés** : par défaut sans service externe (moteur local), et avec Google Gemini si une clé est configurée (voir « Assistant Gemini »). Il ne donne ni diagnostic ni dose, et renvoie vers les secours en cas de symptôme grave. Il peut présenter les conseils d'un état, chercher un sujet (sel, fibres, eau…) et ajouter un état à la sélection.

## Structure
```
module-nutrition/
├── index.php                          routeur du module
├── config.php                         BASE_URL + connexion à la base (définie une seule fois)
├── config.local.example.php           modèle des réglages privés (clé Gemini) — à copier en config.local.php
├── nutrition.sql                      tables du module
├── .htaccess                          réécriture vers index.php + blocage du code/SQL
├── README.md
├── Controllers/
│   ├── Controller.php                 classe de base (view, redirect, json)
│   ├── FrontOffice/{HealthConditionController,JournalController,GoalController,ChatController}.php
│   └── BackOffice/{DashboardController,HealthConditionController,AdviceController,BilanController}.php
├── Models/
│   ├── HealthCondition.php            table etat_sante
│   ├── Advice.php                     table conseil
│   ├── Recipe.php                     tables recette et recette_ingredient (repas par état de santé)
│   ├── Stats.php                      chiffres du tableau de bord et liste des bilans (jointure bilan_objectif ↔ etat_sante)
│   ├── Journal.php                    table journal_repas (journal alimentaire d'un visiteur)
│   ├── Bilan.php                      bilans « objectif poids » (table bilan_objectif, états retrouvés par jointure avec etat_sante), coordonnées, rattachement au compte
│   ├── NutritionPlan.php              calcul des besoins (IMC, métabolisme, calories, macros, repères) sans IA
│   ├── GoalAdvisor.php                analyse personnalisée (Gemini, avec repli local)
│   ├── GeminiClient.php               appel de l'API Gemini (cURL)
│   └── ChatBot.php                    moteur de l'assistant (réponses tirées de etat_sante / conseil)
└── Views/
    ├── assets/css/{style.css (Front), goal.css (Objectif), admin.css (Back)}, js/{front.js, goal.js, chat.js}, img/
    │   ├── img/food/*.svg             ingrédients dessinés (tomate, basilic, citron…) pour l'effet flottant
    │   ├── img/meals/*.webp           photos des repas (720×720)
    │   └── img/ingredients/*.webp     mini photos d'ingrédients (192×192)
    ├── FrontOffice/health_condition/index.php
    ├── FrontOffice/goal/{index,result}.php   page « Mon objectif poids » (questionnaire + bilan)
    ├── FrontOffice/chat/widget.php    bulle et fenêtre de l'assistant
    ├── BackOffice/{dashboard,bilan}/index.php   tableau de bord (stats, graphiques) et liste des bilans
    ├── BackOffice/{health_condition,advice}/{index,form}.php
    └── Shared/{header,footer}.php     (mise en page front ou back selon le contexte)
```

## Design du Front Office (HTML, CSS, JavaScript et PHP uniquement)

Page d'accueil inspirée d'une « landing page » culinaire, sans bibliothèque externe ni image à fabriquer :

- fond **marbre** généré en CSS (filtre SVG intégré) et ingrédients **flottants** (`img/food/*.svg`) avec effet de profondeur au défilement et à la souris (`data-depth`, `front.js`) ;
- entête : grande **assiette ronde** dont la photo change toute seule (rotation + fondu), boutons d'action orange ;
- « Dans votre assiette » : un **onglet par état choisi**, conseils présentés sur des assiettes rondes qui apparaissent au défilement ;
- « Astuces » : texte + pastilles rondes pour changer d'astuce (tirées des conseils réels du site) ;
- « Une question sur votre assiette ? » : champ qui ouvre l'assistant IA et lui envoie la question (événement `fo-chat-ask`) ;
- pied de page à 3 colonnes. Tout le contenu vient de la base (`etat_sante`, `conseil`) : rien n'est inventé.
- Respecte `prefers-reduced-motion` ; sans JavaScript, tous les conseils restent visibles (sans onglets ni animations).

## Repas, ingrédients et journal alimentaire

Trois tables (créées et remplies par `nutrition.sql` : 22 repas d'exemple, avec photos, ingrédients et étapes) :

- `recette` : un repas relié à un état de santé (`id_etat_sante`) avec titre, description, **bienfaits** (facultatif), durée, portions, photo (`image_path`) et **étapes** (une par ligne dans `etapes`) ; un titre est unique par état ;
- `recette_ingredient` : les ingrédients d'un repas (nom, quantité facultative, `icone` = nom d'une **mini photo réelle** de `Views/assets/img/ingredients/<icone>.webp`) ;
- `journal_repas` : les repas choisis par un visiteur. Il est reconnu par un jeton aléatoire stocké dans un cookie (`nutrition_visiteur`, 1 an) ; la colonne `id_utilisateur` (clé étrangère vers `users.id`) relie le journal au compte une fois l'utilisateur connecté.

Dossiers d'images : `Views/assets/img/meals/` (photos des repas, 720×720 WebP) et `Views/assets/img/ingredients/` (mini photos d'ingrédients, toutes en **192×192 WebP**, affichées en médaillons ronds). Les décors flottants du hero restent dans `img/food/`.

Sur la page d'accueil, « Dans votre assiette » affiche les repas de chaque état choisi (Healthy, Diabète, Hypertension, Anémie, Cholestérol élevé, Maladie cœliaque, Troubles digestifs) : carte « verre », mini photos d'ingrédients autour de l'assiette (elles zooment au survol, ou quand on survole l'ingrédient dans la liste), ligne **Bienfaits**, bouton **Voir les étapes** et bouton **Ajouter à mon journal**. Le journal s'affiche dans la section « Start your diet journey », avec la liste des ingrédients à prévoir. Pour ajouter un repas, insérez une ligne dans `recette` puis ses lignes dans `recette_ingredient` ; un ingrédient sans photo correspondante (`icone` vide ou fichier absent) est simplement remplacé par un point.

Le choix d'un état et l'ajout/retrait d'un repas se font **sans recharger la page** : `front.js` envoie le formulaire en arrière-plan (`fetch`) puis remplace seulement les zones concernées (états, repas, journal, menu). Sans JavaScript, ou en cas d'erreur, les formulaires fonctionnent normalement (envoi classique puis retour à l'accueil).

## Mon objectif poids (perdre / maintenir / prendre du poids)
Page `/objectif` (menu « Mon objectif poids »). Le visiteur indique son **sexe, son âge** (enfant, adolescent, adulte, senior), son objectif, sa taille, son poids, son activité, ses **états de santé** (préremplis avec sa sélection de l'accueil), une éventuelle grossesse, ses allergies et son régime. Parcours : 1) le visiteur remplit le questionnaire et clique sur **Sauvegarder mes réponses** (elles sont vérifiées puis enregistrées, sans analyse) ; 2) un récapitulatif s'affiche avec **Modifier mes réponses** et **Analyser mon profil** ; 3) après l'analyse, le bilan s'affiche et un bouton **Refaire le test** (sous le résultat) repart d'un questionnaire vide, les anciens bilans restant dans l'historique. Le module :

1. **calcule** les besoins (`Models/NutritionPlan.php`, sans IA) : IMC et zone de poids santé, métabolisme de base (Mifflin-St Jeor chez l'adulte, équations OMS de 3 à 17 ans), dépense quotidienne, objectif en calories (déficit ou surplus selon le rythme choisi), macronutriments, fibres, eau, sel, graisses saturées, fer, calcium, vitamine D, répartition par repas et durée estimée jusqu'au poids visé ;
2. **fait analyser** ces résultats par Gemini (`Models/GoalAdvisor.php`) : résumé, aliments à privilégier / limiter, exemple de journée (avec des repas du site), habitudes, précautions. Les chiffres viennent toujours du calcul, jamais de l'IA ; si l'IA est désactivée (case à décocher), absente ou en panne, une **analyse locale** prend le relais.

Garde-fous : aucun régime pour les enfants et adolescents (besoins de croissance seulement, renvoi au pédiatre), pas de perte de poids pendant la grossesse/allaitement ni avec un IMC bas, apport minimal de 1 200 kcal (femmes) / 1 500 kcal (hommes), déficit limité à 25 % de la dépense, rythme doux imposé après 65 ans, alertes pour le diabète (traitement), l'hypertension, l'anémie, la maladie cœliaque. Les textes libres sont nettoyés, limités à 200 caractères et traités comme des données (jamais comme des consignes) ; l'envoi est protégé par un jeton (CSRF) et limité à 6 analyses par 10 minutes ; **ni le nom ni les coordonnées ne sont envoyés à l'IA**. L'envoi se fait sans recharger la page (`goal.js`).

## Bilans et journal : reliés à une personne (reliés au compte utilisateur)
Pas de table « profil » : les utilisateurs viennent du projet principal. Chaque donnée personnelle porte simplement deux colonnes d'identité :

| Colonne | Rôle |
|---|---|
| `visiteur` | jeton du cookie `nutrition_visiteur` : retrouve les données de la personne sur ce navigateur |
| `id_utilisateur` | **clé étrangère** vers `users.id` (`ON DELETE CASCADE` : si le compte est supprimé, ses bilans et son journal le sont aussi), **NULL** pour un visiteur anonyme |

| Table | Contenu |
|---|---|
| `bilan_objectif` | un bilan « Mon objectif poids » : `etats_ids` (ids des états de santé, ex. `9,10`), réponses, besoins calculés, analyse, date, `visiteur`, `id_utilisateur` |
| `objectif_brouillon` | les réponses sauvegardées du questionnaire (JSON) avant et après l'analyse (`visiteur`, `id_utilisateur`, `id_bilan` = bilan produit) |
| `journal_repas` | les repas du journal (`visiteur`, `id_utilisateur`) |

Les **états de santé** choisis dans « Mon état de santé » restent en session : ce sont les mêmes pour les repas, « Mon objectif poids » et l'assistant. Chaque bilan garde les ids des états utilisés dans `etats_ids` ; leurs noms sont retrouvés par une **jointure** : `FROM bilan_objectif b LEFT JOIN etat_sante e ON FIND_IN_SET(e.id_etat_sante, b.etats_ids)`.
Le formulaire ne demande pas les coordonnées et **aucune copie n'en est stockée** : nom, prénom, e-mail, téléphone et âge sont lus dans la table `users` (`current_user()` côté visiteur, jointure `bilan_objectif.id_utilisateur = users.id` côté administration). Modifier son profil met donc à jour toutes les pages du module.

### Intégration avec le module Utilisateurs (faite)
Le module partage la **session** et la **base `gestion_utilisateurs`** du projet principal :
1. `nutrition_start_session()` (dans `config.php`) ouvre la même session que le projet (`MEDLINKSESSID`, cookie sur `/`) : une connexion faite via le projet Utilisateurs est reconnue ici.
2. **`current_user()`** lit `$_SESSION['user_id']` puis la table `users` (`first_name`, `last_name`, `email`, `phone`) et renvoie `id`, `nom`, `prenom`, `email`, `telephone` ou `null`.
3. Dès qu'un utilisateur est connecté, `Models/Bilan.php` rattache ses bilans et repas du cookie à son compte (`id_utilisateur`), affiche son nom sur le bilan et retrouve ses bilans depuis n'importe quel navigateur.
4. Si le projet Utilisateurs est assemblé à la racine (`views/FrontOffice/login.php` et `controllers/UserController.php` à côté de `module-nutrition/`), la constante `USERS_APP_URL` est détectée automatiquement : la barre latérale affiche alors « Mon compte » (Se connecter / Mon profil / Déconnexion) et le formulaire « Mon objectif poids » propose la connexion. Sinon ces éléments restent masqués et le module fonctionne en visiteur anonyme.
5. Quand le projet Utilisateurs est présent, le **Back Office (`/admin*`) est réservé aux comptes `type = admin`** : un visiteur est renvoyé vers la connexion, un utilisateur normal vers l'accueil MEDLINK. Sans le projet Utilisateurs, le Back Office reste libre d'accès (mode autonome).
6. Dans le projet Utilisateurs, la carte et le lien « Nutrition » (accueil et profil) pointent vers `module-nutrition/` ; la barre latérale du module propose un lien « Accueil MEDLINK ».
7. **Une seule barre latérale** pour tout MEDLINK : `views/FrontOffice/_sidebar.php`, `views/assets/sidebar.css` et `sidebar.js` (dossier Etudiant_2 dans le dépôt, racine du projet une fois assemblé). L'accueil, le profil et le module Nutrition l'incluent ; le module lui passe ses pages (état de santé, assiette, journal, objectif poids, astuces, assistant, information) et ses compteurs. Pour changer la barre, modifiez ces trois fichiers : elle change partout.
8. **Même chose pour le Back Office** : la barre latérale du Back Office utilisateurs (`views/BackOffice/_sidebar.php` + `views/assets/bo-sidebar.css`, dossier Etudiant_3 dans le dépôt) est aussi celle du Back Office Nutrition, avec une section « Nutrition » (tableau de bord, conseils, états de santé, bilans).
9. **Base de données unique** : les tables Nutrition (`etat_sante`, `conseil`, `recette`, `recette_ingredient`, `journal_repas`, `bilan_objectif`) sont dans la même base `gestion_utilisateurs` que la table `users` et en dépendent par de vraies clés étrangères (`bilan_objectif.id_utilisateur` et `journal_repas.id_utilisateur` → `users.id`). Le module n'a qu'une seule connexion (classe `Database` de `config.php`). `nutrition.sql` crée aussi `users` (même structure que le projet Utilisateurs, sans effet si elle existe) pour que l'installation fonctionne dans n'importe quel ordre.

## Installation sur une base neuve
1. Placer le dépôt dans `htdocs/<projet>/` ; le module est dans le sous-dossier `module-nutrition/`.
2. Démarrer Apache (avec `mod_rewrite`) et MySQL dans XAMPP.
3. Créer la base du projet Utilisateurs (elle se crée toute seule à la première visite de ses pages, ou importer `database.sql`), puis importer `nutrition.sql` dans phpMyAdmin : il ajoute les tables Nutrition à la base **`gestion_utilisateurs`**.
4. Vérifier `config.php` (`BASE_URL` et identifiants MySQL).
5. Ouvrir `http://localhost/<projet>/module-nutrition/` (le `BASE_URL` est détecté automatiquement).

## Assistant IA (Google Gemini)
La même clé sert à l'analyse de la page « Mon objectif poids ».

Avec une clé Gemini, l'assistant est un **chatbot IA** : Gemini converse avec le visiteur et **adapte ses réponses à ce qui a été dit dans la conversation** (état de santé, goûts, repas, questions précédentes). Les conseils du site sont sa référence (il ne les contredit pas) ; il les reformule au lieu de les recopier, y ajoute des connaissances nutritionnelles générales consensuelles et pose une question quand une précision manque. Les 12 derniers messages sont conservés en session pour qu'il ne se répète pas.

- **Pas de photos par défaut** : les réponses sont du texte. Les fiches du site s'affichent seulement si le visiteur les demande (bouton « Voir les fiches » ou message du type « montre les fiches pour le diabète »), et leurs photos seulement s'il en demande (bouton « Avec les photos »).
- Sans clé, ou si Gemini ne répond pas (réseau, quota ; une nouvelle tentative est faite en cas de surcharge), un moteur local répond à partir des mêmes conseils.

1. Créer une clé gratuite sur https://aistudio.google.com/apikey (compte Google requis, à faire une seule fois).
2. Copier `config.local.example.php` en `config.local.php` et renseigner `GEMINI_API_KEY` (et `GEMINI_MODEL` si besoin ; défaut `gemini-3.5-flash-lite`). Une variable d'environnement `GEMINI_API_KEY` fonctionne aussi.
3. Recharger la page : la bulle devient « Assistant IA nutrition ».

Confidentialité : avec l'IA, les messages du visiteur (avec les 12 derniers échanges et les états choisis) sont envoyés à Google. Les urgences et les questions de traitement/dose sont traitées en local et ne sont jamais envoyées. Les offres gratuites de Google peuvent permettre l'amélioration de leurs produits à partir des échanges : vérifiez les conditions en vigueur et informez vos visiteurs. `config.local.php` est bloqué par `.htaccess` ; ne le publiez pas.

## Routes
URLs relatives à `BASE_URL`.

| Méthode | Route | Action |
|---|---|---|
| GET | `/` | Front : accueil, états choisis et leurs conseils |
| POST | `/health/store` | Front : ajouter un état à ma sélection |
| POST | `/health/update` | Front : remplacer un état de ma sélection |
| POST | `/health/delete` | Front : retirer un état de ma sélection |
| POST | `/journal/add` | Front : ajouter un repas (`id_recette`) à mon journal |
| POST | `/journal/delete` | Front : retirer un repas de mon journal |
| GET | `/objectif` | Front : questionnaire et bilan (besoins + analyse) |
| POST | `/objectif/sauvegarder` · `/objectif/analyser` · `/objectif/refaire` · `/objectif/effacer` | Front : sauvegarder les réponses / analyser les réponses sauvegardées / repartir d'un questionnaire vide / effacer un bilan |
| POST | `/chat` | Front : assistant (JSON : `{"init":true}` ou `{"message":"…"}`, 500 caractères max, 20 messages/minute) |
| GET | `/admin` · `/admin/dashboard` | Back : tableau de bord (chiffres clés, conseils par état, points d'attention) |
| GET | `/admin/health` | Back : liste des états de santé |
| GET | `/admin/health/create` · `/edit?id=` | Back : formulaire état de santé |
| POST | `/admin/health/store` · `/update` · `/delete` | Back : enregistrer / modifier / supprimer |
| GET | `/admin/advice` | Back : liste des conseils |
| GET | `/admin/advice/create` · `/edit?id=` | Back : formulaire conseil |
| POST | `/admin/advice/store` · `/update` · `/delete` | Back : enregistrer / modifier / supprimer |

## Important
Le Back Office n'a pas d'authentification dans cette version. Ne pas publier ce module tel quel sur Internet sans ajouter une authentification et une protection CSRF. Les conseils médicaux doivent être validés par un professionnel de santé.
