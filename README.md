# MEDLINK

Plateforme médicale en PHP (MVC, PDO) : utilisateurs, rendez-vous, assistance à domicile, dons, nutrition, santé mentale et marketplace. Tous les modules partagent **une seule base de données** : `gestion_utilisateurs`.

## Ce qu'il faut

- XAMPP (Apache, MySQL/MariaDB, PHP 8)
- Une connexion Internet (polices, cartes, 3D et suivi des mains sont chargés en ligne)
- Git (ou le bouton « Code → Download ZIP » de GitHub)

## Installation

1. Cloner le projet dans le dossier `htdocs` de XAMPP :

   ```
   cd C:\xampp\htdocs
   git clone https://github.com/youssef-khemiri/ESPRIT-PI-DEV-2A2-2627-MedLink.git MedLink
   ```

2. Ouvrir le panneau XAMPP et démarrer **Apache** et **MySQL**.
3. Ouvrir http://localhost/phpmyadmin , onglet **Importer**, choisir le fichier `database.sql` du projet, puis **Importer**. La base `gestion_utilisateurs` est créée automatiquement.
4. Ouvrir http://localhost/MedLink/

La connexion à la base utilise les réglages par défaut de XAMPP (`root`, sans mot de passe).

## Comptes

| Rôle | E-mail | Mot de passe |
|------|--------|--------------|
| Administrateur | `admin@gmail.com` | `admin` |

Pour un compte utilisateur normal, utiliser **Créer un compte** sur la page de connexion. Le bouton **Back Office** n'apparaît que pour l'administrateur.

## Parcours de test conseillé

1. Créer un compte normal, puis parcourir les modules depuis la page d'accueil.
2. **Assistance** : créer un patient, créer une demande, puis prendre le rendez-vous proposé.
3. **Nutrition** : générer un bilan, puis « Consulter un nutritionniste ».
4. **Santé mentale** : passer un test.
5. **Marketplace** : commander un produit (codes promo `MEDLINK10`, `BIENVENUE5`).
6. Se connecter en administrateur et ouvrir le Back Office.

## Fonctions optionnelles

Aucune clé n'est fournie avec le projet. Les pages s'ouvrent sans clé, mais les fonctions d'IA ont chacune besoin de la leur :

| Fonction | Réglage | Où le mettre |
|----------|---------|--------------|
| IA de la nutrition | `GEMINI_API_KEY` | `module-nutrition/config.local.php` (copie de `config.local.example.php`) |
| Assistant (chatbot) du site | `GEMINI_API_KEY` | variable d'environnement |
| IA des rendez-vous | `GEMINI_API_KEY` | variable d'environnement (ou Back Office) |
| IA de l'assistance | `MEDLINK_AI_API_KEY` (clé Gemini) | variable d'environnement |
| Chatbot de la marketplace | `MEDLINK_CHATBOT_API_KEY` | variable d'environnement |
| IA de la santé mentale | `APPLE_AI_API_KEY` | `santementale/.env` (copie de `.env.example`) |

Pour définir une variable d'environnement avec XAMPP, ajouter une ligne comme celle-ci dans `C:\xampp\apache\conf\httpd.conf`, puis redémarrer Apache :

```
SetEnv GEMINI_API_KEY "votre_cle"
```

Le dépôt est public : ne jamais y publier une clé.

Autres réglages :

- **E-mails** (module dons) : renseigner les réglages SMTP dans `module-don/config.php`, sans publier le mot de passe.
- **Caméra** (jeux en réalité augmentée) : autoriser la caméra dans le navigateur.
