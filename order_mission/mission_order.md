# Système de gestion des ordres de mission

## 1. Présentation générale du projet

Ce projet est une application web administrative destinée à une administration publique ou une commune.

Son objectif est de remplacer le travail manuel et les fichiers Excel par une application web centralisée, sécurisée et facile à utiliser. L'administrateur peut gérer l'ensemble du parc automobile, le personnel, les ordres de mission, ainsi que la génération des documents officiels et le suivi statistique.

L'application permet de :

- Gérer la liste des véhicules.
- Gérer la liste des fonctionnaires et employés.
- Créer, consulter et suivre les ordres de mission.
- Générer automatiquement des PDF officiels.
- Vérifier l'authenticité des documents grâce aux QR codes.
- Effectuer des recherches avancées et calculer des statistiques.
- Permettre aux fonctionnaires de se connecter avec leur PPR pour consulter uniquement leurs propres ordres de mission.

---

## 2. Ancienne idée du projet

L'idée initiale du projet était simple et ciblée :

- Un administrateur remplit un formulaire de création d'ordre de mission.
- Le système génère automatiquement un document PDF officiel.
- Chaque mission se voit attribuer un numéro de mission, un code-barres et un QR code à des fins de traçabilité.

Cette première version se concentrait uniquement sur la génération du document PDF et la vérification basique de l'authenticité.

---

## 3. Nouvelle idée du projet

La nouvelle version du projet conserve le concept original de génération de PDF, mais évolue vers une application administrative complète.

Les nouvelles fonctionnalités ajoutées sont :

- **Gestion des véhicules** : administration centralisée du parc automobile.
- **Gestion des employés** : suivi des fonctionnaires et du personnel.
- **Suivi des missions** : historique et gestion complète des ordres de mission.
- **Création automatique de mission pour le chauffeur** : lorsqu'un chauffeur est désigné, le système génère automatiquement sa propre mission.
- **Recherche et statistiques** : filtres avancés et tableaux de bord statistiques.
- **Liaison renforcée** : meilleure interconnexion entre la mission, l'employé et le véhicule utilisé.
- **Accès fonctionnaire** : chaque employé peut consulter ses missions personnelles et télécharger ses PDF sans accès aux modules administratifs.

L'application devient ainsi un outil de gestion globale, et non plus un simple générateur de documents.

---

## 4. Module Véhicules

Ce module permet à l'administrateur de gérer la liste complète des véhicules de l'administration.

Les champs disponibles pour chaque véhicule sont :

- **N°** : numéro d'ordre ou d'enregistrement.
- **Marque** : marque du véhicule.
- **Type** : type de véhicule (citadine, 4x4, camionnette, etc.).
- **PF / Puissance fiscale** : puissance fiscale du véhicule.
- **Date de circulation** : date de mise en circulation.
- **État** : état général du véhicule (bon, en réparation, hors service, etc.).
- **Matricule** : numéro d'immatriculation officiel.
- **Prix acquis** : prix d'acquisition du véhicule.
- **Affectation** : service ou division auquel le véhicule est affecté.

Les véhicules sont stockés dans la base de données et peuvent être sélectionnés lors de la création d'une mission. Le matricule du véhicule choisi est automatiquement reporté dans la liste des missions et sur le PDF généré.

---

## 5. Module Fonctionnaires / Employés

Ce module permet de gérer la liste des fonctionnaires et employés de l'administration.

Les champs disponibles pour chaque employé sont :

- **Nom et prénom** : identité complète de la personne.
- **CIN** : numéro de la carte d'identité nationale.
- **PPR** : numéro de pointage ou matricule administratif.
- **Grade** : grade ou échelon de l'employé.
- **Affectation** : service ou division d'affectation.
- **Fonction** : fonction exercée au sein de l'administration.

Les employés sont enregistrés dans la base de données et sélectionnés lors de la création d'une mission. La même liste d'employés est également utilisée pour désigner un chauffeur lorsque cela est nécessaire.

