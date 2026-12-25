# APPLE – Règles métiers du module Santé mentale MEDLINK

## 1. Objectif et espaces
APPLE est le module Santé mentale de MEDLINK. Il comporte un espace patient (Front Office) et un espace d'administration indépendant (Back Office), chacun avec sa propre navigation et sa propre feuille CSS. Le Front Office conserve l'identité graphique du dernier module MEDLINK et ajoute une page d'accueil dédiée. Le Back Office adopte une interface sobre, sans menu des autres modules MEDLINK.

## 2. Tests du patient
- Le questionnaire comporte six questions : état mental, idées noires, estime de soi, isolement, désespoir et souffrance.
- Chaque réponse est comprise entre 0 et 3 et les six réponses sont obligatoires.
- Le serveur calcule automatiquement un score de 0 à 18. Le patient ne saisit pas son score.
- Les réponses et la date du test sont enregistrées. Le patient consulte son historique et uniquement ses propres tests.
- Annuler abandonne le formulaire sans sauvegarde. Enregistrer sauvegarde les réponses. La demande de bilan IA intervient après l'enregistrement.
- Un test lié à un bilan final publié est verrouillé contre la modification et la suppression ordinaires.

## 3. Bilan manuel
- L'administrateur peut créer un bilan pour un test sans bilan final existant.
- Il renseigne le niveau de stress (si une méthode validée existe), l'état psychologique, l'interprétation et les recommandations.
- Le bilan manuel est enregistré en brouillon puis publié après validation de l'administrateur.

## 4. Bilan généré par IA
- Le patient et l'administrateur peuvent demander une génération IA à partir des réponses enregistrées et du score calculé.
- L'IA propose une interprétation et des recommandations générales. Elle ne pose pas de diagnostic, ne prescrit pas de traitement et ne remplace pas un professionnel.
- Le bilan IA est publié automatiquement uniquement si la génération est réussie, complète et passe les contrôles de sécurité prévus.
- Le bilan conserve son origine (IA ou ADMIN). L'administrateur peut consulter et modifier un bilan IA publié.
- Après modification par l'administrateur, le bilan repasse en brouillon. Il doit être validé et republié. Le PDF est ensuite régénéré.
- En cas d'échec IA, aucun contenu incomplet n'est publié; la demande et son erreur sont journalisées.

## 5. Un seul bilan final par test
- Un seul enregistrement BILAN final est associé à un test (unicité de BILAN.idtest).
- Si l'IA a déjà produit le bilan, l'administrateur modifie ce même bilan au lieu d'en créer un second.
- Si un bilan manuel existe, une demande IA peut fournir une proposition à examiner, mais ne crée ni ne remplace automatiquement le bilan existant.
- Le remplacement d'un bilan publié nécessite une action explicite et autorisée de l'administrateur.

## 6. Publication et PDF
- Un brouillon n'est pas visible par le patient et ne possède pas de PDF final téléchargeable.
- Le PDF est produit après publication et contient le logo APPLE/MEDLINK, les informations disponibles du patient, le nom/date du test, les six réponses, le score, les informations du bilan, son origine et sa date de publication.
- Le patient télécharge uniquement ses propres PDF publiés. L'administrateur peut télécharger les PDF auxquels ses droits lui donnent accès.
- Toute modification d'un bilan publié le remet en brouillon; après validation et republication, le PDF doit être régénéré.

## 7. Assistant conversationnel APPLE
- Une boîte de chat flottante, déplaçable à l'écran, est disponible dans le Front Office.
- L'assistant répond aux questions générales de santé mentale avec empathie et sans jugement.
- Il ne réalise pas de diagnostic, ne prescrit pas de médicaments et ne se substitue pas à un professionnel.
- En cas de danger immédiat ou d'idées de passage à l'acte, il encourage à contacter immédiatement les services d'urgence locaux, une ligne de crise disponible et une personne de confiance.
- La connexion réelle au modèle IA nécessite une clé API configurée côté serveur. La clé ne doit jamais être exposée dans le navigateur.
- Les messages de chat ne sont pas enregistrés dans la base dans cette version initiale. Une politique de conservation et de consentement devra être définie avant toute journalisation.

## 8. Confidentialité et sécurité
- Le patient ne consulte que ses propres tests, bilans et PDF.
- Les actions de gestion sont réservées à l'administrateur authentifié.
- L'identifiant iduser et les contrôles d'accès doivent être reliés au système d'authentification réel de MEDLINK avant déploiement. Cette archive fournit le module autonome et son schéma, mais ne crée pas les comptes du site principal.
- Les seuils de niveau de stress et toute règle clinique doivent être validés par un professionnel qualifié. Le score /18 est un indicateur de réponses, pas un diagnostic.
- HTTPS, protection CSRF, limitation de débit, journalisation sécurisée et politique de confidentialité sont nécessaires avant une mise en production.

## 9. Interface
- Front Office : style du dernier ZIP, palette encre #141B2D, blanc perle #F4F1EA, corail #FF5A4E, sidebar dédiée à APPLE, page d'accueil d'accueil et chatbot flottant.
- Back Office : CSS séparé (`backoffice.css`), navigation limitée à « Tests reçus » et « Bilans », présentation simple et professionnelle.

## 10. État technique et prérequis
Cette version est une base de module autonome dérivée du dernier ZIP. La génération de conversation dépend de la configuration `APPLE_AI_API_URL`, `APPLE_AI_API_KEY` et `APPLE_AI_MODEL` dans l'environnement PHP. L'authentification patient/admin et la génération réelle de bilans IA/PDF doivent être raccordées au compte et aux services existants de MEDLINK avant usage en production. Ne pas exposer le Back Office publiquement sans authentification.
