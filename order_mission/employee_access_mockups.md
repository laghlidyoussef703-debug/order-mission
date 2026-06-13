# Maquettes fonctionnaire

## Employee Login

- Carte de connexion centrée avec le titre **Espace fonctionnaire**.
- Champ **PPR** comme identifiant.
- Champ **Mot de passe** pour le mot de passe initial haché côté serveur.
- Message d'erreur clair en cas d'identifiants incorrects.
- Aucun lien vers le tableau de bord administrateur.

## Mes missions

- En-tête simple : **Espace fonctionnaire** et bouton de déconnexion.
- Titre **Mes missions** avec le nom du fonctionnaire et son PPR.
- Tableau en lecture seule :
  - N° Mission
  - Date
  - Destination
  - Véhicule
  - Conducteur
  - Statut
  - Actions : Voir, PDF
- État vide : **Aucune mission** avec message indiquant qu'aucun ordre de mission n'est associé au compte.

## Mission details for employee

- Page en lecture seule, sans action d'administration.
- Boutons disponibles : **Retour** et **Télécharger PDF**.
- Sections :
  - Informations générales
  - Fonctionnaire
  - Déplacement
  - Retour et suivi
- Aucun bouton créer, modifier, supprimer, annuler ou valider.
