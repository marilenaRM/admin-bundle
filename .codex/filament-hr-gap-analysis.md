# Filament HR Demo Gap Analysis

Derniere mise a jour : 2026-06-16

Ce document sert de base de decoupage pour de futures user stories. Il compare l'etat actuel de LumineAdminBundle avec les capacites visibles dans la demo Filament HR (`https://demo.filamentphp.com/hr`) et les concepts publics Filament associes.

## Contexte

Le bundle couvre deja une base solide :

- CRUD genere, detail, create, edit, delete et soft delete restore ;
- listes LiveComponent avec recherche, tri, pagination, filtres et etat URL ;
- champs texte, email, textarea, number, money, boolean, datetime, choice, enum, relation, collection, file, image, rich text, color, password, tags, range, slug, key-value ;
- layouts `Section`, `Tabs`, `Wizard` ;
- actions CRUD, export/import, bulk actions, row actions et modal actions ;
- recherche globale ;
- dashboards avec stats, charts et table widgets ;
- relation managers ;
- navigation avec groupes, liens, separateurs et badges ;
- securite par role global, roles d'action et hooks resource/record-level.

La demo Filament HR va plus loin sur plusieurs axes : panels multiples, tables plus interactives, formulaires reactifs, actions plus unifiees, pages detail specialisees et workflows metier.

## P0 - Indispensable pour reproduire la demo HR

### 1. Multi-panels / multi-dashboards routes

Filament expose plusieurs espaces : Welcome, Shop Dashboard, HR Dashboard, Projects, Blog. LumineAdminBundle utilise actuellement un dashboard principal et un seul `route_prefix`.

Pistes d'US :

- Ajouter une API de panel admin avec prefixe de route, dashboard, navigation et ressources associees.
- Permettre plusieurs dashboards enregistres au lieu de ne rendre que le premier dashboard.
- Isoler les badges, groupes de navigation et ressources par panel.
- Documenter la strategie BC avec l'API actuelle `AbstractDashboard`.

### 2. Table tabs / scopes

La demo HR utilise des vues rapides de table : `All`, `Active`, `Inactive`, `Pending`, `Approved`, `Rejected`, `Taken`.

Pistes d'US :

- Ajouter `configureTableTabs()` ou equivalent sur `AbstractResource`.
- Supporter un label, une query callback, un badge/count optionnel et un tab actif persistant dans l'URL.
- Garantir la compatibilite avec recherche, tri, filtres, pagination, export et soft delete.

### 3. Colonnes toggleables

La demo expose un menu `Columns` permettant d'afficher/masquer des colonnes comme `Salary`, `Team color` ou `Approver`.

Pistes d'US :

- Ajouter une option `toggleable()` sur les champs affichables en index.
- Ajouter un menu de selection des colonnes dans la liste.
- Persister l'etat par ressource et utilisateur/session, avec fallback sans stockage utilisateur.
- Documenter l'impact sur export et recherche.

### 4. Actions de table plus riches et unifiees

La demo utilise des actions conditionnelles comme `Deactivate`, `Change department`, `Approve`, `Reject`, `Flag`, parfois avec formulaire, confirmation, modal ou logique metier.

Pistes d'US :

- Concevoir une API d'action unifiee couvrant header/page actions, row actions, record actions, detail actions et bulk actions.
- Ajouter `visibleWhen()`, `disabledWhen()`, `requiresConfirmation()`, `form()` et `handle()` de maniere coherente.
- Server-enforcer les permissions et conditions, pas seulement masquer l'UI.
- Remplacer progressivement les limites actuelles des `RowAction::requireRole()`.

### 5. Edition inline dans les tables

La table `Leave Requests` permet de modifier le statut directement depuis une ligne via un select.

Pistes d'US :

- Ajouter des colonnes editables inline pour select, boolean/toggle, text simple et number.
- Gerer CSRF, validation, authorization record-level et erreurs utilisateur.
- Decider si l'implementation passe par LiveComponent, Stimulus + endpoint dedie, ou une abstraction hybride.

