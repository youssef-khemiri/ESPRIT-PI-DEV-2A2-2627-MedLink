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

- **Jointures SQL** : `consultations.medecin_id -> medecins(id)` et `consultations.role_medical_id -> roles_medicaux(id)`.

---

## 3. Liens d'accès (Front Office & Back Office)

- **Front Office (Espace Utilisateur avec Sidebar)** :
  `http://localhost/rendezvous/index.php?space=front&controller=consultation&action=index`
- **Back Office (Lien « Accès administration » en bas de la sidebar)** :
  `http://localhost/rendezvous/index.php?space=back&controller=medecin&action=dashboard`
  - CRUD Médecins : `index.php?space=back&controller=medecin&action=index`
  - CRUD Rôles Médicaux : `index.php?space=back&controller=role_medical&action=index`
  - Lecture Consultations : `index.php?space=back&controller=consultation&action=index`
