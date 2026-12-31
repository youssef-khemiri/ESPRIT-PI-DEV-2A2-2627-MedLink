# Module Assistance (prototype CRUD MVC)

## Installation XAMPP
1. Copiez `module_assistance` dans `htdocs`.
2. Importez `module_assistance.sql` via phpMyAdmin.
3. Modifiez les paramètres MySQL dans `config.php` si nécessaire.
4. Ouvrez le front office: `http://localhost/module_assistance/index.php`
5. Ouvrez le back office de test: `http://localhost/module_assistance/index.php?url=admin`

## Routes
- Accueil Front: `index.php`
- Ajouter patient: `index.php?entity=patient&action=create`
- Patients: `index.php?entity=patient`
- Nouvelle demande: `index.php?entity=demande&action=create`
- Demandes: `index.php?entity=demande`
- Admin demandes: `index.php?url=admin`
- Admin patients: `index.php?url=admin&entity=patient`

## Notes
- `idpatient` est auto-incrémenté et non affiché dans le formulaire front.
- `iduser` est NULL en attendant l'intégration à l'authentification du site.
- Tel et contact d'urgence sont validés à exactement 8 chiffres côté HTML et PHP.
- La carte utilise Leaflet + OpenStreetMap et Nominatim (requête d'adresse) ; connexion Internet nécessaire. Cliquer sur la carte renseigne un point visuel; le champ localisation conserve l'adresse saisie/retournée.
- Le statut est modifiable seulement depuis le back office. Pas d'authentification encore: le back office est ouvert pour test uniquement.
- Suppression d'un patient supprime ses demandes liées (cascade SQL).

## Accès séparés
- Front office : `http://localhost/module_assistance/index.php`
- Back office : `http://localhost/module_assistance/index.php?url=admin`
Le lien Back Office n'est plus affiché dans le menu front office. Utilisez directement l'URL admin.

## Carte de localisation
Le formulaire de demande charge Leaflet et les tuiles OpenStreetMap. Il permet de cliquer sur la carte, rechercher une adresse et demander la position du navigateur. Internet est nécessaire; la géolocalisation demande l'autorisation du navigateur.

## Chatbot IA (Front Office)
- Une icône flottante **Assistant IA** apparaît en bas à droite sur toutes les pages du Front Office (`Views/Shared/chatbot.php`).
- Endpoint backend : `index.php?entity=chat&action=ask` (`Controllers/FrontOffice/ChatController.php`, `Models/ChatAssistant.php`).
- Fonctionne **immédiatement sans clé API** grâce au moteur local intelligent (orientation selon le besoin, création patient/demande, aide carte, détection d'urgence, suivi de demande par `#id`).
- Optionnel : vous pouvez renseigner `AI_PROVIDER` (`'gemini'` ou `'openai'`), `AI_API_KEY` et `AI_MODEL` dans `config.php` pour activer les réponses LLM via API.
