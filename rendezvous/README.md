# Module Rendez-vous — MEDLink (Projet Web Suivi 2)

Module PHP MVC (POO + PDO) développé dans le cadre de **Projet Web – Suivi 2 : Coaching CRUD et métiers**.

---

## 1. Logo & Images
- Placez votre logo dans `Views/assets/img/logo.png` : il s'affichera automatiquement dans la sidebar gauche de **MEDLink**.
- Les photos des médecins et des rôles médicaux importées depuis le Back Office sont enregistrées dans `Views/assets/img/uploads/`.

---

## 2. Matrice CRUD & Jointures

| Entité | Création (C) | Lecture (R) | Modification (U) | Suppression (D) |
| :--- | :---: | :---: | :---: | :---: |
| **`consultations`** | Front Office | Front & Back Office | Front Office | Front Office |
| **`medecins`** | Back Office | Front & Back Office | Back Office | Back Office |
| **`roles_medicaux`** *(Infirmier, Aide-soignant, Sage-femme, Psychologue)* | Back Office | Front & Back Office | Back Office | Back Office |

- **Jointures SQL** : `consultations.medecin_id -> medecins(id)`, `consultations.role_medical_id -> roles_medicaux(id)` et `consultations.user_id -> users(id)` (compte du projet Utilisateurs, `ON DELETE SET NULL`).

---

## 3. Liens d'accès (Front Office & Back Office)

- **Front Office (Espace Utilisateur avec Sidebar)** :
  `http://localhost/<projet>/rendezvous/index.php?space=front&controller=consultation&action=index`
- **Back Office (Lien « Accès administration » en bas de la sidebar)** :
  `http://localhost/<projet>/rendezvous/index.php?space=back&controller=medecin&action=dashboard`
  - CRUD Médecins : `index.php?space=back&controller=medecin&action=index`
  - CRUD Rôles Médicaux : `index.php?space=back&controller=role_medical&action=index`
  - Lecture Consultations : `index.php?space=back&controller=consultation&action=index`

(`<projet>` = dossier où le projet Utilisateurs est assemblé, voir section 5.)

---

## 4. Intégration avec le projet Utilisateurs (branche `gestions-utilisateur`)

| Point | Ce qui est fait |
| :--- | :--- |
| Session | `config.php` ouvre la même session que le projet (`MEDLINKSESSID`, cookie sur `/`, HttpOnly, SameSite=Lax, expiration après 30 min d'inactivité) : une connexion faite sur `views/FrontOffice/login.php` est reconnue dans le module, et la déconnexion du module ferme la session du projet. |
| Base de données | Une seule base, **`medlink_rendezvous`** : table `users` du projet Utilisateurs + `medecins`, `roles_medicaux`, `consultations`. Le `config.php` du projet Utilisateurs (Mariem Marzouk) pointe aussi vers cette base. Les tables sont créées / mises à niveau automatiquement au premier chargement (`Database::ensureSchema`). |
| Accès | Front Office : compte connecté obligatoire (sinon page de connexion). Back Office : comptes `type = admin` uniquement (un utilisateur normal est renvoyé vers le Front Office du module). Le type est relu dans `users` à chaque requête. |
| Rendez-vous | Chaque rendez-vous est rattaché au compte qui l'a pris (`user_id`). « Mes consultations » et le calendrier n'affichent que ses rendez-vous ; voir, modifier ou supprimer le rendez-vous d'un autre patient est refusé. L'administrateur voit tout dans le Back Office, avec le compte de chaque rendez-vous. Le formulaire est prérempli avec le nom, l'e-mail et le téléphone du compte. |
| Sécurité | Toutes les actions qui modifient des données passent par POST avec le jeton CSRF partagé (`$_SESSION['csrf']`) ; les suppressions et changements de disponibilité ne sont plus de simples liens. Les appels AJAX du chatbot envoient le jeton dans l'en-tête `X-CSRF-Token`. La redirection après changement de statut reste sur le module. |
| Navigation | Barre latérale du module : Accueil et Mon profil du projet Utilisateurs, nom du compte, bouton Déconnexion ; « Accès administration » seulement pour un administrateur. Le projet Utilisateurs ouvre le module depuis la carte et le menu « Rendez-vous », le bouton « Prendre rendez-vous » et le menu « Rendez-vous » de son Back Office. |

Le projet Utilisateurs est détecté automatiquement (constante `USERS_APP`) quand `controllers/UserController.php`
et `views/FrontOffice/login.php` se trouvent dans le dossier parent de `rendezvous/`. Sinon le module fonctionne seul, sans comptes.

---

## 5. Tester l'intégration (XAMPP)

Dans le dépôt, le projet Utilisateurs est réparti dans les dossiers `Etudiant_*` : il faut l'assembler dans un dossier
pour l'exécuter (PowerShell, depuis le clone du dépôt sur la branche `rendez-vous`) :

```powershell
$src = "C:\xampp\htdocs\rendez_vous"; $dst = "C:\xampp\htdocs\medlink-test-rdv"
New-Item -ItemType Directory -Force $dst | Out-Null
Get-ChildItem $src -Directory -Filter "Etudiant_*" | ForEach-Object { Copy-Item "$($_.FullName)\*" $dst -Recurse -Force -Exclude README.txt }
Copy-Item "$src\rendezvous" $dst -Recurse -Force
```

Puis démarrer Apache + MySQL, importer `rendezvous/rendezvous.sql` dans phpMyAdmin (facultatif : ajoute 2 médecins et
2 rôles médicaux d'exemple) et ouvrir `http://localhost/medlink-test-rdv/` (compte admin par défaut : `admin@gmail.com` / `admin`).

Scénarios (résultat attendu) :
- Visiteur non connecté ouvre `rendezvous/index.php` -> page de connexion du projet Utilisateurs.
- Créer un compte, se connecter, cliquer « Rendez-vous » -> le module s'ouvre avec le nom du compte en bas de la barre latérale.
- « Prendre un rendez-vous » -> nom et e-mail préremplis ; le rendez-vous apparaît dans « Mes consultations ».
- Un deuxième compte ne voit pas ce rendez-vous et ne peut pas ouvrir son adresse (`action=details` / `action=edit`).
- Utilisateur normal ouvre `index.php?space=back` -> renvoyé vers le Front Office du module.
- Admin : Back Office Utilisateurs -> menu « Rendez-vous » -> tableau de bord du module ; la liste des consultations montre le compte de chaque rendez-vous.
- Ouvrir directement `index.php?space=front&controller=consultation&action=delete&id=N` -> refusé (il faut le bouton).
- Déconnexion depuis le module -> retour à la connexion ; le module redemande la connexion.
