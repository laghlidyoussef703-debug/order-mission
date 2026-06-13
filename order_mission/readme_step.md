# README STEP — Plan de développement

## 1. Analyse du projet

Le projet a évolué d'un simple générateur de PDF vers un **système administratif complet** de gestion des ordres de mission.

L'application doit désormais couvrir les modules suivants :

- **Gestion des véhicules** : suivi du parc automobile.
- **Gestion des fonctionnaires / employés** : administration du personnel.
- **Gestion des ordres de mission** : création, suivi et historique.
- **Génération de PDF officiels** : documents prêts à imprimer selon le modèle officiel.
- **Vérification par QR code** : authentification publique des documents.
- **Recherche et statistiques** : filtres avancés et tableaux de bord.

Ce plan de développement détaille l'ordre de réalisation recommandé pour construire l'ensemble de l'application de manière structurée et progressive.

---

## 2. Architecture générale

L'architecture technique repose sur une séparation claire entre le backend et le frontend :

- **Backend** : Laravel (API REST).
- **Frontend** : React (interface utilisateur).
- **Base de données** : MySQL.
- **Génération PDF** : réalisée côté Laravel à partir d'un template Blade officiel.
- **Code-barres et QR code** : générés côté Laravel lors de la création du PDF.
- **Communication** : React consomme l'API Laravel via Axios.

L'administrateur interagit avec le frontend React. Toutes les données sont stockées dans MySQL et exposées via des endpoints API sécurisés.

Deux profils d'accès sont séparés :

- **Administrateur** : accès complet aux tableaux de bord, véhicules, employés, missions, statistiques et options.
- **Fonctionnaire** : accès limité à l'espace personnel, aux missions dont il est titulaire et aux PDF correspondants.

---

## 3. Structure globale des modules

### 3.1 Module Véhicules

**Champs :**

- N°
- Marque
- Type
- PF / Puissance fiscale
- Date de circulation
- État
- Matricule
- Prix acquis
- Affectation

**Fonctionnalités :**

- Liste des véhicules.
- Création d'un véhicule.
- Modification d'un véhicule.
- Suppression d'un véhicule.
- Recherche de véhicule.
- Consultation des missions liées à un véhicule.
- Statistiques par véhicule (missions ce mois, cette année, entre deux dates).

### 3.2 Module Fonctionnaires / Employés

**Champs :**

- Nom et prénom
- CIN
- PPR
- Grade
- Affectation
- Fonction

**Fonctionnalités :**

- Liste des employés.
- Création d'un employé.
- Modification d'un employé.
- Suppression d'un employé.
- Recherche d'employé.
- Consultation des missions liées à un employé.
- Statistiques par employé (missions ce mois, cette année, entre deux dates).

### 3.3 Module Ordres de mission

**Champs :**

- N°
- Date
- Heure
- Nom et prénom
- Se rendre à
- Matricule
- Conduit par
- N° ordre mission / chaîne
- Objet de la mission
- Date et heure retour
- Réquisition N°
- Observations
- Personnes à bord
- Date retour
- Compte départ
- Compte arrivée

**Remarque :** certains champs sont optionnels lors de la création initiale. Ils peuvent être complétés ultérieurement, manuellement ou administrativement.

---

## 4. Étape 1 — Base de données

Cette étape consiste à créer ou mettre à jour les tables principales de l'application.

### users

Stocke les comptes administrateurs.

### vehicles

Stocke les véhicules du parc automobile.

### employees

Stocke les fonctionnaires et employés.

Champs d'accès fonctionnaire :

- `password` : mot de passe haché, initialisé à partir du CIN si disponible.
- `must_change_password` : indique que le mot de passe initial doit être remplacé plus tard.
- `last_login_at` : dernière connexion du fonctionnaire.

### missions

Stocke les ordres de mission.

**Champs importants :**

- `mission_number`
- `verification_token`
- `employee_id`
- `vehicle_id`
- `driver_id` (nullable)
- `parent_mission_id` (nullable)
- `destination`
- `document_date`
- `document_time`
- `mission_object` (nullable)
- `return_datetime` (nullable)
- `requisition_number` (nullable)
- `observations` (nullable)
- `persons_on_board` (nullable)
- `return_date` (nullable)
- `compte_depart` (nullable)
- `compte_arrivee` (nullable)
- `status`
- `created_by`

### mission_options

Utilisée si nécessaire pour les listes dynamiques (destinations, objets de mission, etc.).

### Relations

- Un **utilisateur** peut créer **plusieurs missions**.
- Un **véhicule** peut être utilisé dans **plusieurs missions**.
- Un **employé** peut avoir **plusieurs missions**.
- Une **mission** appartient à **un seul employé**.
- Une **mission** appartient à **un seul véhicule**.
- Une **mission** peut avoir un **chauffeur**, qui est également un employé.
- Une **mission chauffeur** peut être liée à la mission principale via `parent_mission_id`.

---

## 5. Étape 2 — Backend Laravel

Cette étape couvre la mise en place de la logique côté serveur.

