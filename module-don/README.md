# Module Gestion des dons (Medlink)

Module de collecte de dons pour la plateforme Medlink : les visiteurs publient des dons
(objet, quantité, photo, localisation) rattachés à une catégorie, et l'administrateur valide
chaque publication en changeant son statut. Aucune authentification, aucun compte utilisateur.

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
├── gestion_dons.sql          tables du module (categories, dons)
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

1. Importer `gestion_dons.sql` (crée la base `gestion_dons` et ses deux tables).
2. Adapter si besoin `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` dans `config.php`.
3. Ouvrir `http://localhost/module-don/module-don/public/` (front) et
   `http://localhost/module-don/module-don/admin/` (back).

Les photos envoyées sont stockées dans `Views/assets/img/uploads/` et servies depuis
`Views/assets/img/uploads/`.
