# Filament Welcome and Shop Demo Gap Analysis

Derniere mise a jour : 2026-06-16

Ce document sert de base de decoupage pour de futures user stories. Il compare l'etat actuel de LumineAdminBundle avec les capacites visibles dans :

- `https://demo.filamentphp.com/` ;
- `https://demo.filamentphp.com/shop`.

Il complete `.codex/filament-hr-gap-analysis.md`. Les sujets deja identifies dans l'analyse HR ne sont pas redetailles lorsqu'ils sont identiques, sauf quand les pages Welcome ou Shop montrent un angle produit supplementaire.

## Contexte observe

La page Welcome est une page custom qui inventorie les fonctionnalites de la demo Filament. Elle liste notamment : tables et colonnes, formulaires, filtres, table actions, infolists, page/header actions, navigation/pages.

Le domaine Shop expose principalement :

- un dashboard Shop avec filtres de widgets : `Start date`, `End date`, `Order status`, `Product category` ;
- des ressources `Products`, `Orders`, `Customers`, `Brands`, `Product Categories` ;
- des badges de navigation live : `Products 5`, `Orders 158` ;
- des tables avec stats en haut, tabs, groupement, summaries, colonnes toggleables, filtres, actions conditionnelles et pagination configurable ;
- des formulaires complexes avec media uploads, wizard, repeater/table repeater, inline create et associations ;
- des actions page/header comme import, export, replicate, delete ;
- des workflows ecommerce : show/hide product/category, ship/cancel/deliver/process order, send email customer, visit website brand.

## Capacites deja largement couvertes par LumineAdminBundle

- CRUD genere depuis des resources.
- Navigation groupes/liens/badges.
- Dashboard avec stats, charts et table widgets.
- Recherche globale.
- Recherche, tri, pagination et filtres de base.
- Champs principaux, y compris money, boolean, datetime, relation, image/file, rich text, slug, key-value.
- `Section`, `Tabs`, `Wizard`.
- Bulk actions, row actions, modal actions.
- Import CSV, export CSV/XLSX.
- Relation managers.
- Soft delete restore.
- Dark mode, i18n, Tailwind/Symfony UX integration.

## P0 - Indispensable pour reproduire Welcome + Shop

### 1. Pages admin custom

La page Welcome est une page admin non-CRUD, visible dans la navigation et capable de rendre un contenu riche de type catalogue de fonctionnalites.

Pistes d'US :

- Ajouter une API publique de page admin custom.
- Gerer route, titre, icon, navigation group, ordre, badge et security.
- Autoriser un rendu Twig controle par l'application.
- Ajouter une page demo custom qui expose le catalogue des features LumineAdminBundle.

### 2. Dashboard widgets avec filtres partages

Le dashboard Shop expose des filtres globaux (`Start date`, `End date`, `Order status`, `Product category`) qui pilotent les widgets.

Pistes d'US :

- Ajouter une API `configureFilters()` sur `AbstractDashboard`.
- Passer l'etat des filtres aux callbacks des widgets.
- Persister l'etat en URL.
- Couvrir stats, charts et table widgets avec les memes filtres.

### 3. Resource table stats / widgets au-dessus des listes

Les pages `Products` et `Orders` affichent des indicateurs en haut de liste : `Total Products`, `Product Inventory`, `Average price`, `Orders`, `Open orders`, `Average price`.

Pistes d'US :

- Ajouter des widgets de page resource/list.
- Reutiliser `StatsCard` ou creer une API de `ResourceWidget`.
- Permettre des widgets filtres par tab/search/filter actif lorsque pertinent.
- Documenter la difference entre dashboard widgets et resource widgets.

### 4. Query builder filter

La page Products expose un filtre `Query builder` avec ajout de regles, OR condition et choix de champs.

Pistes d'US :

- Ajouter un filtre avance de type query builder.
- Supporter au minimum champs scalaires, boolean, dates, nombres, relations simples et conditions AND/OR.
- Generer des expressions Doctrine securisees, sans exposer de DQL arbitraire.
- Encadrer fortement l'API publique pour eviter une abstraction trop large.

### 5. Table grouping

La table Orders peut etre groupee par `Order date`, avec direction ascendante/descendante.

Pistes d'US :

- Ajouter une API `groupable()` sur les champs ou `configureTableGroups()`.
- Supporter groupement par date, enum/status, relation simple.
- Definir le comportement avec pagination, tri, summaries, export et tabs.

### 6. Table summaries

Orders affiche des sommes de `Total price` et `Shipping cost` pour la page courante et toutes les commandes filtrees.

Pistes d'US :

- Reprendre le besoin P0 de l'analyse HR sur les summaries.
- Prioriser `sum` sur `MoneyField` et `NumberField` car Shop l'utilise fortement.
- Formater les resultats via le champ source.

### 7. Actions conditionnelles de workflow

Orders affiche `Ship`, `Cancel`, `Deliver`, `Process` selon le statut. Products/Categories affichent `Show` ou `Hide`. Brands affiche `Toggle visibility`.

Pistes d'US :