1. **Créer / mettre à jour les migrations** pour toutes les tables.
2. **Créer les modèles** :
   - `Vehicle`
   - `Employee`
   - `Mission`
   - `MissionOption` (si nécessaire).
3. **Créer les contrôleurs** :
   - `VehicleController`
   - `EmployeeController`
   - `MissionController`
   - `DashboardController` ou `StatisticsController` (si besoin).
4. **Créer les routes API** pour chaque module.
5. **Ajouter les règles de validation** sur les requêtes entrantes.
6. **Implémenter la génération automatique du `mission_number`**.
7. **Implémenter la génération automatique du `verification_token`**.
8. **Implémenter la logique de création automatique de mission chauffeur**.
9. **Ajouter les endpoints de recherche et de filtrage**.
10. **Ajouter les endpoints de statistiques**.
11. **Ajouter l'authentification fonctionnaire** par PPR et mot de passe haché.
12. **Ajouter les routes fonctionnaire protégées** pour la consultation des missions personnelles et le téléchargement PDF autorisé.

---

## 6. Étape 3 — Gestion des véhicules

Développement du module véhicules.

**Backend :**

- CRUD complet des véhicules (API).
- Endpoint de recherche.
- Endpoint de consultation des missions liées à un véhicule.
- Endpoint de statistiques par véhicule.

**Frontend :**

- Page de liste des véhicules.
- Formulaire de création d'un véhicule.
- Formulaire de modification d'un véhicule.
- Barre de recherche.
- Page de détails d'un véhicule avec ses missions et statistiques.

**Statistiques à afficher :**

- Nombre de missions ce mois.
- Nombre de missions cette année.
- Nombre de missions entre deux dates.

---

## 7. Étape 4 — Gestion des fonctionnaires

Développement du module employés.

**Backend :**

- CRUD complet des employés (API).
- Endpoint de recherche.
- Endpoint de consultation des missions liées à un employé.
- Endpoint de statistiques par employé.

**Frontend :**

- Page de liste des employés.
- Formulaire de création d'un employé.
- Formulaire de modification d'un employé.
- Barre de recherche.
- Page de détails d'un employé avec ses missions et statistiques.

**Statistiques à afficher :**

- Nombre de missions ce mois.
- Nombre de missions cette année.
- Nombre de missions entre deux dates.

---

## 8. Étape 5 — Gestion des missions

Développement du cœur métier de l'application.

**Backend :**

- Liste des missions avec pagination et filtres.
- Création d'une mission.
- Logique de sélection de l'employé, du véhicule et de la destination.
- Logique de sélection du conducteur :
  - « Lui-même » : mission unique.
  - « Chauffeur » : création automatique d'une seconde mission pour le chauffeur, liée à la mission principale via `parent_mission_id`.
- Consultation des détails d'une mission.
- Annulation ou suppression d'une mission si nécessaire.

**Frontend :**

- Page de liste des missions.
- Formulaire de création de mission avec :
  - Sélection de l'employé.
  - Sélection de la destination.
  - Sélection du véhicule.
  - Choix du conducteur (lui-même ou chauffeur depuis la liste des employés).
- Page de détails d'une mission.
- Filtres par date, employé, véhicule, destination et statut.

---

## 9. Étape 6 — Génération PDF

Cette étape assure la production du document officiel.

**Template :**

- Utiliser le template Blade officiel situé dans :
  `resources/views/pdfs/mission_order.blade.php`

**Endpoint backend :**

- `GET /api/missions/{mission}/pdf`

**Contenu du PDF :**

- Numéro de mission.
- Informations de l'employé (nom, grade, affectation).
- Matricule du véhicule.
- Destination.
- Informations du conducteur.
- Date de la mission.
- Code-barres.
- QR code.
- Zones de signature.
- Champs de départ et de retour laissés vides lorsque nécessaire.

**Frontend :**

- Bouton « Télécharger PDF » sur la fiche mission.

---

## 10. Étape 7 — Code-barres et QR code

**Code-barres :**

- Contient le numéro officiel de mission (`mission_number`).
- Doit correspondre au numéro affiché sur le PDF.

**QR code :**

- Contient l'URL de vérification de la mission exacte.
- Utilise le `mission_number` et le `verification_token` dans l'URL.
- Le token ne doit pas apparaître en texte clair sur le document ; il est intégré dans l'URL du QR code.
- Chaque mission possède un QR code unique.
- Si le texte du PDF est modifié manuellement, le QR code continue de pointer vers les données originales stockées en base.

### Accès fonctionnaire dans les spécifications fonctionnelles

- Le fonctionnaire se connecte avec son PPR et un mot de passe initial basé sur le CIN.
- Le CIN n'est pas utilisé comme mot de passe permanent en clair : le mot de passe est haché dans la table `employees`.
- Le fonctionnaire accède seulement à **Mes missions**.
- Il peut consulter le détail de ses missions et télécharger le PDF.
- Il ne peut pas créer, modifier, supprimer, annuler ou valider une mission.
- Il ne peut pas ouvrir les missions d'autres fonctionnaires.