### 6. Summaries / agregats de colonnes

La table `Leave Requests` affiche un resume `Days requested` avec somme de la page et somme globale.

Pistes d'US :

- Ajouter une API `summarize()` sur les champs numeriques ou une API dediee `TableSummary`.
- Supporter au minimum `sum`, `avg`, `min`, `max`, `count`.
- Calculer separement le resume de page et le resume de toute la requete filtree.
- Verifier les performances Doctrine sur grosses tables.

### 7. Relation select avec recherche/autocomplete AJAX

Les formulaires HR affichent des champs `Employee`, `Department`, `Project` avec placeholder `Start typing to search...`.

Pistes d'US :

- Ajouter un mode `searchable()` / `autocomplete()` sur `RelationField`.
- Fournir un endpoint de recherche securise et filtre par resource/action.
- Supporter les relations simples et le choix multiple.
- Prevoir pagination, minimum input length et rendu du label courant.

### 8. Formulaires reactifs

La demo calcule des champs comme `Days requested`, `Amount`, `Total amount` et adapte certains champs selon le contexte.

Pistes d'US :

- Ajouter une API de champs dependant d'autres champs.
- Supporter champs calcules/read-only recalcules cote serveur.
- Gerer conditions `visibleWhen`, `disabledWhen`, `requiredWhen`.
- Evaluer Symfony UX LiveComponent pour les formulaires reactifs serveur.

### 9. Detail / infolist dedie

Filament separe les formulaires des pages `View` avec des infolists : sections `Leave Details`, `Review`, repeatable entries et placeholders comme `Not approved`.

Pistes d'US :

- Ajouter `configureInfolist()` ou `configureDetail()` distinct de `configureFields()`.
- Introduire des entries detail-only : text, badge, icon, image, key-value, repeatable/table.
- Permettre sections detail avec colonnes, descriptions et placeholders.
- Garder une compatibilite avec le detail actuel base sur les fields.

### 10. Relation managers sur edit avec tabs

La page edit Employee affiche des tabs relationnels `Timesheets` et `Leave Requests` sous le formulaire.

Pistes d'US :

- Permettre d'afficher des relation managers sur edit en plus de show.
- Ajouter une sous-navigation/tabs pour relation managers.
- Supporter pagination, tri et actions dans chaque manager.
- Documenter les contraintes ownership/mappedBy.

## P1 - Pour atteindre le niveau de polish Filament

### 11. Wizard avance avec actions intermediaires

Expense utilise un wizard `Details / Line Items / Review` avec `Back`, `Next`, `Create` et actions dans les steps.

Pistes d'US :

- Renforcer `Wizard` avec validation progressive par step.
- Permettre actions specifiques dans une step.
- Gerer les champs calcules et l'etat intermediaire.

### 12. Repeater / table repeater metier

Les expense lines sont editees comme lignes structurees : description, quantite, prix unitaire, montant, date.

Pistes d'US :

- Ajouter un composant `RepeaterField` ou etendre `CollectionField` avec rendu table.
- Supporter ajout/suppression/reorder de lignes.
- Supporter calculs par ligne et total global.

### 13. Callouts / notices de formulaire

Expense affiche un bloc `Policy notice`.

Pistes d'US :

- Ajouter un composant layout `Callout` ou `Notice`.
- Supporter variantes info/warning/danger/success.
- Le rendre utilisable en formulaire et detail.

### 14. `DateField` et `TimeField` publics

La demo utilise des champs date et time separes.

Pistes d'US :

- Ajouter `DateField` et `TimeField` en plus de `DateTimeField`.
- Documenter formats, rendu index/detail et type Symfony associe.
- Ajouter tests unitaires et demo usage.

### 15. Toggle / switch field

HR affiche `Active` avec une UX de toggle.

Pistes d'US :

- Ajouter un rendu switch pour `BooleanField` ou un `ToggleField`.
- Supporter rendu form, index, detail et potentiellement inline edit.

### 16. Notification center