- Ajouter actions record-level conditionnelles avec `visibleWhen()` et `disabledWhen()`.
- Enforcer les conditions cote serveur.
- Fournir des helpers pour workflows simples enum/status.
- Ajouter tests fonctionnels sur transitions invalides.

### 8. Action groups

Products groupe plusieurs actions dans un menu `...` : `Hide`, `Adjust price`, `Adjust stock`, `Delete`.

Pistes d'US :

- Ajouter un conteneur `ActionGroup`.
- Supporter label/icon/couleur du groupe.
- Gerer accessibilite clavier, responsive et ordre des actions.
- Reutiliser pour row actions, bulk actions et page actions si possible.

### 9. Slide-over modals

Orders utilise des panneaux plein hauteur pour `Ship` et certaines actions.

Pistes d'US :

- Etendre `ModalAction` avec un mode `slideOver()`.
- Gerer largeur, header, footer, focus trap, escape/backdrop et scroll.
- Ajouter action footer supplementaire, par exemple `Ship & notify`.

### 10. Extra modal footer actions

La page Welcome signale des boutons supplementaires dans les modales, par exemple `Ship & notify`.

Pistes d'US :

- Ajouter une API d'actions secondaires dans les modales.
- Permettre chaque bouton de partager ou non le meme formulaire.
- Definir les redirections/flash selon le bouton soumis.

### 11. Inline create dans les selects relationnels

Orders permet de creer un customer depuis le select Customer avec une action `+`.

Pistes d'US :

- Ajouter `RelationField::allowCreate()` ou equivalent.
- Ouvrir un formulaire modal minimal pour creer la relation.
- Recharger la valeur creee et la selectionner automatiquement.
- Gerer authorization `canCreate()` de la resource cible.

### 12. Media upload multiple avec reordering

Products utilise des media uploads multiples avec drag/drop, fichiers existants, remove/retry/upload et reordering.

Pistes d'US :

- Ajouter support multi-upload a `FileField`/`ImageField` ou un champ dedie `MediaField`.
- Supporter plusieurs fichiers, previews, ordre, suppression d'orphelins et limites MIME/taille.
- Decider si l'integration reste stockage simple ou supporte une bibliotheque externe.
- Documenter le modele de donnees attendu.

### 13. Repeater / table repeater pour order items

Orders create/edit utilise un wizard avec un tableau d'items : product, quantity, unit price, add to order items.

Pistes d'US :

- Ajouter un `RepeaterField` table-oriented ou enrichir `CollectionField`.
- Supporter lignes existantes, ajout, suppression, validation par ligne et total/calculs.
- Supporter relation `OneToMany` editable proprement.

### 14. Replicate action

Order edit expose une action header `Replicate`.

Pistes d'US :

- Ajouter `ReplicateAction`.
- Permettre de choisir les champs copiables et relations copiables.
- Fournir hooks avant/apres duplication.
- Gerer redirection vers edit du clone ou liste.

### 15. Force delete et soft-delete complet

La page Welcome indique que Orders expose `Restore` et `Force Delete` dans le header edit, avec `TrashedFilter`.

Pistes d'US :

- Ajouter `ForceDeleteAction` et bulk equivalent.
- Completer les hooks `canForceDelete`, `canRestore`, roles dedies.
- Harmoniser filtre trashed, restore et delete definitif.

## P1 - Pour atteindre le niveau de polish Shop

### 16. Drag-and-drop reordering de records

Brands signale le reordering drag-and-drop des lignes.

Pistes d'US :

- Ajouter une API `reorderable(field: 'position')`.
- Fournir endpoint CSRF pour persister l'ordre.
- Desactiver ou definir clairement l'interaction avec pagination, filters et sort.

### 17. Copyable columns

Welcome signale les colonnes copyable, notamment les emails Employees.

Pistes d'US :

- Ajouter `copyable()` sur les fields de table.
- Integrer Stimulus clipboard et feedback toast.
- Supporter valeur affichee vs valeur copiee.

### 18. Tooltips sur actions

Brands signale les tooltips sur actions icones.

Pistes d'US :

- Ajouter `tooltip()` sur actions.
- Assurer rendu accessible via `aria-label`/`title`.
- Verifier mobile/touch.

### 19. URL actions externes

Brands affiche `Visit website`, qui ouvre l'URL du record.

Pistes d'US :

- Etendre `RowAction` avec URL externe directe et target configurable.
- Gerer sanitation/validation des URLs.
- Documenter la difference route Symfony vs URL absolue.

### 20. Modal icon, couleur et contenu de confirmation custom

Products affiche des modales d'action avec icon/couleur custom ; Projects signale confirmations custom.

Pistes d'US :

- Ajouter `modalIcon()`, `modalColor()`, `modalHeading()`, `modalDescription()`.
- Ajouter confirmation custom sur toute action destructive ou workflow.
- Garder des defaults coherents pour delete/bulk delete.

### 21. Lifecycle hooks d'actions

Welcome indique des hooks de cycle de vie, par exemple Expenses valide `total > 0` avant submit.

Pistes d'US :

- Ajouter hooks `before()`, `after()`, `validateUsing()` ou equivalent sur actions.
- Permettre d'interrompre l'action avec message utilisateur.
- Couvrir exceptions, transactions Doctrine et rollback.