---

## 11. Étape 8 — Vérification publique

Mise en place d'une page de vérification accessible publiquement.

**Fonctionnement :**

- Un utilisateur scanne le QR code d'un document.
- Il est redirigé vers la page de vérification publique.
- L'application affiche si la mission est **valide**, **annulée** ou **invalide**.
- Les informations affichées sont limitées aux données publiques et sécurisées.
- Les identifiants internes de la base de données et le `verification_token` ne doivent pas être exposés directement.

---

## 12. Étape 9 — Recherche et statistiques

Développement des endpoints et des pages de statistiques.

### Architecture et rôles utilisateur

L'architecture distingue les routes administrateur et les routes fonctionnaire :

- Routes administrateur : protégées par Sanctum et par un contrôle de modèle `User`.
- Routes fonctionnaire : protégées par Sanctum et par un contrôle de modèle `Employee`.
- Les missions fonctionnaire sont filtrées par `employee_id` uniquement, afin d'éviter qu'un chauffeur voie les missions des autres participants via `driver_id`.

**Par véhicule :**

- Missions ce mois.
- Missions cette année.
- Missions entre deux dates.

**Par employé :**

- Missions ce mois.
- Missions cette année.
- Missions entre deux dates.

**Par missions (global) :**

- Total des missions ce mois.
- Total des missions cette année.
- Total des missions entre deux dates.
- Filtrage par véhicule, employé, destination, statut ou date.

**Dashboard :**

- Cartes récapitulatives avec les chiffres clés.
- Graphiques ou tableaux simples si nécessaire.

---

## 13. Étape 10 — Frontend React

Organisation recommandée de l'arborescence React :

```text
src/
├── api/
├── components/
├── pages/
│   ├── vehicles/
│   ├── employees/
│   ├── missions/
│   ├── dashboard/
│   └── verify/
```

**Pages principales à développer :**

- **Login** : authentification de l'administrateur.
- **Employee Login** : authentification fonctionnaire par PPR.
- **Mes missions** : liste personnelle des missions du fonctionnaire.
- **Mission details fonctionnaire** : détail en lecture seule avec téléchargement PDF autorisé.
- **Dashboard** : vue d'ensemble avec statistiques.
- **Véhicules** : liste, création, modification, détails.
- **Employés** : liste, création, modification, détails.
- **Missions** : liste, création, détails.
- **Vérification publique** : page accessible sans authentification.

---

## 14. Étape 11 — Tests

Ordre de validation recommandé :

1. Test de connexion (login).
2. Test du CRUD véhicules.
3. Test du CRUD employés.
4. Test de création de mission avec l'option « Lui-même ».
5. Test de création de mission avec un chauffeur sélectionné.
6. Vérification que la seconde mission chauffeur est créée automatiquement.
7. Test de génération du PDF.
8. Test du code-barres.
9. Test du QR code et de la vérification publique.
10. Test des statistiques par véhicule.
11. Test des statistiques par employé.
12. Test des statistiques globales des missions.
13. Test de connexion fonctionnaire avec PPR et mot de passe initial.
14. Test de refus de connexion fonctionnaire avec mauvais mot de passe.
15. Test de consultation des missions personnelles du fonctionnaire.
16. Test d'interdiction d'accès à une mission appartenant à un autre fonctionnaire.
17. Test de téléchargement PDF autorisé uniquement pour une mission personnelle.
18. Test de refus d'accès fonctionnaire aux routes admin : dashboard, véhicules, employés, statistiques et CRUD missions.

---

## 15. Étape 12 — Priorité de développement

Ordre recommandé pour construire l'application :

1. Mettre à jour la documentation (mission_order.md, readme_step.md).
2. Mettre à jour la structure de la base de données (migrations, relations).
3. Développer le backend des véhicules (CRUD, API).
4. Développer le backend des employés (CRUD, API).
5. Développer le backend des missions (CRUD, API).
6. Ajouter la logique de création automatique de mission chauffeur.
7. Construire les pages React des véhicules.
8. Construire les pages React des employés.
9. Construire les pages React des missions (liste, création, détails).
10. Ajouter la génération et le téléchargement du PDF.
11. Ajouter la vérification par QR code.
12. Ajouter le tableau de bord des statistiques.
13. Tests finaux et corrections.

---

## 16. Résultat attendu

À l'issue du développement, l'administrateur doit pouvoir :

- Gérer le parc automobile (véhicules).
- Gérer le personnel administratif (employés / fonctionnaires).
- Créer des ordres de mission complets en sélectionnant l'employé, le véhicule et le conducteur.
- Générer automatiquement une mission pour le chauffeur lorsque celui-ci est désigné.
- Télécharger un PDF officiel pour chaque mission.
- Vérifier l'authenticité des documents grâce au QR code.
- Effectuer des recherches avancées sur les missions.
- Consulter des statistiques par véhicule, par employé et par période.

L'application devient ainsi un outil administratif complet, sécurisé et centralisé pour la gestion des ordres de mission au sein de la commune.