La demo a un panneau notifications avec etat vide `No notifications`.

Pistes d'US :

- Distinguer flash/toast ephemere et centre de notifications persistant.
- Fournir une abstraction minimale compatible Symfony.
- Decider si le stockage appartient au bundle ou a l'application.

### 17. Actions detail/header

Expense view expose `Approve`, `Reject`, `Flag` en haut de page.

Pistes d'US :

- Ajouter actions de page detail et edit.
- Supporter formulaire/modal/confirmation et authorization record-level.
- Reutiliser l'API d'action unifiee du P0 si elle existe.

### 18. Selecteur per-page utilisateur

Filament expose `5 / 10 / 25 / 50` sur les tables.

Pistes d'US :

- Verifier l'etat reel de la pagination configurable dans LumineAdminBundle.
- Ajouter un selecteur UI si absent.
- Persister la valeur dans l'URL ou dans une preference par resource.

### 19. Clickable rows / record URL natif

Dans HR, les lignes/cellules menent naturellement au record.

Pistes d'US :

- Ajouter une API `recordUrl()` ou `clickableRows()`.
- Garder les actions explicites accessibles clavier/screen reader.
- Eviter les conflits avec checkboxes bulk et actions inline.

### 20. `Create & create another`

Les formulaires Filament proposent `Create` et `Create & create another`.

Pistes d'US :

- Ajouter une action secondaire de creation qui persiste puis revient sur le formulaire vide.
- Conserver les messages flash et la validation actuelle.
- Documenter le comportement pour les resources avec valeurs par defaut.

## P2 - Plus large que HR mais utile pour parite Filament

### 21. Custom pages dans un panel

Filament supporte des pages non-CRUD dans la navigation.

Pistes d'US :

- Ajouter une API de pages admin custom.
- Gerer route, label, icon, navigation group et security.
- Fournir un exemple demo type reporting ou welcome page.

### 22. Clusters / sous-navigation de domaine

Pour regrouper HR, Shop, Blog ou Projects au-dela de simples groupes sidebar.

Pistes d'US :

- Modeliser des clusters comme regroupements de resources/pages.
- Definir leurs routes, breadcrumbs et navigation.
- Verifier la compatibilite avec multi-panels.

### 23. Force delete / restore / trashed parity

Le bundle supporte soft delete et restore, mais pas une parite complete avec force delete et actions bulk associees.

Pistes d'US :

- Ajouter `ForceDeleteAction` et `BulkForceDeleteAction`.
- Ajouter hooks et roles dedies.
- Documenter les risques destructifs et les garanties CSRF.

### 24. Generateur plus puissant

Filament peut generer forms/tables depuis le modele.

Pistes d'US :

- Enrichir `make:admin:resource` avec introspection Doctrine.
- Generer champs, filtres et relations de base.
- Optionnellement generer fixtures/demo ou tests skeleton.

### 25. Demo metier HR

Une vraie parite HR necessite des ressources et donnees metier dediees.

Pistes d'US :

- Ajouter entites demo `Employee`, `Department`, `LeaveRequest`, `Expense`, `ExpenseLine`, `Timesheet`, probablement `Project`.
- Ajouter resources admin correspondantes avec navigation HR.
- Ajouter fixtures realistes et smoke tests.
- Utiliser cette demo comme contrat d'integration pour les features ci-dessus.

## Ordre recommande de decoupage

1. Table tabs/scopes.
2. Selecteur de colonnes toggleables.
3. Selecteur per-page et clickable rows si absents.
4. Actions unifiees avec conditions, confirmations et actions detail/header.
5. Relation autocomplete.
6. Summaries de colonnes.
7. Detail/infolist dedie.
8. Formulaires reactifs.
9. Repeater/table repeater.
10. Multi-panels et demo HR complete.

L'ordre met d'abord les ameliorations localisees et reviewables dans les tables, puis les abstractions plus structurantes. Le multi-panel est garde plus tard car il touche routes, registry, navigation, dashboards et documentation publique.