### 22. Badges dynamiques sur actions

Welcome mentionne un badge dynamique sur l'action `Leave Requests`.

Pistes d'US :

- Ajouter `badge()` / `badgeColor()` sur actions.
- Accepter valeur statique ou callback Doctrine/record.
- Mettre en cache prudemment pour eviter N+1.

### 23. Sub-navigation de resource

Welcome signale des tabs de resource, par exemple Posts `View`, `Edit`, `Comments`.

Pistes d'US :

- Ajouter sous-navigation par resource.
- Relier pages show/edit/custom/relation managers.
- Gerer breadcrumbs et etat actif.

### 24. Manage records en modal sur une seule page

Welcome signale Authors : create/edit/delete sans quitter la liste.

Pistes d'US :

- Ajouter un mode resource simple/modal.
- Permettre create/edit/delete en modales depuis la liste.
- Reutiliser le formulaire resource existant.

### 25. Infolist modal / slide-over read-only

Welcome signale `View profile` comme infolist slide-over.

Pistes d'US :

- Combiner action row + infolist/detail read-only dans modal/slide-over.
- Reutiliser le futur `configureInfolist()`.
- Gerer record authorization et chargement paresseux.

### 26. Keyboard shortcuts pour actions

Welcome mentionne `Cmd+Shift+P` pour quick-publish.

Pistes d'US :

- Ajouter `shortcut()` sur actions de page/detail.
- Implementer via Stimulus avec nettoyage dans `disconnect()`.
- Eviter conflits navigateur et documenter les limites.

### 27. Filters above content / layout de filtres

Products utilise une barre de filtres collapsible au-dessus de la table.

Pistes d'US :

- Ajouter des modes d'affichage des filtres : inline, collapsible panel, above content.
- Garder etat URL et badge de nombre actif.
- Verifier responsive.

### 28. Ternary filter

Welcome distingue un filtre ternaire pour boolean : oui/non/tous.

Pistes d'US :

- Verifier si `BooleanFilter` actuel couvre exactement ce besoin.
- Si besoin, ajouter `TernaryFilter` avec libelles configurables.
- Documenter difference avec `BooleanFilter`.

### 29. Import/export en header actions

Shop categories expose `Import product categories`; Brands expose `Export brands`.

Pistes d'US :

- Permettre placement header/page des actions import/export.
- Customiser label/icon/couleur.
- Garder endpoints actuels pour BC.

### 30. Form field descriptions/help text riches

Products affiche des textes d'aide : `Customers won't see this price`, explication du security stock, description de visibility.

Pistes d'US :

- Ajouter `help()` / `hint()` / `description()` sur fields.
- Rendre en form sans impacter index/detail.
- Documenter difference avec `Section` description.

## P2 - Fonctionnalites plus larges exposees par Welcome

### 31. Builder blocks

Welcome signale Projects avec builder blocks (`Plan` tab, milestones, task groups).

Pistes d'US :

- Etudier un champ `BuilderField` distinct de `CollectionField`.
- Supporter plusieurs types de blocs avec schemas differents.
- Ne pas prioriser avant repeater/table repeater.

### 32. Column layouts

Welcome signale Authors avec layouts de colonnes multi-row, split et stack.

Pistes d'US :

- Ajouter des layouts de colonnes dans les tables.
- Supporter stack de champs dans une cellule.
- Garder tri/search/export coherents.

### 33. Live polling de table

Welcome signale Expenses avec auto-refresh toutes les 30 secondes.

Pistes d'US :

- Ajouter `poll(interval)` sur les listes LiveComponent.
- Preserver selection bulk, pagination, filtres et modales ouvertes.
- Ajouter tests ou garde-fous pour performance.

### 34. Rich text/media entries pour detail

Welcome signale Posts : rich text entries, media entries, formatted text, icons, badges et prose.

Pistes d'US :

- Couvrir via la future API infolist/detail.
- Ajouter entries media/rich text/icon/badge.
- Reutiliser les sanitizers existants de `RichTextField`.

### 35. Manage related records via pages dediees

Welcome signale Posts comments comme page dediee enfant.

Pistes d'US :

- Ajouter pages relationnelles dediees en plus des relation managers embeds.
- Gerer nested URLs, breadcrumbs, ownership et security.
- Ne pas confondre avec relation managers inline actuels.

## Ordre recommande de decoupage

1. Pages admin custom.
2. Dashboard filters partages.
3. Resource list widgets/stats.
4. Field help text.
5. Query builder filter.
6. Table grouping.
7. Summaries sur money/number.
8. Action API enrichie : conditions, groups, modal custom, slide-over, footer actions.
9. Relation inline create.
10. Multi-upload/reorder media.
11. Repeater/table repeater.
12. Replicate action.
13. Force delete complet.
14. Drag-and-drop reordering.
15. Sub-navigation et pages relationnelles dediees.

Les points 5 a 8 recoupent fortement l'analyse HR. Ils devraient etre traites comme des user stories transverses plutot que comme des features propres au domaine Shop.
