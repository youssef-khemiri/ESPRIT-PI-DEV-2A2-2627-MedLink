# Référentiel des règles métiers MEDLINK

## Règles obligatoires
- RM01 : toutes les réponses du questionnaire sont obligatoires.
- RM02 : chaque réponse est un entier compris entre 0 et 3.
- RM03 : le score est calculé automatiquement par le serveur, sur 18.
- RM04 : un bilan référence un test existant.
- RM05 : un seul bilan par test.
- RM06 : seul le Back Office crée, modifie et supprime les bilans.
- RM07 : la recommandation est rédigée par l'administrateur.
- RM08 : les résultats non publiés ne sont pas visibles au Front Office.

## Règles avancées
- RM11 — Historique : conserver plusieurs tests datés par utilisateur ; la liste chronologique est déjà disponible.
- RM12 — Verrouillage : après création d'un bilan, le questionnaire associé ne peut plus être modifié ou supprimé.
- RM13 — Publication : un bilan peut rester en brouillon puis être publié ; seul le statut publié est présenté au public.
- RM14 — Notification : avertir l'utilisateur de la publication par notification ou email ; dépend de l'intégration d'un compte utilisateur.
- RM15 — Expiration : prévoir l'expiration des questionnaires incomplets lorsqu'un mécanisme de sauvegarde en brouillon existera.
- RM16 — Signalement : faire examiner par un professionnel les situations répondant à des critères de sécurité définis et validés ; ne pas déduire un diagnostic du score.
- RM17 — Traçabilité : conserver les versions précédentes des recommandations dans une table d'historique dédiée.
- RM18 — Confidentialité : limiter chaque compte à ses propres tests et bilans via `iduser` et une authentification fiable.

## Décisions à valider avec le coach
1. Durée de conservation et durée d'expiration des brouillons.
2. Processus de publication et personne habilitée à publier.
3. Critères professionnels de signalement, sans seuil arbitraire.
4. Durée de conservation des anciennes recommandations.
5. Mécanisme d'authentification et rattachement de `iduser` au projet principal.