Chaque employé peut disposer d'un accès personnel basé sur son PPR. Le CIN sert uniquement à initialiser le mot de passe et le mot de passe stocké en base est haché. Un indicateur `must_change_password` prépare la future obligation de changement de mot de passe.

---

## 6. Module Ordres de mission

Ce module présente la liste complète de tous les ordres de mission créés.

Les champs affichés ou gérés dans une mission sont :

- **N°** : numéro séquentiel de la mission.
- **Date** : date de la mission.
- **Heure** : heure de départ.
- **Nom et prénom** : employé concerné par la mission.
- **Se rendre à** : destination de la mission.
- **Matricule** : immatriculation du véhicule utilisé.
- **Conduit par** : personne qui conduit (l'employé lui-même ou un chauffeur).
- **N° ordre mission / chaîne** : numéro officiel de l'ordre de mission.
- **Objet de la mission** : motif ou objet du déplacement.
- **Date et heure retour** : date et heure de retour prévues ou effectives.
- **Réquisition N°** : numéro de réquisition associé.
- **Observations** : remarques éventuelles.
- **Personnes à bord** : liste des passagers ou accompagnateurs.
- **Date retour** : date de retour.
- **Compte départ** : relevé kilométrique ou compteur au départ.
- **Compte arrivée** : relevé kilométrique ou compteur à l'arrivée.

Il n'est pas obligatoire de remplir tous les champs lors de la création initiale. Certains champs peuvent rester vides et être complétés ultérieurement, manuellement ou administrativement.

---

## 7. Création d'une mission

Le processus de création d'une mission suit les étapes suivantes :

1. L'administrateur sélectionne un employé depuis la liste des employés.
2. L'administrateur sélectionne une destination.
3. L'administrateur sélectionne un véhicule depuis la liste des véhicules. Le matricule est automatiquement lié à la mission.
4. L'administrateur indique qui conduit :
   - **Lui-même** : l'employé sélectionné conduit son propre véhicule.
   - **Chauffeur** : un chauffeur est choisi depuis la liste des employés.

### Règle spéciale de création

- Si l'option **« Lui-même »** est sélectionnée, le système crée une seule mission pour l'employé concerné.
- Si un **chauffeur** est sélectionné, le système crée :
  - La mission principale pour l'employé concerné.
  - Une mission secondaire automatique pour le chauffeur.
  - Les deux missions partagent la même destination, le même véhicule, la même date et les mêmes informations générales.
  - La mission du chauffeur peut être liée à la mission principale via le champ `parent_mission_id`.

---

## 8. Génération du PDF

Le concept original de génération de PDF reste un élément central de l'application.

Chaque mission doit pouvoir générer un document PDF officiel basé sur le modèle administratif en vigueur.

Le PDF doit contenir :

- Le numéro de mission.
- Le nom de l'employé.
- Le grade.
- L'affectation.
- La destination.
- Le matricule du véhicule.
- Les informations concernant le conducteur.
- La date de la mission.
- Les zones de signature.
- Les champs de départ et de retour laissés vides lorsque nécessaire.

### Points importants

- Chaque mission dispose de son propre PDF.
- Le design et la mise en page du PDF suivent le modèle officiel.
- Seules les données de la mission changent d'un document à l'autre.

---

## 9. Code-barres et QR code

Chaque ordre de mission intègre deux types de codes pour la traçabilité et la vérification.

### Code-barres

- Il contient le numéro officiel de mission visible sur le document.
- Ce numéro doit correspondre exactement au `mission_number` affiché dans le PDF.
- Il permet une lecture rapide du numéro de mission.

### QR code

- Il contient l'URL de vérification de la mission exacte.
- Cette URL utilise le `mission_number` et le `verification_token`.
- Il permet à quiconque de vérifier l'authenticité de la mission en scannant le code.
- Si une personne modifie manuellement le PDF, le QR code continue de pointer vers les données originales enregistrées dans la base de données.
- Cela garantit l'intégrité et la fiabilité du document officiel.

---

## 10. Recherche et statistiques

L'application offre des fonctionnalités de recherche avancée et de calcul statistique pour faciliter le suivi administratif.

### Par véhicule

- Nombre de missions effectuées par un véhicule ce mois-ci.
- Nombre de missions effectuées par un véhicule cette année.
- Nombre de missions effectuées par un véhicule entre deux dates.

### Par employé

- Nombre de missions effectuées par un employé ce mois-ci.
- Nombre de missions effectuées par un employé cette année.
- Nombre de missions effectuées par un employé entre deux dates.

### Par missions

- Nombre total de missions ce mois-ci.
- Nombre total de missions cette année.
- Nombre total de missions entre deux dates.
- Filtrage par véhicule, employé, destination, statut ou date.

---

## 11. Relations principales entre les données

Les principales relations entre les entités de l'application sont les suivantes :

- Un **véhicule** peut être utilisé dans **plusieurs missions**.
- Un **employé** peut avoir **plusieurs missions**.
- Un **utilisateur / administrateur** peut créer **plusieurs missions**.
- Une **mission** appartient à **un seul employé**.
- Une **mission** peut être associée à **un seul véhicule**.
- Une **mission** peut avoir un **chauffeur**.
- Un **chauffeur** est également un **employé**.
- Une **mission de chauffeur** peut être liée à la **mission principale** via `parent_mission_id`.
- Un **employé connecté** ne peut consulter que les missions dont il est le titulaire (`employee_id`).

---

## 12. Tables principales proposées

La base de données repose sur les tables principales suivantes :

- **users** : stocke les comptes des administrateurs et utilisateurs de l'application.
- **vehicles** : stocke la liste complète des véhicules de l'administration.
- **employees** : stocke la liste des fonctionnaires et employés.
- **employees.password** : stocke le mot de passe haché de l'accès fonctionnaire.
- **employees.must_change_password** : indique si le mot de passe initial doit être changé.
- **employees.last_login_at** : conserve la date de dernière connexion du fonctionnaire.
- **missions** : stocke tous les ordres de mission créés, avec leurs détails, numéros officiels et tokens de vérification.
- **mission_options** : utilisée si nécessaire pour les listes dynamiques telles que les destinations, les objets de mission ou autres options configurables.

---

## 13. Workflow général de l'application

Le déroulement type de l'utilisation de l'application est le suivant :

1. L'administrateur se connecte à l'application.
2. L'administrateur gère la liste des véhicules (ajout, modification, consultation).
3. L'administrateur gère la liste des employés (ajout, modification, consultation).
4. L'administrateur crée une nouvelle mission.
5. L'administrateur sélectionne l'employé, la destination, le véhicule et le conducteur.
6. Le système génère automatiquement le `mission_number` et le `verification_token`.
7. Si un chauffeur est sélectionné, le système crée automatiquement une seconde mission pour le chauffeur.
8. L'administrateur peut télécharger le PDF officiel de la mission.
9. Le code-barres et le QR code sont générés pour chaque mission.
10. L'administrateur peut effectuer des recherches et consulter les statistiques.
11. Le fonctionnaire se connecte avec son PPR et consulte uniquement ses missions personnelles.
12. Le fonctionnaire peut ouvrir le détail d'une mission et télécharger son PDF, sans droit de création, modification, suppression ou annulation.

---

## 14. Objectif final

L'objectif final est de construire une application web sécurisée et centralisée qui permet à la commune de gérer efficacement :

- Les ordres de mission.
- Le parc automobile.
- Le personnel et les fonctionnaires.
- La génération des documents officiels au format PDF.
- La vérification de l'authenticité des documents par QR code.
- Les statistiques et le suivi administratif.

Cette solution vise à moderniser les processus internes, à réduire les erreurs manuelles, à sécuriser les documents officiels et à offrir un outil complet de gestion administrative.
