# Module Gestion des dons (Medlink)

Module de collecte de dons pour la plateforme Medlink : les utilisateurs connectés publient des dons
(objet, quantité, photo, localisation) rattachés à une catégorie, et l'administrateur valide
chaque publication en changeant son statut. Les comptes viennent du projet Utilisateurs
(branche `gestions-utilisateur`), voir « Intégration avec le projet Utilisateurs ».

## Intégration avec le projet Utilisateurs

| Point | Ce qui est fait |
|---|---|
| Session | `config.php` ouvre la même session que le projet (`MEDLINKSESSID`, cookie sur `/`, HttpOnly, SameSite=Lax, expiration après 30 min d'inactivité) : une connexion faite sur `views/FrontOffice/login.php` est reconnue dans le module. |
| Base de données | Une seule base, **`medlink_dons`**, fusion de l'ancienne base du projet Utilisateurs (`gestion_utilisateurs` : table `users`) et de celle du module (`gestion_dons` : `categories`, `dons`, `don_photos`, `notifications`). Les deux `config.php` (projet Utilisateurs et module) utilisent cette base ; les tables sont créées / mises à niveau automatiquement au premier chargement (`Database::ensureSchema`). |
| Clés étrangères | `dons.id_user` → `users.id` (`ON DELETE SET NULL` : le don reste dans l'historique si le compte est supprimé) ; `notifications.id_user` → `users.id` (`ON DELETE CASCADE`). |
| Utilisateur connecté | `current_user()` relit le compte dans `users` à chaque requête ; `is_admin()`, `can_manage_don()`, `require_login()`, `require_admin()`. |
| Front office | Consultation libre. **Publier** exige un compte (le don est rattaché à `id_user`, e-mail prérempli). **Modifier / supprimer** : seulement le donateur ou un administrateur. Filtre « Mes dons ». Cloche : uniquement les notifications de l'utilisateur. Bloc « Mon compte » (profil, déconnexion) dans la barre latérale. |
| Back office (`/admin/`) | Réservé aux comptes `type = admin` : visiteur → page de connexion, utilisateur normal → front office du module. Colonne « Donateur » (nom + e-mail du compte). Liens vers la gestion des utilisateurs et déconnexion. |
| Notifications | Adressées au compte du donateur ; l'e-mail part vers l'adresse du formulaire, sinon celle du compte. |
| Sécurité | Toutes les actions POST portent le jeton CSRF partagé avec le projet Utilisateurs (`$_SESSION['csrf']`). Les messages flash du module utilisent `$_SESSION['don_flash']` pour ne pas se mélanger avec ceux du projet Utilisateurs. |
| Projet Utilisateurs | La carte « Dons » de l'accueil et du profil pointe vers `module-don/public/`. |

Le projet Utilisateurs est détecté automatiquement (constante `USERS_APP`) quand `controllers/UserController.php`
et `views/FrontOffice/login.php` se trouvent dans le dossier parent de `module-don/` (projet assemblé).

## Tester l'intégration (XAMPP)

Dans le dépôt, le projet Utilisateurs est réparti dans les dossiers `Etudiant_*` : il faut l'assembler dans
un dossier pour l'exécuter (PowerShell) :

```powershell
$src = "C:\xampp\htdocs\MedLink"; $dst = "C:\xampp\htdocs\medlink-test-dons"
New-Item -ItemType Directory -Force $dst | Out-Null
Get-ChildItem $src -Directory -Filter "Etudiant_*" | ForEach-Object { Copy-Item "$($_.FullName)\*" $dst -Recurse -Force -Exclude README.txt }
Copy-Item "$src\module-don" $dst -Recurse -Force
```

Puis démarrer Apache + MySQL et ouvrir `http://localhost/medlink-test-dons/` (compte admin par défaut :
`admin@gmail.com` / `admin` sur une base neuve). Importer `medlink_dons.sql` dans phpMyAdmin crée la base commune avec des catégories et des dons d'exemple.

## Entités

| Entité | Table | Accès |
|---|---|---|
| `Don` | `dons` | front office (publication, modification, suppression) + back office (statut, suppression) |
| `Categorie` | `categories` | front office (consultation) + back office (ajout, modification, suppression) |

Statuts d'un don : `en_attente`, `accepte`, `refuse`, `distribue`.

## Structure

```
module-don/
├── index.php                 point d'entrée unique (routeur)
├── config.php                connexion PDO + constantes + helpers
├── medlink_dons.sql          base commune : users + tables du module (categories, dons, don_photos, notifications)
├── README.md
├── .htaccess                 /public/ -> front office, /admin/ -> back office
├── Controllers/
│   ├── FrontOffice/          FrontDonController, FrontCategorieController
│   └── BackOffice/           BackDonController, BackCategorieController
├── Models/                   Don, Categorie (accès PDO uniquement)
└── Views/
    ├── assets/               css/style.css + img/uploads (photos envoyées)
    ├── FrontOffice/
    │   ├── don/              index.php, form.php, _card.php
    │   └── categorie/        index.php, show.php
    ├── BackOffice/
    │   ├── don/              index.php
    │   └── categorie/        index.php
    └── Shared/               header.php, footer.php
```

## Fonctionnement

- Un seul fichier est exécuté : `index.php`. Il charge `config.php`, puis les modèles, vérifie que
  le couple `page` / `action` est autorisé, instancie le contrôleur de la zone courante et appelle
  la méthode demandée. Route inconnue : réponse HTTP 404.
- La zone est déduite de l'URL par `.htaccess` : `/public/` = front office, `/admin/` = back office,
  la racine valant front office. Les deux zones partagent le même `index.php`.
- `config.php` expose `Database::pdo()` (connexion MySQL créée une seule fois) et les helpers
  `e()`, `url()`, `redirect()`, `flash()`, `render()`, `siteLinks()`.
- Les modèles ne contiennent que du SQL PDO préparé. La validation des formulaires et la gestion
  des fichiers envoyés sont dans les contrôleurs. Les vues ne contiennent que du HTML et des boucles.
- Les contrôleurs sont nommés avec le préfixe de la zone (`FrontDonController`, `BackDonController`)
  pour éviter toute redéclaration.

## Routes

Format : `?page=<page>&action=<action>&id=<id>`

### Front office — `/public/`

| Page | Action | Méthode | Rôle |
|---|---|---|---|
| `don` | `index` (défaut) | GET | liste des dons |
| `don` | `create` | GET | formulaire de publication |
| `don` | `create` | POST | enregistre le don |
| `don` | `update&id=N` | GET | formulaire de modification |
| `don` | `update&id=N` | POST | enregistre les modifications |
| `don` | `delete&id=N` | POST | supprime le don |
| `categorie` | `index` (défaut) | GET | liste des catégories |
| `categorie` | `show&id=N` | GET | dons de la catégorie |

### Back office — `/admin/`

| Page | Action | Méthode | Rôle |
|---|---|---|---|
| `don` | `index` (défaut) | GET | tableau des dons |
| `don` | `edit&id=N` | GET | panneau de changement de statut |
| `don` | `update&id=N` | POST | enregistre le statut |
| `don` | `delete&id=N` | POST | supprime le don |
| `categorie` | `index` (défaut) | GET | tableau des catégories |
| `categorie` | `create` | GET / POST | formulaire puis création |
| `categorie` | `update&id=N` | GET / POST | formulaire puis enregistrement |
| `categorie` | `delete&id=N` | POST | supprime la catégorie |

## Installation

1. (Facultatif) Importer `medlink_dons.sql` : crée la base `medlink_dons` (table `users`, tables du module,
   compte admin par défaut si `users` est vide, catégories et dons d'exemple). Script non destructif ;
   les tables sont de toute façon créées au premier chargement.
2. Adapter si besoin `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` dans `config.php` (même base que le projet Utilisateurs).
3. Ouvrir `http://localhost/<projet>/module-don/public/` (front) et
   `http://localhost/<projet>/module-don/admin/` (back, administrateurs uniquement).

Anciennes bases `gestion_utilisateurs` et `gestion_dons` : elles ne sont plus utilisées. Pour récupérer leurs
données, copier `users` et les tables des dons dans `medlink_dons` ; une ancienne table `dons` est mise à niveau
automatiquement (`id_user` passe en INT signé + clé étrangère vers `users`).

Les photos envoyées sont stockées dans `Views/assets/img/uploads/` et servies depuis
`Views/assets/img/uploads/`.
