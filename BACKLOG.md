# LumineAdminBundle Backlog

Derniere mise a jour : 2026-07-17 (**lot BKL-271/272/273 livré via /orchestrate-us** : BKL-273 ModalAction `TooltipActionInterface` (#321) · BKL-272 12 locales dont `ar` RTL (#322) · BKL-271 contraintes SF8-ready + fixes de dépréciation + job CI PHP-8.4/SF-8.0 (#323, ⚠️ SF8 exige PHP 8.4 — support conditionnel, min PHP maintenu à >=8.3) ; BKL-276 livré 2026-07-16 (dashboards traduisibles domaine `messages`) ; **reste ouvert : lot « release 0.1.0 » BKL-269 + BKL-270**)

Ce fichier est la source de suivi operationnelle courante. Il liste les travaux actionnables issus de l'audit mainteneur et de l'etat reel du code.

Les fichiers archives/historiques (`docs/internal/archive/BACKLOG-BUNDLE.md`, `docs/internal/archive/BACKLOG-DEMO.md`, `docs/internal/archive/Backlog.html`) sont conserves pour comprendre l'origine des fonctionnalites, mais ils ne doivent plus etre utilises comme source de verite de l'etat courant.

## À faire — 2026-06-30

123 items — 121 ✅ · **2 ouverts** (**lot « release 0.1.0 »** : BKL-269 [release/P1] LICENSE + branding → BKL-270 [release/P1] tag + Packagist + recipe · ⚠️ étapes publiques = confirmation humaine) · **DEC-017 « ORM-agnostique » CLÔTURÉ** : BKL-264 (#312 boot sans `doctrine/orm`) + BKL-265 (#313 critères de filtre neutres) + **BKL-266 livré 2026-07-13** (Export/Import/GlobalSearch/Autocomplete + liste réellement fonctionnels hors Doctrine, branche `feat/bkl-266-agnostic-list-export-search`) · lot « finition vitrine démo » COMPLET : **BKL-259→263 livrés 2026-07-09** · lot « alignement EasyAdmin 5 » BKL-252→258 livré (PR #293–#299)

| Priorité | ID | Sujet |
|---|---|---|
| i18n P4 ✅ | [BKL-276](#bkl-276---i18np4-dashboard--gettitlegetsubtitle-traduisibles-côté-app-domaine-messages) | Dashboard — `getTitle()`/`getSubtitle()` traduisibles côté app (domaine `messages`) : préfixes `nav.`/`dashboard.` inchangés, littéraux verbatim, 3 dashboards démo localisés en/fr (livré 2026-07-16) |
| release P1 | [BKL-269](#bkl-269---releasep1-préparation-open-source--license-mit--branding-readme--métadonnées-composer) | **Lot « release 0.1.0 »** — fichier `LICENSE` MIT manquant (badge README = lien mort) + branding README (titre « AdminBundle » pré-rename) + métadonnées composer.json pour la fiche Packagist |
| release P1 | [BKL-270](#bkl-270---releasep1-release-v010--tag-semver--release-github--publication-packagist--recipe-flex) | **Lot « release 0.1.0 »** — premier tag `v0.1.0` + release GitHub + section CHANGELOG + publication Packagist + soumission recipe Flex à recipes-contrib |
| infra P2 ✅ | [BKL-271](#bkl-271---infrap2-compatibilité-symfony-8) | Contraintes SF8-ready (`^6.4\|^7.0\|^8.0`, min PHP maintenu >=8.3) + 6 fixes de dépréciation + job CI PHP-8.4/SF-8.0 ; ⚠️ SF8 exige PHP 8.4 → support conditionnel, non validable sur le conteneur 8.3 (#323, livré 2026-07-17) |
| i18n P3 ✅ | [BKL-272](#bkl-272---i18np3-locales-du-bundle--parité-easyadmin-20-locales) | 12 locales ajoutées (`ar` RTL + cs/da/el/fi/hu/ja/ko/ru/tr/uk/zh_CN), 212 clés chacune, parité garantie par `LocaleParityTest` ; origine machine documentée dans CONTRIBUTING (#322, livré 2026-07-17) |
| feature P4 ✅ | [BKL-273](#bkl-273---featurep4-modalaction--implémenter-tooltipactioninterface-withtooltip-no-op-silencieux) | `ModalAction` implémente `TooltipActionInterface` via `TooltipActionTrait` + démo OrderResource + fix bug `|trans` tooltip modal préexistant (#321, livré 2026-07-17) |
| infra P3 ✅ | [BKL-275](#bkl-275---infrap3-couture-genericdataquery-pour-resources-non-doctrine-dans-une-app-doctrine--migrer-weather-hors-du-side-channel) | Couture `GenericDataQuery` pour resources non-Doctrine dans une app Doctrine — routage per-resource via `isTransient()`, promotion d'`InMemoryCriteriaEvaluator` en API publique, migration Weather hors du side-channel `setWeatherCriteria`/QB vide (livré 2026-07-16) |
| demo P3 ✅ | [BKL-274](#bkl-274---demop3-weather--brancher-le-weatherdataprovider-sur-une-vraie-api-météo-open-meteo) | Weather — brancher le `WeatherDataProvider` sur une vraie API météo (Open-Meteo, sans clé) : 2ᵉ `DataProviderInterface` réel (HTTP), cache + fallback déterministe, tests sans réseau (dépend de BKL-275 ✅ — débloqué) (livré 2026-07-16) |
| infra P2 ✅ | [BKL-264](#bkl-264---infrap2-dec-017-suite--le-conteneur-doit-démarrer-sans-doctrineorm) | **DEC-017 (suite)** — le conteneur démarre sans `doctrine/orm` : 8 services découplés d'`EntityManagerInterface` (4 cœur → EM optionnel + `DataProviderInterface`, 4 extras Doctrine conditionnels) + Maker gated + test de boot sans Doctrine (PR #312) |
| infra P3 ✅ | [BKL-265](#bkl-265---infrap3-abstraire-les-8-filtres-hors-de-doctrinedataquery--critères-neutres) | Abstraire les 8 filtres hors de `DoctrineDataQuery` — modèle de critères neutre (`Criteria\Expression`) sur `DataQueryInterface::where()`, traduction DQL centralisée, provider in-memory (PR #313) |
| infra P3 ✅ | [BKL-266](#bkl-266---infrap3-dec-017-suite--exportimportglobalsearchautocomplete--liste-réellement-agnostiques) | **DEC-017 (suite) — clôt l'arc** — Export/Import/GlobalSearch/Autocomplete **+ la liste** réellement fonctionnels hors Doctrine via `DataProviderInterface`/`GenericDataQuery` (livré 2026-07-13) |
| infra P4 ✅ | [BKL-267](#bkl-267---infrap4-review-debt-autocomplete-agnostique--restreindre-lallowlist-aux-champs-texte) | [review-debt BKL-266] Autocomplete agnostique : allowlist restreinte aux champs texte via `ResourceMetadataInterface::isTextSearchable()` (parité chemin Doctrine) (PR #315) |
| infra P4 ✅ | [BKL-268](#bkl-268---infrap4-review-debt-extraire-buildgenericdataquery-dans-abstractresource-dry-listeexport) | [review-debt BKL-266] Extraire `buildGenericDataQuery` dans `AbstractResource` (DRY liste/export) — test de caractérisation d'abord (PR #316) |
| demo P2 ✅ | [BKL-259](#bkl-259---demop2-démontrer-les-permissions-au-niveau-champ-setpermission-dans-la-démo) | Démontrer les permissions au niveau champ (`setPermission`) dans la démo + fixtures de rôles (PR #301) |
| demo P3 ✅ | [BKL-260](#bkl-260---demop3-hooks-de-cycle-de-vie-des-actions-before-after--badge-coloré--notifications) | Hooks de cycle de vie des actions (`before`/`after`) + badge coloré + notifications depuis la démo (PR #303) |
| design P3 ✅ | [BKL-261](#bkl-261---designp3-passe-de-design-de-ladmin-via-frontend-design) | Passe de design de l'admin via `/frontend-design` — palette neutre « ink » (PR #308) |
| chore P3 ✅ | [BKL-262](#bkl-262---chorep3-passer-twig-declass-sur-le-bundle-et-lapp-de-démo) | Passer `/twig-declass` sur le bundle et l'app de démo (PR #300) |
| demo P2 ✅ | [BKL-263](#bkl-263---demop2-weather--fixtures-enrichies--graphiques-du-dashboard) | Weather — fixtures enrichies + graphiques du dashboard (PR #302) |
| feature P2 ✅ | [BKL-252](#bkl-252---featurep2-alignement-ea5--fields-triviaux-manquants-url-telephone-percent-hidden-id) | Alignement EA5 — fields triviaux manquants (Url, Telephone, Percent, Hidden, Id) |
| feature P2 ✅ | [BKL-253](#bkl-253---featurep2-alignement-ea5--fields-intl-country-currency-language-locale-timezone) | Alignement EA5 — fields Intl (Country, Currency, Language, Locale, Timezone) |
| feature P3 ✅ | [BKL-254](#bkl-254---featurep3-alignement-ea5--fields-riches-codeeditor-avatar-array) | Alignement EA5 — fields riches (CodeEditor, Avatar, Array) |
| i18n P2 ✅ | [BKL-255](#bkl-255---i18np2-alignement-ea5--locales-du-bundle-au-delà-de-enfr) | Alignement EA5 — locales du bundle au-delà de EN/FR |
| feature P3 ✅ | [BKL-256](#bkl-256---featurep3-alignement-ea5--form-theme-admin-pour-formulaires-symfony-arbitraires) | Alignement EA5 — form theme admin pour formulaires Symfony arbitraires |
| ux P3 ✅ | [BKL-257](#bkl-257---uxp3-alignement-ea5--split-buttons-sur-actiongroup) | Alignement EA5 — split buttons sur `ActionGroup` |
| ux P3 ✅ | [BKL-258](#bkl-258---uxp3-alignement-ea5--support-rtl) | Alignement EA5 — support RTL |
| demo P2 ✅ | [BKL-251](#bkl-251---demop2-page-de-comparaison-lumineadminbundle-vs-easyadminbundle-5) | Page de comparaison LumineAdminBundle vs EasyAdminBundle 5 |
| demo P3 ✅ | [BKL-250](#bkl-250---demop3-fixtures-démo-évolutives--dates-relatives--catalogue-produits-étoffé) | Fixtures démo évolutives : dates relatives + catalogue produits étoffé |
| demo P3 ✅ | [BKL-244](#bkl-244---demop3-démontrer-filterlayout-non-défaut-collapsiblepanel--abovecontent) | Démontrer les `FilterLayout` non-défaut (`CollapsiblePanel` / `AboveContent`) |
| feature P2 ✅ | [BKL-242](#bkl-242---featurep2-peupler-getshowcasedfeatures-sur-les-resources-de-la-démo) | Peupler `getShowcasedFeatures()` sur les resources de la démo |
| feature P2 ✅ | [BKL-241](#bkl-241---featurep2-mécanisme-dencart--fonctionnalités-démontrées--par-page) | Mécanisme d'encart « Fonctionnalités démontrées » par page |
| review-debt P3 ✅ | [BKL-240](#bkl-240---review-debtp3-employeetablesummarytest--pagetotal-aggregation-paths-non-distingués) | `EmployeeTableSummaryTest` — page/total aggregation paths non distingués |
| feature P3 ✅ | [BKL-239](#bkl-239---featurep3-abstractfield--badges-avec-icône-par-valeur-iconsarray-map-en-complément-de-colors) | `AbstractField` — badges avec icône par valeur (`icons(array $map)`), en complément de `colors()` |
| demo P3 ✅ | [BKL-238](#bkl-238---demop3-hrdashboard--configurefilters-manquant-capability-dashboardfilter-démontrée-sur-un-seul-dashboard) | `HrDashboard` — `configureFilters()` manquant, capability `DashboardFilter` démontrée sur un seul dashboard |
| demo P3 ✅ | [BKL-237](#bkl-237---demop3-employeeresource--démonstration-de-tablesummary-ligne-de-total-sur-salary) | `EmployeeResource` — démonstration de `TableSummary` (ligne de total) sur `salary` |
| demo P2 ✅ | [BKL-236](#bkl-236---demop2-orderresource--configuretabletabs-par-statut-aligné-avec-le-tablegroup-existant) | `OrderResource` — `configureTableTabs()` par statut, aligné avec le `TableGroup` existant |
| demo P2 ✅ | [BKL-235](#bkl-235---demop2-orderresource--configurelistwidgets-stats-cards-manquantes-sur-la-resource-phare-du-domaine-shop) | `OrderResource` — `configureListWidgets()` (stats cards) manquantes sur la resource phare du domaine Shop |
| demo P3 ✅ | [BKL-232](#bkl-232---demop3-fixtures-produits--appliquer-une-remise-via-applydiscount-sur-au-moins-deux-produits) | Fixtures produits — appliquer une remise via `applyDiscount()` sur au moins deux produits |
| demo P2 ✅ | [BKL-234](#bkl-234---demp2-fixtures-articles--published_at-réparti-sur-12-mois-glissants-pour-le-linechart) | Fixtures articles — `published_at` réparti sur 12 mois glissants pour le LineChart |
| demo P2 ✅ | [BKL-233](#bkl-233---demp2-appdashboard--serviceawarewidget-métier--palette-couleurs-cohérente-des-charts) | `AppDashboard` — `ServiceAwareWidget` métier + palette couleurs cohérente |
| demo P2 ✅ | [BKL-231](#bkl-231---demp2-hrdashboard--enrichissement-des-widgets-demandes-de-congés-et-embauches-récentes) | `HrDashboard` — enrichissement des widgets (demandes de congés + embauches récentes) |
| feature P2 ✅ | [BKL-230](#bkl-230---featurep2-abstractdashboard--titre-et-sous-titre-personnalisables-par-dashboard) | `AbstractDashboard` — titre et sous-titre personnalisables par dashboard |
| bug P2 ✅ | [BKL-228](#bkl-228---bugp2-dashboard-e-commerce--lignes-de-la-liste-dernières-commandes-non-cliquables) | Dashboard e-commerce — lignes "Dernières commandes" non cliquables |
| demo P2 ✅ | [BKL-229](#bkl-229---demop2-demo-dto--domaine-météo-avec-dataproviderinterface-custom-sans-doctrine) | Demo DTO — domaine "Météo" avec `DataProviderInterface` custom (sans Doctrine) |
| feature P3 ✅ | [BKL-226](#bkl-226---featurep3-navigationdashboard--lien-vers-un-dashboard-dans-configurnavigation) | `NavigationDashboard` — lien type-safe vers un dashboard dans `configureNavigation()` |
| feature P3 ✅ | [BKL-227](#bkl-227---featurep3-navigationgroup-collapsible--groupes-sidebar-ouvrablesformables-au-clic) | `NavigationGroup` collapsible — groupes sidebar ouvrables/fermables au clic |
| feature P2 ✅ | [BKL-221](#bkl-221---featurep2-widgets-extensibles--gettemplate--resolvablewidgetinterface) | Widgets extensibles — `getTemplate()` + `ResolvableWidgetInterface` |
| feature P3 ✅ | [BKL-222](#bkl-222---featurep3-widgets-extensibles--injection-de-services-dans-configurewidgets) | Widgets extensibles — injection de services dans `configureWidgets()` |
| arch P1 ✅ | [BKL-213](#bkl-213---archp1-agnosticisme-orm--adr--définition-des-trois-interfaces) | Agnosticisme ORM — ADR + définition des trois interfaces |
| arch P1 ✅ | [BKL-214](#bkl-214---archp1-agnosticisme-orm--migrer-filterinterface-vers-dataqueryinterface) | Agnosticisme ORM — migrer `FilterInterface` vers `DataQueryInterface` |
| arch P1 ✅ | [BKL-215](#bkl-215---archp1-agnosticisme-orm--migrer-abstractresource--resourcelistcomponent--admincontroller) | Agnosticisme ORM — migrer `AbstractResource` + `ResourceListComponent` + `AdminController` |
| arch P2 ✅ | [BKL-216](#bkl-216---archp2-agnosticisme-orm--migrer-widgets--bulkaction--modalaction--relationmanager) | Agnosticisme ORM — migrer widgets, `BulkAction`, `ModalAction`, `RelationManager` |
| arch P2 ✅ | [BKL-217](#bkl-217---archp2-agnosticisme-orm--rendre-doctrineorm-optionnel-dans-composerjson) | Agnosticisme ORM — rendre `doctrine/orm` optionnel dans `composer.json` |
| arch P2 ✅ | [BKL-218](#bkl-218---archp2-agnosticisme-orm--tests--documentation) | Agnosticisme ORM — tests + documentation |
| perf P2 ✅ | [BKL-220](#bkl-220---perfp2-lazy-loading-des-stimulus-controllers) | Lazy-loading des Stimulus controllers (`stimulusFetch: 'lazy'`) |
| bug P2  ✅ | [BKL-212](#bkl-212---bugp2-dirty-form--boutons-submit-non-disabled-dans-le-html-initial) | dirty-form — boutons submit non `disabled` dans le HTML initial (test fonctionnel échoue) |
| debt P2 ✅ | [BKL-211](#bkl-211---debtp2-e2e-private--locked-product--access-control) | E2E : PrivateProduct / LockedProduct — contrôle d'accès et rôles |
| debt P2 ✅ | [BKL-210](#bkl-210---debtp2-e2e-inline-create--autocomplete) | E2E : Inline create — autocomplete avec création à la volée |
| debt P2 ✅ | [BKL-209](#bkl-209---debtp2-e2e-global-search--navigation-cross-resource) | E2E : Global search — résultats cross-resource et navigation |
| debt P2 ✅ | [BKL-208](#bkl-208---debtp2-e2e-notifications--polling-et-mark-as-read) | E2E : Notifications — polling, compteur non-lu, mark-as-read |
| debt P2 ✅ | [BKL-207](#bkl-207---debtp2-e2e-locale-switcher--toggle-enfr-et-persistance) | E2E : Locale switcher — toggle EN/FR et persistance |
| debt P2 ✅ | [BKL-206](#bkl-206---debtp2-e2e-dirty-form--submit-désactivé-sans-modification) | E2E : Dirty form — submit désactivé sans modification |
| debt P2 ✅ | [BKL-205](#bkl-205---debtp2-e2e-row-link--clic-ligne-navigue-vers-show) | E2E : Row link — clic sur la ligne navigue vers Show |
| debt P2 ✅ | [BKL-204](#bkl-204---debtp2-e2e-dashboards--appdashboard--hrdashboard--widgets) | E2E : Dashboards — AppDashboard + HrDashboard, widgets, rôles |
| debt P2 ✅ | [BKL-203](#bkl-203---debtp2-e2e-article-resource--show--edit--delete--relations) | E2E : Article resource — show, edit, delete, relation manager Comments |
| debt P2 ✅ | [BKL-202](#bkl-202---debtp2-e2e-order-resource--show--edit--filters--relation-manager) | E2E : Order resource — show, edit, filters, relation manager OrderItems |
| debt P2 ✅ | [BKL-201](#bkl-201---debtp2-e2e-user-resource--show--edit--delete-rolerole_super_admin--import-csv) | E2E : User resource — show, edit, delete (ROLE_SUPER_ADMIN), import CSV |
| debt P2 ✅ | [BKL-200](#bkl-200---debtp2-e2e-articlebuilder-resource--list--edit-avec-builderfield) | E2E : ArticleBuilder resource — list, edit avec BuilderField |
| debt P3 ✅ | [BKL-199](#bkl-199---debtp3-e2e-comment-resource--list--show-read-only) | E2E : Comment resource — list, show (read-only) |
| debt P3 ✅ | [BKL-198](#bkl-198---debtp3-e2e-auditlog-resource--list--show-read-only) | E2E : AuditLog resource — list, show (read-only) |
| debt P2 ✅ | [BKL-197](#bkl-197---debtp2-e2e-settings-resource--show--edit-singleton-colorfield-rangefield-keyvaluefield) | E2E : Settings resource — show/edit singleton (ColorField, RangeField, KeyValueField) |
| debt P2 ✅ | [BKL-196](#bkl-196---debtp2-e2e-quote-resource--reactive-form-billingtype--computed-fields) | E2E : Quote resource — reactive form (billingType, champs calculés) |
| debt P2 ✅ | [BKL-195](#bkl-195---debtp2-e2e-leaverequest-resource--list--tabs--crud--modal-actions--filters) | E2E : LeaveRequest resource — list, tabs, CRUD, modal actions, filters |
| debt P2 ✅ | [BKL-194](#bkl-194---debtp2-e2e-employee-resource--list--tabs--crud-complet--filters) | E2E : Employee resource — list, tabs, CRUD complet, filters |
| debt P2 ✅ | [BKL-193](#bkl-193---debtp2-e2e-department-resource--list--crud--textfilter) | E2E : Department resource — list, CRUD, TextFilter |
| debt P2 ✅ | [BKL-192](#bkl-192---debtp2-e2e-media-resource--list--crud--upload-image--bulk-actions) | E2E : Media resource — list, CRUD, upload image, bulk actions |
| debt P2 ✅ | [BKL-191](#bkl-191---debtp2-e2e-note-resource--list--crud--soft-delete-duck-typing) | E2E : Note resource — list, CRUD, soft-delete duck-typing |
| debt P2 ✅ | [BKL-190](#bkl-190---debtp2-e2e-tag-resource--list--crud--reorder--export) | E2E : Tag resource — list, CRUD, reorder drag-and-drop, export |
| debt P2 ✅ | [BKL-189](#bkl-189---debtp2-e2e-category-resource--list--crud--onetomany-display) | E2E : Category resource — list, CRUD, OneToMany display |
| bug P1 ✅ | [BKL-188](#bkl-188---bugp1-colonnes-button--le-clic-ne-fonctionne-pas-sur-la-liste-produits) | Bouton « Colonnes » inopérant sur la liste produits |
| bug P2 ✅ | [BKL-187](#bkl-187---bugp2-traductions-manquantes-et-tri-par-défaut-incorrect-sur-les-champs-date) | Traductions manquantes et tri par défaut incorrect sur les champs date |
| feature P1 ✅ | [BKL-186](#bkl-186---featurep1-dashboards-multiples--un-dashboard-par-domaine-métier) | Dashboards multiples — un dashboard par domaine métier |
| feature P2 ✅ | [BKL-185](#bkl-185---featurep2-edit-form--bouton-submit-désactivé-si-aucun-champ-modifié) | Edit form — bouton Submit désactivé si aucun champ modifié |
| feature P2 ✅ | [BKL-184](#bkl-184---featurep2-row-link--clic-sur-une-ligne-de-liste-redirige-vers-la-page-show) | Row link — clic sur une ligne de liste redirige vers la page Show |
| bug P3 ✅ | [BKL-183](#bkl-183---bugp3-repeaterfield--assertion-table-cassée-par-les-classes-tailwind) | `RepeaterField` — assertion `<table>` cassée par les classes Tailwind |
| feature P2 ✅ | [BKL-182](#bkl-182---featurep2-mercure-comme-alternative-au-polling-dans-resourcelistcomponent) | Mercure comme alternative au polling dans `ResourceListComponent` |
| debt P1 ✅ | [BKL-179](#bkl-179---debtp1-admincontroller--extraction-infolistrenderer) | `AdminController` — extraction `InfolistRenderer` |
| debt P2 ✅ | [BKL-180](#bkl-180---debtp2-admincontroller--extraction-formsectionbuilder) | `AdminController` — extraction `FormSectionBuilder` |
| debt P2 ✅ | [BKL-181](#bkl-181---debtp2-admincontroller--extraction-navigationresolver) | `AdminController` — extraction `NavigationResolver` |
| feature P1 ✅ | [BKL-094](#bkl-094---featurep1-ajouter-le-groupement-de-table) | Groupement de table (`groupable()`) |
| bug P1 ✅ | [BKL-175](#bkl-175---bugp1-admindatacollectortest--resourceregistry-final-ne-peut-pas-être-mockée) | `AdminDataCollectorTest` — `ResourceRegistry` final, ne peut pas être mockée |
| bug P2 ✅ | [BKL-176](#bkl-176---bugp2-demo-app--traductions-manquantes-pour-la-section-rh) | Demo app — traductions manquantes pour la section RH |
| bug P2 ✅ | [BKL-178](#bkl-178---bugp2-productresource-demo--sections-et-autocomplete-absents) | `ProductResource` demo — sections et autocomplete absents (régression test) |
| debt P2 ✅ | [BKL-177](#bkl-177---debtp2-test-fonctionnel-pour-switchtab-et-setgroup-dans-resourcelistcomponent) | Test fonctionnel `switchTab` / `setGroup` — régression `#[LiveArg]` |
| debt P1 ✅ | [BKL-165](#bkl-165---debtp1-tests-unitaires-infolist-entries-1216-sans-couverture) | Tests unitaires Infolist entries (12/16 sans couverture) |
| debt P1 ✅ | [BKL-166](#bkl-166---debtp1-tests-unitaires-actions-crud-sans-test-unitaire-dédié) | Tests unitaires Actions CRUD (sans test unitaire dédié) |
| debt P1 ✅ | [BKL-167](#bkl-167---debtp1-vitest-stimulus-controllers-p0-wizard-tabs-modal_action-reactive_form-autocomplete) | Vitest Stimulus P0 — wizard, tabs, modal_action, reactive_form, autocomplete |
| debt P2 ✅ | [BKL-168](#bkl-168---debtp2-vitest-stimulus-controllers-p1-builder-bulk-collection-repeater-slug-dropdown) | Vitest Stimulus P1 — builder, bulk, collection, repeater, slug, dropdown |
| debt P2 ✅ | [BKL-169](#bkl-169---debtp2-vitest-stimulus-controllers-p2-inline_create-modal_crud-notifications-shortcuts-toast-chart) | Vitest Stimulus P2 — inline_create, modal_crud, notifications, shortcuts, toast, chart |
| debt P2 ✅ | [BKL-170](#bkl-170---debtp2-tests-unitaires-form-types-manquants) | Tests unitaires Form types manquants (6/11 sans couverture) |
| debt P2 ✅ | [BKL-171](#bkl-171---debtp2-tests-playwright-edge-cases-et-flows-complexes) | Tests Playwright edge cases et flows complexes |
| debt P3 ✅ | [BKL-172](#bkl-172---debtp3-tests-unitaires-dashboard-widgets-manquants) | Tests unitaires Dashboard widgets manquants (BarChart, LineChart, PieChart) |
| debt P3 ✅ | [BKL-173](#bkl-173---debtp3-tests-unitaires-fields-manquants-keyvaluefield-rangefield-stackedcolumn) | Tests unitaires Fields manquants (KeyValueField, RangeField, StackedColumn) |
| debt P3 ✅ | [BKL-174](#bkl-174---debtp3-tests-unitaires-localecontroller) | Tests unitaires LocaleController |
| feature P3 ✅ | [BKL-125](#bkl-125---featurep3-ajouter-des-layouts-de-colonnes-de-table) | Layouts de colonnes (multi-row, stack, split) |
 ~~review-debt~~ | ~~[BKL-103-debt-02](#bkl-103-debt-02---review-debt-relationmanager--n1-query-sur-edit-et-show)~~ | ~~N+1 query RelationManager sur edit/show~~ ✅ |
| ~~review-debt~~ ✅ | [BKL-103-debt-01](#bkl-103-debt-01---review-debt-edithtmltwig--entityid-vs-entityid-sur-le-bouton-delete-principal) | `entity.id` vs `entityId` sur bouton delete dans `edit.html.twig` |
| ~~review-debt~~ ✅ | [BKL-119-debt-01](#bkl-119-debt-01---review-debt-double-appel-configureconfigureactions-sur-la-page-liste) | Double appel `configureActions()` sur page liste |
| ~~review-debt~~ ✅ | [BKL-129](#bkl-129---review-debt-builderfield-evaluer-passage-a-un-pattern-clone-based-pour-withblockwithallowreorder) | BuilderField — `withBlock` → `addBlock`, `withAllowReorder` → `allowReorder` |
| ~~debt P1~~ ✅ | [BKL-132](#bkl-132---debtp1-admincontroller--extraction-exportservice--importservice) | AdminController god class — extraction ExportService/ImportService |
| bug P1 ✅ | [BKL-136](#bkl-136---bugp1-denyunauthorizedaction--match-sans-branche-default--unhandledmatcherror-500) | `denyUnauthorizedAction()` — match sans default → 500 |
| bug P1 ✅ | [BKL-152](#bkl-152---bugp2-boutons-modalbulkrow-actions--requiredrole-non-vérifiée-côté-template) | Boutons actions — `requiredRole` non vérifiée côté template |
| ~~feature P1~~ ✅ | [BKL-157](#bkl-157---featurep1-recherche-et-tri-sur-les-relations-jointures-dql) | Recherche et tri sur les relations |
| ~~bug P2~~ ✅ | [BKL-133](#bkl-133---bugp2-sanitizeexportcellvalue--tabulation-et-cr-non-échappés) | `sanitizeExportCellValue` — `\t`/`\r` non échappés |
| bug P2 ✅ | [BKL-134](#bkl-134---bugp2-import--validation-du-type-mime-réel-absente-fgetcsv-sans-longueur-max) | `import()` — MIME non validé, `fgetcsv()` sans longueur |
| ~~bug P2~~ ✅ | [BKL-135](#bkl-135---bugp2-relationnew--addchild-exécuté-sur-get) | `relationNew()` — `add($child)` sur GET |
| bug P2 ✅ | [BKL-137](#bkl-137---bugp2-soft-delete-par-duck-typing--toute-propriété-deletedat-active-la-feature) | Soft-delete duck-typing — toute prop `deletedAt` active la feature |
| bug P2 ✅ | [BKL-138](#bkl-138---bugp2-getlabel--pluralisation-naïve-produit--categorys--companys-) | `getLabel()` — pluralisation naïve |
| bug P2 ✅ | [BKL-139](#bkl-139---bugp2-resolvebage--avale-tout-throwable-silencieusement) | `resolveBadge()` — avale `\Throwable` silencieusement |
| bug P2 ✅ | [BKL-142](#bkl-142---bugp2-filefieldrandervalue--nom-de-fichier-non-encodé-pour-lurl) | `FileField::renderValue()` — `rawurlencode` manquant |
| bug P2 ✅ | [BKL-143](#bkl-143---bugp2-abstractfilterisempty--tout-array-non-vide-considéré-non-vide-à-tort) | `AbstractFilter::isEmpty()` — arrays mal traités |
| bug P2 ✅ | [BKL-144](#bkl-144---bugp2-booleanfilter--ne-reconnaît-pas-true--on-comme-vraies-valeurs-booléennes) | `BooleanFilter` — `'true'`/`'on'` non reconnus |
| bug P2 ✅ | [BKL-145](#bkl-145---bugp2-tagstypereuersetransform--trimnull-deprecated-php-81) | `TagsType::reverseTransform` — `trim(null)` deprecated |
| bug P2 ✅ | [BKL-146](#bkl-146---bugp2-bulkactionexecute--paramètre-resource-ignoré) | `BulkAction::execute()` — `$resource` ignoré |
| bug P2 ✅ | [BKL-147](#bkl-147---bugp2-abstracttablewidgetresolverows--resource-non-enregistrée--retour-silencieux) | `AbstractTableWidget::resolveRows()` — resource absente silencieuse |
| bug P2 ✅ | [BKL-148](#bkl-148---bugp2-navigationlink--interdit-les-urls-relatives-liens-internes-reports) | `NavigationLink` — URLs relatives interdites |
| feature P2 ✅ | [BKL-158](#bkl-158---featurep2-validation-groups-et-formtype-custom-par-resource) | Validation groups / FormType custom |
| bug P3 ✅ | [BKL-140](#bkl-140---bugp3-colorfield--rejette-les-couleurs-4-et-8-chiffres-rgba-rrggbbaa) | `ColorField` — formats 4/8 chiffres rejetés |
| bug P3 ✅ | [BKL-141](#bkl-141---bugp3-generatelabel--acronymes-mal-découpés-apikey--api-key-userid--user-i-d) | `generateLabel()` — acronymes mal découpés |
| debt P3 ✅ | [BKL-149](#bkl-149---debtp3-slugs-réservés-non-protégés--collision-de-routes-silencieuse) | Slugs réservés — collision de routes silencieuse |
| debt P3 ✅ | [BKL-150](#bkl-150---debtp3-lumine_xlsx_available-figé-à-la-compilation-du-conteneur) | `lumine_xlsx_available` figé à la compilation |
| debt P3 ✅ | [BKL-151](#bkl-151---debtp3-tablehtmltwig--condition-colonne-actions-dupliquée) | `table.html.twig` — condition Actions dupliquée |
| debt P3 ✅ | [BKL-153](#bkl-153---debtp3-conventions-de-factory-hétérogènes--new--make--forenum--forentity) | Conventions factory hétérogènes |
| debt P3 ✅ | [BKL-154](#bkl-154---debtp3-setters-hétérogènes--minmax-vs-setminsetmax--section-sans-with) | Setters hétérogènes |
| debt P3 ✅ | [BKL-155](#bkl-155---debtp3-moneyfieldnumber_format--format-fr-figé-non-locale-aware) | `MoneyField` — format FR figé |
| debt P3 ✅ | [BKL-156](#bkl-156---debtp3-filtercollection--actioncollection--interfaces-countableitérable-incohérentes) | Collections — interfaces `Countable`/itérable incohérentes |
| feature P3 ✅ | [BKL-159](#bkl-159---featurep3-import-csv--mapping-de-colonnes-séparateur-configurable-dry-run) | Import CSV — mapping, séparateur, dry-run |
| feature P3 ✅ | [BKL-160](#bkl-160---featurep3-navigation-précédentsuivant-entre-records-sur-la-page-showedit) | Navigation prev/next entre records |
| feature P3 ✅ | [BKL-161](#bkl-161---featurep3-impersonation-switch_user-dans-le-menu-utilisateur) | Impersonation `switch_user` |
| feature P3 ✅ | [BKL-162](#bkl-162---featurep3-breadcrumb-généralisé--pages-import-relation-form-wizard) | Breadcrumb généralisé |
| feature P2 ✅ | [BKL-163](#bkl-163---featurep2-audit-log--historique-des-modifications-admin) | Audit log / historique des modifications |
| feature P3 ✅ | [BKL-164](#bkl-164---featurep3-datacollector-symfony--panneau-debug-adminbundle) | DataCollector Symfony — panneau debug |

## Statut actuel

Le bundle expose deja une surface fonctionnelle large :

- ressources admin auto-decouvertes via `AbstractResource`;
- CRUD genere, detail, restauration soft delete, export CSV/XLSX, import CSV;
- liste reactive LiveComponent avec recherche, tri, pagination, filtres, suppression douce;
- recherche globale LiveComponent;
- actions CRUD, row actions, bulk actions, modal actions;
- champs riches, champs relationnels, layout Section/Tabs/Wizard;
- relation managers;
- dashboards et widgets dynamiques;
- navigation configurable avec groupes, liens et badges;
- demo app Symfony utilisant les principales fonctionnalites;
- tests unitaires, composants LiveComponent et fonctionnels.

Le risque principal est la discipline de release : documentation incomplete, backlog historique incoherent, absence de gate statique visible et politique d'API publique a clarifier.

## P0 - Bloquants release

### BKL-001 - Implementer `bin/agent-check`

Statut : fait

Livre :

- executable shell non interactif;
- utilise Docker pour Composer, Symfony Console et PHPUnit;
- valide le `composer.json` racine et celui de l'app de demo;
- lance les tests via l'app de demo;
- lint le container, les templates bundle/demo et les YAML bundle/demo;
- retourne un code non-zero au premier echec.

Prerequis : les conteneurs Docker doivent etre demarres (`docker compose up -d` ou `make up`).

### BKL-002 - Reconciler README, docs et `composer.json`

Statut : fait

Livre :

- requirements coherents entre README, docs et Composer;
- separation claire entre dependances du bundle, dependances de l'app consommatrice et dependances optionnelles;
- `phpoffice/phpspreadsheet` declare comme suggestion Composer pour l'export XLSX;
- route table a jour avec import, restore, relation managers et modal actions;
- exemples et skeleton maker synchronises avec le namespace public actuel.

Reste suivi par BKL-010 a BKL-017 : pages de reference dediees pour les APIs publiques avancees.

### BKL-003 - Declarer la politique d'API publique

Statut : fait

Livre :

- `docs/public-api.md` documente les points d'extension stables : `AbstractResource`, fields, filters, actions, dashboards, navigation, relation managers et soft delete;
- les classes internes non promises en BC sont explicitees;
- la stabilite des noms de routes, templates et blocs Twig est clarifiee;
- la politique de BC pour les methodes publiques/protegees est definie;
- la convention Doctrine alias `e` et la limite actuelle aux IDs numeriques generes sont documentees.

### BKL-004 - Ajouter un gate de qualite statique

Statut : fait

Livre :

- PHPStan choisi comme gate statique, avec niveau cible progressif `level: 0`;
- configuration racine `phpstan.neon` couvrant le bundle, les tests et l'app de demo;
- integration dans `bin/agent-check`, CI et script Composer `analyze` de l'app;
- exclusions limitees aux integrations optionnelles non installees dans l'app de demo : PhpSpreadsheet et VichUploaderBundle.

### BKL-005 - Supprimer Alpine.js (DEC-006 accepted 2026-06-08)

Statut : decide — migration vers Stimulus (voir DEC-006 dans DECISIONS.md)

Sous-taches :

- [x] BKL-005-1 — lumine-toast controller (flash_messages) — DONE feat/b5-01
  - Implemented: lumine_toast_controller.js (Stimulus), flash_messages.html.twig rewritten, flash include moved before </body>
- [x] BKL-005-2 — lumine-confirm-modal controller (confirm_delete_modal + dispatchers edit/show/table) — DONE feat/bkl-005-2
  - Implemented: lumine_confirm_modal_controller.js (Stimulus, native <dialog>, enterFrom/enterTo classes, prefers-reduced-motion guard), confirm_delete_modal.html.twig rewritten (ARIA), 4 Alpine @click dispatchers migrated to data-action params
- [x] BKL-005-2-debt — lumine-confirm-modal: add leave/exit CSS transition on dialog close [review-debt]
  - Implemented: #leaveTransition() / #finishLeave() with prefers-reduced-motion guard, e.target guard on transitionend, re-entrancy flag; Escape key intercepted via native cancel event
- [x] BKL-005-3 — lumine-layout controller (dark mode + sidebar mobile, layout.html.twig + sidebar.html.twig) — DONE feat/bkl-005-3-lumine-layout-controller
- [x] BKL-005-4 — lumine-collapsible controller (_section.html.twig collapsible)
  - Implemented: lumine_collapsible_controller.js (Stimulus), _section.html.twig collapsible branch rewritten (no Alpine.js)
- [x] BKL-005-4-debt — lumine-collapsible: add functional test asserting data-controller="lumine-collapsible" rendered when section.isCollapsible() = true [review-debt]
  - Implemented: functional tests testCollapsibleSectionRendersDataController and testNonCollapsibleSectionOmitsDataController added; Classification section marked collapsible in demo ProductResource
- [x] BKL-005-6-debt — lumine-collapsible: fix transition value default mismatch (JS default 300 vs template 200) and add e.target guard on transitionend handler [review-debt]
  - Implemented: Stimulus default aligned to 200ms and transitionend cleanup guarded to the icon target.
- [x] BKL-005-5 — Retirer la balise `<script>` Alpine de layout.html.twig
  - Implemented: removed `alpinejs` entry from app/importmap.php — zero Alpine usage remaining

## P1 - Documentation publique manquante

### BKL-010 - Creer `docs/resources.md`

Statut : fait

Livre :

- `docs/resources.md` documente le cycle de vie d'une resource;
- les methodes obligatoires `getEntityClass()`, `configureFields()` et `configureActions()` sont couvertes;
- les hooks optionnels sont documentes : filters, bulk actions, row actions, modal actions, relation managers et global search;
- les permissions resource-level et record-level sont explicitees;
- `findDataCollection()` documente la limitation actuelle autour de l'alias Doctrine `e`, sans en faire un objectif d'API durable;
- `findDataItem()` documente la limite actuelle des routes generees aux IDs numeriques;
- README reference la nouvelle page de documentation.

### BKL-011 - Creer `docs/actions.md`

Statut : fait

Livre :

- `CreateAction`, `ShowAction`, `EditAction`, `DeleteAction`;
- `ExportAction` CSV/XLSX et dependance optionnelle PhpSpreadsheet;
- `ImportAction` CSV, colonnes, handler, erreurs;
- `BulkAction` et `BulkDeleteAction`;
- `RowAction`;
- `ModalAction`, formulaire, roles, erreurs.
- README reference la nouvelle page de documentation.

### BKL-012 - Creer `docs/filters.md`

Statut : fait

Livre :

- `TextFilter`, `BooleanFilter`, `DateRangeFilter`, `NumberRangeFilter`, `EntityFilter`, `SelectFilter`;
- etat URL LiveComponent;
- filtres multiples;
- enum/select;
- limites des champs relationnels et champs non-string.
- README reference la nouvelle page de documentation.

### BKL-013 - Creer `docs/layouts.md`

Statut : fait

Livre :

- `Section`, `Tabs`, `Wizard`;
- comportement formulaire/detail;
- persistance par hash;
- affichage des erreurs de validation;
- limites UX connues.

### BKL-014 - Creer `docs/relations.md`

Statut : fait

Livre :

- `RelationField` many-to-one/many-to-many/read-only;
- `OneToManyField`;
- relation managers;
- routes relationnelles;
- contraintes d'association et ownership check.
- README reference la nouvelle page de documentation.

### BKL-015 - Creer `docs/dashboard.md`

Statut : fait

Livre :

- `AbstractDashboard`;
- widgets stats, pie, line, bar, table;
- callbacks dynamiques resolus avec Doctrine;
- navigation groups, links, separators;
- badges de navigation.
- README reference la nouvelle page de documentation.

### BKL-016 - Creer `docs/security.md`

Statut : fait

Livre :

- `lumine_admin.security.guard_role`;
- roles par action;
- hooks `canCreate/Edit/Delete/Show`;
- hooks record-level;
- comportement export/import/modal actions;
- champs hidden/read-only : UX vs securite.
- README reference la nouvelle page de documentation.

### BKL-017 - Creer `docs/assets.md`

Statut : fait

Livre :

- `docs/assets.md` documente Tailwind v4 `@source`;
- integration AssetMapper/importmap et entrypoint `{{ importmap('app') }}`;
- controllers Stimulus fournis et responsabilites;
- requirements Symfony UX LiveComponent et auto-import CSS;
- Chart.js via importmap pour les widgets dashboard;
- absence d'Alpine.js comme dependance publique selon DEC-006/BKL-005;
- references Alpine.js residuelles retirees de `docs/fields.md`.

## P1 - Tests et robustesse

### BKL-020 - Tester la configuration du bundle

Statut : fait

Livre :

- defaults de `lumine_admin`;
- valeurs personnalisees;
- injection des parametres;
- prepend translator/assets/twig/stimulus.

### BKL-021 - Tester le route loader

Statut : fait

Livre :

- noms de routes;
- chemins avec prefix custom;
- methodes HTTP;
- contraintes ID;
- coherence avec la documentation `docs/configuration.md`.

### BKL-022 - Faire echouer les slugs dupliques

Statut : fait

Constat : `ResourceRegistry` ecrase silencieusement une resource si deux resources ont le meme slug.

Livre :

- exception explicite;
- test unitaire;
- message indiquant les classes en conflit.

### BKL-023 - Couvrir import/export

Statut : fait

Livre :

- permissions export : action configuree, `canShow()` et `ExportAction::requireRole()`;
- formats autorises par `ExportAction::withFormats()`;
- comportement sans PhpSpreadsheet;
- protection injection CSV/XLSX pour `=`, `+`, `-`, `@`;
- import success, erreurs ligne, erreurs batch, erreurs final flush et colonnes/handler manquants;
- fixtures de resources import/export chargees uniquement en environnement `test`.

### BKL-024 - Couvrir modal actions

Statut : fait

Livre :

- action inconnue;
- role requis;
- validation invalide;
- exception domaine;
- succes et flush;
- interaction avec permissions record-level selon decision documentee.

### BKL-025 - Couvrir relation managers

Statut : fait

Livre :

- create/edit/delete relationnel;
- ownership check;
- CSRF delete;
- mapped-by non expose;
- erreurs de configuration.

### BKL-026 - Couvrir global search

Statut : fait

Livre :

- resources non searchable ignorees (deja couvert) ;
- permissions `canShow` : test `testCanShowFalseExcludesResource` ;
- soft delete exclu : test `testSoftDeletedArticleExcludedFromGlobalSearch` ;
- champs invalides : validation eager via `ClassMetadata` dans `GlobalSearchComponent::getResults()`, levee d'`InvalidArgumentException` avec liste des champs invalides ; test `testInvalidFieldThrowsInvalidArgumentException`.
- bugfix : `$qb->where($orX)` → `$qb->andWhere($orX)` pour ne pas ecraser le filtre soft-delete.

### BKL-027 - Ne plus imposer l'alias Doctrine `e`

Statut : fait

Constat : `AbstractResource::findDataCollection()` documente actuellement l'obligation de retourner un `QueryBuilder` dont l'alias racine est `e`. C'est pratique pour le bundle, mais ce n'est pas une convention Doctrine officielle et cela surprend les applications qui utilisent des alias metier (`product`, `user`, etc.).

Attendu :

- detecter l'alias racine via `QueryBuilder::getRootAliases()` apres appel a `findDataCollection()`;
- utiliser l'alias detecte pour search, sort, soft delete, count et export au lieu de coder `e` en dur;
- adapter les filtres integres pour utiliser l'alias racine detecte par defaut;
- supprimer l'obligation publique d'utiliser l'alias `e` et documenter que tout alias racine Doctrine valide est accepte;
- lever une exception explicite si aucun alias racine exploitable n'est disponible;
- ajouter des tests avec une resource custom retournant un alias autre que `e`;
- mettre a jour `docs/public-api.md` et `docs/resources.md` quand cette derniere existe.

Livre : detection de l'alias racine via `getRootAliases()` dans `buildFilteredQueryBuilder()` et `getTotal()` ; exception `\\LogicException` si aucun alias disponible ; propagation aux filtres avec garde `getAlias() === 'e'` ; resource `CustomAliasProductResource` + 4 tests composant + 1 test unitaire \\LogicException ; docs `public-api.md` et `resources.md` mises a jour.

### BKL-028 - Ajouter une suite de tests JS Stimulus

Statut : fait

Constat : `BKL-005-6-debt` corrige un comportement interne de `lumine-collapsible` (`transitionend` et valeur Stimulus par defaut), mais la suite actuelle couvre seulement le rendu fonctionnel PHP/Twig du controller. Aucun outil de test JS leger n'est encore configure pour verifier les controllers Stimulus isoles.

Attendu :

- ajouter un setup minimal Vitest + JSDOM pour les controllers Stimulus fournis par le bundle;
- exposer un script non interactif pour lancer ces tests depuis Docker;
- integrer ce script dans `bin/agent-check` uniquement si le cout CI reste faible et stable;
- ajouter un test `lumine_collapsible_controller` qui verifie le default `transition` a 200ms;
- ajouter un test qui verifie que le cleanup `transitionend` ignore les evenements dont `event.target` n'est pas l'icone cible;
- documenter brievement dans le workflow mainteneur comment lancer les tests JS;
- ne pas introduire Playwright pour ce besoin : le test attendu porte sur une logique Stimulus isolee, pas sur un workflow navigateur complet.

Livre :

- `package.json` racine avec devDependencies vitest, jsdom, @hotwired/stimulus;
- `vitest.config.js` a la racine avec environment jsdom et include `tests/js/**/*.test.js`;
- `bin/test-js` non interactif, skip gracieux si npm absent;
- `bin/agent-check` appelle `bin/test-js` apres les lints PHP;
- `tests/js/lumine_collapsible_controller.test.js` avec deux tests : default transition=200 et guard e.target sur transitionend;
- section "Running JS tests" ajoutee dans CONTRIBUTING.md.

### BKL-027-1-debt - Filter alias mutation immutable [review-debt]

Statut : fait

Constat : `buildFilteredQueryBuilder()` appelle `$filter->setAlias($alias)` directement sur l'instance retournee par `configureFilters()`. Aujourd'hui sans risque car toutes les implementations connues de `configureFilters()` retournent une `FilterCollection` fraiche a chaque appel. Mais rien dans le contrat de `FilterInterface`/`AbstractFilter` n'empeche une resource de mettre en cache sa `FilterCollection` comme propriete, ce qui causerait une mutation permanente de l'alias.

Attendu :
- introduire un mecanisme d'application de l'alias sans mutation (ex. cloner le filtre, passer l'alias en parametre a `apply()`, ou ajouter un contrat explicite interdisant le cache de `FilterCollection` dans la doc publique).

Implémentation : ajout de `AbstractFilter::withAlias(): static` (clone-based) + usage dans `buildFilteredQueryBuilder()` ; `setAlias()` conservé.

### BKL-027-2-debt - withField() mutating vs with* naming convention [review-debt]

Statut : [x] livré feat/BKL-027-2-debt-withfield-immutable

Constat : `withField()` dans `AbstractFilter` utilise le préfixe `with*` (convention immutable) mais mute `$this` et retourne `$this`. Depuis l'ajout de `withAlias()` (clone-based), l'incohérence est visible : un appelant peut supposer que `withField()` retourne aussi un clone.

Attendu :
- Soit renommer `withField()` en `setField()` pour aligner sur la convention mutable.
- Soit rendre `withField()` immutable par clone, comme `withAlias()`.

Implémentation : `withField()` rendu immutable via clone (même pattern que `withAlias()`). Deux tests d'immutabilité ajoutés dans `AbstractFilterTest`.

## P2 - Clarifications produit et DX

### BKL-030 - Support IDs string/UUID ou documentation de non-support

Statut : fait

Constat : `findDataItem()` accepte `int|string`, mais plusieurs routes imposent `\d+`.

Implémenté : remplacement de tous les requirements `\d+` par `[^/]+` dans `AdminRouteLoader`; signatures `int|string $id` uniformisées dans `AdminController`; documentation mise à jour.

### BKL-031 - Clarifier l'autorisation d'export

Statut : fait

Constat : export reutilise `canShow()`.

Decision : `canShow()` est la permission de lecture resource-level reutilisee par l'export. Un hook dedie `canExport()` reste une evolution future possible si un besoin concret apparait.

Livre :

- DEC-013 acceptee;
- documentation existante synchronisee dans `docs/security.md`, `docs/actions.md` et `docs/resources.md`;
- tests existants couvrant `canShow()` et `ExportAction::requireRole()` conserves.

### BKL-032 - Clarifier l'autorisation des modal actions

Statut : fait

Constat : les modal actions verifient le guard global et le role de la modal action, mais pas les hooks record-level edit/show/delete.

Decision : les modal actions sont des permissions autonomes tant qu'une API d'intention (`read`, `write`, `delete`) n'existe pas.

Livre :

- DEC-014 acceptee;
- documentation existante synchronisee dans `docs/security.md`, `docs/actions.md` et `docs/resources.md`;
- test existant `testModalActionSuccessFlushesWithoutRecordLevelPermissionCheck()` conserve pour figer le comportement actuel.
- Resolu dans BKL-062 : canEditRecord() par defaut + skipRecordPermissionCheck() opt-out.

### BKL-033 - Declarer les dependances optionnelles Composer

Statut : fait

Attendu :

- fait : `phpoffice/phpspreadsheet` est declare en `suggest` pour l'export XLSX;
- documenter Chart.js/importmap cote app;
- documenter Tailwind/AssetMapper/Stimulus/LiveComponent dans `docs/assets.md`.

### BKL-034 - Nettoyer la navigation de demo

Statut : [x] livré feat/BKL-034-clean-demo-navigation

Constat : `OrderResource` est ajoute dans deux groupes de navigation (`Commandes` et `Commerce`). Le code deduplique, mais l'exemple est ambigu.

Attendu :

- un seul groupe responsable;
- demo plus lisible comme reference.

Implémentation : suppression du groupe `Commerce` dupliqué dans `AppDashboard::configureNavigation()` — `OrderResource` reste uniquement dans `Commandes`.

## P2 - Demo app comme contrat d'integration complet

### BKL-050 - Ajouter une matrice de couverture demo

Statut : fait

Constat : la demo est riche mais il n'existe pas de source de verite qui relie chaque capacite publique du bundle a une ressource, un widget, une configuration ou un test de l'app de demo. Sans matrice, on peut facilement croire qu'une famille est couverte alors que certaines options publiques ne le sont pas.

Attendu :

- creer une matrice maintenue listant les capacites publiques du bundle et leur preuve dans l'app de demo;
- distinguer `represente visuellement`, `represente par workflow`, `represente par configuration` et `non representable dans l'UI`;
- pointer vers les classes demo concernees et les tests de smoke quand ils existent;
- echouer la revue d'une nouvelle capacite publique si elle n'est pas ajoutee a la matrice ou explicitement justifiee comme non-demo.

Livre :

- `docs/demo-coverage.md` cree comme source maintenue de couverture demo;
- capacites classees entre representation visuelle, workflow, configuration et non-representable UI;
- preuves reliees aux resources, widgets, configuration et tests demo existants;
- gaps BKL-051 a BKL-060 references comme suivi explicite.

### BKL-051 - Completer la couverture demo des champs et options de champs

Statut : fait

Constat : la demo couvre la plupart des types de champs, mais plusieurs capacites publiques ne sont pas exercees :

- `CollectionField`;
- `onlyOnDetail()`;
- `hideWhen()`;
- `badge()` generique sur champ non enum;
- `color(Closure)` pour couleur dynamique;
- `ChoiceField::expanded()` et `ChoiceField::multiple()`;
- `RelationField::expanded()` et `RelationField::setChoiceLabel()`;
- `DateTimeField::setFormat()`;
- `FileField::setDeleteOrphans()`;
- `KeyValueField::setRows()`;
- `Section::description()`.

Attendu :

- ajouter ou adapter des entites/resources demo pour exercer ces options dans un vrai formulaire et/ou detail;
- conserver des exemples sobres, lisibles et non artificiels;
- ajouter des fixtures coherentes permettant de voir les valeurs rendues;
- ajouter au moins un test fonctionnel ou composant qui prouve le rendu des cas les plus fragiles (`CollectionField`, `hideWhen`, badges/couleurs dynamiques).

Livre :

- `ArticleResource` couvre `CollectionField`, `onlyOnDetail()`, `hideWhen()`, badge generique, couleur dynamique, choix expanded/multiple et format datetime;
- `ProductResource`, `MediaResource` et `SettingsResource` couvrent les sections decrites, relations expanded/custom label, suppression d'orphelins et rows key-value;
- fixtures demo coherentes ajoutees pour les nouveaux champs visibles;
- tests fonctionnels ajoutes pour `CollectionField`, choix expanded, relation expanded, descriptions de sections, badges/couleurs dynamiques et `hideWhen()`;
- `docs/demo-coverage.md` mis a jour.

### BKL-052 - Completer la couverture demo des dashboards

Statut : fait

Constat : `StatsCard`, `LineChart`, `PieChart` et `AbstractTableWidget` sont visibles dans la demo, mais `BarChart` n'est pas utilise. Les options `StatsCard::withTrend()` et `StatsCard::withDescription()` ne sont pas non plus representees.

Attendu :

- ajouter un `BarChart` avec des donnees issues de Doctrine, par exemple chiffre d'affaires ou commandes par statut;
- ajouter au moins une `StatsCard` avec trend et description;
- verifier que Chart.js rend bien les widgets existants et le nouveau bar chart dans la demo;
- mettre a jour la matrice de couverture demo.

Livre :

- `AppDashboard` expose une `StatsCard` avec description, une `StatsCard` avec tendance et un `BarChart` des commandes par statut alimente par Doctrine;
- un test fonctionnel verifie le rendu des descriptions/tendances et les attributs Chart.js des line, pie et bar charts;
- `docs/demo-coverage.md` reference la nouvelle preuve de couverture demo.

### BKL-053 - Completer la couverture demo des permissions et roles d'actions

Statut : fait

Constat : la demo montre `canDelete()` et `canEditRecord()`, mais ne montre pas les roles portes directement par les actions via `requireRole()`. Elle ne represente pas non plus `canShowRecord()` ni `canDeleteRecord()`.

Attendu :

- ajouter des exemples demo pour `requireRole()` sur action CRUD, export, import, bulk action et modal action;
- documenter explicitement le cas `RowAction::requireRole()` dans la demo si on le montre, car le bundle ne l'applique pas comme une securite serveur;
- ajouter `canShowRecord()` et `canDeleteRecord()` sur une ressource demo avec fixtures qui rendent le comportement visible;
- tester les controles UI et au moins un endpoint serveur pour eviter une demo purement cosmetique.

Livre :

- `ProductResource`, `UserResource`, `ArticleResource`, `OrderResource` et `MediaResource` portent des exemples demo de `requireRole()` sur CRUD, export, import, bulk et modal actions;
- `UserResource` expose `ShowAction`, `canShowRecord()` et `canDeleteRecord()` avec des cas visibles sur utilisateurs inactifs et utilisateur courant;
- tests fonctionnels ajoutes pour les controles UI record-level et les endpoints serveur role-gated de la demo;
- `docs/demo-coverage.md` mis a jour.

### BKL-054 - Rendre l'export XLSX reellement demonstrable dans l'app de demo

Statut : fait

Constat : `ProductResource` declare `ExportAction::make()->withFormats(['csv', 'xlsx'])`, mais l'app de demo n'installe pas `phpoffice/phpspreadsheet`. La capacite XLSX est donc annoncee dans la demo sans etre executable.

Attendu :

- installer `phpoffice/phpspreadsheet` dans `app/composer.json` si la demo doit couvrir XLSX;
- verifier que le bouton/lien XLSX apparait quand la dependance est installee;
- ajouter un smoke test export XLSX avec filtres actifs;
- si l'installation est jugee trop lourde pour la demo, retirer `xlsx` de la resource demo et creer une US explicite pour une fixture d'integration dediee.

Livre :

- `phpoffice/phpspreadsheet` est installe dans l'app de demo;
- l'image PHP de developpement installe `ext-gd`, requis par PhpSpreadsheet;
- les tests fonctionnels verifient le rendu du lien XLSX et un export XLSX demo avec recherche et filtre actif;
- `docs/demo-coverage.md` declare la couverture XLSX comme executable.

### BKL-055 - Representer le maker `make:admin:resource` dans le workflow demo

Statut : fait

Livré : testGeneratedFileCompilesAndExtendsAbstractResource() vérifie syntaxe PHP (php -l), héritage AbstractResource et attribut #[AsAdminResource] via assertions sur contenu fichier généré.

Constat : le maker est une capacite publique du bundle, mais l'app de demo ne fournit pas de preuve exploitable que le squelette genere s'integre correctement dans cette app.

Attendu :

- ajouter un test ou une commande non interactive dans le contexte de l'app demo qui execute le maker sur une entite de fixture;
- verifier que la resource generee compile, respecte le namespace public courant et peut etre enregistree comme service;
- documenter le workflow dans la matrice de couverture demo;
- eviter de committer une resource generee inutile si un test de generation suffit a representer la capacite.

### BKL-056 - Representer i18n, dark mode et integration assets dans la demo

Statut : fait [x]

Note: 4 smoke tests added (EN/FR i18n, dark_mode config→HTML, Stimulus data-controller); enabled_locales: [en, fr] in when@test:; 6 BKL-056 gaps closed in docs/demo-coverage.md.

Constat : le bundle fournit translations EN/FR, dark mode, Tailwind/AssetMapper/Stimulus/LiveComponent/Chart.js integration. La demo charge ces briques, mais ne prouve pas clairement les variantes i18n et dark-mode comme capacites de bundle.

Attendu :

- ajouter un scenario demo ou smoke test qui rend une page admin en EN et en FR, en verifiant des libelles traduits du bundle;
- couvrir le toggle dark mode ou une configuration `dark_mode: true` dans un scenario dedie sans rendre la demo ambigue;
- verifier que les controllers Stimulus fournis sont effectivement disponibles dans l'app demo pour les composants visibles;
- mettre a jour la matrice de couverture demo avec les preuves assets/runtime.

### BKL-057 - Rendre le soft delete visible dans les fixtures demo

Statut : fait

Note: one pre-deleted Article added to AppFixtures (slug: article-supprime-demo, deletedAt set); testDemoSoftDeleteWorkflowListShowDeletedRestore() smoke test added; SoftDeletableInterface is the recommended demo path (deletedAt property fallback covered by BKL-060).

Constat : `Article` implemente `SoftDeletableInterface`, mais les fixtures ne creent pas de record deja supprime. Le workflow existe apres action utilisateur, mais la demo initiale ne montre pas immediatement le toggle "show deleted" ni le restore.

Attendu :

- ajouter au moins un article soft-deleted dans les fixtures;
- verifier que la liste l'exclut par defaut, que "show deleted" le fait apparaitre et que restore fonctionne;
- ajouter un test de smoke demo pour le workflow liste -> show deleted -> restore;
- documenter dans la matrice que l'interface `SoftDeletableInterface` est la voie demo privilegiee.

### BKL-058 - Representer les slugs/IDs string dans une resource demo

Statut : fait

Constat : le bundle supporte maintenant des segments d'identifiant non numeriques (`int|string`), mais les entites demo restent essentiellement sur des IDs auto-incrementes. `findDataItem()` custom existe, mais ne prouve pas un vrai identifiant string/slug dans les URLs.

Attendu :

- ajouter ou adapter une ressource demo resolue par slug ou UUID;
- surcharger `findDataItem()` pour charger par cet identifiant string;
- verifier show/edit/delete/restore quand applicable avec un segment non numerique;
- ajouter un test fonctionnel route/controller pour cette ressource.

Livre : ArticleResource overrides findDataItem() (slug lookup with PK fallback) and getEntityIdentifier() (returns slug); AbstractResource adds getEntityIdentifier() hook; ResourceListComponent uses it; all 6 article fixtures have non-null slugs; 4 functional tests (show/edit/delete/restore by slug).

### BKL-059 - Representer les metadonnees par defaut des resources

Statut : fait

Livre : CommentResource avec #[AsAdminResource] sans argument (label='Comments', slug='comment', icon='squares-2x2', order=0) ; testDefaultResourceMetadataFallbacks() valide les 4 fallbacks et la route /admin/comment ; docs/demo-coverage.md mis a jour.

Constat : toutes les resources demo utilisent `#[AsAdminResource]` avec label explicite et souvent icon/order/slug. La capacite de fallback documentee (label derive, slug derive, icon par defaut, order par defaut) n'est donc pas visible dans l'app demo.

Attendu :

- ajouter une petite resource demo volontairement sans attribut ou avec attribut partiel;
- verifier le label, le slug, l'icone et l'ordre resolus par defaut;
- eviter de polluer la navigation principale si cette resource est uniquement pedagogique;
- ajouter la preuve dans la matrice de couverture demo.

### BKL-060 - Representer la convention soft-delete par propriete `deletedAt`

Statut : fait

Constat : la demo couvre `SoftDeletableInterface`, mais pas la convention fallback supportee par le bundle lorsqu'une entite expose une propriete nullable `deletedAt` sans implementer l'interface.

Attendu :

- ajouter une entite/resource demo minimale avec une propriete `deletedAt` sans `SoftDeletableInterface`, ou creer une fixture d'integration demo dediee;
- verifier delete, exclusion par defaut, show deleted et restore;
- documenter clairement que `SoftDeletableInterface` reste le contrat recommande.

Note : entite `Note` (sans `SoftDeletableInterface`) ajoutee dans `app/src/Entity/Note.php` et `app/src/Admin/NoteResource.php`. AppFixtures seede deux notes actives et une note pre-supprimee. Tests fonctionnels dans `AdminControllerTest` (section BKL-060) : soft-delete, exclusion par defaut, toggle showDeleted, restore, et showDeleted=true revele la note supprimee. `SoftDeletableInterface` reste le contrat recommande ; la propriete `deletedAt` seule est le fallback supporte.

### BKL-057-1-debt - [review-debt] Remplacer assertStringNotContainsString par assertion DOM-aware dans les tests soft-delete

Statut : fait

Constat : `testSoftDeletedArticleNotShownByDefault` et `testDemoSoftDeleteWorkflowListShowDeletedRestore` utilisent `assertStringNotContainsString($title, $html)` pour verifier l'absence d'un enregistrement. Ce pattern est fragile (le titre pourrait apparaitre dans une balise meta, un attribut data, ou un cache Turbo). Pattern recommande : `assertSelectorCount(0, 'td:contains("...")')` ou equivalent DOM-aware.

Attendu :
- remplacer les `assertStringNotContainsString` sur le HTML brut par des assertions DOM-aware dans tous les tests soft-delete;
- verifier que les assertions restent coherentes avec le comportement du LiveComponent ResourceList.

Livraison : XPath `//td[contains(., "...")]` via `RenderedComponent::crawler()` (LiveComponent) et `KernelBrowser::getCrawler()` (WebTestCase). 3 tests verts.

## P3 - Backlog historique a archiver

### BKL-040 - Marquer les anciens backlogs comme historiques

Statut : fait

Attendu :

- ajouter un en-tete d'avertissement a `docs/internal/archive/BACKLOG-BUNDLE.md`, `docs/internal/archive/BACKLOG-DEMO.md` et `docs/internal/archive/Backlog.html` si conserve;
- pointer vers `BACKLOG.md`, `ROADMAP.md`, `DECISIONS.md`, `RELEASE_CHECKLIST.md`.

### BKL-041 - Mettre a jour `.codex/roadmap.md` ou references AGENTS

Statut : fait

Constat : `AGENTS.md` demande de lire `.codex/roadmap.md`, mais ce fichier n'existe pas.

Options :

- creer `.codex/roadmap.md` comme pointeur vers `ROADMAP.md`;
- modifier les instructions projet si elles doivent pointer vers le fichier racine.

### BKL-043 - Uniformiser `restore()` avec `findEntityOrThrow()` [review-debt]

Statut : fait

Constat : `AdminController::restore()` appelle `$resource->findDataItem()` directement avec `?? throw`, au lieu de `findEntityOrThrow()` comme tous les autres endpoints — divergence de cohérence interne.

Action : remplacer l'appel inline dans `restore()` par `findEntityOrThrow($resource, $id)`.

Livre : `AdminController::restore()` utilise maintenant `findEntityOrThrow()` comme les autres endpoints manipulant un record existant.

### BKL-042 - Securiser le pipeline d'upload (COR-01)

Statut : fait

Attendu :

- SVG retire des defauts ImageUploadType et ImageField;
- deplacement fichier differe apres validation complete du formulaire et rollback sur echec validation;
- option delete_orphans configuree;
- tests : MIME refuse → aucun fichier sur disque; remplacement → ancien fichier supprime.

Livre : SVG retire des defauts ImageUploadType/ImageField ; deplacement fichier differe apres validation complete du formulaire avec rollback sur echec validation ; option delete_orphans ; tests : MIME refuse → aucun fichier sur disque ; remplacement → ancien fichier supprime.

## Audit Fable 5 — 2026-06-11 (HEAD 28c954b)

Analyse exhaustive realisee par Claude Fable 5 sur l'integralite de `src/`, `templates/`, `assets/`, `config/`.
Fichiers sources : `test-fable/01-architecture.md` a `06-fonctionnalites-manquantes.md`.
Note : BKL-042 (COR-01, upload pipeline) etait deja livre avant l'audit ; les items ci-dessous couvrent le reste.

---

### BKL-061 - [P0-securite] Corriger la sanitation RichText (BUG-04)

Statut : fait

`src/Field/RichTextField.php:53` — regex `/<([a-z][a-z0-9]*)\s[^>]*>/i` n'accepte pas `/` apres le nom de tag ; `<p/onclick=alert(1)>` passe au travers si le tag `p` est dans `$allowed` de `strip_tags`. XSS sur la page detail.

Correction court terme : `\s` → `[\s\/]`. Moyen terme : remplacer le couple `strip_tags` + regex par `symfony/html-sanitizer` (dependance optionnelle, fallback durci si absent).

### BKL-062 - [P0-securite] Boucher les trous de permissions bulk/modal/relation (BUG-05, BUG-06, BUG-07)

Statut : fait
Livre : canDelete()+canDeleteRecord() sur bulkAction, canEdit()+has(action)+requireRole()+canEditRecord(parent) sur relation routes, canEditRecord() par defaut sur modal actions + ModalAction::skipRecordPermissionCheck() opt-out (BKL-032 resolu).

Trois sous-cas :

1. `bulkAction()` (`AdminController:468`) : ne verifie ni `resource->canDelete()` resource-level pour `BulkDeleteAction`, ni `canDeleteRecord()` sur chaque entite. Le delete unitaire applique les deux.
2. Routes relation (`relationNew/Edit/Delete`) : verifient uniquement `guard_role`. Ne verifient ni `rm->configureActions()->has(...)`, ni `requireRole()` de l'action, ni `canEditRecord($parent)`.
3. `modalActionSubmit` : verifie `guard_role` + `requiredRole` mais aucun `can*()` ni `can*Record()`.

Action attendue :
- `bulkAction()` : appeler `$resource->canDelete()` pour `BulkDeleteAction` + ignorer les entites refusees par `canDeleteRecord()`.
- Routes relation : verifier `rm->configureActions()->has(...)` + `requireRole()` + `canEditRecord($parent)`.
- Modal actions : appliquer `canEditRecord($entity)` par defaut (opt-out explicite `ModalAction::skipRecordPermissionCheck()`). Trancher BKL-032.
- Tests fonctionnels pour chaque combinaison (action absente, role manquant, record refuse).

### BKL-063 - [P1] Propager `filters` et `showDeleted` dans pagination et tri (BUG-01)

Statut : fait

`templates/components/pagination.html.twig` et en-tetes de tri dans `table.html.twig` regenerent l'URL sans `filters` ni `showDeleted`. Changer de page ou trier reinitialise silencieusement les filtres actifs et sort du mode "corbeille".

Livre :

- pagination conserve `filters` et `showDeleted` dans les liens generes ;
- tri conserve `filters` et `showDeleted` dans les liens generes ;
- tests fonctionnels couvrant filtre actif + page 2, `showDeleted=true` + page 2, et filtre actif + tri.

### BKL-064 - [P1] Page show — resoudre l'identifiant dynamiquement (BUG-08)

Statut : fait

`templates/resource/show.html.twig` accede a `entity.id` directement (breadcrumb, titre, formulaires delete, liens relation). Tout le reste du bundle utilise `getSingleIdentifierFieldName()`. Toute entite dont la PK ne s'appelle pas `id` (ex. `uuid`, `code`) leve une `RuntimeError` Twig.

Passer `idField`/`entityId` depuis `AdminController::show()` et remplacer tous les `entity.id`.

Livre : `AdminController::show()` passe `entityId` depuis `AbstractResource::getEntityIdentifier()` au template detail ; `show.html.twig` utilise cet identifiant pour edit/delete, CSRF et liens relation ; fixture test `CodeNamedRecord` avec PK `code` sans propriete `id` ; test fonctionnel couvrant la page show et les liens d'action ; documentation de `getEntityIdentifier()` synchronisee.

### BKL-065 - [P1] ColorField → `ColorType` natif Symfony (BUG-09)

Statut : fait

Livre : `ColorField::getFormType()` retourne `ColorType::class` ; l'attribut `type` superflu retire des `getFormOptions()`.

`src/Field/ColorField.php:19` — `TextType` + `attr: ['type' => 'color']` produisait `<input type="text" type="color">` ; le premier attribut gagnait → l'utilisateur obtenait un champ texte. Symfony fournit `ColorType` nativement.

### BKL-066 - [P1] Clamper `page` dans ResourceListComponent (BUG-10)

Statut : fait

`page` est un `LiveProp` writable lie a l'URL, jamais valide : `?page=0` ou `?page=-1` produit `setFirstResult(-15)` → exception Doctrine 500. `?page=9999` affiche une page vide sans message.

Ajouter `max(1, $this->page)` dans `getRows()` (ou hook `PostHydrate`), et clamper a `lastPage` apres calcul du total.

Livre : `ResourceListComponent` normalise `page` avant `setFirstResult()` et borne les valeurs au dernier resultat disponible ; le template affiche la page courante normalisee ; tests LiveComponent et fonctionnels couvrent `page=0` et `page=9999` ; `docs/filters.md` documente la normalisation de l'etat URL.

### BKL-067 - [P1] Fiabiliser le rapport d'import (BUG-11)

Statut : fait

`AdminController::import()` : `$results['success']` est incremente a l'acceptation de la ligne, avant le flush. Si le flush du batch echoue, les lignes sont comptees "succes" alors que rien n'est persiste. Apres un flush en echec l'EM est ferme, les batches suivants echouent aussi mais continuent d'etre comptabilises.

- N'incrementer `success` qu'apres flush reussi du batch.
- Apres echec de flush, arreter l'import avec un message explicite.
- Plafonner `errors` (ex. 100 premieres) + compteur "+N autres erreurs".

Livre : `success` n'est incremente qu'apres flush reussi (batch ou final) ; l'import s'arrete immediatement (`$aborted`) sur le premier flush en echec avec message explicite "Import stopped" ; `errors` plafonne a 100 entrees avec un recapitulatif "+N more errors not shown." ; tests fonctionnels couvrant l'arret apres echec batch, l'absence de succes sur echec flush final, et le plafonnement des erreurs.

### BKL-068 - [P1] Dashboard count coherent avec le soft-delete (BUG-12)

Statut : fait

`AdminController::dashboard()` utilise `count([])` sans filtrer `deletedAt`. Le compteur diverge de la liste (qui exclut les soft-deleted par defaut). Idem pour les badges de navigation si le callback utilisateur ne filtre pas.

Utiliser `count(['deletedAt' => null])` quand `isSoftDeletable()`, ou reutiliser `buildFilteredQueryBuilder()->select('COUNT(e)')`.

Implementation : AbstractResource::countDataCollection() reutilise findDataCollection()/resolveRootAlias() et filtre deletedAt IS NULL quand isSoftDeletable(); AdminController::dashboard() l'utilise desormais.

### BKL-069 - [P1] Verifier `guard_role` dans les LiveComponents (BUG-13) [x]

Statut : fait

`ResourceListComponent` et `GlobalSearchComponent` ne reverifient pas `guard_role` a chaque re-rendu. Un utilisateur dont le role a ete retire peut continuer a interroger la liste tant que sa session vit.

`#[IsGranted]` n'est pas applicable (role dynamique). Verifier dans un hook `PostMount`/`PreReRender` : `if (!$security->isGranted($guardRole)) throw new AccessDeniedException()`. Injecter le parametre `lumine_admin.security`.

Implémentation : hook `#[PreReRender] checkGuardRole()` ajouté aux deux composants, injectant `lumine_admin.security` via une nouvelle propriété readonly `$securityConfig` (sans toucher à la propriété `Security $security` existante).

### BKL-070 - [P2] `ModalActionCollection::get()` sans garde (BUG-14)

Statut : résolu

`return $this->actions[$name];` sans `?? throw` : un nom inconnu declenche un warning PHP + `TypeError`. Toutes les autres collections levent une `InvalidArgumentException` explicite.

Ajouter `?? throw new \InvalidArgumentException(sprintf('Modal action "%s" not found.', $name))`.

### BKL-071 - [P2] Scoper les tokens CSRF par resource (BUG-15)

Statut : fait (PR #94)

`delete_{id}`, `restore_{id}`, `relation_delete_{relId}` ne sont pas suffisamment scopes : un token emis pour le record #5 de la resource A est valide pour le record #5 de la resource B.

Renommer en `delete_{slug}_{id}`, `restore_{slug}_{id}`, `relation_delete_{slug}_{relationship}_{relId}` (contrôleur + templates simultanement — breaking interne sans impact API publique).

### BKL-072 - [P2] Route de logout configurable (BUG-16)

Statut : résolu

Implémentation : `security.logout_route` configurable (defaut `app_logout`), bouton logout masqué si route absente, `login_route` mort supprimé.

`templates/components/sidebar.html.twig:81` : `path('app_logout')` en dur. Si l'app hote n'a pas cette route, chaque page admin leve une exception de routing. `security.login_route` est configure dans la config du bundle mais n'est lu nulle part.

Ajouter `security.logout_route` (defaut `app_logout`), n'afficher le bouton que si la route existe via `getGenerator()->isRouteDefinied()` ou `try/catch`, et soit utiliser `login_route` pour la redirection 403, soit supprimer la config morte.

### BKL-073 - [P2] Echapper `%` et `_` dans les recherches LIKE (BUG-17)

Statut : fait

`AbstractResource::buildFilteredQueryBuilder()`, `TextFilter`, `GlobalSearchComponent` : les caracteres `%` et `_` saisis par l'utilisateur sont interpretes comme jokers SQL (resultats faux, scans complets sur `%%%`).

Extraire un helper `addcslashes($q, '%_\\')` utilise par les trois endroits.

Livre : helper interne commun pour les motifs `LIKE`, utilise par la recherche resource, le `TextFilter` et la recherche globale, avec tests couvrant `%` et `_` comme caracteres litteraux.

### BKL-074 - [P2] `DashboardRegistry` : exception si plusieurs dashboards (BUG-18)

Statut : fait (PR #97)

Si deux classes etendent `AbstractDashboard`, la premiere du tagged iterator est prise silencieusement. `ResourceRegistry` leve une exception sur slug duplique — meme comportement attendu ici.

### BKL-075 - [P2] Transmettre `showDeleted` a l'export (BUG-19)

Statut : fait

`AdminController::export()` ne transmet pas `showDeleted` au query builder, et le lien d'export ne le passe pas non plus. Impossible d'exporter ce que l'on voit en mode "corbeille".

Implementation : les liens CSV/XLSX propagent `showDeleted`, l'endpoint d'export transmet le critere au query builder filtre, et les tests fonctionnels couvrent le lien ainsi que l'inclusion des lignes soft-deleted avec `showDeleted=1`.

### BKL-076 - [P2] Borner les choix de `EntityFilter` (BUG-20)

Statut : terminé
Livré : setMaxResults(int, défaut 100) sur EntityFilter + getEntityFilterChoicesMap() utilise createQueryBuilder avec ORDER BY e.id ASC + guard InvalidArgumentException si max < 1.

Résolu partiellement via BKL-100 (autocomplete endpoint remplace findAll() dans EntityFilter pour les selects relationnels).

`EntityFilter` charge la table cible entiere (`findAll()`) a chaque rendu du composant. Sur une table volumineuse, la page liste devient inutilisable.

Ajouter un `setMaxResults` configurable (defaut 100) + documentation ; a terme, autocomplete AJAX (cf. B6-02 dans docs/internal/archive/BACKLOG-BUNDLE.md).

---

### BKL-077 - [dette] Dedupliquer BarChart / LineChart / PieChart

Statut : fait

`src/Dashboard/Widget/BarChart.php`, `LineChart.php`, `PieChart.php` : trois classes strictement identiques hors `getType()`. Extraire `AbstractChartWidget` (~140 lignes dupliquees).

Implementation : `AbstractChartWidget` porte maintenant l'etat commun, la resolution des callbacks et les accesseurs de donnees ; les trois widgets publics conservent leurs factories et fluent methods. Un test unitaire couvre les donnees statiques et dynamiques des trois variantes.

### BKL-078 - [dette] Supprimer les chaines i18n en dur

Statut : fait (residuel ouvert pour le JS, voir BKL-078-debt)

Plusieurs chaines utilisateur contournaient les catalogues `en`/`fr` — resolu par BKL-087 (`ShowAction`, `BooleanField`, `RepeatedPasswordType`, `TagsType`/placeholder tag) sauf le point JS ci-dessous. `templates/layout.html.twig` (`lang`, `theme.toggle`) etait deja correct avant BKL-087.

### BKL-078-debt - [i18n-debt] aria-label en dur dans lumine_tags_controller.js

Statut : fait

`assets/controllers/lumine_tags_controller.js:68` : `btn.setAttribute('aria-label', \`Supprimer ${tag}\`)` — texte fige en francais, le controller Stimulus n'a pas acces au translator Symfony cote client. Necessiterait de passer le libelle traduit via une `data-*-value` depuis Twig (pattern deja utilise pour `data-chart-dataset-label-value` etc.).

Implementation : les libelles dynamiques des controllers Stimulus tags, password et rich text sont maintenant passes depuis Twig via des `data-*-value` traduites dans le domaine `LumineAdminBundle`; les tests fonctionnels couvrent EN/FR et les tests Vitest couvrent l'utilisation cote controller.

### BKL-079 - [dette] Exclure les value objects de `services.yaml`

Statut : ✅ livré

`config/services.yaml` enregistre tout `src/` comme services, y compris les value objects (Fields, Filters, Actions, Section...) a constructeur `final` exigeant des arguments. Ils sont silencieusement droppes, mais fragiles.

Exclure `Field/`, `Filter/`, `Action/`, `Navigation/`, `Dashboard/Widget/` de l'autoconfiguration.

Implémentation : 5 entrées `exclude:` ajoutées dans `config/services.yaml`. 709 tests verts.

### BKL-080 - [dette] `primary_color` config — implementer ou supprimer

Statut : fait

Le parametre `primary_color` est declare, documente dans README et expose comme global Twig `admin.primary_color`, mais aucun template ni asset ne l'utilise : les classes `primary-*` sont des classes Tailwind que l'app hote doit definir elle-meme. Config trompeuse.

Soit implémenter le mecanisme (CSS variable injectable), soit supprimer la config et le documenter.

Implementation : le layout mappe desormais les variables CSS `--color-primary-*`
vers la palette Tailwind configuree, la valeur est validee pour produire des noms
de variables surs, et l'integration Tailwind/documentation emet les palettes requises.

---

### BKL-081 - [feature] Lifecycle hooks / events Symfony sur les operations CRUD

Statut : fait

Aucun point d'extension autour de la persistance cote bundle. Il est impossible d'intercepter une creation/modification admin sans listener Doctrine global.

Dispatcher des events Symfony (`LumineAdmin\Event\BeforeCreate`, `AfterUpdate`, etc.) depuis `AdminController` avant/apres flush. Permet aux apps hotes de brancher leurs propres listeners sans toucher au bundle. Point le plus structurant avant stabilisation M3.

Implémentation : 6 classes d'événements dans src/Event/ (BeforeCreate/AfterCreate/BeforeUpdate/AfterUpdate/BeforeDelete/AfterDelete) + EventDispatcherInterface injecté dans AdminController. Before* implémentent StoppableEventInterface. 6 tests fonctionnels verts. 715 tests passants.

### BKL-082 - [feature] Pagination configurable par resource

Statut : fait

`PER_PAGE = 15` est une constante dans `ResourceListComponent`. Manquent : taille par resource (`#[AsAdminResource(perPage: 25)]` ou methode `getPerPage()`), et optionnellement un selecteur "15/50/100" dans l'UI.

Implémentation : `AsAdminResource` expose `perPage` avec un defaut a 15, `AbstractResource::getPerPage()` peut etre surchargee, et `ResourceListComponent` applique cette taille pour les limites, offsets et le calcul de derniere page. Le selecteur UI reste hors scope de cette US.

### BKL-083 - [feature] Autorisation unifiee des resources et records

Statut : fait

La navigation affiche toutes les resources meme si `canShow()` renvoie `false` → clic → 403. Filtrer la navigation dans `resolveNavigation()` en excluant les resources ou `$resource->canShow() === false`.

Implémentation : ajout d'un sujet d'autorisation resource/record, d'attributs `LUMINE_ADMIN_*` et d'un voter Symfony par défaut à faible priorité. La navigation, les routes, les LiveComponents, la recherche globale, les relations, les modales et le bulk delete utilisent tous le même contrôle. La démo active la stratégie `priority` et fournit des voters applicatifs Product/User qui remplacent les hooks par défaut.

### BKL-084 - [feature] Redirections post-submit configurables

Statut : fait

Apres create/edit, redirection toujours vers la liste. Manquent : "Enregistrer et continuer l'edition", "Enregistrer et creer un autre", retour a la page show. Implémenter via un champ hidden `_redirect` dans les formulaires.

_redirect POST token (list/edit/new/show) in AdminController::new() + edit(); three submit buttons in new.html.twig, four in edit.html.twig when ShowAction configured; 6 new functional tests.

### BKL-085 - [feature] DateRangeFilter — inverser les bornes + fin de journee

Statut : [x] livré feat/BKL-085-date-range-filter-swap-and-end-of-day

`DateRangeFilter` n'inverse pas les bornes from/to si saisies dans le mauvais ordre (contrairement a `NumberRangeFilter` qui swappe correctement). De plus, une borne `to` a `2026-01-01` exclut toute la journee du 01/01 (manque `23:59:59`).

Implémentation : apply() swap bounds when from > to, extend date-only to with 23:59:59 end-of-day after swap, 3 new unit tests added.

### BKL-086 - [fix] Harmoniser la sensibilite a la casse des recherches LIKE

Statut : fait

La recherche locale (`AbstractResource.php`), le `TextFilter` et la recherche globale (`GlobalSearchComponent.php`) utilisent tous `LIKE` mais leur sensibilite a la casse depend de la collation de la base, ce qui cree une incoherence entre Postgres et MySQL et entre les 3 points d'entree.

Rendre les 3 recherches explicitement insensibles a la casse via `LOWER(field) LIKE LOWER(:param)`, plutot que de laisser la collation decider. Ajouter des tests dedies (fixture avec casse mixte) sur les 3 points d'entree.

Livre : LOWER(field) LIKE LOWER(:param) applique sur les 3 points d'entree (AbstractResource::buildFilteredQueryBuilder, TextFilter::apply, GlobalSearchComponent::getResults), avec tests dedies a fixture casse mixte sur les 3 points.

### BKL-087 - [feature] i18n complete bundle + demo app — eliminer les labels en dur

Statut : fait

Audit (Fable 5, 2026-06-16) : la quasi-totalite des `Field`/`Action`/`Filter`/`Resource` du bundle stockent des labels en texte brut (`setLabel('Nom')`), et les templates Twig du bundle affichent ces labels sans filtre `trans` (`{{ field.label }}`, `{{ rowAction.label }}`, `{{ modalAction.label }}`, `{{ resource.label }}`, `{{ relationManager.label }}` notamment dans `templates/components/table.html.twig`, `templates/components/widgets/table_widget.html.twig`, `templates/resource/show.html.twig`). Resultat : la demo app n'est pas traduite (app/translations/ est vide) et plusieurs strings du bundle lui-meme restent en dur (RepeatedPasswordType, BooleanField oui/non, labels par defaut des Actions, placeholder tag, toggle mot de passe).

A faire :
1. Bundle — ajouter le filtre `|trans({}, 'LumineAdminBundle')` partout ou un label est rendu dans les templates listes ci-dessus (le translator retombe sur la cle brute si non trouvee, donc retro-compatible).
2. Bundle — ajouter les cles manquantes a `translations/LumineAdminBundle.{fr,en}.yaml` : `table.actions_header`, `tags.add_placeholder`, `password.show_toggle`, `form.password_label`, `form.password_confirm_label`, `form.password_mismatch_error`, `boolean.yes`, `boolean.no`, `bulk.delete_selection` (verifier doublons avec `action.*` existants avant ajout).
3. Bundle — remplacer les strings en dur dans `src/Form/Type/RepeatedPasswordType.php`, `src/Field/BooleanField.php`, `src/Action/*.php` par des appels `trans()` vers ces cles.
4. Demo app — creer `app/translations/messages.fr.yaml` et `messages.en.yaml`, domaine `messages` (defaut Symfony).
5. Demo app — remplacer tous les `setLabel('...')` / labels en dur dans `app/src/Admin/**` (Resources, RelationManagers, Dashboard, Widgets) par des cles `trans` au format `<entite>.field.<nom>` / `<entite>.tab.<nom>` / `<entite>.filter.<nom>` / `resource.<entite>.label` / `nav.group.<nom>` / `dashboard.widget.<nom>` (convention domaine = nom d'entite, voir liste exhaustive dans l'audit ci-dessous).
6. Verifier que les templates demo app (`app/templates/security/login.html.twig`) et les messages d'erreur utilisateur (`UserResource::import` — "Columns ... required", "Invalid email address") passent aussi par `trans()`.

Liste exhaustive des occurrences et cles suggerees : voir audit Fable 5 du 2026-06-16 dans la memoire de session (non recopiee ici pour eviter la duplication — repasser un audit equivalent si la memoire n'est plus disponible).

Hors perimetre : contenu des DataFixtures (donnees de demo, pas des labels UI), `app/assets/controllers/hello_controller.js` (boilerplate Maker a supprimer plutot qu'a traduire).

Livre : domaine `messages` force (sans `'LumineAdminBundle'` explicite) sur tous les labels dynamiques (`resource.label`, `field.label`, `rowAction.label`, `modalAction.label`, `relationManager.label`, `item.label`, `widget.label`/`widget.description`, `filter.label`, `bulkAction.label`, `section.getDescription()`, `tab.getLabel()`, `step.getLabel()`) pour permettre la resolution correcte des cles bundle (`LumineAdminBundle`) et app (`messages`) sans collision de domaine. `BooleanField`/`ChoiceField` recoivent un `withTranslator()` optionnel (wiring dans `AdminController::wireFieldTranslator()`, `ResourceListComponent`, `AbstractTableWidget`) car leur `renderValue()` est du PHP pur sans contexte Twig. Flash messages et en-tetes CSV/XLSX d'`AdminController` traduisent explicitement via `$this->translator->trans()` car ils ne passent pas par un filtre Twig. Tests fonctionnels mis a jour pour refleter le texte anglais correctement localise (`default_locale: en` de la demo app).

### BKL-087-debt - [i18n-debt] Messages d'erreur d'import CSV non traduits

Statut : fait

`UserResource::import` retourne des messages d'erreur en dur ('Columns "name" and "email" are required.', 'Invalid email address: "%s".'). Non traduits car `AdminController::processCsvImport()` compose `sprintf('Line %d: %s', ...)` avant stockage, et `templates/resource/import.html.twig` affiche `{{ error }}` sans filtre `trans`. Necessiterait de separer le numero de ligne du message traduit dans le controller et le template du bundle (refonte hors perimetre BKL-087, jugee non YAGNI pour ce sprint).

Livre : `ImportAction` accepte toujours les erreurs `string` et supporte en plus `TranslatableMessage` pour les cles parametrees applicatives. `AdminController` conserve le numero de ligne separement du message ; le template traduit d'abord le message puis le prefixe localise. Les erreurs internes d'import et les deux validations CSV de la demo sont disponibles en anglais et en francais, avec tests fonctionnels sur le numero de ligne et les parametres.

## Parite Filament demo - backlog produit deduplique

Source : `docs/internal/research/filament-hr-gap-analysis.md` et `docs/internal/research/filament-welcome-shop-gap-analysis.md`.

Les US ci-dessous sont ajoutees apres les corrections ouvertes existantes (`BKL-063` a `BKL-087-debt`). Elles evitent les doublons avec les items deja presents :

- `BKL-074` couvre deja l'erreur a lever quand plusieurs dashboards existent silencieusement ;
- `BKL-076` couvre deja le bornage immediat de `EntityFilter`, mais pas l'autocomplete relationnel complet ;
- `BKL-081` couvre les events CRUD, mais pas les hooks d'actions metier ;
- `BKL-082` couvre deja la pagination configurable par resource ;
- `BKL-084` couvre deja les redirections post-submit, dont "creer un autre".

### BKL-088 - [feature/P1] Ajouter des pages admin custom

Statut : livré (`feat/bkl-088-custom-admin-pages`)

Objectif : pouvoir reproduire la page Welcome Filament et toute page admin non-CRUD.

Attendu :

- declarer une page admin avec route, titre, label, icon, ordre, groupe de navigation et role requis ;
- rendre un template Twig controle par l'application ;
- integrer la page dans la sidebar et les breadcrumbs ;
- ajouter une page demo "Features" ou "Welcome" qui reference les capacites LumineAdminBundle ;
- documenter l'API publique et la securite.

Livré : API publique `AsAdminPage` + `AbstractAdminPage`, registre et routes GET statiques, rendu Twig applicatif, navigation groupée/ordonnée, contrôle optionnel de rôle en sidebar et accès direct, page demo `Features`, tests unitaires/fonctionnels et documentation dédiée.

### BKL-089 - [feature/P1] Ajouter des filtres de dashboard partages par les widgets

Statut : terminé

Note : DashboardFilter value object + DashboardFilters DTO (IteratorAggregate) ; configureFilters() sur AbstractDashboard ; filtres transmis aux callbacks widgets via ?df[] ; bar de filtres GET form dans dashboard.html.twig.

Objectif : reproduire le dashboard Shop Filament avec filtres `Start date`, `End date`, `Order status`, `Product category`.

Attendu :

- ajouter une API `configureFilters()` ou equivalent sur `AbstractDashboard` ;
- passer l'etat des filtres aux callbacks `StatsCard`, charts et table widgets ;
- persister l'etat en URL ;
- tester que plusieurs widgets consomment le meme filtre ;
- documenter les limites de performance et les conventions Doctrine.

### BKL-090 - [feature/P1] Ajouter des widgets de resource au-dessus des listes

Statut : terminé

Note : `configureListWidgets()` sur `AbstractResource` réutilise `StatsCard` ; `ResourceListState` transmet recherche, filtres et soft-delete aux callbacks lors des rerendus LiveComponent ; la resource Product de démonstration expose total filtré, stock et prix moyen.

Objectif : afficher des indicateurs de liste comme `Total Products`, `Product Inventory`, `Average price`, `Orders`, `Open orders`.

Attendu :

- ajouter une API `configureListWidgets()` ou equivalent sur `AbstractResource` ;
- reutiliser `StatsCard` quand possible ;
- permettre aux widgets de recevoir l'etat courant de recherche/filtres/tabs quand pertinent ;
- ajouter une preuve demo sur une resource existante ;
- documenter la difference avec les widgets de dashboard.

### BKL-091 - [feature/P1] Ajouter des tabs/scopes de table

Statut : fait
Livre : TableTab/TableTabCollection value objects, configureTableTabs() sur AbstractResource (defaut vide), LiveProp url-persiste tab sur ResourceListComponent, tab bar ARIA (role=tablist/tab/aria-selected), propagation export+pagination, demo ArticleResource (all/draft/published/archived). 36 nouveaux tests. 813 tests total.

### BKL-092 - [feature/P1] Ajouter des colonnes toggleables

Statut : terminé

Note : `AbstractField::toggleable()` alimente un menu de colonnes accessible sur les listes ; les préférences de colonnes masquées sont conservées par resource dans `localStorage`, avec rendu serveur complet en fallback. Recherche et exports restent indépendants de cette préférence de présentation.

Objectif : afficher un menu `Columns` permettant a l'utilisateur d'afficher/masquer des colonnes.

Attendu :

- ajouter une option `toggleable()` sur les fields visibles en index ;
- rendre un menu de selection de colonnes accessible ;
- persister l'etat par resource en session ou storage client, avec fallback serveur ;
- definir le comportement export/search quand une colonne est masquee ;
- ajouter tests fonctionnels et documentation.

### BKL-093 - [feature/P1] Ajouter des summaries de colonnes

Statut : terminé

Note : `NumberField::summarize()` et `MoneyField::summarize()` exposent `sum`, `avg`, `min`, `max` et `count` via `TableSummary`. Le footer distingue la page courante de toute la requête filtrée, regroupe les agrégats globaux dans une requête SQL et réutilise le formatage du field source. La démo Article expose la somme des vues ; les exports restent composés uniquement des lignes de données.

Objectif : afficher des agregats de table comme sommes page/globale sur `Days requested`, `Total price`, `Shipping cost`.

Attendu :

- ajouter une API `summarize()` ou `TableSummary` pour `NumberField` et `MoneyField` en priorite ;
- supporter au minimum `sum`, puis preparer `avg`, `min`, `max`, `count` ;
- calculer separement la page courante et toute la requete filtree ;
- formater les resultats via le field source ;
- ajouter tests de performance raisonnables et couverture export si applicable.

### BKL-094 - [feature/P1] Ajouter le groupement de table

Statut : terminé

Objectif : reproduire le groupement Orders par `Order date` avec direction ascendante/descendante.

Livré : GroupableFieldInterface + GroupableFieldTrait (groupable() sur AbstractField), configureTableGroups() sur AbstractResource, ResourceListComponent groupBy/groupDir LiveProps (url:true), rendu group-header rows par détection de frontière PHP, validation ClassMetadata anti-injection, demo OrderResource, 32 nouveaux tests.

Attendu :

- ajouter `groupable()` sur fields ou `configureTableGroups()` ;
- supporter au minimum date, enum/status et relation simple ;
- definir interaction avec tri, pagination, tabs, summaries et export ;
- persister le groupement actif dans l'URL ;
- ajouter une demo et des tests.

Note : les summaries par groupe sont hors périmètre — dette créée : voir BKL-094-debt-summaries.

### BKL-095 - [feature/P1] Ajouter un filtre Query Builder

Statut : terminé

Note : `QueryBuilderFilter` fournit une liste plate de règles `AND`/`OR` sur des champs explicitement autorisés (texte, booléen, nombre, date et relation simple). Les champs/opérateurs issus du navigateur sont validés et toutes les valeurs sont paramétrées dans Doctrine ; la resource Product démontre l'API et les limites sont documentées.

Objectif : permettre des filtres avances type Filament Products : ajout de regles, champs configurables et conditions AND/OR.

Attendu :

- fournir un filtre query builder opt-in ;
- supporter champs scalaires, boolean, dates, nombres et relations simples ;
- generer des expressions Doctrine parametrees, sans DQL arbitraire ;
- encadrer l'API publique pour eviter une surface trop large ;
- documenter les limites et ajouter tests de securite.

### BKL-096 - [feature/P1] Unifier et enrichir les actions record/page/bulk

Statut : terminé

Objectif : couvrir les workflows Filament `Ship`, `Cancel`, `Deliver`, `Process`, `Show/Hide`, `Approve/Reject`, actions detail/header et actions conditionnelles.

Attendu :

- definir une API commune pour header actions, page/detail actions, row/record actions, modal actions et bulk actions ;
- ajouter `visibleWhen()`, `disabledWhen()`, `requiresConfirmation()`, `form()` et `handle()` quand applicable ;
- server-enforcer conditions et permissions, pas seulement masquer l'UI ;
- rendre `RowAction::requireRole()` effectif ou deprecier clairement son usage actuel ;
- ajouter tests fonctionnels sur transitions invalides.

Livré : contrat `ConditionalActionInterface` sans rupture des interfaces historiques, conditions et confirmation communes aux actions CRUD/row/modal/bulk, alias `handle()` pour modal/bulk, enforcement serveur, rôle `RowAction` effectif au rendu, actions record sur liste et détail, et workflow conditionnel d'annulation de commande dans la démo.

### BKL-097 - [feature/P1] Ajouter les groupes d'actions

Statut : done

Objectif : reproduire les menus `...` de Products regroupant `Hide`, `Adjust price`, `Adjust stock`, `Delete`.

Attendu :

- ajouter un conteneur `ActionGroup` ;
- supporter label, icon, couleur, ordre et role requis ;
- rendre le dropdown accessible clavier/screen reader ;
- le rendre utilisable pour record actions, bulk actions et page actions si possible ;
- ajouter une preuve demo.

Implémenté : ActionGroup/ActionGroupCollection (src/Action/), configureActionGroups() sur AbstractResource, lumine-dropdown Stimulus controller (keyboard/ARIA), rendu dans table.html.twig, demo ArticleResource (group "more" avec Duplicate+Preview). 37 nouveaux tests (850 total).

### BKL-098 - [feature/P1] Enrichir les modales d'action et ajouter le mode slide-over

Statut : ✅ livré 2026-06-19

Note : ModalAction enrichi avec slideOver(), setModalIcon/Color/Heading/Description(), addSecondaryAction(ModalSecondaryAction). Stimulus lumine-modal-action: transitions enter/leave + guard reduced-motion + re-entrancy. 8 tests. 858 total.

### BKL-099 - [feature/P1] Ajouter des hooks de cycle de vie sur les actions metier

Statut : terminé

Objectif : permettre a une action de valider ou interrompre son execution avant traitement, comme une depense dont le total doit etre positif.

Attendu :

- ajouter hooks `before()`, `after()`, `validateUsing()` ou equivalent sur actions ;
- permettre d'interrompre avec un message utilisateur ;
- clarifier la transaction Doctrine et le rollback ;
- ne pas dupliquer les events CRUD de `BKL-081` ;
- ajouter tests sur success, interruption et exception.

Livré : contrat opt-in `LifecycleActionInterface` sur `ModalAction` et `BulkAction`, hooks `validateUsing()`, `before()` et `after()`, interruption sûre via `ActionInterruptedException`, transaction Doctrine avec rollback des flush internes, preuve démo et tests unitaires/fonctionnels de succès, interruption et exception. Les actions CRUD et `BulkDeleteAction` restent hors de ce contrat pour ne pas dupliquer les événements BKL-081.

### BKL-100 - [feature/P1] Ajouter l'autocomplete AJAX pour relations

Statut : [x] done

Implémenté : RelationField::searchable(string $resourceSlug, string $searchField = 'name', int $limit = 10) · endpoint GET /autocomplete/{resourceSlug}/{field} sécurisé (guard_role + AdminPermission::List, field validé contre métadonnées Doctrine) · Stimulus controller lumine-autocomplete (debounce, pills DOM-safe, ARIA live) · résout BKL-076.

Objectif : remplacer les selects relationnels volumineux par un mode searchable/autocomplete.

Attendu :

- ajouter `RelationField::searchable()` ou `autocomplete()` ;
- fournir un endpoint securise, pagine et filtre par resource/action ;
- supporter relation simple et choix multiple ;
- rendre correctement la valeur courante ;
- relier la solution au probleme de volumetrie de `EntityFilter` suivi par `BKL-076`.

### BKL-101 - [feature/P1] Ajouter la creation inline pour relations

Statut : [x] done

Objectif : creer une entite liee depuis un select relationnel, comme le `Customer` dans Order create.

Attendu :

- ajouter `RelationField::allowCreate()` ou equivalent ;
- ouvrir un formulaire modal minimal pour la resource cible ;
- selectionner automatiquement l'entite creee ;
- appliquer `canCreate()` et les roles de la resource cible ;
- ajouter tests fonctionnels.

> Impl: RelationField::withAllowCreate(slug), InlineCreateController GET/POST 201 JSON, lumine_inline_create_controller.js Stimulus + dialog ARIA, 6 functional + 4 unit tests.

### BKL-102 - [feature/P1] Ajouter une API detail/infolist dediee

Statut : [x] done

Livré : API `configureInfolist(): ?Infolist` distincte des champs de formulaire, sections descriptives multi-colonnes, entries texte, badge, icône, image, média, rich text, key-value, repeatable et table, résolution de valeurs par PropertyAccess ou callbacks, placeholders, preuve démo, tests et documentation. Les resources existantes conservent sans modification leur détail basé sur `configureFields()` lorsque le hook retourne `null`.

Objectif : separer les pages `View` des formulaires et permettre des infolists avec sections, badges, placeholders, rich text, media et repeatable entries.

Attendu :

- ajouter `configureInfolist()` ou `configureDetail()` distinct de `configureFields()` ;
- fournir entries text, badge, icon, image/media, rich text, key-value, repeatable/table ;
- permettre sections detail avec colonnes, descriptions et placeholders ;
- conserver une compatibilite avec le detail actuel base sur fields ;
- ajouter demo et documentation.

### BKL-103 - [feature/P1] Afficher les relation managers sur edit avec tabs

Statut : fermé ✅

Objectif : reproduire les tabs relationnels `Timesheets` et `Leave Requests` sous l'edition d'un record.

Attendu :

- permettre l'affichage des relation managers sur edit en plus de show ;
- ajouter une sous-navigation/tabs des managers ;
- conserver ownership check, mappedBy protection, pagination et actions ;
- documenter le comportement par defaut.

Implémenté : $relationManagers construit dans AdminController::edit() (même logique que show()), section HTML dans edit.html.twig avec sous-navigation multi-managers, paramètre GET returnPage=edit sur les actions relation new/edit/delete pour rediriger vers admin_resource_edit, backUrl conditionnel avec fragment dans relation/form.html.twig. 5 tests fonctionnels. Review-debt : BKL-103-debt-01 (entity.id vs entityId), BKL-103-debt-02 (N+1 queries).

### BKL-103-debt-01 - [review-debt] edit.html.twig — entity.id vs entityId sur le bouton delete principal

Statut : fermé ✅

Dans `templates/resource/edit.html.twig`, le formulaire de suppression utilise encore `entity.id` au lieu de `entityId` (l'identifiant résolu par `AbstractResource::getEntityIdentifier()`). Pour les resources qui utilisent un slug comme identifiant, l'URL et le token CSRF du formulaire delete seraient incorrects. Pattern pré-existant identique dans show.html.twig avant BKL-103. À corriger en même temps que les autres références `entity.id` hardcodées.

Implémenté : remplacé `entity.id` par `entityId` sur les 4 occurrences dans edit.html.twig — formulaire delete (action + token CSRF) et formulaire replicate (action + token CSRF).

### BKL-103-debt-02 - [review-debt] RelationManager — N+1 query sur edit (et show)

Statut : [x] livré 2026-06-23 — PR pending

Implémenté : validation des associations en premier (throw LogicException si inconnue), puis `eagerLoadRelationships()` — une seule requête DQL avec N LEFT JOINs pour initialiser toutes les collections dans l'identity map Doctrine avant la boucle `getRelatedEntities()`. Plus de lazy-load par manager.

### BKL-104 - [feature/P1] Ajouter un Repeater/TableRepeater pour relations editees

Statut : [x] livré 2026-06-22 — PR #127

Objectif : reproduire les order items et expense lines edites sous forme de lignes structurees.

Attendu :

- ajouter `RepeaterField` ou enrichir `CollectionField` avec rendu table ;
- supporter lignes existantes, ajout, suppression, validation par ligne et reorder ;
- supporter calculs par ligne et total global ;
- couvrir `OneToMany` editable proprement ;
- ajouter demo sur une ressource commande ou article.

Implémentation : `RepeaterField` + `RepeaterType` (extends CollectionType) + `lumine-repeater` Stimulus controller. OrderResource.php step 3 + OrderItemType demo. by_reference=false, orphanRemoval, #[Assert\Valid] sur Order::$items. 20 tests (15 unit + 5 functional).

### BKL-105 - [feature/P1] Ajouter des formulaires reactifs

Statut : livre

Objectif : recalculer ou adapter des champs selon l'etat du formulaire : `Days requested`, `Amount`, `Total amount`, salaire vs taux horaire.

Attendu :

- ajouter une API de champs dependants d'autres champs ;
- supporter champs calcules/read-only recalcules cote serveur ;
- gerer conditions `visibleWhen`, `disabledWhen`, `requiredWhen` ;
- evaluer Symfony UX LiveComponent pour garder une implementation idiomatique ;
- ajouter tests sur validation et rerender.

Livre :

- `ReactiveFieldTrait` sur `AbstractField` avec `withVisibleWhen()`, `withDisabledWhen()`, `withRequiredWhen()`, `withComputedFrom()` (setters fluents prefixe `with*`) ;
- `FieldInterface` etendue avec les 5 getters reactifs + `computeValue()` ;
- `ReactiveFormController` (POST `/admin/reactive/compute`) retourne les valeurs calculees en JSON (guarde par `guard_role`) ;
- contrôleur Stimulus `lumine-reactive-form` : evaluation cote client (zero re-render), debounce AJAX pour les champs calcules, `input.value` (jamais innerHTML) ;
- `data-reactive-wrapper` ajoute aux wrappers de champs dans `_section.html.twig` ;
- `QuoteResource` (demo) avec `billingType` hourly/salary, `amount` et `totalAmount` calcules cote serveur ;
- LiveComponent evalue et rejete (LiveProp par champ + re-render complet incompatible avec Symfony Form) ;
- 23 nouveaux tests (19 unit ReactiveFieldTrait + 4 functional ReactiveFormController).

### BKL-106 - [feature/P1] Ajouter le multi-upload media avec reordering

Statut : fait (PR #133)

Objectif : couvrir les uploads produits multiples avec drag/drop, previews, fichiers existants et reordering.

Attendu :

- ajouter support multi-upload a `FileField`/`ImageField` ou un champ dedie `MediaField` ;
- supporter plusieurs fichiers, previews, ordre, suppression et limites MIME/taille ;
- decider si l'integration reste stockage simple ou supporte une bibliotheque externe ;
- documenter le modele de donnees attendu ;
- ajouter tests upload/remplacement/suppression.

### BKL-107 - [feature/P2] Ajouter DateField et TimeField publics

Statut : fait (PR #130)

Objectif : exposer des champs date et heure separes, plus naturels que `DateTimeField` pour plusieurs workflows HR/Shop.

Attendu :

- ajouter `DateField` et `TimeField` ;
- utiliser les types Symfony natifs ;
- documenter formats, rendu index/detail et options ;
- ajouter tests unitaires et usage demo.

### BKL-108 - [feature/P2] Ajouter un ToggleField ou rendu switch pour BooleanField

Statut : fait (feat/bkl-108)

Objectif : fournir une UX switch pour `Active`, `Visibility` et statuts boolean.

Attendu :

- ajouter un rendu switch opt-in pour `BooleanField` ou un `ToggleField` dedie ;
- supporter form, index, detail et futur inline edit ;
- garantir accessibilite et i18n ;
- ajouter tests et documentation.

### BKL-109 - [feature/P2] Ajouter des descriptions/aides de champs

Statut : fait (PR #132)

Objectif : afficher des aides comme `Customers won't see this price` ou l'explication du security stock.

Attendu :

- ajouter `help()`, `hint()` ou `description()` sur fields ;
- rendre l'aide en formulaire sans impacter index/detail ;
- documenter la difference avec `Section::description()` ;
- ajouter couverture demo.

### BKL-110 - [feature/P2] Ajouter un composant Callout/Notice

Statut : [x] fait

Objectif : afficher des notices de formulaire/detail comme `Policy notice`.

Attendu :

- ajouter un composant layout `Callout` ou `Notice` ;
- supporter variantes info, warning, danger, success ;
- l'utiliser en formulaire et detail ;
- documenter l'API.

`Callout::make(message)->withVariant('info'|'warning'|'danger'|'success')->withTitle()->withIcon()` — FieldOrSectionInterface layout, renders styled notice in form+detail views. `FieldCollection.add()` uses `elseif ($item instanceof FieldInterface)` to handle all non-field layout types implicitly. 18 tests.

### BKL-111 - [feature/P2] Ajouter une action Replicate

Statut : livré

Note : ReplicateAction (clone PHP, reset ID, associations inverses vidées par défaut), BeforeReplicate/AfterReplicate events, configureReplicateFields(), route admin_resource_replicate POST, bouton Duplicate dans show/edit templates.

Objectif : dupliquer un record depuis une page edit/detail, comme `Replicate` sur Order.

Attendu :

- ajouter `ReplicateAction` ;
- permettre de choisir champs et relations copiables ;
- fournir hooks avant/apres duplication ;
- gerer redirection vers edit du clone ou liste ;
- ajouter tests sur relations exclues/incluses.

### BKL-112 - [feature/P2] Ajouter ForceDeleteAction et BulkForceDeleteAction

Statut : ✅ livré — ForceDeleteAction + BulkForceDeleteAction avec guard isSoftDeletable, canForceDelete()/canForceDeleteRecord(), route POST force-delete, CSRF (separator `.`), 13 tests (7 fonctionnels + 5 unitaires + 1 route doc).

Objectif : completer le workflow soft delete avec suppression definitive.

Attendu :

- ajouter `ForceDeleteAction` et `BulkForceDeleteAction` ;
- ajouter hooks `canForceDelete()` et roles dedies ;
- harmoniser filtre trashed, restore et force delete ;
- documenter le risque destructif et les garanties CSRF ;
- ajouter tests fonctionnels.

### BKL-113 - [feature/P2] Ajouter le drag-and-drop reordering de records

Statut : ✅ livré — `reorderable(field)` sur AbstractResource, endpoint POST `/{slug}/reorder` CSRF+canEditRecord, auto-sort position, désactivation pagination/filtres, Stimulus `lumine-reorder` avec DragEvent natif + prefers-reduced-motion, 9 tests PHP + 3 JS.

Objectif : reproduire le reordering Brands.

Attendu :

- ajouter une API `reorderable(field: 'position')` ;
- fournir endpoint CSRF pour persister l'ordre ;
- definir l'interaction avec pagination, filtres, tri et permissions ;
- ajouter un controller Stimulus teste.

### BKL-114 - [feature/P2] Ajouter des colonnes copyable

Statut : [x] fait

Implémenté via `CopyableFieldTrait` + `CopyableFieldInterface` sur `AbstractField`, `lumine_clipboard_controller.js` (Stimulus outlets → lumine-toast), wrapper Twig inline avec SVG, EN+FR translations.

Objectif : permettre de copier une valeur de cellule, par exemple un email.

Attendu :

- ajouter `copyable()` sur fields de table ;
- integrer Stimulus clipboard avec feedback toast ;
- supporter valeur affichee vs valeur copiee ;
- ajouter tests JS et rendu Twig.

### BKL-115 - [feature/P2] Ajouter tooltips et URL externes sur actions

Statut : done

Objectif : couvrir les actions Brands : `Visit website` et tooltips sur icones.

Attendu :

- ajouter `tooltip()` sur actions ;
- permettre URL absolue externe avec target configurable ;
- valider/sanitizer les URLs ;
- assurer rendu accessible via `aria-label`/`title` ;
- documenter route Symfony vs URL absolue.

Livré : TooltipActionInterface + TooltipActionTrait sur AbstractAction et RowAction, LinkAction (http/https), instanceof Twig test, ExternalUrlActionInterface, title+aria-label dans les templates.

### BKL-116 - [feature/P2] Ajouter badges dynamiques et raccourcis clavier sur actions

Statut : [x] livré — BadgeCapableInterface/Trait + ShortcutCapableInterface/Trait sur AbstractAction/RowAction/ModalAction ; lumine_shortcuts_controller.js Stimulus ; rendu badges server-side sur show/edit ; table conflits clavier dans docs/actions.md.

Objectif : couvrir les badges d'action et shortcuts type `Cmd+Shift+P`.

Attendu :

- ajouter `badge()` / `badgeColor()` sur actions ;
- accepter valeur statique ou callback Doctrine/record avec garde N+1 ;
- ajouter `shortcut()` sur actions de page/detail ;
- implementer les raccourcis via Stimulus avec nettoyage dans `disconnect()` ;
- documenter les conflits navigateur possibles.

### BKL-117 - [feature/P2] Ajouter modes d'affichage des filtres

Statut : terminé

Objectif : supporter filtres inline, panneau collapsible et filtres au-dessus du contenu.

Attendu :

- ajouter une option de layout des filtres par resource ;
- conserver etat URL et badge de nombre actif ;
- verifier responsive et accessibilite ;
- couvrir le cas Products "filters above content".

Implémenté : FilterLayout enum (Inline/CollapsiblePanel/AboveContent), withFilterLayout() sur AbstractResource, template conditionnel dans ResourceList.html.twig, lumine-collapsible réutilisé pour le panneau collapsible.

### BKL-118 - [feature/P2] Ajouter un TernaryFilter explicite

Statut : [x] done

Objectif : fournir un filtre boolean trois etats avec libelles configurables.

Attendu :

- verifier si `BooleanFilter` actuel couvre deja tout le besoin ;
- sinon ajouter `TernaryFilter` ;
- documenter difference entre `BooleanFilter` et `TernaryFilter` ;
- ajouter tests composant.

Implémenté : `TernaryFilter` extends `AbstractFilter`, type `'ternary'`, fluent `withTrueLabel/withFalseLabel/withNullLabel` (immutable clones), apply() identique à `BooleanFilter`. Twig branch `filter.type == 'ternary'` dans `ResourceList.html.twig`. Demo : `ArticleResource.featured` remplacé. 19 tests unitaires.

### BKL-119 - [feature/P2] Permettre le placement header/page des actions import/export

Statut : terminé

Objectif : reproduire `Import product categories` et `Export brands` en header actions.

Attendu :

- customiser label, icon, couleur et emplacement des actions import/export ;
- garder les endpoints actuels pour BC ;
- verifier roles, CSRF et formats ;
- ajouter demo.

Implémentation : ActionPlacement enum + PlaceableActionInterface/ColorableActionInterface/LabelableActionInterface · withLabel/withIcon/withColor/withPlacement sur ImportAction/ExportAction · header_actions block dans layout.html.twig · list.html.twig override · ux_icon() pour les SVGs.

- ~~BKL-119-debt-01~~ ✅ [review-debt] : `configureActions()` appelé deux fois par requête sur la page liste — une fois dans `header_actions` (list.html.twig), une fois dans ResourceListComponent. Risque N+1 si configureActions() devient non-trivial. Passer `headerActions` précalculé depuis le contrôleur. **Résolu** : `actions` précalculé dans `AdminController::list()`, `list.html.twig` utilise `actions.all()` au lieu de `resource.configureActions().all()`.

### BKL-120 - [feature/P2] Ajouter une sous-navigation de resource

Statut : fait (PR #144)

Objectif : relier `View`, `Edit`, relation managers et pages enfants avec des tabs de resource.

Attendu :

- ajouter sous-navigation par resource ;
- supporter pages show/edit/custom/relation managers ;
- gerer breadcrumbs et etat actif ;
- eviter les doublons avec les tabs de table (`BKL-091`).

### BKL-121 - [feature/P2] Ajouter des pages relationnelles dediees

Statut : fait (PR #146)

Objectif : gerer des pages enfants dediees type `Posts > Comments`, en plus des relation managers embeds.

Attendu :

- ajouter nested routes relationnelles dediees ;
- gerer breadcrumbs, ownership, security et actions ;
- reutiliser autant que possible les relation managers existants ;
- documenter les differences avec l'embed actuel.

### BKL-122 - [feature/P2] Ajouter un mode CRUD modal sur la liste

Statut : fait (PR #150)

Objectif : creer, editer et supprimer des records sans quitter la liste, comme le mode "Manage records" Filament.

Attendu :

- ajouter un mode resource opt-in ;
- reutiliser le formulaire resource existant dans des modales ;
- gerer validation, flash, rafraichissement de liste et permissions ;
- tester create/edit/delete en modal.

### BKL-123 - [feature/P3] Ajouter un centre de notifications

Statut : [x] done

Objectif : distinguer flash/toasts ephemeres et panneau de notifications persistant.

Attendu :

- definir si le stockage appartient au bundle ou a l'application ;
- fournir une abstraction minimale compatible Symfony ;
- rendre le panneau et l'etat vide ;
- documenter l'integration.

Implémenté : NotificationInterface + SessionNotificationStorage (session key: lumine_admin.notifications) + NotificationService facade + 2 routes POST CSRF-protégées + panneau dropdown Stimulus header + état vide + traductions EN/FR.

### BKL-124 - [feature/P3] Ajouter un BuilderField

Statut : livré ✅

Objectif : supporter des blocs de contenu heterogenes comme les builder blocks Projects.

Attendu :

- etudier un `BuilderField` distinct de `CollectionField` ;
- supporter plusieurs types de blocs avec schemas differents ;
- definir stockage et validation ;
- ne pas prioriser avant `BKL-104`.

Livré : `BuilderBlockDefinition` (VO immutable clone-based), `BuilderField` (extends `AbstractField`, `withBlock()`/`withAllowReorder()`), `BuilderType` (PRE_SET_DATA + PRE_SUBMIT + CallbackTransformer JSON), `lumine_builder_controller.js` (Stimulus: add/remove/reorder + dropdown picker), branche `lumine_builder` dans `_section.html.twig`, clés i18n EN+FR. Tests unitaires (14) et fonctionnels (3) couvrant render, existing blocks, submit JSON. Fixes collatéraux : `canDelete` manquant dans `edit()` (BKL-120) et icônes heroicons `arrow-up-tray`/`arrow-down-tray` manquantes (BKL-119).

### BKL-125 - [feature/P3] Ajouter des layouts de colonnes de table

Statut : ✅ livré — PR #162 / #164 (`StackedColumn` + `FieldCollection::getColumnLayout()`, wiring `ResourceListComponent`)

Objectif : permettre des colonnes multi-row, split et stack.

Attendu :

- ajouter des layouts de colonnes dans les tables ;
- supporter stack de champs dans une cellule ;
- definir tri/search/export pour les champs imbriques ;
- ajouter demo.

### BKL-126 - [feature/P3] Ajouter le live polling des listes

Statut : ✅ livré — fix inclus (commit 83a17bf)

Objectif : rafraichir automatiquement une table, comme Expenses toutes les 30 secondes.

Attendu :

- ajouter `poll(interval)` sur les listes LiveComponent ;
- preserver selection bulk, pagination, filtres et modales ouvertes ;
- ajouter garde-fous de performance ;
- documenter les usages recommandes.

Fix : syntaxe `data-poll` inversee dans `ResourceList.html.twig` — `$render|delay(N)` → `delay(N)|$render` (le modificateur doit preceder l'action). Provoquait un 500 en boucle sur toute resource utilisant `poll()`.

### BKL-127 - [feature/P3] Enrichir le maker par introspection Doctrine

Statut : done

Objectif : generer automatiquement champs, filtres et relations de base depuis le modele.

Attendu :

- introspecter metadata Doctrine ;
- generer fields pertinents par type ;
- proposer filtres/relations de base ;
- garder le fichier genere sobre et reviewable ;
- tester la generation sur plusieurs entites fixtures.

Implémentation : MakeAdminResource enrichi (TextareaField, DateField, TimeField, EnumField, RelationField, configureFilters automatique).

### BKL-114-debt-01 - [review-debt] transitionend listener in lumine_toast_controller missing e.target guard

Statut : fait (PR #151)

Découvert lors de la review BKL-114. Pre-existing in `assets/controllers/lumine_toast_controller.js`: `{ once: true }` handler fires on the first child `transitionend` that bubbles — not the item's own. Now exposed by the `addItem()` method path used by the clipboard controller.

Attendu :
- nommer le handler transitionend
- ajouter un guard `e.target === item`
- appeler `removeEventListener` manuellement (pas `{ once: true }`)

### BKL-128 - [demo/P3] Ajouter une demo metier HR/Shop inspiree Filament

Statut : livré
Livré : `feat/bkl-128-hr-demo` — Department, Employee, LeaveRequest + 8 départements, 15 employés, 12 congés en fixtures ; DepartmentResource, EmployeeResource (Tabs+TableTabs), LeaveRequestResource (ModalActions approve/reject) ; 13 smoke tests ; demo-coverage.md mis à jour.

Objectif : disposer d'une demo de parite produit avec donnees metier realistes.

Attendu :

- ajouter progressivement entites/resources demo `Employee`, `Department`, `LeaveRequest`, `Expense`, `ExpenseLine`, `Timesheet`, `Project` ou equivalents Shop ;
- ne pas commencer avant les briques transverses prioritaires (`BKL-088` a `BKL-106`) ;
- ajouter fixtures realistes et smoke tests ;
- mettre a jour `docs/demo-coverage.md`.

### BKL-129 - [review-debt] BuilderField: evaluer passage a un pattern clone-based pour withBlock/withAllowReorder

Statut : fait

Source : revue BKL-124 — finding #1.

Decision : renommer les methodes mutantes plutot que clone-based. `withBlock()` → `addBlock()` (semantique collection), `withAllowReorder()` → `allowReorder()` (coherent avec `toggleable()`, `badge()` dans `AbstractField`). `BuilderField` reste mutable comme `AbstractField`. Tous les appelants mis a jour (src, tests, fixture, demo, docs).

### BKL-130 - [review-debt] BuilderType: ajouter des tests unitaires pour le transformer et PRE_SUBMIT

Statut : fait (PR #155)

Source : revue BKL-124 — finding #7.

Ajouter des tests unitaires couvrant : `reverseTransform` produit un JSON valide avec la cle `_type` ; `PRE_SUBMIT` ignore les blocs de type inconnu ; le transformer ignore les items malformes.

### BKL-131 - [debt] lumine_toggle_controller.test.js — 3 tests en echec

Statut : fait (PR #154)

`tests/js/lumine_toggle_controller.test.js` a 3 tests qui echouent depuis la branche main, non lies a une US recente :

- `toggle inverts checkbox checked and updates aria-checked`
- `onKeydown Enter triggers toggle`
- `onKeydown Space triggers toggle`

Tous echouent avec `expected false to be true` sur `checkbox.checked` apres dispatch d'un evenement `click`/`keydown`. Probable probleme de timing JSDOM (l'action Stimulus ne fire pas dans la meme microtask que le dispatch) — verifier si `await userEvent.click()` ou `await vi.runAllTimersAsync()` resout le probleme.

Attendu :
- diagnostiquer la cause exacte (timing JSDOM, wiring Stimulus, ou bug controller)
- corriger le test ou le controller selon la cause
- s'assurer que les 33 tests JS passent en entier

## Audit Fable 5 — findings non tracés (ajout 2026-06-23)

Findings issus des fichiers `test-fable/` identifiés lors de la revue croisée du 2026-06-23 comme n'ayant aucun ticket BKL existant. Organisés en trois sous-groupes : qualité/sécurité (`05-code-review.md`), incohérences de design (`04-incoherences.md`), fonctionnalités manquantes structurantes (`06-fonctionnalites-manquantes.md`).

---

### BKL-132 - [debt/P1] AdminController — extraction ExportService / ImportService ✅

Source : `test-fable/05-code-review.md` — REV AdminController (god class 1020 lignes).

`AdminController` cumule routing, CRUD, export CSV/XLSX, import CSV, navigation, relation managers et sécurité dans un seul fichier. Extraire au minimum `ExportService` et `ImportService` pour réduire la surface de test et permettre la réutilisation.

Attendu :
- Créer `ExportService` (méthode `streamCsv()` et `streamXlsx()`) + `ImportService` (méthode `import()`)
- Déléguer depuis les actions `export()` et `import()` du contrôleur
- Aucune régression fonctionnelle

✅ Livré : `ExportService` (`streamCsv`/`streamXlsx`, `sanitizeExportCellValue` privée) + `ImportService` (`processCsvImport`) dans `src/Service/`. `AdminController` délègue aux deux services ; méthodes privées supprimées du contrôleur. Auto-wiré via `config/services.yaml`.

---

### BKL-133 - [bug/P2] sanitizeExportCellValue — tabulation et CR non échappés

✅ **Livré** — PR#169 mergée

Source : `test-fable/05-code-review.md` — AdminController.

`sanitizeExportCellValue()` échappe les sauts de ligne (`\n`) mais pas la tabulation (`\t`) ni le retour chariot (`\r`). Un champ texte contenant `\t` casse les colonnes CSV ; `\r` peut causer des problèmes d'interopérabilité Excel/LibreOffice.

Livré : `\t` et `\r` ajoutés à `str_replace()` dans `sanitizeExportCellValue()` — CSV et XLSX. 1 nouveau test `testExportCsvSanitizesTabAndCarriageReturn`.

---

### BKL-134 - [bug/P2] import() — validation du type MIME réel absente, fgetcsv() sans longueur max

✅ **Livré** — PR #bkl-134

Source : `test-fable/05-code-review.md` — AdminController.

L'action `import()` se fie à l'extension déclarée par le client sans vérifier le type MIME réel du fichier (risque d'upload arbitraire). Par ailleurs, `fgetcsv()` est appelé sans argument `length`, ce qui peut bloquer sur des lignes très longues.

Corrigé :
- Whitelist MIME `['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel']` via `$file->getMimeType()` avant traitement
- `fgetcsv($handle, length: 65536)` sur les deux appels (header skip + boucle)
- Bonus : doublon `use GroupableFieldInterface` + `$groupBy`/`$groupDir` dans `ResourceListComponent` (bug BKL-125 non nettoyé)

---

### BKL-135 - [bug/P2] relationNew() — add($child) exécuté sur GET

Statut : ✅ Livré — PR #172

Source : `test-fable/05-code-review.md` — AdminController.

Dans `relationNew()`, `$parentCollection->add($child)` est appelé dès la requête GET afin de rattacher l'enfant au parent pour la validation. Cette mutation de l'entité parente sur GET peut déclencher une mise à jour Doctrine involontaire si l'UnitOfWork est flushé ailleurs dans la même requête.

Livré : `add($child)` déplacé dans la branche `isSubmitted && isValid` de `relationNew()`. Test `testRelationNewGetDoesNotMutateParentCollection` ajouté.

---

### BKL-136 - [bug/P1] denyUnauthorizedAction() — match sans branche default → UnhandledMatchError 500

Source : `test-fable/05-code-review.md` — AdminController.

L'expression `match` dans `denyUnauthorizedAction()` ne couvre pas tous les cas possibles. L'ajout d'un nouveau `AdminPermission` case sans mettre à jour ce match lève une `UnhandledMatchError` non attrapée → HTTP 500 opaque.

Attendu : ajouter une branche `default => null` (ou logguer + lever une exception métier explicite).

Livré : branche `default => throw new \LogicException(...)` dans `denyUnauthorizedAction()` — message explicite incluant le nom de l'action inconnue. Test unitaire via réflexion vérifie que `\LogicException` (catchable) remplace `UnhandledMatchError` (uncatchable). Correction annexe : doublons de `use`/propriétés/méthodes dans `ResourceListComponent` introduits par BKL-125 supprimés pour débloquer la suite de tests.

---

### BKL-137 - [bug/P2] Soft-delete par duck-typing — toute propriété deletedAt active la feature

Statut : ✅ Livré — PR #179

Source : `test-fable/05-code-review.md` — AbstractResource / `test-fable/01-architecture.md`.

La détection soft-delete se fait par réflexion sur la présence d'une propriété `deletedAt`, sans vérifier son type. Toute entité possédant un champ `deletedAt` de type quelconque (string, int, bool) active silencieusement la corbeille.

Livré : `isSoftDeletable()` vérifie via `ReflectionNamedType` que le type est `\DateTimeImmutable` ou `\DateTimeInterface` (nullable autorisé). 5 tests unitaires ajoutés.

---

### BKL-138 - [bug/P2] getLabel() — pluralisation naïve produit « Categorys », « Companys »

Statut : ✅ Livré — PR #173

Source : `test-fable/05-code-review.md` — AbstractResource.

`getLabel()` pluralise en ajoutant `'s'` au nom de classe. Les noms se terminant par `y` (Category, Company) produisent des labels incorrects. Idem pour les mots irréguliers (Person → Persons au lieu de People).

Livré : `doctrine/inflector ^2.0` ajouté en dépendance explicite. `getPluralLabel()` utilise `InflectorFactory` pour la pluralisation correcte. `pluralLabel` param ajouté à `AsAdminResource` pour override explicite. 6 tests unitaires ajoutés.

---

### BKL-139 - [bug/P2] resolveBadge() — avale tout \Throwable silencieusement

Statut : ✅ Livré — PR #174

Source : `test-fable/05-code-review.md` — AbstractResource.

Le catch sur `\Throwable` dans `resolveBadge()` retourne `0` sans logger, rendant les badges buggés invisibles en production.

Livré : `AbstractResource` implémente `LoggerAwareInterface` via `LoggerAwareTrait`. `catch (\Throwable $e)` log un `warning` avec classe, message et contexte exception. 2 tests unitaires ajoutés.

---

### BKL-140 - [bug/P3] ColorField — rejette les couleurs 4 et 8 chiffres (#rgba, #rrggbbaa)

Source : `test-fable/05-code-review.md` — Field.

La regex de validation CSS color accepte uniquement les formats 3 et 6 chiffres hexadécimaux. Les formats 4 (`#rgba`) et 8 (`#rrggbbaa`) chiffres (CSS Color Level 4) sont rejetés.

Livré : regex étendue `#[0-9a-fA-F]{3,4}|#[0-9a-fA-F]{6}|#[0-9a-fA-F]{8}`. 18 assertions. — PR #184 ✅

---

### BKL-141 - [bug/P3] generateLabel() — acronymes mal découpés (apiKey → « Api Key », userID → « User I D »)

Source : `test-fable/05-code-review.md` — Field.

La fonction `generateLabel()` utilise un split naïf sur les majuscules. Les acronymes (`ID`, `URL`, `API`) sont découpés lettre par lettre.

Livré : regex lookbehind/lookahead `(?<=[a-z])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])`. 20 tests. — PR #185 ✅

---

### BKL-142 - [bug/P2] FileField::renderValue() — nom de fichier non encodé pour l'URL

Statut : ✅ Livré — PR #175

Source : `test-fable/05-code-review.md` — Field.

Le nom de fichier est injecté directement dans le `href` sans `rawurlencode()`. Un fichier dont le nom contient des espaces ou des caractères spéciaux produit un lien cassé.

Livré : `rawurlencode()` appliqué sur le segment filename dans le `href`. Texte du lien reste non-encodé. 2 tests ajoutés.

Attendu : appliquer `rawurlencode()` sur le segment nom de fichier dans l'URL générée.

---

### BKL-143 - [bug/P2] AbstractFilter::isEmpty() — tout array non-vide considéré non-vide à tort

Statut : ✅ Livré — PR #176

Source : `test-fable/05-code-review.md` — Filter.

`isEmpty()` retourne `false` pour tout `array` passé en valeur, même un tableau de chaînes vides `['', '']`. Les filtres multi-valeurs (EntityFilter multiple, QueryBuilderFilter) apparaissent actifs alors qu'ils ne filtrent rien.

Livré : `array_filter($value, fn($v) => $v !== null && $v !== '') === []` comme critère vide pour les arrays. 6 cas de test ajoutés.

---

### BKL-144 - [bug/P2] BooleanFilter — ne reconnaît pas 'true' / 'on' comme vraies valeurs booléennes

Statut : ✅ Livré — PR #177

Source : `test-fable/05-code-review.md` — Filter.

`BooleanFilter` compare strictement à `true`/`false` booléens. Les valeurs de query string `'true'`, `'on'`, `'1'` (issues de checkbox HTML) ne sont pas reconnues.

Livré : `AbstractFilter::parseBooleanValue()` helper via `filter_var(FILTER_VALIDATE_BOOLEAN)`. `BooleanFilter` et `TernaryFilter` utilisent ce helper. 10 tests ajoutés.

---

### BKL-145 - [bug/P2] TagsType::reverseTransform — trim(null) deprecated PHP 8.1+

Source : `test-fable/05-code-review.md` — Form.

`reverseTransform()` appelle `trim()` sur chaque valeur du tableau sans vérifier que la valeur est une string. Sur PHP 8.1+, `trim(null)` déclenche une `TypeError`.

Livré : closure explicite appelant `trim()` uniquement sur les strings. Non-strings filtrés en aval. 7 tests ajoutés. — PR #178 ✅

---

### BKL-146 - [bug/P2] BulkAction::execute() — paramètre $resource ignoré

Statut : ✅ Livré — PR #180

Source : `test-fable/05-code-review.md` — Action.

La méthode `BulkAction::execute()` reçoit `$resource` en paramètre mais ne l'utilise pas dans l'implémentation de base. Toute bulk action custom qui s'appuie sur ce paramètre se retrouve sans resource.

Livré : `$resource` transmis en 3e argument à `executeWithLifecycle()`. Hooks `validateUsing/before/after` reçoivent désormais `(array $ids, EM $em, AbstractResource $resource)`. 7 tests ajoutés.

---

### BKL-147 - [bug/P2] AbstractTableWidget::resolveRows() — resource non enregistrée = retour silencieux

Source : `test-fable/05-code-review.md` — Dashboard.

Si la resource référencée par un `AbstractTableWidget` n'est pas enregistrée dans le registry, `resolveRows()` retourne silencieusement un tableau vide sans log ni exception. Le widget s'affiche vide sans aucun indice.

Livré : `\RuntimeException` levée avec slug + classe widget. Tests unitaires ajoutés. — PR #181 ✅

---

### BKL-148 - [bug/P2] NavigationLink — interdit les URLs relatives (liens internes /reports)

Source : `test-fable/05-code-review.md` — Navigation / `test-fable/04-incoherences.md`.

La validation de `NavigationLink::url` impose un schéma `http(s)://`, rendant impossibles les liens internes relatifs comme `/reports` ou `{{ path('app_report') }}`.

Livré : URLs relatives (`/...`) et ancres (`#...`) autorisées. 5 tests ajoutés. — PR #182 ✅

---

### BKL-149 - [debt/P3] Slugs réservés non protégés — collision de routes silencieuse

Source : `test-fable/05-code-review.md` — Routing.

Les slugs `new`, `bulk`, `import`, `export` sont utilisés comme segments de route par le bundle. Une resource dont le slug correspond à l'un de ces mots écrase silencieusement la route du bundle sans erreur au boot.

Livré : `RESERVED_SLUGS` + guard `\InvalidArgumentException` dans `ResourceRegistry::initialize()`. 4 tests dataProvider. — PR #187 ✅

---

### BKL-150 - [debt/P3] lumine_xlsx_available figé à la compilation du conteneur

Source : `test-fable/05-code-review.md` — Bundle.

Le paramètre `lumine_xlsx_available` est résolu une seule fois à la compilation. Installer/désinstaller PhpSpreadsheet sans vider le cache ne reflète pas le changement en prod.

Livré : détection runtime `class_exists(Spreadsheet::class)` dans ExportService/Twig extension — paramètre compilé supprimé. — PR #186 ✅

---

### BKL-151 - [debt/P3] table.html.twig — condition colonne Actions dupliquée

Source : `test-fable/05-code-review.md` — templates.

La condition d'affichage de la colonne « Actions » dans `table.html.twig` est écrite deux fois (header et body). Toute modification doit être répercutée manuellement.

Livré : `{% set hasActionColumn = ... %}` extrait en ligne 3, 4 occurrences (thead/colspan/tbody/tfoot) unifiées. — PR #188 ✅

---

### BKL-152 - [bug/P2] Boutons modal/bulk/row actions — requiredRole non vérifiée côté template

Source : `test-fable/05-code-review.md` — templates / `test-fable/04-incoherences.md`.

Les boutons d'actions row, bulk et modal sont rendus dans certains templates sans vérifier `is_granted(action.requiredRole)`, contrairement aux actions header. Un utilisateur non autorisé voit les boutons (ils échouent côté serveur mais la UI est incorrecte).

Attendu : uniformiser le guard `is_granted` sur tous les types d'actions dans les templates de liste.

> ✅ Implémenté : guard `is_granted(action.requiredRole)` ajouté sur les boucles row/modal/bulk dans `table.html.twig` et `ResourceList.html.twig`.

---

### BKL-153 - [debt/P3] Conventions de factory hétérogènes — new() / make() / forEnum() / forEntity()

Source : `test-fable/04-incoherences.md`.

Les classes de configuration utilisent trois noms de factory différents pour le même geste : `new()`, `make()`, `forEnum()`, `forType()`, `forEntity()`. Aucune règle documentée ne guide le choix.

Livré : `new()` déprécié (E_USER_DEPRECATED) sur AbstractField/Filter/Entry + widgets ; `forFoo()` conservé pour valeur sémantique. Convention documentée dans CONTRIBUTING.md. — PR #189 ✅

---

### BKL-154 - [debt/P3] Setters hétérogènes — min()/max() vs setMin()/setMax() ; section sans with*

Source : `test-fable/04-incoherences.md`.

`RangeFilter` expose `min()`/`max()` sans préfixe, `NumberField` expose `setMin()`/`setMax()`. Par ailleurs, `Section::description()` n'a pas de préfixe `with*`, violant la règle de nommage des setters fluents (cf. mémoire projet `feedback_twig_setter_naming.md`).

Livré : `withMin/Max/Step/Description/Collapsible/Columns/Fields()` sur Filter/Field/Section. Anciens noms aliasés E_USER_DEPRECATED. — PR #190 ✅

---

### BKL-155 - [debt/P3] MoneyField::number_format — format FR figé, non locale-aware

Source : `test-fable/04-incoherences.md`.

`MoneyField` formate les montants avec `, ` (virgule + espace insécable) indépendamment de la locale de l'application. Les installations en anglais affichent un format inattendu.

Livré : `LOCALE_SEPARATORS` map + `\Locale::getDefault()` + `withLocale()/withDecimalSeparator()/withThousandsSeparator()`. 20+ locales couvertes. — PR #191 ✅

---

### BKL-156 - [debt/P3] FilterCollection / ActionCollection — interfaces Countable/itérable incohérentes

Source : `test-fable/04-incoherences.md`.

`FilterCollection` implémente `Countable` mais pas `\IteratorAggregate`. `ActionCollection` n'implémente ni l'un ni l'autre. L'usage en `foreach` ou `count()` direct est impossible sans passer par `.all()`.

Livré : `Countable + IteratorAggregate` sur FilterCollection, ActionCollection, BulkActionCollection, RowActionCollection, ModalActionCollection. — PR #192 ✅

---

### BKL-157 - [feature/P1] Recherche et tri sur les relations (jointures DQL)

✅ **Livré** — PR en cours (branche `feat/BKL-157-relation-join-sort-filter`)

Source : `test-fable/06-fonctionnalites-manquantes.md` — #2 (classé structurant par Fable).

Il est impossible de trier ou filtrer la liste sur un champ d'une entité liée (`author.name`, `category.title`). La fonctionnalité requiert la génération de jointures dans le QueryBuilder, dépend de BKL-027 (alias Doctrine `e`, livré).

Livré :
- Détection des champs `relation.field` dans `sort` et `configureFilters()` (chemin pointé)
- Génération automatique du `LEFT JOIN` correspondant dans `buildFilteredQueryBuilder()` via registre de jointures idempotent (`$ensureJoin`)
- Validation via `ClassMetadata::hasAssociation()` — anti-injection DQL
- Démo : `OrderResource::configureFilters()` avec `TextFilter` sur `customer.name`
- 5 tests dans `RelationJoinTest` : tri ASC/DESC, filtre texte, fallback relation inconnue, déduplication de jointure

---

### BKL-158 - [feature/P2] Validation groups et FormType custom par resource

Source : `test-fable/06-fonctionnalites-manquantes.md` — #6.

Il n'est pas possible de définir des groupes de validation différents selon l'opération (création vs édition), ni de passer des options de FormType custom (ex. `attr`, `required`, `constraints` dynamiques) par resource.

Livré : `configureFormOptions(string $operation): array` sur `AbstractResource` — mergé dans `buildEntityForm()`. Docs + 5 tests. — PR #183 ✅

---

### BKL-159 - [feature/P3] Import CSV — mapping de colonnes, séparateur configurable, dry-run

Source : `test-fable/06-fonctionnalites-manquantes.md` — #9.

L'import CSV suppose une correspondance exacte entête → propriété et un séparateur `,`. Aucun mode dry-run / prévisualisation n'est disponible avant le flush.

Livré : `withSeparator()`, `withColumnMapping()`, `withDryRun()` sur `ImportAction`. Badge dry-run en template. 13 tests. — PR #193 ✅

Attendu :
- Permettre de configurer le séparateur via `ImportAction::withSeparator()`
- Ajouter un mapping explicite colonne → propriété (optionnel, fallback auto)
- Ajouter un mode `dryRun` qui valide sans flush et retourne un rapport

---

### BKL-160 - [feature/P3] Navigation précédent/suivant entre records sur la page show/edit

Source : `test-fable/06-fonctionnalites-manquantes.md` — #13.

La page de détail n'offre pas de navigation vers le record précédent ou suivant dans la liste courante (avec les filtres et le tri actifs).

Livré : `findAdjacentRecords()` dans AdminController, liens prev/next dans show.html.twig et edit.html.twig. — PR #194 ✅

---

### BKL-161 - [feature/P3] Impersonation switch_user dans le menu utilisateur

Source : `test-fable/06-fonctionnalites-manquantes.md` — #14.

Aucune interface d'impersonation (`switch_user` Symfony) n'est exposée dans le menu utilisateur admin, alors que la feature est disponible dans le framework.

Livré : config `impersonation.enabled` + UI sidebar + exit banner + 4 tests fonctionnels. — PR #195 ✅

---

### BKL-162 - [feature/P3] Breadcrumb généralisé — pages import, relation form, wizard

Source : `test-fable/06-fonctionnalites-manquantes.md` — #17.

Le fil d'Ariane est présent sur les pages CRUD principales mais absent des pages secondaires (import, formulaire de relation, étapes wizard).

Attendu : étendre le block `breadcrumb` de chaque template secondaire avec le contexte resource + action.

Livré : entity label dans les breadcrumbs relation (form.html.twig + list.html.twig) + 3 tests fonctionnels. — PR #196 ✅

- `relation/form.html.twig` : breadcrumb affiche `resource.getEntityLabel(parent)` au lieu de `#id` pour cohérence avec show/edit
- `relation/list.html.twig` : idem — affiche le label de l'entité parente plutôt que l'identifiant brut
- import.html.twig, resource/new.html.twig, resource/edit.html.twig, resource/show.html.twig, resource/list.html.twig : breadcrumbs déjà présents et complets
- `modal_crud_form.html.twig`, `modal_action_form.html.twig`, `inline_create_form.html.twig` : partials turbo-frame, pas de breadcrumb (pas de contexte page complète)
- `_wizard.html.twig` : composant embarqué dans new/edit, breadcrumb hérité du template parent
- 3 tests fonctionnels ajoutés pour valider le label dans le breadcrumb relation (new, edit, list)

---

### BKL-163 - [feature/P2] Audit log — historique des modifications admin

Source : `test-fable/06-fonctionnalites-manquantes.md` — #20.

Aucun historique des actions admin (qui a créé/modifié/supprimé quoi et quand) n'est disponible.

Livré : `AuditLogSubscriber` bundle · entité `AdminAuditLog` (app) · `AuditLogResource` read-only · config `audit_log.enabled/entity_class` · 7 tests. — PR #197 ✅

---

### BKL-164 - [feature/P3] DataCollector Symfony — panneau debug AdminBundle

Source : `test-fable/06-fonctionnalites-manquantes.md` — #24.

Aucun DataCollector n'est enregistré pour le bundle. En mode debug, il est impossible de voir les resources chargées, les actions exécutées, ou les requêtes générées par les filtres.

Livré : `AdminDataCollector` + template WebProfiler · enregistrement conditionnel via `interface_exists` · 7 tests unitaires. — PR #198 ✅
- Implémenter `DataCollectorInterface` avec : resource active, nombre de résultats, requête DQL, filtres appliqués
- Enregistrer comme service `data_collector` avec template Profiler

---

### BKL-165 - [debt/P1] Tests unitaires Infolist entries (12/16 sans couverture)

Statut : ✅ Livré — PR #199

Source : `docs/internal/test-coverage-gaps.md` — audit couverture 2026-06-25.

Livré : 12 fichiers de test créés (TextEntry, BadgeEntry, IconEntry, ImageEntry, MediaEntry, RichTextEntry, KeyValueEntry, TableEntry, RepeatableEntry, Section, ColorPalette, SafeUrl). 166 tests, 245 assertions, couverture 100% lignes.

---

### BKL-166 - [debt/P1] Tests unitaires Actions CRUD (sans test unitaire dédié)

Statut : ✅ Livré — PR #201

Source : `docs/internal/test-coverage-gaps.md` — audit couverture 2026-06-25.

Livré : 8 fichiers de test (CreateAction, EditAction, DeleteAction, ShowAction, ForceDeleteAction, ReplicateAction, ModalAction, ModalSecondaryAction). 101 tests, 225 assertions, couverture 100% sur AbstractAction + ModalAction.

---

### BKL-167 - [debt/P1] Vitest Stimulus controllers P0 — wizard, tabs, modal_action, reactive_form, autocomplete

Statut : ✅ Livré — PR #203

Source : `docs/internal/test-coverage-gaps.md` — audit couverture 2026-06-25.

Livré : 5 fichiers Vitest (wizard 9 tests, tabs 6 tests, modal_action 9 tests, reactive_form 10 tests, autocomplete 16 tests). 85 tests, tous verts.

---

### BKL-168 - [debt/P2] Vitest Stimulus controllers P1 — builder, bulk, collection, repeater, slug, dropdown

Statut : ✅ Livré — PR #200

Source : `docs/internal/test-coverage-gaps.md` — audit couverture 2026-06-25.

Livré : 6 fichiers Vitest (builder, bulk, collection, repeater, slug, dropdown). 87 tests, tous verts.

---

### BKL-169 - [debt/P2] Vitest Stimulus controllers P2 — inline_create, modal_crud, notifications, shortcuts, toast, chart

Statut : ✅ Livré — PR #202

Source : `docs/internal/test-coverage-gaps.md` — audit couverture 2026-06-25.

Livré : 6 fichiers Vitest (inline_create, modal_crud, notifications, shortcuts, toast, chart). 85 tests, tous verts. chart.js ajouté en dépendance.

---

### BKL-170 - [debt/P2] Tests unitaires Form types manquants

Source : `docs/internal/test-coverage-gaps.md` — audit couverture 2026-06-25.

6 des 11 Form types n'ont aucun test : `RichTextType`, `RepeaterType`, `SlugType`, `PasswordType`, `RepeatedPasswordType`, `KeyValueType`. Les logiques de transformation (`transform()`/`reverseTransform()`) et les options Symfony Form ne sont pas validées. Risque : régressions silencieuses identiques à `TagsType::reverseTransform` (BKL-145).

Statut : ✅ Livré — PR #204

Livré : 6 tests TypeTestCase (RichTextType, RepeaterType, SlugType, PasswordType, RepeatedPasswordType, KeyValueType). 44 tests, tous verts.

---

### BKL-171 - [debt/P2] Tests Playwright edge cases et flows complexes

Source : `docs/internal/test-coverage-gaps.md` — audit couverture 2026-06-25.

Les 6 specs Playwright actuelles couvrent uniquement le happy path CRUD. Manquent : états d'erreur et validations de formulaire, flow Wizard complet (multi-step), actions bulk, page show / Infolist, export et import, filtres avancés (`DateRangeFilter`, `NumberRangeFilter`), impersonation, notifications.

Statut : ✅ Livré — PR #206

Livré : product.spec.ts + article.spec.ts + order.spec.ts étendus (validation, bulk, infolist, DateRange, NumberRange, export), wizard.spec.ts créé (flow complet multi-step).

---

### BKL-172 - [debt/P3] Tests unitaires Dashboard widgets manquants

Source : `docs/internal/test-coverage-gaps.md` — audit couverture 2026-06-25.

`BarChart`, `LineChart`, `PieChart` et `AbstractTableWidget` n'ont aucun test unitaire. La logique de requête (DQL, paramètres de période) et la structure de données retournée (labels/datasets) ne sont pas validées.

Statut : ✅ Livré — PR #205

Livré : 4 tests (BarChart, LineChart, PieChart, AbstractTableWidget). 45 tests, tous verts.

---

### BKL-173 - [debt/P3] Tests unitaires Fields manquants — KeyValueField, RangeField, StackedColumn

Source : `docs/internal/test-coverage-gaps.md` — audit couverture 2026-06-25.

`KeyValueField`, `RangeField` et `StackedColumn` n'ont aucun test unitaire. Couverture globale des Fields : 37/40 (92,5%).

Statut : ✅ Livré — PR #207

Livré : 3 tests (KeyValueField 11 tests, RangeField 17 tests, StackedColumn 13 tests). Couverture 100% lignes sur les 3 classes.

---

### BKL-174 - [debt/P3] Tests unitaires LocaleController

Source : `docs/internal/test-coverage-gaps.md` — audit couverture 2026-06-25.

`LocaleController` est le seul controller du bundle sans test fonctionnel. Il gère le changement de locale en session — un bug passerait inaperçu jusqu'à une remontée utilisateur.

Statut : ✅ Livré — PR #208

Livré : 9 tests fonctionnels (locale valide, target/referer redirect, URLs externes rejetées, locale invalide 400, CSRF 403, non-authentifié 302). Couverture 100% LocaleController.

---

## Done recemment verifie par audit

- Bundle moderne via `AbstractBundle`.
- Autoconfiguration des resources et dashboards.
- Route loader dynamique.
- CRUD complet incluant show, delete, restore, import, export.
- LiveComponent resource list.
- Global search.
- Rich fields et layouts avances.
- Relation managers.
- Dashboard widgets dynamiques.
- Demo app riche.
- Suite de tests existante avec 50 fichiers.

### BKL-175 - [bug/P1] `AdminDataCollectorTest` — `ResourceRegistry` final, ne peut pas être mockée

Source : régression détectée lors de l'audit de couverture BKL-165→174 (2026-06-25).

`AdminDataCollectorTest` génère 8 erreurs `ClassIsFinalException` : `ResourceRegistry` est déclarée `final`, PHPUnit ne peut donc pas créer de mock. Les 8 tests du DataCollector (BKL-164, PR #198) sont en échec depuis le merge.

Deux options :
- **A (recommandée)** : extraire une interface `ResourceRegistryInterface` et la typer dans `AdminDataCollector` — les tests mockent l'interface, pas la classe concrète.
- **B** : utiliser un vrai `ResourceRegistry` in-memory dans les tests (pas de mock).

Statut : ✅ Livré — PR #210

Livré : `ResourceRegistryInterface` créée (all, getBySlug, has, getByClass) · `ResourceRegistry implements ResourceRegistryInterface` · `AdminDataCollector` typé sur l'interface · tests mockent l'interface. Les 8 erreurs sont corrigées.

---

### BKL-176 - [bug/P2] Demo app — traductions manquantes pour la section RH

Source : signalement utilisateur — seules les clés s'affichent dans la section RH de l'app de démo (2026-06-25).

Les resources `DepartmentResource`, `EmployeeResource` et `LeaveRequestResource` utilisent des clés de traduction absentes de `app/translations/messages.en.yaml` (et `messages.fr.yaml`).

**Clés manquantes identifiées :**

Navigation :
- `nav.group.hr`

DepartmentResource :
- `resource.department.label`

EmployeeResource :
- `resource.employee.label`
- `employee.tab.profile`
- `employee.tab.employment`
- `employee.tab_scope.active`
- `employee.tab_scope.inactive`

LeaveRequestResource :
- `resource.leave_request.label`
- `leave_request.action.approve`
- `leave_request.action.reject`
- `leave_request.tab_scope.pending`
- `leave_request.tab_scope.approved`
- `leave_request.tab_scope.rejected`

Statut : ✅ Livré — PR #209

Livré : 15 clés ajoutées dans messages.en.yaml + messages.fr.yaml (nav.group.hr, resource.department/employee/leave_request.label, employee.tab.*/tab_scope.*, leave_request.action.*/tab_scope.*). LeaveStatus labels hardcodés, pas de clés à ajouter.

### BKL-178 - [bug/P2] `ProductResource` demo — sections et autocomplete absents

Source : `testProductFormRendersSectionDescriptionsAndRelationAutocomplete` échoue depuis un refactor de `ProductResource` (2026-06-25). Le test attendait deux `Section` avec description et un `RelationField` en mode autocomplete — la resource actuelle n'a ni l'un ni l'autre.

Attendu :
- ajouter `Section::make('product.section.pricing', [...])->withDescription('product.section.pricing_description')` et `Section::make('product.section.classification', [...])->withDescription('product.section.classification_description')` dans `ProductResource::configureFields()` ;
- passer `RelationField::forEntity('category', Category::class)->searchable('category')` pour activer l'autocomplete ;
- vérifier que le test passe.

Statut : ✅ livré feat/bkl-178-productresource-demo

Livré : ajout de `.searchable('category')` sur `RelationField::forEntity('category', ...)` dans `ProductResource::configureFields()` — active l'autocomplete et rend `testProductFormRendersSectionDescriptionsAndRelationAutocomplete` vert (35 tests Product OK).

### BKL-177 - [debt/P2] Test fonctionnel pour `switchTab` et `setGroup` dans `ResourceListComponent`

Source : bug régressif — `#[LiveArg]` sur `switchTab` et `setGroup` supprimé deux fois par des commits WIP (435a064 → réintroduit par dea7dca, corrigé en e93fce4). Sans test couvrant l'appel LiveComponent à ces actions, la régression passe inaperçue.

Attendu :
- test fonctionnel qui déclenche `switchTab` via POST `/_components/Admin:ResourceList/switchTab` avec `data-live-tab-param` et vérifie HTTP 200 ;
- idem pour `setGroup` ;
- ajouter ces cas dans la suite existante des tests LiveComponent de `ResourceListComponent`.

---

### BKL-179 - [debt/P1] `AdminController` — extraction `InfolistRenderer`

Source : `AdminController` (~2 042 lignes) concentre des responsabilités de rendu qui n'appartiennent pas à un contrôleur Symfony. Les méthodes `buildInfolistEntry()`, `buildInfolistSections()`, `buildInfolistRows()` et `normalizeInfolistState()` constituent un sous-système autonome avec une chaîne `elseif instanceof` croissante : chaque nouveau type d'`EntryInterface` oblige à modifier le contrôleur (violation OCP).

Attendu :
- créer `src/Infolist/InfolistRenderer.php` (service autowired, tag implicite via `autoconfigure: true`) ;
- y déplacer les quatre méthodes privées concernées, sans en changer le comportement ;
- `AdminController` reçoit `InfolistRenderer` par injection constructeur et délègue les appels ;
- appliquer le **pattern Visitor** sur `EntryInterface` : ajouter `buildRenderedData(object $record, PropertyAccessorInterface $accessor): array` à l'interface et implémenter dans chaque `*Entry` existant — `InfolistRenderer` appelle `$entry->buildRenderedData(...)` et supprime la chaîne `elseif instanceof` ;
- tests unitaires `InfolistRendererTest` : un cas par type d'entry (BadgeEntry, IconEntry, ImageEntry, MediaEntry, RichTextEntry, KeyValueEntry, RepeatableEntry, TableEntry) + `normalizeInfolistState` sur tous les types scalaires ;
- test fonctionnel vérifiant que la page `show` rend correctement une resource utilisant `configureInfolist()`.

Contraintes Symfony :
- le service doit être déclaré via autowiring uniquement (pas d'entrée manuelle dans `services.yaml`) ;
- ne pas injecter `AdminController` dans le service (dépendance circulaire) ;
- `PropertyAccessorInterface` injecté dans `InfolistRenderer`, pas récupéré via le conteneur.

### BKL-180 - [debt/P2] `AdminController` — extraction `FormSectionBuilder`

Source : `buildSections()`, `buildFormSections()` et `buildDetailSections()` dans `AdminController` gèrent la mise en page des champs de formulaire/détail. La chaîne `elseif instanceof` (Section, Tabs, Wizard, StackedColumnInterface, Callout, FieldInterface) grandira à chaque nouveau layout, et le contrôleur ne devrait pas connaître ces types.

Attendu :
- créer `src/Field/FormSectionBuilder.php` (service autowired) ;
- y déplacer `buildSections()`, `buildFormSections()` et `buildDetailSections()` ;
- `buildFormSections()` et `buildDetailSections()` restent des méthodes publiques, `buildSections()` devient privée dans le service ;
- `AdminController` injecte `FormSectionBuilder` et délègue les trois appels ;
- `Security` de Symfony doit être injectée dans `FormSectionBuilder` (nécessaire pour `isHidden($security)`) ;
- tests unitaires `FormSectionBuilderTest` : un cas par type de layout (section vide filtrée, section visible, tabs avec onglet vide droppé, wizard, stacked column, callout, field nu) ;
- s'assurer que les tests fonctionnels CRUD existants (new/edit/show) passent sans régression.

Contraintes Symfony :
- `FormSectionBuilder` ne doit pas étendre `AbstractController` ;
- pas d'accès au `Request` ou au `Container` dans le service.

#### Livré — 2026-06-25

- `src/Field/FormSectionBuilder.php` créé : service autowired, `Security` injectée, `buildFormSections()` et `buildDetailSections()` publics, `buildSections()` privé.
- `config/services.yaml` : entrée explicite `FormSectionBuilder` (namespace `Field/` exclu de l'autowiring global).
- `AdminController` : injection `FormSectionBuilder`, suppression des trois méthodes locales et des imports `Section`, `Tabs`, `Wizard`, `StackedColumnInterface`, `Callout` devenus inutiles.
- `tests/Unit/Field/FormSectionBuilderTest.php` : 15 cas couvrant section vide filtrée, section visible, tabs/callout/wizard/stacked column/field nu, `buildDetailSections`, `hideWhen` callback.
- `tests/Unit/Controller/AdminControllerBadgeCacheTest.php` et `AdminControllerDenyUnauthorizedActionTest.php` mis à jour (nouveau paramètre constructeur).
- Tests : 279 passants (0 échec, 0 erreur), `FormSectionBuilder` couverture 100 %.

### BKL-181 ✅ - [debt/P2] `AdminController` — extraction `NavigationResolver`

Source : `computeNavigation()`, `addPagesToNavigation()`, `resolveFilterOptions()`, `getNavigableResources()` et `isPageGranted()` représentent ~120 lignes de logique métier navigation/dashboard dans `AdminController`. Cette logique n'a rien à faire dans un contrôleur HTTP.

Attendu :
- créer `src/Navigation/NavigationResolver.php` (service autowired) ;
- y déplacer les cinq méthodes privées concernées ;
- remplacer le cache `$resolvedNavigation` (propriété nullable) par un mécanisme `private ?array $cache = null` dans le service — le service est `shared` (scope request), le cache reste valide sur la durée d'une requête ;
- `AdminController` garde `resolveNavigation()` comme proxy d'une ligne vers `$this->navigationResolver->resolve()` ;
- `resolveFilterOptions()` devient `NavigationResolver::resolveFilterOptions()` ou un service `DashboardFilterOptionsResolver` dédié si la logique grandit ;
- injecter `DashboardRegistry`, `ResourceRegistry`, `EntityManagerInterface`, `AdminPageRegistry` et `Security` dans `NavigationResolver` ;
- tests unitaires `NavigationResolverTest` : navigation sans dashboard (groupe catch-all), avec `NavigationGroup`/`NavigationLink`/`NavigationSeparator`, resources non-visibles filtrées, pages ajoutées au bon groupe, `resolveFilterOptions` sur enum/Closure/array ;
- test fonctionnel vérifiant que la sidebar affiche les groupes de navigation configurés.

Contraintes Symfony :
- le service doit être `lazy: true` (ou `#[Lazy]`) pour ne pas résoudre la navigation sur les routes qui ne rendent pas de layout (API JSON, export, import) ;
- ne pas injecter `AdminController` ou tout autre contrôleur.

---

### BKL-182 - [feature/P2] Mercure comme alternative au polling dans `ResourceListComponent`

Source : `AbstractResource::poll()` déclenche un re-render LiveComponent toutes les N secondes via `data-poll`. Pour les cas métier temps-critique (gestion de commandes en temps réel, supervision live), le polling génère des requêtes inutiles. Mercure (SSE) permet au serveur de pousser un rafraîchissement uniquement quand la donnée change.

Attendu :
- ajouter `AbstractResource::mercure(string ...$topics): static` — mutexe avec `poll()` (lever `\LogicException` si les deux sont configurés) ;
- ajouter `AbstractResource::getMercureTopics(): array` ;
- dans `ResourceListComponent`, si `getMercureTopics()` est non-vide, injecter `data-mercure-topics="[...]"` sur le wrapper du composant au lieu de `data-poll` — utiliser le composant `<twig:ux:mercure-sync>` ou l'attribut natif Symfony UX Mercure ;
- créer `src/EventSubscriber/MercureResourceSubscriber.php` : écoute `postPersist`, `postUpdate`, `postRemove` Doctrine → publie un `Symfony\Component\Mercure\Update` sur tous les topics configurés pour la resource concernée — la recherche de la resource se fait via `ResourceRegistry` (matching `getEntityClass()`) ;
- la dépendance `symfony/mercure-bundle` (ou `symfony/ux-mercure`) est **optionnelle** : le subscriber et le composant sont chargés conditionnellement via `class_exists(\Symfony\Component\Mercure\HubInterface::class)` ; si `mercure()` est appelé sans le hub disponible, lever une `\LogicException` claire au boot ;
- mettre à jour `ResourceList.html.twig` : bloc `{% if mercureTopics %}...{% elseif pollInterval %}...{% endif %}` ;
- mettre à jour `OrderResource` de la démo : remplacer `$this->poll(30_000)` par `$this->mercure('order/updates')` (ou laisser le poll si Mercure non installé dans la démo) ;
- **tests unitaires** :
  - `AbstractResourceTest` : `mercure()` configure les topics, `poll()` + `mercure()` simultanés lèvent `\LogicException` ;
  - `MercureResourceSubscriberTest` : mock `HubInterface`, vérifier que `postPersist`/`postUpdate`/`postRemove` publient sur les bons topics, et que les entités sans resource Mercure configurée n'émettent rien ;
- **test fonctionnel** :
  - `ResourceListComponentMercureTest` (WebTestCase) : vérifier que le rendu HTML contient `data-mercure-topics` quand `mercure()` est configuré, et `data-poll` quand `poll()` est configuré, et aucun des deux sinon.

Contraintes :
- ne pas casser les resources existantes utilisant `poll()` ;
- `MercureResourceSubscriber` ne doit pas être enregistré si `HubInterface` n'est pas disponible dans le container (utiliser un `CompilerPass` ou un tag conditionnel) ;
- pas d'entrée manuelle dans `services.yaml` — autowiring + `autoconfigure: true`.

Implémenté : AbstractResource::mercure()/getMercureTopics() avec mutex poll(), MercureResourceSubscriber conditionnel (class_exists HubInterface), data-mercure-topics sur le wrapper ResourceList. Mercure reste une dépendance optionnelle.

---

### BKL-183 - [bug/P3] `RepeaterField` — assertion `<table>` cassée par les classes Tailwind ✅

Source : `tests/Unit/Field/RepeaterFieldTest.php:135` — `testRenderValueWithColumnsRendersTable` échoue :

```
Failed asserting that '<table class="min-w-full text-left">...' contains '<table>'.
```

Le template de `RepeaterField::renderValue()` a reçu des classes Tailwind (`min-w-full text-left`) lors d'un refactor CSS, mais le test unitaire cherche encore la balise nue `<table>`.

Attendu :
- remplacer `assertStringContainsString('<table>', $result)` par `assertStringContainsString('<table', $result)` (sans `>`) dans `testRenderValueWithColumnsRendersTable` ;
- vérifier les assertions `<th>` et `<td>` de la même façon si elles présentent le même problème.

---

### BKL-188 - [bug/P1] Colonnes button — le clic ne fonctionne pas sur la liste produits

Statut : ✅ Livré — PR #223

**Symptôme :** Sur `/admin/product`, cliquer sur le bouton « Colonnes » ne provoquait aucun effet visible. Le controller Stimulus `lumine-table-columns` était déclaré sur un div wrapper interne au LiveComponent, écrasé par morphdom lors de chaque re-render.

**Fix :** Déplacement du controller sur le div racine du LiveComponent via `attributes.defaults(rootDefaults)` — cette méthode fusionne correctement `data-controller` (résultat : `data-controller="lumine-table-columns live"`). Le div dropdown colonnes reçoit `data-live-ignore` pour préserver son état ouvert/fermé lors des morphs.

Livré : `ResourceList.html.twig` corrigé ; `ToggleableProductResource` fixture test ; 4 tests fonctionnels WebTestCase.

---

### BKL-187 - [bug/P2] Traductions manquantes et tri par défaut incorrect sur les champs date

Statut : ✅ Livré — PR #224

**Problème 1 — Tri par défaut :** `DateField` et `DateTimeField` imposaient `ASC` comme première direction de tri comme tous les autres champs. Pour des champs date, `DESC` (du plus récent au plus ancien) est plus naturel.

**Fix :** `getDefaultSortDirection(): string` ajouté sur `FieldInterface` et `AbstractField` (retourne `'ASC'`). `DateField` et `DateTimeField` surchargent pour retourner `'DESC'`. `table.html.twig` utilise `slot.defaultSortDirection ?? 'ASC'` comme direction initiale.

**Problème 2 — Traductions :** Clé `order.field.date` affichée brute dans certains contextes. Vérification et ajout des clés manquantes dans `app/translations/messages.en.yaml` et `messages.fr.yaml`.

Livré : `AbstractField`, `FieldInterface`, `DateField`, `DateTimeField`, `table.html.twig` modifiés ; 3 tests unitaires + 3 tests fonctionnels.

---

### BKL-186 - [feature/P1] Dashboards multiples — un dashboard par domaine métier

Statut : ✅ Livré — PR #222

Permet la déclaration de N dashboards indépendants, chacun accessible via `/admin/dashboard/{slug}` et soumis à un contrôle de rôle optionnel.

**API publique :** Attribut `#[AsDashboard(slug, label, icon, requiredRole, default)]` sur toute classe étendant `AbstractDashboard`. Collision de slug → exception au boot. Dashboard `default: true` (ou premier enregistré) servi sur `/admin/dashboard`.

**Navigation :** Section « Dashboards » dans la sidebar uniquement si >1 dashboard déclaré (comportement actuel préservé pour les app mono-dashboard). `is_granted(requiredRole)` filtré côté Twig.

Livré : `AsDashboard` attribut, `DashboardRegistry` N-dashboards, route `admin_dashboard_slug`, `NavigationResolver` étendu, sidebar template, `HrDashboard` démo, traductions EN/FR ; 3 tests unitaires + 4 tests fonctionnels.

---

### BKL-185 - [feature/P2] Edit form — bouton Submit désactivé si aucun champ modifié

Statut : ✅ Livré — PR #220

Controller Stimulus `lumine-dirty-form` attaché sur le `<form>` en mode édition. À `connect()`, snapshot `FormData` initial (hors `_token` CSRF et champs `file`). Sur `input`/`change`, compare le FormData courant au snapshot — active/désactive les boutons Submit (`disabled` + `aria-disabled` + classes `opacity-50 cursor-not-allowed`). Formulaire `new` non concerné.

Livré : `lumine_dirty_form_controller.js` (Stimulus) ; `edit.html.twig` câblé (4 boutons submit) ; 8 tests Vitest + 3 tests WebTestCase.

---

### BKL-184 - [feature/P2] Row link — clic sur une ligne de liste redirige vers la page Show

Statut : ✅ Livré — PR #221

Controller Stimulus `lumine-row-link` sur chaque `<tr>` portant l'URL Show en `data-lumine-row-link-url-value`. Guard `closest('a, button, [data-action]')` empêche la navigation lors de clics sur éléments interactifs. `tabindex="0"` + `role="link"` + `aria-label` pour accessibilité clavier (`Enter` déclenche la navigation). `isRowClickable` calculé côté Twig (action Show existante + `canShowRecord()` vrai).

Livré : `table.html.twig` modifié ; `lumine_row_link_controller.js` enrichi (handleKeydown) ; 7 tests Vitest + 5 tests WebTestCase.

---

## Couverture E2E démo app — ajout 2026-06-29

> Contexte : l'app de démo expose ~20 resources et plusieurs features transversales. Les specs Playwright existantes couvrent product, article, order, user, employee, navigation et wizard. Les 23 tickets ci-dessous complètent la couverture par resource puis par feature transversale.

---

### BKL-189 - [debt/P2] E2E : Category resource — list, CRUD, OneToMany display

Statut : ✅ Livré

**Périmètre :** `CategoryResource` — slug `/admin/category`.

- **List :** table avec colonne `name` + colonne `products` (OneToManyField) ; pas de filtres ; actions Show / Edit / Delete en ligne.
- **Créer :** formulaire avec champ `name` requis → submit → apparaît dans la liste.
- **Voir (Show) :** infolist affiche `name` et liste des produits liés (colonnes `name`, `price`).
- **Modifier (Edit) :** changer le nom → sauvegarder → liste mise à jour.
- **Supprimer :** bouton Delete → confirmation → entrée disparaît de la liste.
- **Validation :** submit sans `name` → message d'erreur inline.

Fichier cible : `e2e/tests/category.spec.ts` (nouveau).

---

### BKL-190 - [debt/P2] E2E : Tag resource — list, CRUD, reorder drag-and-drop, export

Statut : ✅ Livré

**Périmètre :** `TagResource` — slug `/admin/tag`.

- **List :** table avec colonne `name` ; bouton « Export tags » dans le header (ExportAction primaire).
- **Créer :** formulaire `name` requis → submit → visible en liste.
- **Modifier :** changer le nom → sauvegarder → reflet en liste. Pas de Show (action absente).
- **Supprimer :** bouton Delete → confirmation → entrée disparaît.
- **Reorder :** présence du handle de drag-and-drop sur chaque ligne ; déplacer une ligne (drag API Playwright) → persiste après rechargement.
- **Export :** clic « Export tags » → téléchargement déclenché (`.csv` ou `.xlsx`).

Fichier cible : `e2e/tests/tag.spec.ts` (nouveau).

---

### BKL-191 - [debt/P2] E2E : Note resource — list, CRUD, soft-delete duck-typing

Statut : ✅ Livré

**Périmètre :** `NoteResource` — slug `/admin/note`. Entity `Note` possède `deletedAt` sans implémenter `SoftDeletableInterface` (duck-typing).

- **List :** table `title` ; onglet « Trash » visible (soft-delete activé par duck-typing).
- **Créer :** champ `title` + `content` (hideOnIndex) → submit → apparaît dans la liste.
- **Voir :** infolist affiche `title` et `content`.
- **Modifier :** changer `title` → sauvegarder.
- **Supprimer (soft) :** Delete → note disparaît de la liste principale et apparaît dans l'onglet Trash.
- **Restaurer :** depuis Trash → clic Restore → note revient dans la liste principale.

Fichier cible : `e2e/tests/note.spec.ts` (nouveau).

---

### BKL-192 - [debt/P2] E2E : Media resource — list, CRUD, upload image, bulk actions

Statut : ✅ Livré

**Périmètre :** `MediaResource` — slug `/admin/media`.

- **List :** table `name`, `type` (enum coloré : image/document/video), `createdAt` ; thumbnail miniature pour les images.
- **Créer (image) :** uploader un fichier JPEG via `ImageField` → submit → vignette visible en list.
- **Voir :** infolist affiche `name`, type, image preview, `createdAt`.
- **Modifier :** changer `name` → sauvegarder.
- **Supprimer :** Delete → confirmation → entrée disparaît.
- **Bulk delete :** sélectionner N lignes → BulkDeleteAction → confirmation → entrées supprimées.
- **Bulk delete_files (ROLE_SUPER_ADMIN) :** action `delete_files` visible uniquement pour super admin ; efface les fichiers physiques et vide les colonnes.

Fichier cible : `e2e/tests/media.spec.ts` (nouveau).

---

### BKL-193 - [debt/P2] E2E : Department resource — list, CRUD, TextFilter

Statut : ✅ Livré

**Périmètre :** `DepartmentResource` — slug `/admin/department`.

- **List :** colonnes `code`, `name` ; `description` masquée sur index (hideOnIndex).
- **Filtres :** `TextFilter` sur `name` — saisir « Eng » → seules les lignes correspondantes s'affichent.
- **Créer :** `code` + `name` requis, `description` textaera → submit → visible en liste.
- **Voir :** infolist affiche `code`, `name`, `description`.
- **Modifier :** changer `name` → sauvegarder.
- **Supprimer :** Delete → confirmation → disparu.
- **Recherche globale :** `isGloballySearchable(): true` — taper le nom d'un département dans la recherche globale → résultat affiché.

Fichier cible : `e2e/tests/department.spec.ts` (nouveau).

---

### BKL-194 - [debt/P2] E2E : Employee resource — list, tabs, CRUD complet, filters

Statut : ✅ Livré

**Périmètre :** `EmployeeResource` — slug `/admin/employee`. Complète le spec existant (3 tests très superficiels).

- **List :** colonnes visibles ; onglets de table (Active / Inactive) avec compteurs.
- **Filtres :** vérifier les filtres configurés (SelectFilter ou TextFilter selon resource).
- **Créer :** formulaire tabulé ; renseigner tous les champs requis → submit → apparaît en liste.
- **Voir :** infolist complète avec champ département lié.
- **Modifier :** changer `lastName` → sauvegarder → reflet en liste.
- **Supprimer :** Delete → confirmation → entrée disparaît.
- **Onglet Inactive :** créer un employee inactif → vérifier qu'il apparaît uniquement dans l'onglet Inactive.

Fichier cible : `e2e/tests/employee.spec.ts` (compléter/réécrire).

---

### BKL-195 - [debt/P2] E2E : LeaveRequest resource — list, tabs, CRUD, modal actions, filters

Statut : ✅ Livré

**Périmètre :** `LeaveRequestResource` — slug `/admin/leave-request`.

- **List :** colonnes `employee`, `startDate`, `endDate`, `status` (enum coloré).
- **Onglets :** Pending / Approved / Rejected avec compteurs.
- **Filtres :** `SelectFilter` sur `status` → filtre les lignes.
- **Créer :** RelationField `employee` (autocomplete) + `startDate` + `endDate` + `reason` + `status`.
- **Voir :** infolist avec `reason` masqué sur index.
- **Modifier :** changer `endDate` → sauvegarder.
- **Supprimer :** Delete → confirmation.
- **Modal action Approve :** bouton « Approve » dans la ligne → modal → confirmer → statut passe à `approved` (ligne migre vers onglet Approved).
- **Modal action Reject :** idem → statut `rejected`.

Fichier cible : `e2e/tests/leaveRequest.spec.ts` (nouveau).

---

### BKL-196 - [debt/P2] E2E : Quote resource — reactive form (billingType, champs calculés)

Statut : ✅ Livré

**Périmètre :** `QuoteResource` — slug `/admin/quote`. Démontre `withVisibleWhen`, `withRequiredWhen`, `withDisabledWhen`, `withComputedFrom`.

- **List :** table Quote vide ou avec fixtures.
- **Créer (mode salary) :** sélectionner `billingType = Salary` → `monthlySalary` apparaît et `dailyRate` disparaît → `taxRate` désactivé → renseigner `monthlySalary` + `daysRequested` → `amount` calculé automatiquement → submit.
- **Créer (mode hourly) :** sélectionner `Hourly` → `dailyRate` apparaît → `taxRate` requis et actif → `totalAmount` calculé avec taxe → submit.
- **Validation réactive :** tenter de submit sans le champ requis selon le mode → erreur inline.
- **Voir :** infolist affiche `amount` et `totalAmount`.

Fichier cible : `e2e/tests/quote.spec.ts` (nouveau).

---

### BKL-197 - [debt/P2] E2E : Settings resource — show/edit singleton (ColorField, RangeField, KeyValueField)

Statut : ✅ Livré

**Périmètre :** `SettingsResource` — slug `/admin/settings`. Resource singleton (Show + Edit uniquement, pas de Create ni Delete).

- **List :** table avec une seule ligne (singleton) ; actions Show et Edit seulement (pas de New, pas de Delete).
- **Voir :** infolist affiche `id`, `brandColor` (ColorField), `itemsPerPage` (RangeField), `metadata` masqué sur index.
- **Modifier :** 
  - `ColorField` : saisir un code hex → sauvegarder → couleur reflétée.
  - `RangeField` : déplacer le slider ou saisir une valeur entre 5 et 100 → sauvegarder.
  - `KeyValueField` : ajouter une paire clé/valeur → sauvegarder → visible dans l'infolist.
- **Pas de bouton New dans le header :** vérifier l'absence de l'action Create.

Fichier cible : `e2e/tests/settings.spec.ts` (nouveau).

---

### BKL-198 - [debt/P3] E2E : AuditLog resource — list, show (read-only)

Statut : ✅ Livré

**Périmètre :** `AuditLogResource` — slug `/admin/auditlog`. Resource read-only (ShowAction uniquement).

- **List :** colonnes `action`, `resource`, `entityClass`, `entityId`, `user`, `createdAt` (triable DESC par défaut).
- **Tri par date :** tri par `createdAt` DESC vérifié (DateTimeField default direction).
- **Pas d'actions New / Edit / Delete :** vérifier l'absence de ces boutons.
- **Voir :** clic Show → infolist complète.
- **Recherche :** `resource` et `user` searchables → taper dans la recherche globale de liste.

Fichier cible : `e2e/tests/auditLog.spec.ts` (nouveau).

---

### BKL-199 - [debt/P3] E2E : Comment resource — list, show (read-only)

Statut : ✅ Livré

**Périmètre :** `CommentResource` — slug auto-dérivé (`/admin/comment`). ShowAction uniquement.

- **List :** colonnes `author`, `createdAt` (format `d M Y H:i`) ; `content` masqué sur index.
- **Tri :** `createdAt` triable (DESC par défaut DateTimeField).
- **Pas de New / Edit / Delete :** vérifier l'absence.
- **Voir :** infolist affiche `author`, `content`, `createdAt` formaté.

Fichier cible : `e2e/tests/comment.spec.ts` (nouveau).

---

### BKL-200 - [debt/P2] E2E : ArticleBuilder resource — list, edit avec BuilderField

Statut : ✅ Livré

**Périmètre :** `ArticleBuilderResource` — slug `/admin/article-builder`. EditAction uniquement (pas de Create).

- **List :** table des articles avec `title` ; pas de bouton New.
- **Modifier :** clic Edit → formulaire avec `title` + `BuilderField` (content) ; ajouter un bloc « Text block » → renseigner le texte → submit → retour liste.
- **Supprimer un bloc :** ajouter deux blocs → supprimer le second → soumettre → un seul bloc persisté.
- **Réordonner les blocs :** drag-and-drop dans le builder → ordre persisté.

Fichier cible : `e2e/tests/articleBuilder.spec.ts` (nouveau).

---

### BKL-201 - [debt/P2] E2E : User resource — show, edit, delete (ROLE_SUPER_ADMIN), import CSV

Statut : ✅ Livré

**Périmètre :** Compléter `e2e/tests/user.spec.ts` (spec existant trop superficiel).

- **Voir (Show) :** clic Show → infolist avec `name`, `email`, `isActive`, `createdAt` (readOnly) ; champ `password` absent de l'infolist (`hideOnDetail`).
- **Modifier (Edit) :** changer `name` → onglet Security → renseigner nouveau mot de passe + confirmation → sauvegarder.
- **Dirty form :** ouvrir Edit sans modifier → bouton Submit désactivé ; modifier un champ → Submit activé.
- **Supprimer (requiredRole) :** avec `ROLE_SUPER_ADMIN` → bouton Delete visible → confirmer → entrée disparaît. Sans ce rôle → bouton Delete absent.
- **Import CSV :** bouton « Import users (CSV) » → uploader un CSV valide → utilisateurs importés en liste.
- **StackedColumn :** vérifier que `name` et `email` s'affichent en colonne empilée sur la liste.

---

### BKL-202 - [debt/P2] E2E : Order resource — show, edit, filters, relation manager OrderItems

Statut : ✅ Livré

**Périmètre :** Compléter `e2e/tests/order.spec.ts` (spec existant centré sur le wizard).

- **List :** colonnes et filtres (vérifier les FilterCollection configurées).
- **Tri par date :** `DateTimeField` sur `orderDate` triable DESC par défaut.
- **Voir (Show) :** infolist avec les données de la commande + onglet relation manager `OrderItems` (colonnes du relation manager).
- **Modifier (Edit) :** wizard multi-step → modifier un champ → sauvegarder.
- **Row link :** clic sur une cellule non-interactive de la ligne → navigation vers Show.
- **Relation manager (OrderItems) :** depuis la page Show, ajouter un OrderItem (InlineCreate ou form) → visible dans la liste des items.

---

### BKL-203 - [debt/P2] E2E : Article resource — show, edit, delete, relation manager Comments

Statut : ✅ Livré

**Périmètre :** Compléter `e2e/tests/article.spec.ts` (happy-path déjà couvert, manquent edit, delete, relation, row link).

- **Modifier (Edit) :** ouvrir un article existant → onglet Content → modifier le titre → sauvegarder → reflet en liste.
- **Supprimer :** bouton Delete → confirmation → article disparaît.
- **Voir (Show) :** infolist avec `title`, `status`, dates ; onglet relation manager « Comments » avec les commentaires liés.
- **Row link :** clic sur une cellule non-interactive d'une ligne → navigation vers la page Show.
- **Relation manager Comments :** depuis Show, vérifier la liste des commentaires liés.

---

### BKL-204 - [debt/P2] E2E : Dashboards — AppDashboard + HrDashboard, widgets, rôles

Statut : ✅ Livré

**Périmètre :** Feature BKL-186 livrée — `AppDashboard` (défaut) et `HrDashboard` (requiredRole : `ROLE_HR`).

- **AppDashboard :** `/admin/dashboard` (ou `/admin`) → widgets stats visibles (StatsWidget, chart, RecentOrdersWidget).
- **HrDashboard :** lien « HR Dashboard » visible dans la sidebar (section Dashboards) → navigation vers `/admin/dashboard/hr` → contenu HR dashboard visible.
- **Sidebar section Dashboards :** present uniquement si >1 dashboard déclaré (vérifier).
- **Contrôle de rôle :** avec user sans `ROLE_HR` → lien HrDashboard absent ou accès refusé (403).
- **Navigation :** les dashboards ne perturbent pas la navigation sidebar (resources toujours visibles).

Fichier cible : `e2e/tests/dashboard.spec.ts` (nouveau).

---

### BKL-205 - [debt/P2] E2E : Row link — clic sur la ligne navigue vers Show

Statut : ✅ Livré

**Périmètre :** Feature BKL-184 livrée — `lumine-row-link` Stimulus controller.

- **Navigation via clic :** sur `/admin/product`, `/admin/article`, `/admin/order` → clic sur une cellule non-interactive → navigation vers la page Show correspondante.
- **Guard interactifs :** clic sur un bouton d'action inline → pas de navigation (guard `closest()`).
- **Guard checkbox :** clic sur la checkbox de sélection → pas de navigation.
- **Accessibilité clavier :** `Tab` sur la ligne puis `Enter` → navigation.
- **Resource sans Show :** sur `/admin/tag` (pas d'action Show) → pas de `lumine-row-link` sur les `<tr>`.

Fichier cible : `e2e/tests/rowLink.spec.ts` (nouveau).

---

### BKL-206 - [debt/P2] E2E : Dirty form — submit désactivé sans modification

Statut : ✅ Livré

**Périmètre :** Feature BKL-185 livrée — `lumine-dirty-form` Stimulus controller.

- **Submit désactivé au chargement (Edit) :** ouvrir `/admin/product/{id}/edit` → boutons Submit `disabled` + `aria-disabled="true"`.
- **Submit activé après modification :** modifier un champ texte → bouton Submit s'active immédiatement.
- **Reset → désactivé :** remettre la valeur initiale → Submit se désactive.
- **Submit non bloqué sur New :** `/admin/product/new` → bouton Submit actif dès le chargement.
- **Champ file exclu :** changer uniquement un champ fichier (ImageField) → comportement correct (file exclu du snapshot).

Fichier cible : `e2e/tests/dirtyForm.spec.ts` (nouveau).

---

### BKL-207 - [debt/P2] E2E : Locale switcher — toggle EN/FR et persistance

Statut : ✅ Livré

**Périmètre :** `LocaleController` — changement de langue via le sélecteur dans l'interface.

- **Sélecteur visible :** widget de langue présent dans l'interface (header ou menu utilisateur).
- **Switcher EN → FR :** cliquer sur FR → labels de l'interface en français (ex: « Créer », « Modifier »).
- **Persistance :** naviguer vers une autre page → locale FR maintenue.
- **Switcher FR → EN :** retour à l'anglais.

Fichier cible : `e2e/tests/locale.spec.ts` (nouveau).

---

### BKL-208 - [debt/P2] E2E : Notifications — polling, compteur non-lu, mark-as-read

Statut : ✅ Livré

**Périmètre :** `NotificationController` + composant de notification dans le layout.

- **Compteur non-lu :** badge/compteur visible dans le header si notifications présentes.
- **Ouvrir le panneau :** clic sur l'icône notification → liste des notifications affichée.
- **Mark-as-read :** cliquer sur une notification → marquée comme lue → compteur décrémenté.
- **Mark all as read :** bouton « Tout marquer lu » → compteur à 0.
- **Polling :** si Mercure indisponible, le polling SSE/LiveComponent actualise le compteur (attendre quelques secondes, compteur stable).

Fichier cible : `e2e/tests/notifications.spec.ts` (nouveau).

---

### BKL-209 - [debt/P2] E2E : Global search — résultats cross-resource et navigation

Statut : ✅ Livré

**Périmètre :** Recherche globale LiveComponent (barre de recherche dans le header).

- **Résultats multi-resources :** taper « hub » → résultats de type Product ET Article (si searchable) → regroupés par resource.
- **Navigation :** cliquer sur un résultat → navigation vers la page Show de l'entité.
- **Debounce :** pas de requête à chaque frappe (pas d'erreur réseau visible dans la console sur frappe rapide).
- **Résultat vide :** terme inexistant → message « No results » affiché.
- **Effacer la recherche :** vider le champ → résultats disparaissent.

Fichier cible : `e2e/tests/globalSearch.spec.ts` (nouveau).

---

### BKL-210 - [debt/P2] E2E : Inline create — autocomplete avec création à la volée

Statut : ✅ Livré

**Périmètre :** `InlineCreateController` + `AutocompleteController` — visible sur `ArticleResource` (champs `category`, `tags`).

- **Autocomplete :** sur `/admin/article/new`, taper dans le champ `category` → suggestions dynamiques chargées.
- **Sélection :** choisir un item → valeur sélectionnée visible.
- **Inline create :** clic sur « Créer » dans le dropdown autocomplete → modal/drawer d'inline create → renseigner le nom → sauvegarder → nouvelle valeur sélectionnée automatiquement dans le champ parent.
- **Persistance :** soumettre l'article → la catégorie créée à la volée est bien enregistrée.

Fichier cible : `e2e/tests/inlineCreate.spec.ts` (nouveau).

---

### BKL-211 - [debt/P2] E2E : PrivateProduct / LockedProduct — contrôle d'accès et rôles

Statut : ✅ Livré

**Périmètre :** `PrivateProductResource` (slug `private-product`, icon `lock-closed`) et `LockedProductResource` (slug `product-locked`).

- **PrivateProduct — accès restreint :** avec user sans rôle requis → accès `/admin/private-product` → 403 ou redirection login.
- **PrivateProduct — accès autorisé :** avec rôle → list et CRUD normaux.
- **LockedProduct — actions limitées :** vérifier les actions configurées (`configureActions()`) — s'assurer que les actions non configurées (ex: Delete) sont absentes des lignes.
- **Sidebar :** selon le rôle de l'utilisateur connecté, ces resources apparaissent ou non dans la navigation.

Fichier cible : `e2e/tests/accessControl.spec.ts` (nouveau).

---

### BKL-212 - [bug/P2] dirty-form — boutons submit non `disabled` dans le HTML initial

Statut : ✅ livré

**Symptôme :** `AdminControllerTest::testEditFormSubmitButtonsAreDisabledInitially` échoue car les boutons `[data-lumine-dirty-form-target="submit"]` ne portent pas l'attribut `disabled` dans le HTML rendu côté serveur.

**Cause :** Le contrôleur Stimulus `lumine-dirty-form` désactive les boutons au `connect()` (JavaScript), mais le template Twig `edit.html.twig` n'ajoute `disabled` que si le formulaire a été soumis avec des erreurs (`formInvalid`). Un test fonctionnel (WebTestCase, sans JS) ne voit donc pas l'état désactivé initial.

**Correction attendue :** Ajouter `disabled` par défaut sur les boutons `data-lumine-dirty-form-target="submit"` dans `templates/resource/edit.html.twig`. Le contrôleur Stimulus retire l'attribut dès que l'utilisateur modifie un champ — le comportement côté navigateur reste inchangé.

```twig
{# Avant #}
<button ... data-lumine-dirty-form-target="submit"
        {% if formInvalid %}disabled{% endif %}>

{# Après #}
<button ... data-lumine-dirty-form-target="submit"
        {% if not form.vars.submitted or formInvalid %}disabled{% endif %}>
```

**Tests à vérifier :**
- `testEditFormSubmitButtonsAreDisabledInitially` doit passer (voit `disabled` dans le HTML).
- `testNewFormDoesNotHaveDirtyFormController` doit rester vert.
- E2E `dirtyForm.spec.ts` doit rester vert (JS retire `disabled` au changement de champ).

---

## Widgets extensibles (DEC-018)

Voir `DECISIONS.md#DEC-018` pour le contexte et les conséquences.

**Séquence recommandée :** BKL-221 (contrat d'interface + dispatch template) → BKL-222 (injection de services, optionnel).

---

### BKL-221 - [feature/P2] Widgets extensibles — `getTemplate()` + `ResolvableWidgetInterface`

Statut : ✅ Livré — PR #260

**Contexte :** point d'entrée du chantier widgets extensibles (DEC-018). Actuellement, `dashboard.html.twig` résout le template d'un widget par convention hardcodée (`@LumineAdmin/components/widgets/{{ widget.type }}.html.twig`) et le contrôleur utilise `method_exists($widget, 'resolveCallable')` pour déclencher la résolution des données. Un widget applicatif custom ne peut pas déclarer son propre template sans surcharger un template bundle.

**Attendu :**

1. Ajouter `getTemplate(): string` à `WidgetInterface` :
   ```php
   interface WidgetInterface
   {
       public function getType(): string;
       public function getLabel(): string;
       public function getTemplate(): string;
   }
   ```

2. Implémenter `getTemplate()` sur tous les widgets built-in :
   - `StatsCard` → `@LumineAdmin/components/widgets/stats_card.html.twig`
   - `BarChart` → `@LumineAdmin/components/widgets/bar_chart.html.twig`
   - `LineChart` → `@LumineAdmin/components/widgets/line_chart.html.twig`
   - `PieChart` → `@LumineAdmin/components/widgets/pie_chart.html.twig`
   - `AbstractTableWidget` → `@LumineAdmin/components/widgets/table_widget.html.twig`

3. Modifier `dashboard.html.twig` ligne 59 :
   ```twig
   {# avant #}
   {% include '@LumineAdmin/components/widgets/' ~ widget.type ~ '.html.twig' with { widget: widget } %}
   {# après #}
   {{ include(widget.template, { widget: widget }) }}
   ```

4. Introduire `ResolvableWidgetInterface` :
   ```php
   interface ResolvableWidgetInterface extends WidgetInterface
   {
       public function resolve(EntityManagerInterface $em, ?DashboardFilters $filters): void;
   }
   ```
   Faire implémenter cette interface à `StatsCard`, `AbstractChartWidget` (remplace `resolveCallable()`), et conserver `AbstractTableWidget::resolveRows()` via `instanceof AbstractTableWidget` (inchangé pour l'instant).

5. Mettre à jour `AdminController::dashboard()` : remplacer `method_exists($widget, 'resolveCallable')` par `instanceof ResolvableWidgetInterface`.

6. Ajouter un test unitaire vérifiant qu'un `WidgetInterface` custom avec `getTemplate()` pointant vers un template applicatif est dispatché correctement (mock Twig ou assert sur `getTemplate()`).

**Breaking change :** toute implémentation externe de `WidgetInterface` doit ajouter `getTemplate()`. Le bundle n'étant pas encore releasé publiquement, aucune dépréciation n'est requise.

**Fichiers concernés :** `WidgetInterface.php`, `ResolvableWidgetInterface.php` (nouveau), `StatsCard.php`, `AbstractChartWidget.php`, `AbstractTableWidget.php`, `BarChart.php`, `LineChart.php`, `PieChart.php`, `AdminController.php`, `dashboard.html.twig`.

---

### BKL-222 - [feature/P3] Widgets extensibles — injection de services dans `configureWidgets()`

Statut : ✅ Livré — PR #261

**Contexte :** suite de BKL-221. Aujourd'hui `configureWidgets()` retourne des instances de widgets déjà construites. Un widget custom qui a besoin de services Symfony (un repository, une API externe, un client HTTP) ne peut pas bénéficier de l'autowiring — il doit recevoir les dépendances depuis le dashboard, ce qui fait fuir la logique dans `AbstractDashboard`.

**Dépend de :** BKL-221.

**Attendu :**

1. Permettre à `configureWidgets()` de retourner des `class-string<WidgetInterface>` en plus d'instances :
   ```php
   /** @return array<WidgetInterface|class-string<WidgetInterface>> */
   public function configureWidgets(): array;
   ```

2. Dans `AdminController::dashboard()`, résoudre les class-strings via le container Symfony (`$this->container->get($widgetClass)`) après avoir enregistré les widgets comme services publics via `registerForAutoconfiguration(WidgetInterface::class)`.

3. Ajouter `registerForAutoconfiguration(WidgetInterface::class)` dans `LumineAdminBundle::build()` avec tag `lumine_admin.widget` (sans tag automatique sur le registry — les widgets sont résolus à la demande par le dashboard, pas collectés globalement).

4. Documenter dans `docs/dashboard.md` les deux patterns : widget plain object (sans DI) et widget service (avec DI via class-string).

5. Ajouter un test fonctionnel vérifiant qu'un widget enregistré comme service Symfony avec une dépendance autowirée est correctement instancié depuis `configureWidgets()`.

**Note :** si BKL-213→218 (DEC-017) introduit `DataProviderInterface`, les widgets qui accèdent à des données devront à terme utiliser `DataProviderInterface` au lieu de `EntityManagerInterface` dans `resolve()`. Ce point est hors scope de BKL-222 mais devra être adressé lors de la migration DEC-017.

---

## Agnosticisme ORM (DEC-017)

Décision acceptée le 2026-06-29. Objectif : permettre aux applications utilisant Doctrine ODM, MongoDB natif, un event stream ou tout autre source de données d'utiliser le bundle sans dépendance à Doctrine ORM.

Voir `DECISIONS.md#DEC-017` pour le contexte et les conséquences.

**Séquence recommandée :** BKL-213 → BKL-214 → BKL-215 → BKL-216 → BKL-217 → BKL-218.

---

### BKL-213 - [arch/P1] Agnosticisme ORM — ADR + définition des trois interfaces

Statut : ✅ livré — PR #251 (2026-06-29)

**Contexte :** point d'entrée du chantier ORM-agnostique (DEC-017). Aucun code métier ne doit changer dans ce ticket — seules les interfaces et la décision de versioning sont produites.

**Attendu :**

1. Créer `src/DataProvider/DataProviderInterface.php` :
   - `findCollection(DataQueryInterface $query): iterable`
   - `countCollection(DataQueryInterface $query): int`
   - `findOne(string $resourceClass, mixed $id): ?object`
   - `persist(object $record): void`
   - `remove(object $record): void`
   - `flush(): void`

2. Créer `src/DataProvider/DataQueryInterface.php` :
   - `getResourceClass(): string`
   - `addCriteria(string $field, string $operator, mixed $value): static`
   - `addSort(string $field, string $direction): static`
   - `setPage(int $page, int $itemsPerPage): static`
   - `getPage(): int`
   - `getItemsPerPage(): int`

3. Créer `src/DataProvider/ResourceMetadataInterface.php` :
   - `getFieldNames(): array`
   - `getIdentifierFieldNames(): array`
   - `getAssociationTargetClass(string $field): string`
   - `isAssociation(string $field): bool`
   - `isNullable(string $field): bool`

4. Aucune contrainte de BC — le bundle n'est pas encore releasé. La nouvelle signature `FilterInterface::apply(DataQueryInterface $query)` est directement le contrat public stable.

5. Ajouter un test unitaire vide par interface (assure que l'interface compile et est autoloadée).

6. **Obligation de couverture `ResourceMetadataInterface`** : pour chaque méthode exposée par `ResourceMetadataInterface`, créer dans `tests/Unit/DataProvider/DoctrineResourceMetadataTest.php` un test unitaire qui instancie `DoctrineResourceMetadata` sur une entité de fixture réelle et vérifie que le résultat est identique à celui de `ClassMetadata` directement. Méthodes à couvrir obligatoirement : `getFieldNames()`, `getIdentifierFieldNames()`, `getAssociationTargetClass()`, `isAssociation()`, `isNullable()`. Aucune de ces méthodes ne doit être ajoutée à l'interface sans son test de correspondance.

**Hors périmètre :** toute implémentation Doctrine — traitée dans BKL-214 à BKL-217.

---

### BKL-214 - [arch/P1] Agnosticisme ORM — migrer `FilterInterface` vers `DataQueryInterface`

Statut : ✅ livré — PR #253

**Contexte :** les 8 filtres du bundle (TextFilter, BooleanFilter, DateRangeFilter, NumberRangeFilter, EntityFilter, SelectFilter, TernaryFilter, QueryBuilderFilter) reçoivent aujourd'hui un `Doctrine\ORM\QueryBuilder` directement dans leur méthode `apply()`. C'est le changement de contrat public le plus visible.

**Dépend de :** BKL-213 (interfaces définies).

**Attendu :**

1. Modifier `FilterInterface::apply(QueryBuilder $qb, mixed $value): void` → `apply(DataQueryInterface $query, mixed $value): void`.

2. Créer `src/DataProvider/Doctrine/DoctrineDataQuery.php` — implémente `DataQueryInterface`, wrap un vrai `QueryBuilder` Doctrine, expose `getQueryBuilder(): QueryBuilder` pour les filtres internes.

3. Migrer les 8 filtres : dans `apply()`, caster `$query` en `DoctrineDataQuery` via `assert($query instanceof DoctrineDataQuery)` et récupérer le `QueryBuilder`. Conserver 100 % du comportement existant.

4. Migrer `AbstractFilter::withAlias()` / `withField()` : l'alias et le champ restent portés par le filtre, pas par `DataQueryInterface` (pas de changement sur ce point).

5. Adapter tous les tests de filtres unitaires : remplacer le mock `QueryBuilder` par un `DoctrineDataQuery` instancié à partir d'un `QueryBuilder` réel.

6. Aucune régression sur la suite existante.

---

### BKL-215 - [arch/P1] Agnosticisme ORM — migrer `AbstractResource` + `ResourceListComponent` + `AdminController`

Statut : ✅ livré PR #255

**Implémentation :** `DoctrineOrmDataProvider` créé ; `findDataCollection/findDataItem/countDataCollection/resolveBadge` dans `AbstractResource` libérés du param `$em` ; `AdminController` et `AutocompleteController` utilisent `DataProviderInterface` pour persist/remove/flush/find ; `ResourceListComponent.getTotal/getPageEntities` délèguent au provider ; alias `DataProviderInterface` enregistré dans `services.yaml` ; ressources démo et tests mis à jour.

**Contexte :** c'est la pièce la plus dense du chantier. `AbstractResource` (6 appels Doctrine), `ResourceListComponent` (~10 appels) et `AdminController` (7 appels) centralisent la quasi-totalité de la logique de récupération et persistance.

**Dépend de :** BKL-213, BKL-214.

**Attendu :**

1. Créer `src/DataProvider/Doctrine/DoctrineOrmDataProvider.php` — implémente `DataProviderInterface` :
   - `findCollection()` : traduit `DataQueryInterface` en `QueryBuilder` Doctrine via l'alias racine détecté.
   - `countCollection()` : reutilise le `QueryBuilder` avec `COUNT`.
   - `findOne()` : `getRepository()->find($id)`.
   - `persist()`, `remove()`, `flush()` : délèguent à l'`EntityManagerInterface`.

2. Créer `src/DataProvider/Doctrine/DoctrineResourceMetadata.php` — implémente `ResourceMetadataInterface` en déléguant à `ClassMetadata`.

3. Modifier `AbstractResource` :
   - Injecter `DataProviderInterface` et `ResourceMetadataInterface` à la place de `EntityManagerInterface`.
   - `findDataCollection()` retourne un `DataQueryInterface` au lieu d'un `QueryBuilder`.
   - `findDataItem()` délègue à `DataProviderInterface::findOne()`.
   - Supprimer tous les appels directs à `getRepository()`, `getClassMetadata()`, `createQueryBuilder()`.

4. Modifier `ResourceListComponent` : mêmes substitutions — `DataProviderInterface` pour les requêtes, `ResourceMetadataInterface` pour les métadonnées.

5. Modifier `AdminController` : remplacer les 7 appels Doctrine directs.

6. Enregistrer `DoctrineOrmDataProvider` et `DoctrineResourceMetadata` dans `config/services.yaml` (ou via tag autoconfiguration dans `loadExtension()`).

7. Tous les tests existants doivent rester verts.

---

### BKL-216 - [arch/P2] Agnosticisme ORM — migrer widgets, `BulkAction`, `ModalAction`, `RelationManager`

Statut : ✅ livré — PR #257 · périmètre livré : `BulkAction`/`BulkDeleteAction`/`BulkForceDeleteAction`, `ModalAction`/`ModalSecondaryAction`, `BadgeCapableInterface`/`BadgeCapableTrait`, `AbstractRelationManager`. Non couvert : `AbstractChartWidget`, `AbstractTableWidget`, `StatsCard`, `ResolvableWidgetInterface`, `NavigationResolver` — ces classes injectent encore `EntityManagerInterface` directement (couplage Doctrine résiduel dans le sous-système widgets/navigation).

**Contexte :** 7 fichiers secondaires injectent encore `EntityManagerInterface` directement dans leur signature de méthode ou constructeur.

**Dépend de :** BKL-215.

**Attendu :**

1. `AbstractChartWidget`, `AbstractTableWidget`, `StatsCard` : remplacer le paramètre `EntityManagerInterface` par `DataProviderInterface`.

2. `BulkAction::execute()` / `BulkDeleteAction` / `BulkForceDeleteAction` : remplacer `EntityManagerInterface` par `DataProviderInterface`.

3. `ModalAction::execute()` / `ModalSecondaryAction` : idem.

4. `NavigationResolver` : remplacer l'injection `EntityManagerInterface` par `DataProviderInterface` si utilisée pour les badges.

5. `BadgeCapableTrait` : même substitution.

6. `AbstractRelationManager` : `getClassMetadata()->getAssociationTargetClass()` → `ResourceMetadataInterface::getAssociationTargetClass()`.

7. Tests : adapter les mocks dans les tests unitaires concernés.

---

### BKL-217 - [arch/P2] Agnosticisme ORM — rendre `doctrine/orm` optionnel dans `composer.json`

Statut : ✅ livré — PR #258

**Contexte :** une fois les interfaces en place et les implémentations Doctrine isolées dans `src/DataProvider/Doctrine/`, la dépendance `doctrine/orm` peut passer de `require` à `suggest`.

**Dépend de :** BKL-216.

**Attendu :**

1. Déplacer `doctrine/orm` et `doctrine/doctrine-bundle` de `require` vers `suggest` dans `composer.json` du bundle.

2. Dans `LumineAdminBundle::loadExtension()` : enregistrer `DoctrineOrmDataProvider` et `DoctrineResourceMetadata` sous condition `class_exists(EntityManagerInterface::class)`, sinon émettre une exception claire si aucune implémentation de `DataProviderInterface` n'est trouvée dans le container.

3. Vérifier que l'app de demo (qui conserve Doctrine ORM) continue de fonctionner sans changement de configuration.

4. Mettre à jour `composer.json` de l'app de demo pour déclarer `doctrine/orm` explicitement (il n'est plus transitif via le bundle).

5. Ajouter un test d'intégration minimal qui prouve qu'une implémentation `DataProviderInterface` personnalisée peut remplacer `DoctrineOrmDataProvider`.

Implémentation : DataProviderPass compiler pass + class_exists(EntityManager) guard dans loadExtension() + tests/Integration/CustomDataProviderTest.php.

---

### BKL-220 - [perf/P2] Lazy-loading des Stimulus controllers

Statut : ✅ livré — commit `1188689` (26 controllers Stimulus en `stimulusFetch: 'lazy'`)

**Contexte :** le bundle embarque plusieurs Stimulus controllers dont certains sont lourds (rich text, slug, etc.). Aujourd'hui tous sont chargés à chaque page. `stimulusFetch: 'lazy'` permet de ne charger un controller que si un `data-controller` correspondant est présent dans le DOM, réduisant le JS initial sur les pages simples.

**Attendu :**

1. Identifier les controllers candidats au lazy-loading : ceux qui importent des librairies tierces lourdes ou qui ne sont pas utilisés sur toutes les pages (ex. `lumine-rich-text`, `lumine-slug`, `lumine-file-upload`).

2. Ajouter `stimulusFetch: 'lazy'` dans les entrées `importmap` ou dans la déclaration `controllers.json` pour chaque controller ciblé.

3. Vérifier que les controllers universels (ex. `lumine-sidebar`, `lumine-modal`) restent en mode `eager` pour éviter un flash de contenu non initialisé.

4. Ajouter un test fonctionnel `WebTestCase` vérifiant que la réponse HTML d'une page List ne contient pas les assets JS lazy dans le `<head>` initial (ils doivent être chargés à la demande).

5. Documenter le choix eager/lazy dans `docs/stimulus-controllers.md` (créer le fichier s'il n'existe pas).

**Dépend de :** aucune.

---

### BKL-218 - [arch/P2] Agnosticisme ORM — tests + documentation

Statut : ✅ livré — `tests/Unit/DataProvider/InMemoryDataProviderTest.php` (10 tests), section Data Provider dans `docs/public-api.md`, mise à jour `docs/resources.md` et `RELEASE_CHECKLIST.md`. Chantier ORM-agnostique DEC-017 clos.

**Contexte :** clôture du chantier ORM-agnostique. Garantit que la surface publique est documentée et que le contrat est couvert par des tests non-Doctrine.

**Dépend de :** BKL-217.

**Attendu :**

1. Créer `tests/DataProvider/InMemoryDataProvider.php` — implémentation in-memory de `DataProviderInterface` et `ResourceMetadataInterface` pour les tests unitaires sans Doctrine.

2. Écrire des tests unitaires sur les trois interfaces avec `InMemoryDataProvider` : `findCollection`, `countCollection`, `findOne`, `persist`, `remove`.

3. Mettre à jour `docs/public-api.md` :
   - Décrire `DataProviderInterface`, `DataQueryInterface`, `ResourceMetadataInterface` comme points d'extension stables.
   - Documenter comment enregistrer une implémentation custom via l'autoconfiguration Symfony.
   - Documenter la nouvelle signature `FilterInterface::apply(DataQueryInterface $query)` comme contrat public stable.

4. Mettre à jour `docs/resources.md` : remplacer les mentions de `QueryBuilder` et `EntityManagerInterface` par les nouvelles interfaces.

5. Ajouter une entrée dans `RELEASE_CHECKLIST.md` : vérifier qu'aucun `EntityManagerInterface` ni `QueryBuilder` n'apparaît dans les signatures publiques (hors `src/DataProvider/Doctrine/`).

---

### BKL-219 - [feat/P2] `#[AsAdminResource]` — option `mercureTopics` dans l'attribut

Statut : ✅ livré — PR #254 (`mercureTopics` dans `AsAdminResource`, lu par `AbstractResource::getMercureTopics()` avec gardes `class_exists` + conflit `poll()`)

**Contexte :** Mercure est actuellement activable uniquement par chaînage de méthodes (`$this->mercure('topic1', ...)` dans la resource). L'objectif est de permettre la configuration directement dans le décorateur `#[AsAdminResource]`, à l'image de l'option `mercure:` dans API Platform.

**Attendu :**

1. Ajouter `public readonly array $mercureTopics = []` dans `AsAdminResource`.

2. Dans `AbstractResource::getMercureTopics()` : si `$this->mercureTopics` est vide (aucun appel à `mercure()`), lire `$attr->mercureTopics` avec les mêmes gardes (`class_exists`, conflit avec `poll()`).

3. Mettre à jour `AbstractResource::poll()` pour détecter le conflit avec les topics définis en attribut.

4. Ajouter un test unitaire couvrant la lecture depuis l'attribut, la garde `class_exists`, et le conflit `poll`/`mercure`.

---

## Parité EasyAdmin 5

Gaps identifiés lors du comparatif vs EasyAdmin 5.1.0 (2026-06-30). EA5 est fonctionnellement identique à 4.x mais ajoute trois fonctionnalités absentes de Lumine : permissions field-level, `#[AdminRoute]` sur tout controller, et expressions Symfony Security dans les permissions.

---

### BKL-223 - [security/P2] Permissions field-level — `setPermission()` sur les Field

Statut : ✅ Livré — PR #263

**Contexte :** EA5 permet `IntegerField::new('salary')->setPermission('ROLE_HR')` ou `->setPermission(new Expression("is_granted('ROLE_HR') and user.isDepartmentHead()"))` sur n'importe quel field. Dans Lumine, la seule approche est de cacher le champ via `hideOnForm()` / `hideOnIndex()` en dur dans `configureFields()`, ce qui oblige à dupliquer la logique sécurité dans chaque resource et ne tire pas parti du voter Symfony existant.

**Attendu :**

1. Créer `src/Field/Capability/SecuredFieldInterface.php` :
   ```php
   interface SecuredFieldInterface
   {
       public function setPermission(string|Expression $permission): static;
       public function getPermission(): string|Expression|null;
   }
   ```

2. Créer `src/Field/Capability/SecuredFieldTrait.php` implémentant `setPermission()` / `getPermission()`.

3. Faire implémenter `SecuredFieldInterface` + `SecuredFieldTrait` à `AbstractField` (tous les fields héritent donc du support sans modification individuelle).

4. Dans `AdminController` (et `RelationManager`), lors de la résolution de `configureFields()`, filtrer les fields dont `getPermission()` est non-null et pour lesquels `$this->isGranted($permission, $subject)` retourne `false` — avant la construction du formulaire / de la table.

5. Supporter `string` (rôle Symfony) et `Expression` (composant `symfony/expression-language`, déjà présent via `symfony/security-core`). Guard `class_exists(Expression::class)` dans le trait si le composant est optionnel.

6. Ajouter un test fonctionnel `WebTestCase` : resource avec un field `->setPermission('ROLE_SUPERADMIN')` — vérifier qu'un user `ROLE_ADMIN` ne voit pas le field en list ni en form, et qu'un user `ROLE_SUPERADMIN` le voit.

**Dépend de :** aucune.

---

### BKL-224 - [feature/P3] `#[AdminRoute]` — intégrer n'importe quelle action controller dans le layout admin

Statut : ✅ Livré — PR #264

**Contexte :** EA5 propose `#[AdminRoute]` sur n'importe quelle méthode de n'importe quel controller Symfony pour la rendre accessible dans le layout admin (sidebar, breadcrumb, dashboard courant) sans étendre `AbstractAdminPage`. Dans Lumine, `#[AsAdminPage]` + `AbstractAdminPage` exige d'étendre une classe de base dédiée et ne permet pas d'annoter une méthode d'un controller applicatif existant. Cas d'usage concret : un controller `ReportController::salesReport()` déjà écrit dans l'app, qu'on veut exposer dans l'admin sans réécrire la classe.

**Attendu :**

1. Créer l'attribut `#[AdminAction]` (nom distinct de `#[AsAdminPage]` pour signifier "action dans un controller existant") :
   ```php
   #[\Attribute(\Attribute::TARGET_METHOD)]
   final class AdminAction
   {
       public function __construct(
           public readonly string $routePath,
           public readonly string $routeName,
           public readonly string $routeMethod = 'GET',
           public readonly ?string $dashboard = null, // null = tous les dashboards
       ) {}
   }
   ```

2. Dans `AdminRouteLoader`, détecter les méthodes annotées `#[AdminAction]` via `AttributeReader` / reflection sur les services taggés `controller.service_arguments`, et générer les routes correspondantes préfixées par `route_prefix`.

3. Dans ces actions, rendre le layout admin disponible : injecter `AdminContext` (dashboard, resource courante = null, breadcrumb) dans `Request::attributes` de la même façon que `AdminController` le fait, pour que `layout.html.twig` s'affiche correctement.

4. Documenter un exemple dans `docs/custom-pages.md` : différence entre `#[AsAdminPage]` (page dédiée avec classe admin) et `#[AdminAction]` (action dans un controller existant).

5. Ajouter un test fonctionnel : controller applicatif avec `#[AdminAction]`, vérifier que la route est générée, que la réponse inclut le layout admin (sidebar, breadcrumb), et que la sécurité `guard_role` est respectée.

**Dépend de :** aucune.

---

### BKL-225 - [security/P3] Symfony Security Expressions dans `requireRole()` et permissions resource

Statut : ✅ Livré — PR #262

**Contexte :** EA5 accepte `new Expression("is_granted('ROLE_ADMIN') and user.getTeam() == subject.getTeam()")` partout où une permission est attendue (fields, actions, menu items). Dans Lumine, `requireRole(string $role)` sur les actions et `canCreate()` / `canEdit()` sur les resources retournent uniquement un `bool` ou un rôle string. Cela oblige à surcharger `canEdit()` avec du code PHP alors qu'une expression inline serait plus lisible et uniforme.

**Attendu :**

1. Modifier la signature de `requireRole()` sur `ActionInterface` pour accepter `string|Expression` :
   ```php
   public function requireRole(string|Expression $role): static;
   ```

2. Dans `ResourcePermissionVoter::voteOnAttribute()`, si le sujet de la permission est une `Expression`, l'évaluer via `ExpressionLanguage` avec les variables `user`, `subject` (l'entité), `object` (l'`AdminAuthorizationSubject`) — même pattern que `security.access_control` dans Symfony.

3. Étendre la même capacité aux items de navigation : `NavigationGroup::setPermission(string|Expression)` et `NavigationLink::setPermission(string|Expression)` (actuellement `requiredRole(string)`).

4. Guard : `symfony/expression-language` est optionnel. Si absent et qu'une `Expression` est passée, lever une `\LogicException` claire indiquant d'installer le composant.

5. Ajouter des tests unitaires sur `ResourcePermissionVoter` avec des expressions simples (`is_granted('ROLE_ADMIN')`) et composées (`is_granted('ROLE_EDITOR') and user.isActive()`).

**Dépend de :** BKL-223 (partage le type `Expression` comme paramètre de permission).

---

### BKL-226 - [feature/P3] `NavigationDashboard` — lien type-safe vers un dashboard dans `configureNavigation()`

Statut : ✅ Livré — PR #265

**Contexte :** Lorsqu'un utilisateur du bundle veut afficher un lien "retour au dashboard" dans la sidebar (pattern courant : lien en tête de groupe, avant les ressources), il doit hardcoder l'URL dans un `NavigationLink` :

```php
NavigationLink::make('Dashboard', '/admin/dashboard/hr')
```

Cela couple le code au `route_prefix` configuré et au slug du dashboard. Si l'un ou l'autre change, le lien est cassé silencieusement.

**Attendu :**

Créer une classe `NavigationDashboard` implémentant `NavigationItemInterface`, permettant de référencer un dashboard par sa classe FQCN :

```php
NavigationDashboard::make(HrDashboard::class)
// ou avec un label custom
NavigationDashboard::make(HrDashboard::class, label: 'nav.link.hr_dashboard')
```

L'URL est générée via le `UrlGeneratorInterface` à partir du slug extrait de `#[AsDashboard]`. Le label par défaut est le `label` de l'attribut `#[AsDashboard]`.

Le `NavigationResolver` doit marquer l'item comme actif (`aria-current="page"`) quand la requête courante correspond à la route du dashboard référencé.

**Détail d'implémentation :**

1. `NavigationDashboard` : classe `final`, constructeur privé, factory `make(string $dashboardClass, ?string $label = null)`.
2. `NavigationResolver` : résoudre le dashboard FQCN → slug via `DashboardRegistry`, générer l'URL via `UrlGeneratorInterface` (`admin_dashboard` si dashboard par défaut, `admin_dashboard_slug` sinon).
3. Twig : réutiliser le template existant des `NavigationLink` (même rendu).
4. `setPermission()` : supporter la même API que `NavigationLink`.
5. Tests : unitaire sur la résolution URL + test fonctionnel vérifiant que le lien généré pointe vers la bonne route.

**Dépend de :** aucune.

---

### BKL-227 - [feature/P3] `NavigationGroup` collapsible — groupes sidebar ouvrables/fermables au clic

Statut : ✅ Livré

**Contexte :** Actuellement, chaque `NavigationGroup` dans la sidebar est rendu comme un label statique (`<div>`) suivi d'une liste de liens toujours visible. Quand plusieurs groupes coexistent (Catalogue, Commandes, Contenu, RH…), la sidebar devient longue et peu lisible. La demande est de rendre chaque groupe ouvrable/fermable au clic, avec une animation slide.

**API PHP (opt-in) :**

```php
NavigationGroup::make('nav.group.catalog')
    ->setIcon('package')
    ->collapsible()               // opt-in ; ouvert par défaut
    ->collapsible(false)          // opt-in ; fermé par défaut
    ->add(ProductResource::class)
```

Sans `->collapsible()`, le groupe reste statique (rétrocompatibilité).

**Comportement attendu :**

1. Le header du groupe devient un `<button>` avec une icône chevron (rotate 90° quand ouvert).
2. La liste des ressources s'affiche/se masque avec une animation slide (Stimulus `lumine-nav-group` controller).
3. **Auto-expand :** si une ressource du groupe est la page active (`resourceSlug` courant), le groupe s'ouvre automatiquement, même s'il est `collapsible(false)` par défaut.
4. **Persistance :** l'état ouvert/fermé de chaque groupe est sauvegardé en `localStorage` (clé `lumine_nav_<dashboardSlug>_<groupLabel>`), restauré au rechargement. L'auto-expand prend la priorité sur la valeur stockée.
5. `prefers-reduced-motion` : pas d'animation, affichage/masquage immédiat.

**Détail d'implémentation :**

1. `NavigationGroup` : ajouter `collapsible(bool $openByDefault = true): self` + `isCollapsible(): bool` + `isOpenByDefault(): bool`.
2. `NavigationResolver` : propager `collapsible` et `openByDefault` dans le tableau résolu passé à Twig.
3. `sidebar.html.twig` : dans le bloc `{% elseif item.type == 'group' %}`, si `item.collapsible`, remplacer le `<div>` label par un `<button data-controller="lumine-nav-group" ...>` et wrapper la liste dans un `<div data-lumine-nav-group-target="content">`.
4. Stimulus controller `lumine-nav-group` :
   - Values : `open` (bool), `storageKey` (string).
   - Targets : `content`, `chevron`.
   - `connect()` : restaurer depuis localStorage, sauf si groupe actif → forcer ouvert.
   - `toggle()` : inverser `open`, animer, persister.
   - Respecter `prefers-reduced-motion`.
5. **Demo app** : ajouter `->collapsible()` sur tous les groupes de `AppDashboard` et `HrDashboard`.
6. Tests : test fonctionnel WebTestCase vérifiant que le HTML rendu contient `data-controller="lumine-nav-group"` quand collapsible, et l'attribut absent sinon. Test Vitest/JSDOM sur le controller Stimulus (toggle, localStorage, auto-expand).

**Dépend de :** aucune.

---

### BKL-228 - [bug/P2] Dashboard e-commerce — lignes de la liste "Dernières commandes" non cliquables

**Statut :** ✅ Livré — PR #269

**Constat :** Sur le widget "Dernières commandes" du dashboard e-commerce de la démo app, les lignes du tableau ne déclenchent pas la navigation vers la page Show de la commande. Le controller Stimulus `lumine-row-link` ne semble pas appliqué (ou le guard `closest()` échoue) sur ce widget, contrairement aux list views standard des resources.

**Comportement attendu :** Cliquer sur une ligne de la liste "Dernières commandes" navigue vers la page Show de la commande correspondante, comme n'importe quelle liste resource avec `row link` activé.

**Comportement observé :** Clic sans effet — pas de navigation, aucune erreur console visible.

**Pistes d'investigation :**

1. Vérifier que le template du widget "Dernières commandes" inclut bien `data-controller="lumine-row-link"` et `data-lumine-row-link-url-value` sur chaque `<tr>`.
2. Vérifier que `isRowClickable` est calculé avant le `<tr>` (voir mémoire `feedback_row_link_pattern.md`).
3. S'assurer que les permissions (`canShowRecord`) sont satisfaites pour la ressource Order dans le contexte dashboard.
4. Ajouter un test fonctionnel WebTestCase vérifiant la présence de `data-controller="lumine-row-link"` dans le HTML rendu du widget.

**Dépend de :** aucune.

---

### BKL-229 - [demo/P2] Demo DTO — domaine "Météo" avec `DataProviderInterface` custom (sans Doctrine)

**Statut :** ✅ Livré — PR #271

**Contexte :** le chantier ORM-agnostique (BKL-213→218) a livré `DataProviderInterface` et rendu `doctrine/orm` optionnel. Aucun exemple concret dans l'app de démo ne montre comment créer une resource admin dont les données ne proviennent pas de Doctrine ORM — DTO in-memory, API externe, fichier JSON, etc. Ce ticket ajoute un domaine "Météo" (weather forecast) entièrement piloté par un DTO PHP et un `DataProviderInterface` custom, sans aucune entité Doctrine.

**Objectif :** prouver visuellement et par tests que le bundle fonctionne sur des données purement PHP (POPO/DTO) et servir de référence aux utilisateurs qui intègrent une source de données custom.

**Attendu :**

1. **DTO** : créer `app/src/Weather/WeatherForecast.php` — classe PHP 8.3+ sans attributs Doctrine :
   - Propriétés readonly : `id: int`, `city: string`, `country: string`, `date: \DateTimeImmutable`, `minTemp: float`, `maxTemp: float`, `condition: WeatherCondition` (enum), `humidity: int`, `windSpeed: float`.
   - `WeatherCondition` enum PHP backed string : `Sunny`, `Cloudy`, `Rainy`, `Stormy`, `Snowy`.

2. **DataProvider** : créer `app/src/Weather/WeatherDataProvider.php` — implémente `DataProviderInterface` avec données in-memory (tableau de 20 prévisions sur 7 villes) :
   - `findCollection()` : applique recherche textuelle sur `city`/`country` (`DataQueryInterface::getSearchQuery()`), tri sur les champs DTO (`DataQueryInterface::getSortField()` / `getSortDirection()`), pagination (`getPage()` / `getPageSize()`).
   - `countCollection()` : compte sans pagination.
   - `findOne()` : retourne le DTO par `id`.
   - `persist()` / `remove()` / `flush()` : opèrent sur le tableau statique (`persist` upsert, `remove` supprime, `flush` no-op).

3. **Resource** : créer `app/src/Admin/WeatherResource.php` — `#[AsAdminResource(label: 'Weather Forecasts', icon: 'tabler:cloud-sun', order: 90)]` :
   - `getEntityClass()` → `WeatherForecast::class`.
   - `configureFields()` : `TextField` city/country, `NumberField` minTemp/maxTemp/humidity/windSpeed, `EnumField` condition, `DateField` date.
   - Activer `canCreate()`, `canEdit()`, `canDelete()` et `canShow()` (CRUD complet sur données in-memory).
   - `configureActions()` : garder les 5 actions CRUD standard.
   - `configureFilters()` : `SelectFilter` sur condition (valeurs de l'enum), `TextFilter` sur city.
   - `configureSearchFields()` → `['city', 'country']`.

4. **Dashboard** : créer `app/src/Admin/WeatherDashboard.php` — `#[AsDashboard(slug: 'weather', label: 'Weather', requiredRole: 'ROLE_ADMIN')]` :
   - Un `StatsCard` "Cities monitored" (count distinct cities depuis `WeatherDataProvider`).
   - Un `NavigationGroup` "Forecasts" contenant `WeatherResource`.
   - `NavigationDashboard` vers `AppDashboard` pour permettre le retour au dashboard principal.

5. **Enregistrement services** : dans `app/config/services.yaml`, déclarer `WeatherDataProvider` et l'aliaser sur `DataProviderInterface`. Vérifier si l'alias est global (mono-provider actuel) ; si oui, documenter la contrainte clairement et ouvrir un ticket de suivi pour le routing multi-provider par resource class.

6. **Formulaire** : `WeatherForecast` n'est pas une entité Doctrine — la SymfonyForm doit fonctionner via les setters/constructeur. Vérifier que `AdminController::handleCreate()` / `handleEdit()` appellent `persist()` + `flush()` sur le `DataProvider`, pas directement sur l'EntityManager.

7. **Fixtures** : pré-remplir `WeatherDataProvider::$forecasts` avec un jeu statique de 20 entrées couvrant les 5 conditions de l'enum, 7 villes et des dates futures sur 7 jours.

8. **Tests fonctionnels** : ajouter `tests/Functional/WeatherResourceTest.php` :
   - `testWeatherDashboardIsAccessible()` — GET `/admin/weather/` → 200.
   - `testWeatherForecastListIsAccessible()` — GET liste resource → 200, contient les noms de villes.
   - `testWeatherForecastShowIsAccessible()` — GET show id=1 → 200.
   - `testWeatherForecastCreateIsAccessible()` — GET new form → 200.
   - `testWeatherForecastEditIsAccessible()` — GET edit id=1 → 200.
   - `testWeatherForecastDeleteIsAccessible()` — DELETE id=1 → redirect.
   - `testWeatherForecastSelectFilterByCondition()` — GET liste avec `?filters[condition]=Sunny` → 200, résultats filtrés.

9. **Documentation bundle** (`docs/resources.md`) : ajouter une section "Custom Data Provider — DTO example" montrant le pattern complet (DTO → DataProvider → Resource) avec des extraits de code du domaine Weather.

10. **Documentation technique** (`docs/public-api.md`) : enrichir la section `DataProviderInterface` avec un renvoi vers l'exemple Weather et un paragraphe expliquant le pattern "DTO resource" (POPO sans attributs ORM).

11. **Demo coverage** (`docs/demo-coverage.md`) : ajouter une ligne "Custom DataProvider (DTO resource)" dans "Represented Visually".

**Contraintes :**
- Aucune dépendance Doctrine dans `app/src/Weather/`.
- `WeatherDataProvider` doit implémenter `ResourceMetadataInterface` (ou fournir une implémentation minimale) pour que le bundle résolve l'identifiant et les champs.
- Si l'alias `DataProviderInterface` est global (mono-provider actuel), documenter clairement la limitation et ouvrir un ticket de suivi pour le routing multi-provider par resource class.

**Dépend de :** BKL-213 ✅, BKL-215 ✅, BKL-217 ✅.

---

### BKL-230 - [feature/P2] `AbstractDashboard` — titre et sous-titre personnalisables par dashboard

**Statut :** ✅ Livré — PR #270

**Constat :** Le template `dashboard.html.twig` affiche systématiquement les clés de traduction du bundle `nav.dashboard` ("Tableau de bord") en `<h1>` et `dashboard.subtitle` ("Vue d'ensemble de vos ressources") en sous-titre, quels que soient le dashboard affiché et sa configuration. Il n'existe aucune API pour surcharger ces valeurs dans une sous-classe d'`AbstractDashboard`. Dans la démo, `AppDashboard` (e-commerce) et `HrDashboard` apparaissent donc avec le même titre générique.

**Comportement attendu :**
- `AbstractDashboard` expose `getTitle(): string` (défaut : `nav.dashboard` traduit) et `getSubtitle(): string` (défaut : `dashboard.subtitle` traduit).
- `dashboard.html.twig` utilise ces méthodes au lieu des clés hardcodées.
- `AppDashboard` retourne un titre contextuel (ex. "E-commerce") et un sous-titre adapté.
- `HrDashboard` retourne un titre contextuel (ex. "Ressources Humaines") et un sous-titre adapté.
- La balise `<title>` HTML (block `title`) reflète aussi le titre du dashboard courant.

**Détail d'implémentation :**

1. **`AbstractDashboard`** : ajouter deux méthodes surchargeables avec retour par défaut sur les clés de traduction du bundle :
   ```php
   public function getTitle(): string { return 'nav.dashboard'; }
   public function getSubtitle(): string { return 'dashboard.subtitle'; }
   ```
   Le template se charge de la traduction via `|trans({}, 'LumineAdminBundle')` si la valeur est une clé, ou affiche la chaîne brute si c'est un titre libre.

2. **`dashboard.html.twig`** : remplacer les appels `'nav.dashboard'|trans(…)` et `'dashboard.subtitle'|trans(…)` par les valeurs issues du dashboard résolu (passées via le contrôleur ou l'extension Twig `admin`). Gérer les deux cas : clé de traduction bundle (préfixe `nav.` / `dashboard.`) et chaîne libre.

3. **Contrôleur ou `AdminExtension`** : exposer `dashboard_title` et `dashboard_subtitle` dans les variables Twig à partir du dashboard courant résolu.

4. **Demo app** :
   - `AppDashboard::getTitle()` → `'E-commerce'`, `getSubtitle()` → `'Suivi des ventes, commandes et catalogue produit'`.
   - `HrDashboard::getTitle()` → `'Ressources Humaines'`, `getSubtitle()` → `'Gestion des collaborateurs, contrats et congés'`.

5. **Tests** : compléter `AdminControllerTest` — vérifier que la réponse GET `/admin/` contient `'E-commerce'` dans le `<h1>`, et que GET `/admin/hr/` contient `'Ressources Humaines'`.

**Dépend de :** aucune.

---

### BKL-231 - [demo/P2] `HrDashboard` — enrichissement des widgets (demandes de congés + embauches récentes)

**Statut :** ✅ Livré — PR #272

**Constat :** `HrDashboard::configureWidgets()` retourne uniquement 3 `StatsCard` génériques (total departments, total employees, total leave requests). Il n'y a aucun widget de type table ou chart, contrairement à `AppDashboard` qui expose un `RecentOrdersWidget`. Le dashboard RH est visuellement vide au-delà des compteurs.

**Comportement attendu :** Le dashboard RH affiche des widgets métier contextuels permettant une lecture rapide de l'activité RH : demandes de congés en attente et dernières embauches.

**Widgets à ajouter :**

1. **`PendingLeaveRequestsWidget`** (`AbstractTableWidget`) — demandes de congés avec `status = Pending`, triées par `startDate ASC` (les plus imminentes en premier), limite 5 lignes.
   - Colonnes : `employee` (nom), `startDate` (date début), `endDate` (date fin), `status` (enum `LeaveStatus`).
   - `configureResource()` → `LeaveRequestResource::class`.
   - Lien de ligne vers le Show de la `LeaveRequest` (row link via `lumine-row-link`).

2. **`RecentHiresWidget`** (`AbstractTableWidget`) — employés embauchés récemment, triés par `hireDate DESC`, limite 5 lignes.
   - Colonnes : `firstName` + `lastName` (ou `__toString`), `department` (nom), `hireDate` (date).
   - `configureResource()` → `EmployeeResource::class`.
   - Lien de ligne vers le Show de l'`Employee`.

3. **StatsCards affinées** : remplacer le compteur "leave requests total" par deux cartes distinctes :
   - Demandes en attente (`LeaveStatus::Pending`) — icône `clock`.
   - Demandes approuvées (`LeaveStatus::Approved`) — icône `check-circle`.

**Détail d'implémentation :**

1. Créer `app/src/Admin/PendingLeaveRequestsWidget.php` — étend `AbstractTableWidget`, surcharge `configureColumns()` et `configureLimit()`. La restriction `status = Pending` se fait via un `QueryBuilder` custom dans `configureQueryBuilder()` si l'API le permet, sinon via `DashboardFilter` au niveau du widget.
2. Créer `app/src/Admin/RecentHiresWidget.php` — étend `AbstractTableWidget`, `configureColumns()` + `configureLimit()` + tri `hireDate DESC`.
3. Mettre à jour `HrDashboard::configureWidgets()` :
   ```php
   return [
       StatsCard::new('dashboard.widget.departments')->withIcon('building-office')->withValue(fn ($em) => $em->getRepository(Department::class)->count([])),
       StatsCard::new('dashboard.widget.employees')->withIcon('users')->withValue(fn ($em) => $em->getRepository(Employee::class)->count([])),
       StatsCard::new('dashboard.widget.leave_pending')->withIcon('clock')->withValue(fn ($em) => $em->getRepository(LeaveRequest::class)->count(['status' => LeaveStatus::Pending])),
       StatsCard::new('dashboard.widget.leave_approved')->withIcon('check-circle')->withValue(fn ($em) => $em->getRepository(LeaveRequest::class)->count(['status' => LeaveStatus::Approved])),
       PendingLeaveRequestsWidget::class,
       RecentHiresWidget::class,
   ];
   ```
4. Ajouter les clés de traduction manquantes (`dashboard.widget.leave_pending`, `dashboard.widget.leave_approved`) dans `app/translations/messages.fr.yaml` et `messages.en.yaml`.
5. **Tests** : ajouter dans `AdminControllerTest` (ou un test dédié `HrDashboardTest`) :
   - GET `/admin/hr/` → 200, contient `data-controller="lumine-row-link"` (présence des table widgets avec row link).
   - Présence des libellés des colonnes des deux widgets.

**Dépend de :** BKL-228 (row link sur les table widgets de dashboard).

---

### BKL-232 - [demo/P3] Fixtures produits — appliquer une remise via `applyDiscount()` sur au moins deux produits

**Statut :** ✅ Livré — PR #273

**Constat :** `Product::applyDiscount(int $percent)` existe et renseigne `originalPrice`, `discountPercent` et recalcule `price`, mais aucun produit dans `AppFixtures.php` n'appelle cette méthode. La démo ne montre donc jamais de prix barré ni de badge de remise, alors que le rendu existe dans l'UI (via `getPriceListing()`).

**Comportement attendu :** Au moins deux produits de la démo affichent dès le chargement des fixtures un prix promotionnel avec l'original barré et le pourcentage de remise.

**Changements à apporter :**

Dans `app/src/DataFixtures/AppFixtures.php`, après `$manager->persist($product)` (ou juste avant) pour les produits ciblés, appeler `applyDiscount()` :

1. **"Webcam HD 1080p"** (déjà taggué "Promo") — remise de **20 %** (`applyDiscount(20)`) : prix original `79.99`, prix remisé `63.99`.
2. **"Casque audio"** — remise de **15 %** (`applyDiscount(15)`) : prix original `189.00`, prix remisé `160.65`.

La méthode doit être appelée **après** `setPrice()` (car `setPrice()` remet `discountPercent` et `originalPrice` à null) et **avant** `$manager->persist()`.

**Exemple :**

```php
$product->setName('Webcam HD 1080p');
$product->setPrice('79.99');
// …autres setters…
$product->applyDiscount(20);
$manager->persist($product);
```

**Tests :**

- Ajouter un test fonctionnel `WebTestCase` dans `tests/Functional/` (ou compléter le test existant sur `ProductResource`) qui vérifie qu'après chargement des fixtures, la liste produits contient au moins un produit avec `discountPercent` non null (ex. : `assertSelectorExists('[data-discount]')` ou vérification via le repository).

**Dépend de :** rien.

---

### BKL-233 - [demo/P2] `AppDashboard` — `ServiceAwareWidget` métier + palette couleurs cohérente des charts

**Statut :** ✅ Livré — PR #267

**Constat :**

1. **ServiceAwareWidget** : le widget injecte `LoggerInterface` et affiche uniquement la chaîne `"service-injected"` dans un petit bloc texte. C'est un proof-of-concept lisible dans le code mais invisible et sans valeur dans l'UI. Pour que la démo illustre concrètement l'intérêt d'un widget avec DI (BKL-222), le widget doit afficher des données métier calculées via un service injecté.

2. **Couleurs des charts** : la palette actuelle est hétérogène — gris (`#6b7280`) mélangé à des verts/rouges vifs, un seul indigo sur le LineChart, et le dernier `PieChart` (user roles) sans couleurs définies. L'ensemble manque de cohérence visuelle.

**Comportement attendu :**

- `ServiceAwareWidget` affiche le **chiffre d'affaires total des commandes livrées** (`OrderStatus::Delivered`), calculé via `OrderRepository` injecté en DI. L'affichage comprend un titre, la valeur formatée en EUR et un sous-texte contextuel (ex. "Commandes livrées").
- Tous les charts partagent une palette cohérente choisie dans le spectre Tailwind/indigo-violet-sky-emerald, évitant les gris neutres comme couleur primaire.

**Détail d'implémentation :**

1. **`ServiceAwareWidget`** — remplacer `LoggerInterface` par `OrderRepository` :
   ```php
   public function __construct(private readonly OrderRepository $orderRepository) {}

   public function getRevenue(): string
   {
       return $this->orderRepository->getTotalRevenue(); // nouvelle méthode DQL
   }
   ```
   Ajouter `OrderRepository::getTotalRevenue(): string` — DQL `SUM(oi.unitPrice * oi.quantity)` jointant `Order o` → `OrderItem oi` où `o.status = Delivered`, retourne une chaîne formatée `"1 234,56 €"`.

2. **Template `admin/widgets/service_aware.html.twig`** — le rendre visuellement comparable à une `StatsCard` : titre "Chiffre d'affaires livré", valeur en grand, sous-texte. Utiliser les classes Tailwind du bundle.

3. **Clé de traduction** `dashboard.widget.service_aware` → `"Chiffre d'affaires livré"` (fr) / `"Delivered Revenue"` (en).

4. **Palette charts** — harmoniser les couleurs dans `AppDashboard::configureWidgets()` :
   - `LineChart` articles/mois : `['#6366f1']` (indigo — conserver)
   - `PieChart` articles/statut (Draft/Published/Archived) : `['#94a3b8', '#6366f1', '#64748b']`
   - `PieChart` produits stock : `['#10b981', '#f43f5e']`
   - `BarChart` commandes/statut : `['#f59e0b', '#3b82f6', '#8b5cf6', '#10b981', '#f43f5e']`
   - `PieChart` user roles (Admin/Editor/Viewer) : `['#6366f1', '#06b6d4', '#a3e635']`

5. **Tests** : vérifier dans `AdminControllerTest` que GET `/admin/` retourne 200 et que la réponse contient le texte `"dashboard.widget.service_aware"` (ou la valeur traduite) — s'assurer que le widget ne provoque pas d'exception 500.

**Dépend de :** BKL-222 ✅ (widgets service-injectés résolus depuis le container).

---

### BKL-234 - [demo/P2] Fixtures articles — `published_at` réparti sur 12 mois glissants pour le LineChart

**Statut :** ✅ Livré — PR #268

**Constat :** `ArticleRepository::countByMonth(12)` filtre `published_at >= NOW() - 12 months`, soit >= 2025-06-30. Or toutes les dates de publication dans `AppFixtures` sont en 2025-01/04 — elles tombent hors de la fenêtre glissante. Le `LineChart` "Articles publiés par mois" est donc systématiquement vide à l'affichage.

**Comportement attendu :** Le LineChart affiche des données non nulles couvrant 8 à 12 mois, avec une distribution réaliste (2 à 5 publications par mois).

**Détail d'implémentation :**

1. Dans `AppFixtures`, remplacer les 4 articles `Published` existants par un jeu étendu d'au moins **15 articles `Published`**, avec `published_at` couvrant chaque mois de **juillet 2025 à juin 2026** (1 à 3 par mois). Les articles existants (slug, contenu, relations) doivent être conservés ou remplacés proprement.

2. Conserver au moins 2 articles `Draft` et 2 articles `Archived` pour que le `PieChart` "par statut" reste représentatif.

3. Les nouveaux articles peuvent utiliser des données minimalistes (titre, slug auto, statut, `published_at`) — pas besoin de contenu riche sur tous.

4. **Ne pas casser** les tests existants qui référencent des slugs ou IDs d'articles précis — vérifier `AdminControllerTest` avant de modifier les fixtures.

5. **Tests** : ajouter une assertion dans `AdminControllerTest::testDashboardIsAccessible()` (ou équivalent) vérifiant que la réponse du dashboard ne contient pas un canvas de LineChart vide — ou plus simplement, que `ArticleRepository::countByMonth(12)` retourne au moins 3 entrées (test unitaire repository).

**Dépend de :** aucune.

---

### BKL-235 - [demo/P2] `OrderResource` — `configureListWidgets()` (stats cards) manquantes sur la resource phare du domaine Shop

**Statut :** ✅ Livré — `configureListWidgets()` ajouté à `OrderResource` (3 `StatsCard` : total, open, average_total) + traductions fr/en + test fonctionnel `OrderListWidgetsTest`.

**Constat :** Une revue comparative avec la démo publique Filament (demo.filamentphp.com/shop/orders) montre que sa page Orders affiche 3 stats cards au-dessus du tableau (Orders, Open orders, Average price). Dans notre démo, `OrderResource` — pourtant la resource transactionnelle centrale du domaine Shop — est la seule à ne définir aucun `configureListWidgets()`, alors que `ProductResource` en définit trois (`product.widget.total`, `product.widget.in_stock`, `product.widget.average_price`) suivant exactement ce pattern (`StatsCard::new()->withValue(fn (EntityManagerInterface $em, ResourceListState $state) => ...)` filtré par `buildFilteredQueryBuilder()`).

**Comportement attendu :** La liste des commandes affiche 3 stats cards filtrées par l'état courant de la liste (recherche/filtres appliqués) :
- `order.widget.total` : nombre total de commandes (COUNT).
- `order.widget.open` : nombre de commandes non terminales (`status` ∉ [`Delivered`, `Cancelled`]).
- `order.widget.average_total` : panier moyen, calculé en agrégeant `SUM(oi.unitPrice * oi.quantity) / COUNT(DISTINCT o.id)` via une jointure `OrderItem`.

**Détail d'implémentation :**

1. Dans `OrderResource::configureListWidgets(): array`, suivre le pattern de `ProductResource` (voir `app/src/Admin/ProductResource.php:158-193`) : chaque `StatsCard` reçoit une closure `(EntityManagerInterface $em, ResourceListState $state)` qui appelle `$this->buildFilteredQueryBuilder($em, $this->configureFields(), $state->toCriteria())`.
2. Pour `order.widget.average_total`, la requête doit joindre `OrderItem` (`o.items oi`) et regrouper — attention à ne pas dupliquer les commandes ayant plusieurs items (`COUNT(DISTINCT o.id)` au dénominateur).
3. Ajouter les clés de traduction `order.widget.total`, `order.widget.open`, `order.widget.average_total` dans `translations/messages.fr.yaml` et `.en.yaml`.
4. **Tests** : ajouter un test fonctionnel dans `tests/Functional/` vérifiant que GET `/admin/order/` retourne 200 et contient les libellés des 3 stats cards.

**Dépend de :** aucune.

---

### BKL-236 - [demo/P2] `OrderResource` — `configureTableTabs()` par statut, aligné avec le `TableGroup` existant

**Constat :** `OrderResource::configureTableGroups()` définit déjà un groupe `TableGroup::make('status')`, mais aucun `configureTableTabs()` n'expose de raccourci "un clic" par statut — contrairement à `EmployeeResource` (tabs `all`/`active`/`inactive`), `LeaveRequestResource` (tabs `all`/`pending`/`approved`/`rejected`) et `ArticleResource`, qui suivent tous ce pattern pour leurs statuts respectifs. La démo Filament de référence affiche ces tabs de statut (All/New/Processing/Shipped/Delivered/Cancelled) directement au-dessus du tableau Orders.

**Comportement attendu :** La liste des commandes affiche des tabs `all` / `pending` / `confirmed` / `shipped` / `delivered` / `cancelled` (un par valeur de `OrderStatus`), avec badge de comptage sur `pending` (commandes à traiter en priorité).

**Détail d'implémentation :**

1. Dans `OrderResource`, ajouter `configureTableTabs(): TableTabCollection`, en suivant exactement le pattern de `LeaveRequestResource::configureTableTabs()` (`app/src/Admin/LeaveRequestResource.php:92-113`) : un `TableTab::make('all', 'table_tab.all')`, puis un tab par valeur de `OrderStatus` avec `->withQuery(static function (QueryBuilder $qb) { ... })`.
2. Le tab `pending` doit appeler `->withBadge()` pour afficher le compteur, comme le fait `LeaveRequestResource` sur son tab `pending`.
3. Ajouter les clés de traduction `order.tab_scope.pending`, `order.tab_scope.confirmed`, `order.tab_scope.shipped`, `order.tab_scope.delivered`, `order.tab_scope.cancelled` (fr/en).
4. **Tests** : ajouter un test fonctionnel vérifiant que GET `/admin/order/?tab=pending` retourne 200 et ne contient que des commandes `Pending`.

**Dépend de :** aucune.

---

### BKL-237 - [demo/P3] `EmployeeResource` — démonstration de `TableSummary` (ligne de total) sur `salary` ✅

**Livré :** `MoneyField::new('salary')` chaîne désormais `->summarize('sum')`. Le rendu de la ligne de synthèse (`<tfoot data-lumine-table-summaries>`) était déjà entièrement câblé dans `ResourceListComponent::getSummaries()` et `templates/components/table.html.twig` — aucun code de rendu Twig n'a été ajouté. Test fonctionnel `tests/Functional/EmployeeTableSummaryTest.php` ajouté.

**Constat :** `Table\TableSummary` (opérations `sum`/`avg`/`min`/`max`/`count`) et `SummarizableFieldTrait::summarize()` (disponible sur `NumberField` et `MoneyField`) sont des capacités du framework testées unitairement mais **jamais utilisées dans aucune resource de la démo** (`grep -rl "TableSummary\|->summarize(" app/src/Admin/*.php` ne retourne aucun résultat). La démo Filament de référence affiche systématiquement des lignes "This page" / "All results" sommant les colonnes numériques (Total price sur Orders, Days requested sur Leave Requests, Budget sur Projects). C'est une fonctionnalité vendable du bundle qui n'a aucune vitrine.

**Comportement attendu :** La liste des employés affiche, sous le tableau, une ligne de synthèse "Masse salariale (page)" et "Masse salariale (total)" sommant la colonne `salary`.

**Détail d'implémentation :**

1. Dans `EmployeeResource::configureFields()`, sur `MoneyField::new('salary')` (`app/src/Admin/EmployeeResource.php:61`), chaîner `->summarize('sum')`.
2. Vérifier que le template de liste (`templates/resource/list.html.twig` ou équivalent) rend bien la ligne de synthèse quand un champ a un `getSummary()` non nul — si le rendu n'est pas encore branché côté Twig pour ce champ, c'est un pré-requis à corriger dans le même ticket (vérifier d'abord avec un test manuel avant d'écrire du code de rendu superflu).
3. **Tests** : ajouter un test fonctionnel vérifiant que GET `/admin/employee/` contient la somme attendue des salaires des fixtures (calculée en amont dans le test).

**Dépend de :** aucune.

---

### BKL-238 ✅ - [demo/P3] `HrDashboard` — `configureFilters()` manquant, capability `DashboardFilter` démontrée sur un seul dashboard

**Livré :** `HrDashboard::configureFilters()` ajoute le filtre `department` (select) via `withOptions(Closure)` — démontre la variante non couverte par `AppDashboard`. Les `StatsCard` employees/leave_pending/leave_approved joignent `Employee.department` quand `$filters?->has('department')`. Traductions `dashboard.filter.department` ajoutées (fr/en). Test fonctionnel `HrDashboardTest::testHrDashboardFiltersEmployeesByDepartment`.

**Constat :** `Dashboard\Filter\DashboardFilter` (types `date`/`select`, `withOptions()` sur enum ou closure) n'est utilisé que par `AppDashboard::configureFilters()` (date de début/fin + statut commande). `HrDashboard` ne définit aucun `configureFilters()`, alors qu'il dispose de données idéales pour le démontrer différemment (filtre par `Department`, capability `withOptions(\Closure)` jamais illustrée en démo — seule la variante `withOptions(EnumClass)` l'est actuellement sur `AppDashboard`).

**Comportement attendu :** Le dashboard RH affiche un filtre `department` (select) qui restreint les `StatsCard` `dashboard.widget.employees`, `dashboard.widget.leave_pending` et `dashboard.widget.leave_approved` au département sélectionné.

**Détail d'implémentation :**

1. Dans `HrDashboard::configureFilters(): array`, ajouter `DashboardFilter::make('department')->withLabel('dashboard.filter.department')->withType('select')->withOptions(fn (EntityManagerInterface $em) => ...)` — utiliser une closure retournant `[id => label]` depuis `DepartmentRepository`, afin de démontrer la variante `withOptions(\Closure)` (non couverte par `AppDashboard`, qui utilise uniquement `withOptions(EnumClass)`).
2. Adapter les trois `StatsCard` concernées dans `configureWidgets()` pour lire `$filters?->has('department')` et joindre `Employee.department` en conséquence, en suivant le pattern des closures filtrées de `AppDashboard::configureWidgets()`.
3. Ajouter la clé de traduction `dashboard.filter.department` (fr/en).
4. **Tests** : test fonctionnel vérifiant que GET `/admin/dashboard/hr?filters[department]=X` retourne 200 et un compte d'employés cohérent avec les fixtures du département `X`.

**Dépend de :** aucune.

---

### BKL-239 - [feature/P3] `AbstractField` — badges avec icône par valeur (`icons(array $map)`), en complément de `colors()`

**Constat :** `AbstractField::colors(array $map)` permet de colorer un badge par valeur (utilisé par `OrderResource` sur `status` et par plusieurs autres resources), mais aucune méthode équivalente ne permet d'associer une icône par valeur (`grep -n "function icons" src/Field/*.php` : aucun résultat). La démo Filament de référence associe systématiquement une icône à chaque badge de statut (icône spinner "Processing", icône colis "Shipped", coche "Delivered"...), ce qui améliore nettement la lisibilité des tableaux à forte densité de badges de statut. C'est une amélioration du framework (pas seulement de la démo), du même ordre que `colors()`.

**Comportement attendu :** `AbstractField` expose une méthode `icons(array $map): static` (même signature que `colors()`, clé = valeur brute de l'enum/booléen/choice, valeur = nom d'icône UX Icons). Quand un mapping est défini, `wrapWithBadge()` préfixe le label par l'icône correspondante (`<twig:ux:icon name="..." />` ou balisage HTML équivalent déjà utilisé par le bundle pour les icônes de badge).

**Détail d'implémentation :**

1. Dans `src/Field/AbstractField.php`, ajouter une propriété `private array $icons = []` et une méthode `icons(array $map): static` symétrique à `colors()` (ligne ~216).
2. Adapter `wrapWithBadge()` (ligne ~256) pour injecter l'icône correspondant à la valeur courante si un mapping `icons` est défini pour cette valeur — sinon, comportement inchangé (rétrocompatible, aucun breaking change).
3. **Démo** : dans `OrderResource`, chaîner `->icons([...])` sur l'`EnumField::forEnum('status', OrderStatus::class)` déjà présent (à côté de `->colors([...])`, `app/src/Admin/OrderResource.php:58-64`), avec des icônes UX Icons cohérentes par statut (ex. `tabler:clock` Pending, `tabler:circle-check` Confirmed, `tabler:truck` Shipped, `tabler:check` Delivered, `tabler:x` Cancelled — vérifier la disponibilité de ces icônes via `ux:icons:lock` avant usage, cf. mémoire `feedback_ux_icons_must_be_locked`).
4. **Tests** : test unitaire sur `AbstractField::icons()`/`wrapWithBadge()` vérifiant la présence du bon nom d'icône dans le HTML rendu selon la valeur ; test fonctionnel vérifiant que la liste des commandes affiche l'icône attendue pour au moins un statut.

**Dépend de :** aucune.

**Livré (2026-07-01) :** `icons(array $map)` ajouté sur `AbstractField`, résolu par valeur dans `wrapWithBadge()` via `Symfony\UX\Icons\IconRendererInterface` (injection optionnelle post-construction `withIconRenderer()`, wiring dans `AdminController`/`ResourceListComponent`, dégradation silencieuse si `symfony/ux-icons` absent) ; démo sur `OrderResource::status` (`tabler:clock/circle-check/truck/check/x`).

---

### BKL-242 - [feature/P2] Peupler `getShowcasedFeatures()` sur les resources de la démo

**Constat :** Le mécanisme d'encart (BKL-241) est livré mais aucune resource de la démo ne déclare encore de fonctionnalités : l'encart n'apparaît nulle part.

**Comportement attendu :** Surcharger `getShowcasedFeatures()` sur les resources et dashboards de la démo (`app/src/Admin/`) pour lister les capacités que chaque page illustre, avec libellés traduits et liens de doc pertinents.

**Dépend de :** BKL-241 ✅.

**Livré (2026-07-02, PR #287) :**
- Catalogue central `App\Admin\Showcase\ShowcaseFeature` (enum) — chaque case mappe une clé de traduction (`showcase.*`) et une page de doc (`docs/*.md`), via `descriptors(self ...$features)`.
- `getShowcasedFeatures()` surchargé sur **17 resources** + **3 dashboards** de `app/src/Admin/`, aligné sur la config réelle (fields/actions/filtres/tabs effectivement configurés). Les resources sans capacité distinctive (Comment, AuditLog, InStock/Featured/Locked variants) gardent le défaut `[]` (pas d'encart).
- 49 clés `showcase.*` ajoutées dans `app/translations/messages.{fr,en}.yaml`.
- Test paramétré `DemoShowcaseTest` : resources riches (Order/Article) + simple (Category) → page list 200 + encart peuplé ; `CommentResource` sans features → encart absent.

---

### BKL-241 - [feature/P2] Mécanisme d'encart « Fonctionnalités démontrées » par page

**Constat :** La démo illustre de nombreuses capacités du bundle, mais rien n'indique au visiteur, page par page, quelles fonctionnalités sont démontrées à l'écran.

**Comportement attendu :** En tête de chaque page (list/show/edit/new/import/dashboard), afficher un encart optionnel « Fonctionnalités démontrées » listant les capacités que la page illustre. Rétrocompatible (aucun encart par défaut) et désactivable pour ne pas s'imposer aux applications réelles en production.

**Dépend de :** aucune. **Bloque :** BKL-242 (peuplement des resources de la démo).

**Livré (2026-07-02) :**
- Hook optionnel `getShowcasedFeatures(): array` sur `AbstractResource` **et** `AbstractDashboard` (défaut `[]` = pas d'encart). Descripteur : `{key, label, doc?}` (`label` traduit sur le domaine par défaut, `doc` = lien optionnel).
- Bloc Twig `{% block page_showcase %}` ajouté au-dessus de `{% block content %}` dans `layout.html.twig`, surchargé dans `resource/{list,show,edit,new,import}.html.twig` et `dashboard.html.twig`. Rendu via le nouveau partial `components/_page_showcase.html.twig` (styles alignés sur la variante `info` de `_callout.html.twig`). Encart masqué si la liste est vide.
- Flag de config `lumine_admin.showcase_features` (bool, défaut `false`), exposé en global Twig `admin.showcase_features`, activé en `when@dev` / `when@test` dans l'app démo — jamais imposé en prod.
- Tests : unitaire (`ShowcasedFeaturesTest` — hook défaut vs override sur resource + dashboard) et fonctionnel (`PageShowcaseTest` — encart rendu avec features, absent sans). Fixture témoin `ShowcaseProductResource`.
- **Périmètre :** mécanisme uniquement. Le peuplement des resources de la démo est traité en BKL-242.

---

### BKL-240 - [review-debt/P3] `EmployeeTableSummaryTest` — page/total aggregation paths non distingués

**Constat (review BKL-237) :** `tests/Functional/EmployeeTableSummaryTest.php` crée seulement 3 employés (inférieur à `getPerPage()` = 15), donc la valeur "page" (agrégation PHP sur les entités de la page courante, `ResourceListComponent::getSummaries()` ligne 607) et la valeur "total" (agrégation SQL `SUM()`, ligne 608) sont calculées sur le même jeu de données et produisent toujours le même résultat. Un bug introduit uniquement dans l'un des deux chemins de calcul ne serait pas détecté par ce test.

**Comportement attendu :** Le test crée davantage d'employés que `getPerPage()` (ou force une pagination/filtre) afin que "page" et "total" divergent, et assert deux valeurs différentes.

**Dépend de :** aucune.

**Livré (2026-07-01) :** Le test crée `getPerPage() + 3` employés (lu dynamiquement via `EmployeeResource::getPerPage()`) avec des salaires distincts ; le tri par défaut (`id DESC`) fait que "page" (les derniers employés créés) et "total" (somme SQL sur l'ensemble) divergent réellement, avec une assertion explicite `assertNotSame` sur les deux sommes attendues.

---

### BKL-243 - [demo/P3] Refonte de `FeaturesPage` en index de vitrine ✅

**Statut : ✅ Livré (2026-07-02)** — `/features` est désormais un index de vitrine dérivé des `getShowcasedFeatures()` agrégés des resources et dashboards (catalogue `ShowcaseFeature`, BKL-241/242). `FeaturesPage` injecte `ResourceRegistryInterface` + `DashboardRegistry` + `UrlGeneratorInterface` et construit dans `getContext()` la liste `catégorie → fonctionnalité → (resources de démo liées) + lien doc`, chaque fonctionnalité rattachée à une catégorie via un nouveau `ShowcaseFeature::category()` (+ `CATEGORY_ORDER`). Les clés non cataloguées (fixtures de test) sont ignorées via `tryFrom()`. Template `features.html.twig` réécrit en sections par catégorie ; anciennes clés `page.features.{crud,fields,…}.{title,description}` remplacées par `page.features.category.*` (fr/en). Test fonctionnel `tests/Functional/FeaturesIndexTest.php` (4 cas) : 200 pour ROLE_ADMIN, ≥ 3 liens vers des resources de démo, présence de liens doc, redirection 302 pour l'anonyme.

**Constat :** `app/src/Admin/FeaturesPage.php` (`/features`) affiche une grille statique de 6 cartes descriptives (crud/fields/filters/actions/dashboard/security) **sans lien** vers les resources qui démontrent chaque capacité — l'inverse de l'approche « showcase » de Filament, où l'on navigue de la fonctionnalité vers son exemple vivant.

**Comportement attendu :** `/features` devient l'**index de vitrine** : chaque fonctionnalité du bundle est listée (regroupée par catégorie) avec un lien direct vers la resource/page de la démo qui l'illustre et vers sa doc.

**Détail d'implémentation :**

1. Réécrire `app/templates/admin/features.html.twig` en tableau/grille : `fonctionnalité → resource de démo (lien) → doc (lien)`, en cohérence avec la matrice de `DEMO-SHOWCASE-AUDIT.md` §3.
2. Optionnellement, dériver la liste depuis les `getShowcasedFeatures()` agrégés des resources (BKL-242) pour éviter la duplication — sinon, table statique maintenue à la main.
3. Compléter les clés `page.features.*` (fr/en).
4. **Tests** : test fonctionnel vérifiant que `/features` (ROLE_ADMIN) renvoie 200 et contient des liens vers au moins 3 resources de démo.

**Dépend de :** BKL-241 (idéalement BKL-242).

---

### BKL-244 - [demo/P3] Démontrer les `FilterLayout` non-défaut (`CollapsiblePanel` / `AboveContent`)

**Constat :** Le bundle fournit `src/Filter/FilterLayout.php` avec trois dispositions, mais la démo n'utilisait que le défaut `Inline` (`grep -rn "getFilterLayout" app/src/Admin/` → vide). Ces layouts sont une capacité vendable restée sans vitrine.

**Note d'API :** l'audit initial supposait des cas `Sidebar`/`Modal`, mais l'enum réel expose `Inline`, `CollapsiblePanel` et `AboveContent`. L'intention (démontrer les layouts non-défaut) est câblée sur ces cas réels ; le rendu des trois modes est déjà géré par `templates/components/ResourceList.html.twig` (non modifié).

**Comportement attendu :** au moins une resource démontre chaque layout non-défaut, en plus des resources restant en `Inline`.

**Livré (2026-07-02) :**

- `ProductResource::getFilterLayout()` → `FilterLayout::CollapsiblePanel` (resource riche en filtres, 7 filtres) — panneau repliable `data-controller="lumine-collapsible"`.
- `ArticleResource::getFilterLayout()` → `FilterLayout::AboveContent` (4 filtres) — bandeau de filtres au-dessus du contenu.
- `OrderResource` reste en `Inline` (défaut) pour matérialiser la divergence.
- Aucun rendu ré-implémenté, aucune nouvelle clé de traduction (les layouts réutilisent les clés du bundle).
- Test fonctionnel `tests/Functional/FilterLayoutDemoTest.php` (3 cas, 11 assertions) vérifiant les marqueurs DOM propres à chaque layout.

**Dépend de :** aucune.

---

### BKL-245 - [demo/P3] Démontrer `GroupableFieldInterface` (groupes de champs)

**Statut : ✅ Livré** — bloc « Coordonnées » (+ « Emploi ») via `Section` sur `EmployeeResource`, libellés fr/en, test fonctionnel `EmployeeSectionTest`. Bonus : fix `templates/components/_section.html.twig` — le titre de section (`{{ section.title }}`) n'était pas passé par `|trans` et s'affichait en clé brute.

> ⚠️ Correction d'API : `GroupableFieldInterface`/`GroupableFieldTrait` ne regroupe **pas** des champs dans un formulaire — il groupe les **lignes** de la vue liste par valeur de champ (déjà démontré sur `OrderResource`). Le regroupement visuel de champs en bloc labellisé (« Coordonnées »/« Adresse ») est assuré par la classe `Section`, utilisée ici.

**Constat :** `src/Field/GroupableFieldInterface.php` (+ `GroupableFieldTrait`) permet de regrouper visuellement des champs (ex. bloc « Adresse ») dans un formulaire, mais **aucune resource de la démo ne l'utilise** (`grep -rln "Groupable" app/src/Admin/` → vide).

**Comportement attendu :** Une resource démontre un groupe de champs cohérent (ex. groupe « Coordonnées » ou « Adresse » sur `UserResource`/`EmployeeResource`, ou groupe de champs de facturation sur `QuoteResource`).

**Détail d'implémentation :**

1. Choisir une resource dont l'entité a des champs naturellement groupables (vérifier les propriétés existantes de l'entité avant — ne pas ajouter de colonnes DB juste pour la démo ; réutiliser des champs existants).
2. Appliquer l'API de groupe conformément à `GroupableFieldInterface` (vérifier la signature exacte dans `src/Field/` avant d'écrire).
3. Ajouter les libellés de groupe (fr/en).
4. **Tests** : test fonctionnel vérifiant que la page edit rend le libellé du groupe.

**Dépend de :** aucune.

---

### BKL-246 - [demo/P3] Démontrer `withShortcut()` et `withTooltip()` sur des actions ✅

**Constat :** Le bundle fournit `ShortcutCapableTrait::withShortcut()` (raccourcis clavier, `lumine_shortcuts_controller.js`) et `TooltipActionTrait::withTooltip()` (tooltips), mais aucune action de la démo ne les employait, et le toolbar de la vue liste (`ResourceList.html.twig`) ne rendait ni l'attribut de raccourci ni le tooltip pour les actions Create/Export.

**Comportement attendu :** Sur `ProductResource`/`OrderResource`, l'action Create expose un raccourci clavier et l'action Export un tooltip traduit, visibles dans le DOM de la liste.

**Dépend de :** aucune.

**Livré (2026-07-02) :** `CreateAction::make()->withShortcut('alt+n')` et `ExportAction::make()->withTooltip('<clé>')` sur `ProductResource` et `OrderResource`. Le toolbar de `templates/components/ResourceList.html.twig` rend désormais, via garde `instanceof` (idiome existant des actions `link`/modal) : `data-controller="lumine-shortcuts"` + `data-lumine-shortcuts-target/key` sur le bouton Create, et `title` (échappé `html_attr`, `|trans`) sur les liens Export. Clés de tooltip ajoutées fr/en (`product.action.export_tooltip`, `order.action.export_tooltip`). Test fonctionnel `tests/Functional/ActionShortcutTooltipTest.php` (3 cas, 8 assertions) vérifiant la présence des attributs de raccourci et du `title` dans le DOM. Note : le contrôleur Stimulus canonicalise `ctrl/meta/alt/shift+touche` (pas de `mod`) ; `ctrl+n` entrant en conflit avec le navigateur, `alt+n` est retenu.

---


### BKL-247 - [demo/P4] Démontrer l'infolist ColorPalette sur `SettingsResource`

**Constat (DEMO-SHOWCASE-AUDIT) :** Le helper de couleur `src/Infolist/ColorPalette.php` (normalisation d'un nom de couleur vers l'une des 8 palettes Tailwind, utilisé par `BadgeEntry`/`IconEntry`) n'était exercé par aucune show page de la démo — `SettingsResource` ne définissait pas de `configureInfolist()`.

**Comportement attendu :** La show page de `SettingsResource` rend une section « Branding » via l'Infolist, incluant un swatch de couleur dérivé de `brandColor` (exercice réel de `ColorPalette::normalize()` au travers de `BadgeEntry`).

**Dépend de :** aucune.

**Livré (2026-07-02) :** `SettingsResource::configureInfolist()` ajoute une section `settings.detail.branding` (2 colonnes) : `TextEntry(brandColor)`, `BadgeEntry(brandColor)` dont la couleur est dérivée du hex via une table `PALETTE_BY_HEX` (Tailwind 500 → nom de palette, fallback `gray`) puis normalisée par `ColorPalette`, `TextEntry(itemsPerPage)` et `KeyValueEntry(metadata)`. Clés de traduction EN/FR ajoutées. Test fonctionnel `SettingsInfolistTest` : vérifie le rendu du swatch bleu (`bg-blue-100`/`text-blue-800`) pour `#3b82f6` et le fallback gris (`bg-gray-100`) pour un hex inconnu.
### BKL-241 - [feature/P2] Mécanisme d'encart « Fonctionnalités démontrées » par page

**Constat :** L'app de démo est très riche mais **aucune page n'indique quelles fonctionnalités du bundle elle démontre**. Un visiteur ne devine pas que `OrderResource` illustre wizard + repeater + table tabs + stats cards + modal action + polling + soft-delete. C'est le principal déficit de lisibilité par rapport à une vitrine (cf. `DEMO-SHOWCASE-AUDIT.md`). Les templates du bundle (`templates/resource/{list,show,edit,new}.html.twig`, `templates/dashboard.html.twig`) exposent les blocs `title`/`breadcrumb`/`header_actions`/`content` mais **aucun bloc au-dessus de `content`** permettant d'injecter un bandeau par page.

**Comportement attendu :** En tête de chaque page (list/show/edit/new/dashboard), un **encart « Fonctionnalités démontrées »** (réutilisant le rendu de `templates/components/_callout.html.twig`) liste les capacités du bundle illustrées par la page, chacune avec un libellé traduit et (optionnel) un lien vers la doc correspondante (`docs/*.md`).

**Détail d'implémentation :**

1. Côté bundle : ajouter un hook optionnel sur `AbstractResource` et `AbstractDashboard`, ex. `public function getShowcasedFeatures(): array { return []; }` retournant une liste de descripteurs (`['key' => 'wizard', 'label' => '…', 'doc' => 'resources#wizard']` ou de simples clés de traduction). Rétrocompatible : `[]` = aucun encart.
2. Ajouter un bloc Twig `{% block page_showcase %}{% endblock %}` **au-dessus de `{% block content %}`** dans `templates/layout.html.twig`, et l'alimenter dans `list/show/edit/new/dashboard.html.twig` à partir de `resource.getShowcasedFeatures()` / `dashboard.getShowcasedFeatures()` — rendu masqué si la liste est vide.
3. Prévoir un flag de config (`lumine_admin.showcase_features: true` en `when@dev`/`when@test`) pour n'afficher l'encart qu'en contexte démo — le bundle ne doit pas imposer ce bandeau aux applications réelles en prod.
4. **Tests** : test fonctionnel vérifiant qu'une resource déclarant des features rend l'encart (libellés présents) et qu'une resource sans features ne le rend pas ; test unitaire sur le hook.

**Dépend de :** aucune.

---

### BKL-248 - [demo/P3] Landing par cluster façon Filament (Shop / Blog / HR) ✅

**Statut : ✅ Livré — PR #285** — `app/src/Admin/ShopClusterPage.php` (landing du domaine Shop listant Products/Orders/Categories/Tags avec compteurs et liens), câblée dans la navigation + test fonctionnel.

**Constat :** La démo groupe déjà les resources via `NavigationGroup` collapsible, mais Filament va plus loin avec des **clusters** : un top-level (ex. « Shop ») ouvre une page d'accueil de domaine listant ses resources avec compteurs et raccourcis, avant d'entrer dans une resource précise. La démo n'a pas cette page de domaine.

**Comportement attendu :** Au moins un domaine (ex. « Shop » = Products/Orders/Categories/Tags, ou « HR ») dispose d'une landing page (via `AbstractAdminPage` ou un dashboard dédié) présentant ses resources avec compteurs et liens, façon cluster Filament.

**Détail d'implémentation :**

1. Créer une `AbstractAdminPage` (ou réutiliser le pattern `AbstractDashboard`) par cluster, avec un template listant les resources du domaine + compteurs (COUNT via EntityManager).
2. Câbler l'entrée de navigation du cluster vers cette landing.
3. Rester léger : réutiliser `StatsCard`/composants existants ; ne pas dupliquer la logique CRUD.
4. **Tests** : test fonctionnel vérifiant que la landing cluster renvoie 200 et liste les resources du domaine.

**Dépend de :** aucune.

---

### BKL-249 - [tech-debt/P3] Résoudre les tests fonctionnels en échec pré-existant sur `main` ✅

**Statut : ✅ Livré (2026-07-02)** — Suite désormais **verte** : `Tests: 2147, Assertions: 4682, 0 erreur / 0 échec / 0 risky` (baseline : 3 erreurs + 4 échecs + 1 risky). Diagnostic distinguant vrais bugs et artefacts d'environnement :
- **Artefact de config de test (6 des 7 échecs)** — `AdminControllerEventsConfigTest` (3 erreurs) et `ImpersonationTest` (3 échecs) partageaient une seule cause : les environnements de test dédiés `test_no_events` / `test_impersonation` n'héritent pas des overrides `when@test` de l'env littéral `test`. Deux d'entre eux étaient bloquants au rendu du layout admin : `symfonycasts_tailwind.strict_mode` (défaut `true` hors env `test`, cf. `TailwindExtension::load()`) exigeait le CSS Tailwind compilé (absent en test → `Twig RuntimeError`), et `framework.asset_mapper.missing_import_mode` (défaut `strict`) rejetait l'import `@import "tailwindcss"`. Corrigé en répliquant `strict_mode: false` + `missing_import_mode: warn` dans les deux dossiers d'env (convention déjà en place pour `framework.yaml`). Le firewall `switch_user` / `ROLE_PREVIOUS_ADMIN` n'était **pas** en cause.
- **Vrai bug de test (1 échec)** — `SettingsInfolistTest::testShowFallsBackToGraySwatchForUnknownBrandColor` assertait `assertStringNotContainsString('bg-blue-100')` sur **tout** le HTML de page ; la bannière de vitrine (`_page_showcase.html.twig`, activée par `showcase_features: true` en `when@test`, introduite par la campagne BKL-241→248) contient des chips `bg-blue-100`, d'où le faux négatif — indépendant de l'ordre d'exécution. Corrigé en scopant l'assertion au badge infolist (`dd span.rounded-full`) ; le test frère (faux positif symétrique) a été scopé de la même façon.
- **Test risky (1)** — `NumberFieldTest::testSetMinIsDeprecated` manipulait les error handlers sans les rééquilibrer. Remplacé par l'API idiomatique PHPUnit 11.5 `expectUserDeprecationMessage()`.

**Constat :** La suite complète (2147 tests) présente **3 erreurs + 4 échecs pré-existants** (indépendants des US récentes — vérifiés identiques sur `origin/main` via `git stash push -u`), plus 1 test marqué *risky*. `main` est rouge en CI depuis avant la campagne vitrine (déjà rouge à #279), et aucun ticket ne suit ces échecs. Ils masquent les vraies régressions : chaque livraison doit re-vérifier « les échecs sont-ils les mêmes que sur main ? » au lieu d'avoir une suite verte de référence.

**Tests concernés :**

- `AdminControllerEventsConfigTest::test{Create,Update,Delete}EventNotDispatchedWhenEventsDisabled` (3 **erreurs**) — `InvalidArgumentException: The current node list is empty` (`tests/Functional/AdminControllerEventsConfigTest.php:64/84/103`) : le crawler ne trouve aucun nœud → la page rendue diffère de l'attendu quand les events sont désactivés (config kernel de test probablement non appliquée / isolation du sous-kernel).
- `ImpersonationTest::testSwitchUserFormIsVisibleForAllowedRole` + `...IsHiddenWithoutAllowedRole` + `testExitImpersonationLinkIsShownWhenImpersonating` (3 **échecs**) — `500 Internal Server Error` sur les pages d'impersonation. Fragilité connue `switch_user` / `ROLE_PREVIOUS_ADMIN` (cf mémoire projet).
- `SettingsInfolistTest::testShowFallsBackToGraySwatchForUnknownBrandColor` (1 **échec**) — `bg-gray-100` attendu absent du HTML rendu ; suspicion de dépendance à l'ordre d'exécution / pollution de données inter-tests sur DB partagée (le test passait sur stack isolée en BKL-247).
- `NumberFieldTest::testSetMinIsDeprecated` (*risky*) — « Test code or tested code removed error handlers other than its own » (`tests/Unit/Field/NumberFieldTest.php:87`) : le test manipule les error handlers pour asserter la dépréciation sans les restaurer proprement.

**Comportement attendu :** Suite verte (0 erreur / 0 échec / 0 risky) OU tests correctement isolés. Distinguer les vrais bugs des artefacts d'environnement (isolation DB, ordre d'exécution, config de test).

**Détail d'implémentation :**

1. `AdminControllerEventsConfigTest` : vérifier que la config `lumine_admin.events` désactivée est bien chargée dans le kernel de test utilisé (bundle/config `when@test` dédié) ; asserter sur un marqueur DOM stable plutôt que sur un nœud unique.
2. `ImpersonationTest` : reproduire et dumper l'exception du 500 ; vérifier le firewall `switch_user` + `role_hierarchy` de l'app de test.
3. `SettingsInfolistTest` : garantir l'isolation (`TRUNCATE setting` en `setUp`, un seul `Setting` par test) et l'indépendance à l'ordre.
4. `NumberFieldTest::testSetMinIsDeprecated` : encadrer la manipulation du handler (`restore_error_handler()`) ou basculer sur `expectUserDeprecationMessage()`.

**Dépend de :** aucune.

---

### BKL-264 - [infra/P2] DEC-017 (suite) — le conteneur doit démarrer sans doctrine/orm

**Statut : ✅ Livré et mergé (2026-07-13, PR #312, branche `feat/bkl-264-boot-without-doctrine`)** — **Implémenté** : les 4 services cœur (`AdminController`, `ResourceListComponent`, `InlineCreateController`, `NavigationResolver`) prennent `EntityManagerInterface` en dépendance **optionnelle** (`@?` dans `config/services.yaml` + type `?EntityManagerInterface`, chaque usage null-gardé) ; les 4 extras (`ExportService`, `ImportService`, `GlobalSearchComponent`, `AutocompleteController`) **et** `MakeAdminResource` sont retirés du glob et enregistrés uniquement sous `class_exists(\Doctrine\ORM\EntityManager)` ; dégradation gracieuse (export/import → HTTP 501, recherche globale + autocomplete masqués via le global Twig `lumine_doctrine_available`, liste vide sans Doctrine — le requêtage liste agnostique reste BKL-266) ; boot sans Doctrine prouvé par `CustomDataProviderTest::testContainerCompilesWithoutEntityManagerService`. Suite : 2399 tests verts. Contexte initial : DEC-017 (`DECISIONS.md#DEC-017`, statut *accepted*) visait l'indépendance vis-à-vis de Doctrine ORM. BKL-217 a déplacé `doctrine/orm` + `doctrine/doctrine-bundle` de `require` vers `suggest` (`composer.json`) et rendu `DoctrineOrmDataProvider` conditionnel (`src/LumineAdminBundle.php:163`, `class_exists(\Doctrine\ORM\EntityManager::class)`). **Mais la promesse est creuse** : 8 services encore enregistrés inconditionnellement gardent un argument de constructeur **non-optionnel** `Doctrine\ORM\EntityManagerInterface`. Sans le paquet installé, ce service n'existe pas → **le conteneur ne compile même pas** (`ServiceNotFoundException`). Le seul provider livré dans `src/` reste `DoctrineOrmDataProvider` (l'`InMemoryDataProvider` vit dans `tests/Fixtures/`, c'est un double de test). Conséquence : le bundle **n'est pas utilisable tel quel** avec ODM / MongoDB natif / event store — contrairement à ce qu'annonce DEC-017.

**Inventaire vérifié (2026-07-10) — services enregistrés à dépendance dure `EntityManagerInterface` :**

*Chemin cœur (doit fonctionner SANS Doctrine, via `DataProviderInterface`) :*
- `src/Controller/AdminController.php:74` — CRUD central (a déjà `DataProviderInterface` co-injecté ; l'EM reste un argument obligatoire)
- `src/Component/ResourceListComponent.php:110` — liste LiveComponent (idem : `DataProviderInterface` + EM co-injectés)
- `src/Controller/InlineCreateController.php:24` — création inline
- `src/Navigation/NavigationResolver.php:29` — navigation + badges (enregistré explicitement `config/services.yaml:42`)

*Extras spécifiques Doctrine (dégradation acceptable si le paquet est absent) :*
- `src/Service/ExportService.php:17` + `src/Service/ImportService.php:15` — export/import via `QueryBuilder`
- `src/Component/GlobalSearchComponent.php:32` — recherche multi-entités via `createQueryBuilder()`
- `src/Controller/AutocompleteController.php:23` — autocomplétion de relations via `QueryBuilder`

**Comportement attendu :**

1. **Chemin cœur découplé** — `AdminController`, `ResourceListComponent`, `InlineCreateController`, `NavigationResolver` ne doivent plus dépendre d'un `EntityManagerInterface` résolu inconditionnellement : router persist/find/count/metadata via `DataProviderInterface` + `ResourceMetadataInterface` (patterns BKL-215, [[feedback_dataprovider_alias_not_tag]]). Si un besoin résiduel de metadata/QB subsiste, le rendre **optionnel** (`?EntityManagerInterface $em = null`, injecté par setter `#[Required]` conditionnel) — jamais un argument obligatoire du constructeur.
2. **Extras conditionnels** — `ExportService`, `ImportService`, `GlobalSearchComponent`, `AutocompleteController` enregistrés uniquement sous `class_exists(\Doctrine\ORM\EntityManager::class)` dans `LumineAdminBundle::loadExtension()` (même mécanique que `DoctrineOrmDataProvider`), et **retirés du glob autowire** de `config/services.yaml` (liste `exclude`, comme `../src/DataProvider/Doctrine/`).
3. **Dégradation gracieuse** — quand ces extras sont absents : l'action d'export (`ExportAction`), le champ de recherche globale et l'autocomplétion de relations ne doivent pas produire de fatale. Soit masqués (feature-detection), soit `throw` d'un message explicite « requires doctrine/orm ». Trancher au cas par cas, documenter le choix.
4. **Test de non-régression (boot sans Doctrine)** — prouver que le conteneur se compile sans le service EM. Étendre `tests/Integration/CustomDataProviderTest.php` (précédent BKL-217 : kernel de test fournissant un `DataProviderInterface` custom) : construire le conteneur avec `tests/Fixtures/InMemoryDataProvider.php` et **sans** `EntityManagerInterface`, asserter l'absence de `ServiceNotFoundException` et le bon fonctionnement du chemin liste/show via le provider in-memory.
5. **Doc** — `docs/public-api.md` (section Data Provider) : lister explicitement les fonctionnalités qui **exigent** `doctrine/orm` (export/import, recherche globale, autocomplete de relations) vs celles **agnostiques** (CRUD, liste, show, navigation). Cocher le point correspondant dans `RELEASE_CHECKLIST.md`.

**Contraintes :** PSR-12, strict types, readonly. Détection Doctrine **toujours** via `class_exists(\Doctrine\ORM\EntityManager::class)` — classe concrète : `EntityManagerInterface` est une interface et renvoie `false` (piège documenté BKL-217, [[feedback_optional_dependency_loadextension]]). Tout CompilerPass éventuel dans `build()`, pas `loadExtension()` ([[feedback_compiler_pass_build_not_loadextension]]). Aucune régression : suite complète verte (2397 tests). **YAGNI** — l'objectif est le *boot* sans Doctrine + chemin cœur fonctionnel, **pas** la réécriture des extras.

**Hors périmètre (suite DEC-017, à ticketiser séparément — ne pas traiter ici) :**
- **BKL-265** — abstraire les 8 filtres (`src/Filter/*`) hors de `DoctrineDataQuery` : chacun fait aujourd'hui `assert($query instanceof DoctrineDataQuery); $query->getQueryBuilder()`. Requiert d'enrichir `DataQueryInterface` pour exprimer les critères de façon neutre.
- **BKL-266** — rendre Export/Import/GlobalSearch/Autocomplete réellement *fonctionnels* sur un provider non-Doctrine (au-delà de la dégradation), via `DataProviderInterface` / `DataQueryInterface`.

**Dépend de :** BKL-213→218 (interfaces + composer optionnel, livrés). **Bloque :** la release « ORM-agnostique » annoncée par DEC-017.

### BKL-265 - [infra/P3] Abstraire les 8 filtres hors de DoctrineDataQuery — critères neutres

**Statut : ✅ Livré et mergé (2026-07-13, PR #313, branche `feat/bkl-265-neutral-filter-criteria`)** — suite DEC-017 (initialement hors périmètre BKL-264). Les 8 filtres (`src/Filter/*`) faisaient tous `assert($query instanceof DoctrineDataQuery); $query->getQueryBuilder()`, couplant la couche filtre à Doctrine. Le besoin était d'enrichir `DataQueryInterface` pour exprimer les critères de façon neutre.

**Livré :**

1. **Modèle de critères neutre** — nouveau namespace `Sensiolabs\LumineAdminBundle\DataProvider\Criteria` : `Expression` (interface marqueur), `Comparison` (champ/opérateur/valeur/`association`/`ValueType`), `CompositeExpression` (groupe `AND`/`OR`), `CollectionComparison` (association to-many avec join), et les enums `Operator` (15 cas), `Combinator`, `ValueType` (`Auto`/`Decimal`).
2. **Interface** — `DataQueryInterface::where(Expression): static` ajouté (additif ; `addCriteria`/`addSort` conservés pour compat).
3. **Traduction DQL centralisée** — `DoctrineDataQuery::where()` traduit l'arbre en DQL : valeurs **toujours** liées en paramètres, opérateurs issus de l'enum `Operator` (jamais des données requête), échappement `LIKE` centralisé dans `LikePattern` (ajout de `startsWith()`/`endsWith()`), binding `Types::DECIMAL` préservé pour `NumberRange`/number rules (valeur reste une chaîne — pas de `(float)` sur la valeur liée), `IDENTITY()` pour les associations, join + `distinct()` pour les collections.
4. **8 filtres migrés** — chaque `apply()` ne construit plus que des critères neutres (`$query->where(...)`), sans aucune référence à `DoctrineDataQuery`/`QueryBuilder`. La validation d'identifiants + allowlist d'opérateurs de `QueryBuilderFilter` (`assertIdentifier()`, `OPERATORS`) reste **inchangée**.
5. **Provider in-memory** — `tests/Fixtures/InMemoryDataQuery` enregistre et **évalue** les critères simples (`matches()`), câblé dans `InMemoryDataProvider::findCollection()` ; les critères association/collection lèvent une `LogicException` explicite (limite « filtres simples » documentée).
6. **Tests** — 8 tests de filtre réécrits pour asserter l'`Expression` capturée (au lieu des chaînes DQL) ; nouveaux `DoctrineDataQueryTest` (assertions DQL relocalisées), `CriteriaExpressionTest` (value objects), `NeutralApplicationTest` (application in-memory DB-free). Suite complète verte (2434 tests, 0 échec/erreur).

**Contraintes respectées :** PSR-12, strict types, `readonly`, YAGNI/KISS. Sécurité préservée (injection opérateur structurellement impossible, `LIKE` échappé, validation identifiants QB intacte). Aucune modification `AbstractResource` (le call site `$filter->apply(new DoctrineDataQuery($qb), $value)` compile sans changement). Aucun code de query in-memory dans `src/`.

**Dépend de :** BKL-213→218, BKL-264 (contexte DEC-017). **Reste hors périmètre :** BKL-266 (rendre Export/Import/GlobalSearch/Autocomplete fonctionnels sur un provider non-Doctrine).

### BKL-266 - [infra/P3] DEC-017 (suite) — Export/Import/GlobalSearch/Autocomplete + liste réellement agnostiques

**Statut : ✅ Livré (2026-07-13, branche `feat/bkl-266-agnostic-list-export-search`)** — **Clôt l'arc DEC-017 « ORM-agnostique ».** Implémenté : nouvelle `src/DataProvider/GenericDataQuery.php` (porteur de données neutre : enregistre `where()`/`addSort()`/`setPage()`, le provider exécute filtre/tri/pagination — symétrique au downcast Doctrine `DoctrineDataQuery::getQueryBuilder()`) ; `DataProviderInterface::getResourceMetadata()` ajouté (implémenté dans `DoctrineOrmDataProvider`, le provider in-memory de test, et la démo `WeatherDataProvider`) ; `ResourceListComponent` construit un `GenericDataQuery` quand `$em === null` (liste fonctionnelle) ; `ExportService` itère `DataProviderInterface::findCollection()` (plus de `detach()`) ; `ImportService` + le contrat de handler d'import prennent un `DataProviderInterface` (breaking, bundle non releasé — tous les handlers démo/test migrés vers `(array $row, DataProviderInterface $provider)`) ; `AdminController::export()/import()` retirent les 501 ; `GlobalSearchComponent` + `AutocompleteController` gardent l'EM optionnel (`@?`) et ajoutent une branche agnostique validant les champs via `ResourceMetadataInterface` — enregistrés inconditionnellement, masques Twig `lumine_doctrine_available` retirés. `getSummaries()`/`getTabBadgeCounts()` gardent leur dégradation documentée (agrégats SQL — YAGNI). Chemin Doctrine inchangé (additif) ; agnosticisme prouvé end-to-end par `CustomDataProviderTest` via `InMemoryDataProvider` sans EntityManager. Suite : 2461 tests verts.

Le contexte initial (ci-dessous) est conservé pour mémoire.

**Comportement attendu :**

1. **Liste** : `ResourceListComponent::getPageEntities()`/`getTotal()` construisent aujourd'hui un `DoctrineDataQuery` (nécessite l'EM) — d'où la dégradation « liste vide » de BKL-264. Fournir un `DataQueryInterface` non-Doctrine (via l'enrichissement **BKL-265**) que le composant construit quand `$em === null`, exécuté par le `DataProvider` custom (tri/pagination/filtres via l'API neutre). Idem `getSummaries()`/`getTabBadgeCounts()` (agrégats) — ou documenter la dégradation si hors de portée.
2. **Export/Import** : `ExportService`/`ImportService` prennent un `QueryBuilder`/EM. Les faire travailler via `DataProviderInterface` (itérer la collection du provider) pour un export agnostique ; import via `persist`/`flush` du provider. Retirer alors le `501` de `AdminController::export()`/`import()` (BKL-264) au profit du chemin réel.
3. **GlobalSearch/Autocomplete** : recherche multi-entités + autocomplétion de relations via `DataProviderInterface`/`ResourceMetadataInterface` au lieu de `createQueryBuilder()`. Retirer alors le masquage Twig `lumine_doctrine_available` (BKL-264) là où la fonctionnalité redevient disponible.

**Contraintes :** PSR-12, strict types, readonly. **YAGNI** — ne pas réécrire ce qui marche déjà via le provider ; réutiliser les seams DEC-017 (`DataProviderInterface`, `DataQueryInterface` enrichi, `ResourceMetadataInterface`). Chaque fonctionnalité re-rendue agnostique doit être **prouvée par un test** avec le provider in-memory. Aucune régression Doctrine.

**Dépend de :** BKL-264 (PR #312, mergé) + BKL-265 (PR #313, mergé — `DataQueryInterface` enrichi + arbre `Criteria`). **Clôt :** l'arc DEC-017 « ORM-agnostique ».

### BKL-267 - [infra/P4] [review-debt] Autocomplete agnostique — restreindre l'allowlist aux champs texte

**Statut : ✅ Livré et mergé (2026-07-13, PR #315, branche `fix/bkl-267-autocomplete-text-allowlist`)** — `ResourceMetadataInterface::isTextSearchable(string): bool` ajouté et implémenté dans les 3 impls concrètes (`DoctrineResourceMetadata` via `getTypeOfField()` ∈ `['string','text']`, `InMemoryResourceMetadata`, metadata de `WeatherDataProvider`) ; la branche agnostique d'`AutocompleteController` filtre désormais sur `isTextSearchable()` au lieu de `!isAssociation()` (parité chemin Doctrine, inchangé) ; tests unitaires + intégration ajoutés ; suite 2476 verts. Dette de revue BKL-266 (finding 2). Le chemin Doctrine d'`AutocompleteController` restreint l'allowlist de recherche aux champs de type `string`/`text` (`ClassMetadata::getTypeOfField()`). Le chemin agnostique (`$em === null`) ne peut aujourd'hui qu'**exclure les associations** (`ResourceMetadataInterface` n'expose pas le type des champs), donc un champ mappé non-association mais non-texte (int/bool/datetime) passe l'allowlist et est requêté avec `Operator::Contains` → résultats vides/incorrects. **Ce n'est pas une faille de sécurité** (le champ reste validé contre la metadata avant usage, la valeur reste paramétrée), mais une divergence de comportement vs le chemin Doctrine. **Fix :** enrichir `ResourceMetadataInterface` d'un accesseur de type (p. ex. `isTextSearchable(string $field): bool`), l'implémenter dans `DoctrineResourceMetadata` (via `getTypeOfField`) + les providers in-memory, et restreindre l'allowlist agnostique aux champs texte. **Dépend de :** BKL-266.

### BKL-268 - [infra/P4] [review-debt] Extraire `buildGenericDataQuery` dans `AbstractResource` (DRY liste/export)

**Statut : ✅ Livré et mergé (2026-07-13, PR #316, branche `fix/bkl-268-extract-buildgenericdataquery`)** — `AbstractResource::buildGenericDataQuery(FieldCollection, array): GenericDataQuery` extrait (symétrique à `buildFilteredQueryBuilder`), consommé par `ResourceListComponent::buildGenericDataQuery()` (devenu un wrapper qui pré-résout le fallback reorderable) et la branche `$em === null` d'`AdminController::export()`. Extraction pure, comportement inchangé (chemin Doctrine intact). Test de caractérisation d'abord (`BuildGenericDataQueryCharacterizationTest`, 13 tests couvrant les deux branches `$em === null` : soft-delete/recherche OR/filtre/tri, via le vrai `InMemoryDataProvider`). Suite 2489 verts. Dette de revue BKL-266 (finding 3).  `ResourceListComponent::buildGenericDataQuery()` et la branche `$em === null` d'`AdminController::export()` construisent toutes deux un `GenericDataQuery` neutre (garde soft-delete `IsNull`, recherche OR `Contains`, boucle de filtres via `$filter->apply()`, résolution du tri) — ~30 lignes quasi-identiques. Extraire vers `AbstractResource::buildGenericDataQuery(FieldCollection $fields, array $criteria): GenericDataQuery` (symétrique à `buildFilteredQueryBuilder`). **Pré-requis bloquant :** aucun test comportemental ne couvre aujourd'hui ces deux blocs (`ResourceListComponentTest` construit toujours avec un EM ; le test d'export appelle `ExportService::streamCsv` avec une query montée à la main). Ajouter d'abord un test de caractérisation des deux branches (`$em === null`, exerçant soft-delete + recherche + filtre + tri), **puis** extraire. **Dépend de :** BKL-266.

### BKL-276 - [i18n/P4] Dashboard — getTitle()/getSubtitle() traduisibles côté app (domaine messages)

**Statut : ✅ Livré (2026-07-16, branche `feat/bkl-276-translatable-dashboard-titles`, pipeline /deliver-us)** — `templates/dashboard.html.twig` : les deux branches else des ternaires passent par `|trans` nu (domaine `messages` par défaut, +2/−2, seule modification bundle) ; préfixes `nav.`/`dashboard.` inchangés (domaine bundle, défauts préservés) ; littéral sans clé rendu verbatim (fallback id du translator) → zéro BC break. 3 dashboards démo migrés vers `dashboard_page.<slug>.title/.subtitle` (5 clés en/fr, parité, attribution « Powered by Open-Meteo (CC BY 4.0) » dans les deux locales ; `WeatherDashboard` sans override `getTitle()`). 1 seule assertion existante mise à jour (justifiée : `DashboardControllerTest` HR « Ressources Humaines » → « Human Resources », locale test = en). Preuves : 2 dashboards fixtures test-only (`LiteralTitleDashboard`, `DefaultKeysDashboard`) + `DashboardTitleI18nTest` (10 tests : en/fr via Accept-Language, littéral verbatim, résolution bundle des deux préfixes). Suite complète **2536 verts**, review 0 finding. `docs/dashboard.md` documente les règles exactes de résolution.

Constat (review PR #319, 2026-07-16) : `templates/dashboard.html.twig:4-8` ne passe `dashboard_title`/`dashboard_subtitle` par `|trans` que si la valeur commence par `nav.` ou `dashboard.`, et uniquement dans le domaine **LumineAdminBundle**. Un dashboard d'app n'a donc **aucun chemin supporté** vers un titre/sous-titre localisé depuis ses propres fichiers de traduction (domaine `messages`) — une clé app s'affiche en clé brute. Conséquence dans la démo (bilingue en/fr avec locale switcher) : les 3 dashboards (`AppDashboard` « Suivi des ventes… », `HrDashboard` « Gestion des collaborateurs… », `WeatherDashboard` « Prévisions sur 7 jours — Powered by Open-Meteo (CC BY 4.0) ») sont en littéraux français — un visiteur EN les voit en FR.

**Comportement attendu :**

1. **Bundle** (`templates/dashboard.html.twig`) : conserver le comportement actuel pour les préfixes `nav.`/`dashboard.` (domaine bundle, rétrocompat), et pour toute autre valeur passer par `|trans` dans le domaine **`messages`** — le translator Symfony renvoyant l'id tel quel quand la clé n'existe pas, les littéraux existants (« E-commerce »…) restent rendus à l'identique : **zéro BC break**. Les deux points de rendu passent déjà par les variables `_dashboard_title`/`_dashboard_subtitle` (block `title` ligne 10 + `<h1>`/`<p>` lignes 24-25) → un seul point de changement.
2. **Démo** : migrer les 3 dashboards vers des clés `messages` en/fr (naming cohérent, ex. `dashboard_page.<slug>.title`/`.subtitle`) ; la valeur Weather conserve l'attribution « Powered by Open-Meteo (CC BY 4.0) » dans les DEUX locales (obligation de licence).
3. **Tests** : (a) rendu localisé du titre/sous-titre en et fr (fonctionnel avec bascule de locale) ; (b) non-régression : un littéral sans clé correspondante est rendu verbatim ; (c) les clés préfixées `nav.`/`dashboard.` continuent de résoudre dans le domaine bundle.

**Contraintes :** aucun BC break (littéraux et clés bundle inchangés au rendu) ; apostrophes FR → guillemets doubles YAML ; parité clés en/fr ; c'est un changement de template bundle → suite complète en gate.

**Dépend de :** aucune (constat issu de BKL-274/PR #319, indépendant).

### BKL-269 - [release/P1] Préparation open-source : LICENSE MIT + branding README + métadonnées composer

Statut : ouvert

Le bundle est fonctionnellement complet (115/115) mais pas publiable en l'état. Constats vérifiés 2026-07-16 : **aucun fichier `LICENSE` à la racine** alors que `composer.json` déclare `"license": "MIT"` et que le badge du README pointe vers `LICENSE` (lien mort) ; le README s'intitule encore « # AdminBundle » (branding pré-rename — le bundle est `Sensiolabs\LumineAdminBundle` depuis le rename).

**Comportement attendu :**

1. Ajouter le fichier `LICENSE` (MIT, copyright SensioLabs) à la racine.
2. README : titre et wording alignés sur **LumineAdminBundle** ; vérifier que les exemples utilisent les noms post-rename (alias Twig `@LumineAdmin`, clé de config `lumine_admin`, tags `lumine_admin.*`) ; le badge licence pointe vers un fichier existant.
3. `composer.json` : compléter les métadonnées de fiche Packagist (`description`, `keywords`, `homepage`, `authors`, `support`).
4. Vérifier la cohérence de branding dans `recipe/` (nom de paquet, fichiers copiés) et sur la page d'accueil de `website/`.

**Contraintes :** aucun changement de code (`src/` intouché). Le renommage éventuel du repo GitHub (`marilenaRM/admin-bundle`) n'est PAS dans ce ticket — décision humaine, cf BKL-270.

**Dépend de :** aucune.

### BKL-270 - [release/P1] Release v0.1.0 : tag semver + release GitHub + publication Packagist + recipe Flex

Statut : ouvert

Aucun tag de version n'existe (seul tag : `doctrine-orm-only`), aucune release GitHub, et le paquet `sensiolabs/lumine-admin-bundle` n'est pas sur Packagist. La recipe Flex de `recipe/` est inutilisable tant que le paquet n'est pas publié. C'est la dernière marche de l'objectif du brief (« open source, plug-and-play »).

**Comportement attendu :**

1. `CHANGELOG.md` : consolider une section `## [0.1.0]` (format Keep a Changelog) à partir des entrées existantes.
2. Tag annoté `v0.1.0` + release GitHub avec notes (résumé des capacités, lien démo/docs).
3. Publication sur Packagist. **Prérequis à valider avec l'humain AVANT toute soumission** : visibilité du repo (public ?), nom de paquet définitif (`sensiolabs/lumine-admin-bundle` engage le vendor SensioLabs), éventuel transfert vers une org. Rien de tout cela n'est réversible proprement.
4. Soumettre la recipe à `symfony/recipes-contrib` (PR) une fois le paquet visible sur Packagist ; vérifier que la recipe installe une config et des routes conformes au getting-started de `website/`.
5. Webhook Packagist (auto-update) + badge version Packagist dans le README.

**Contraintes :** actions publiques irréversibles (Packagist, recipes-contrib) → chaque étape publique est soumise à confirmation humaine explicite, pas d'autonomie pipeline sur ce ticket. Pas d'auto-merge de la PR recipes-contrib.

**Dépend de :** BKL-269.

### BKL-271 - [infra/P2] Compatibilité Symfony 8

**Statut : ✅ Livré (2026-07-17, PR #323, /orchestrate-us) — support SF8 CONDITIONNEL.** Investigation exhaustive (`composer show -a` par dépendance) : tout l'écosystème (`ux-live-component`, `ux-twig-component`, `stimulus-bundle`, `symfonycasts/tailwind-bundle`, `doctrine/doctrine-bundle`) a une version SF8-compatible **sauf Symfony 8 lui-même qui exige `php >=8.4`** sur tous ses composants. Preuve empirique : `SYMFONY_REQUIRE=^8.0 composer update` sur PHP 8.3.31 résout silencieusement en 7.4.x. La contrainte du ticket (« ne pas monter le minimum PHP >=8.3 ») est donc **incompatible avec un support SF8 natif** — décision utilisateur (2026-07-17) : livrer un état **SF8-ready sans bump PHP** (un consommateur sous PHP 8.4 installe le bundle en SF8, un consommateur 8.3 reste en SF7). Livré : contraintes `composer.json` racine + `app/` élargies à `^6.4|^7.0|^8.0` (inertes sous PHP<8.4) ; **6 dépréciations corrigées** (`TaggedLocator`→`AutowireLocator`, `voteOnAttribute` + param `?Vote` ×3 voters, `property_info` constructor extractor, doctrine `auto_mapping`, routing `errors.xml`→`errors.php`, précédence Twig `??`) — vertes sur SF 7.4.14 ; job CI `php 8.4 / symfony 8.0.*` ajouté (bump conditionnel `doctrine/doctrine-bundle:^3.0`). Suite **2566 verts** (SF 7.4.14, PHP 8.3). README/ComparisonPage **non touchés** (parité non revendiquée). ⚠️ La validation SF8 réelle attend un runner CI PHP-8.4 (CI GitHub actuellement bloquée par la facturation du compte, hors scope technique). Reliquat éventuel → une US future « bump PHP 8.4 + SF8 natif » quand 8.4 sera courant.

Les contraintes composer du bundle sont `^6.4|^7.0` sur les paquets Symfony, alors que Symfony 8.0 est sorti fin novembre 2025 et qu'EasyAdmin 5 supporte 6.4→8 (avantage EasyAdmin acté dans la matrice de comparaison, § BKL-251). Pour un bundle qui se veut plug-and-play sur les nouveaux projets, la compat 8 devient vite bloquante (un `symfony new` récent tire du 8.x).

**Comportement attendu :**

1. **Vérifier d'abord** la disponibilité SF8 des dépendances de l'écosystème (`symfony/ux-live-component`, `symfony/ux-twig-component`, `symfony/stimulus-bundle`, `symfonycasts/tailwind-bundle`, `doctrine/doctrine-bundle`) — si un paquet bloque, documenter et re-découper plutôt que promettre une compat partielle.
2. Élargir les contraintes `composer.json` (racine ; `app/` démo si pertinent) à `^6.4|^7.0|^8.0` pour tous les paquets `symfony/*`.
3. Corriger les dépréciations révélées (la CI racine tourne en weak mode — au minimum lister ce qui casse en strict sous 8.0).
4. Matrice CI : jobs 6.4 (lowest) / 7.x / 8.0 (stratégie `SYMFONY_REQUIRE` + `symfony/flex`), suite complète verte sur les deux extrêmes.
5. README/docs/badges + ligne « Versions » de la `ComparisonPage` (et matrice source § BKL-251) mis à jour si la parité est atteinte.

**Contraintes :** ne pas monter le minimum PHP (>=8.3 assumé, choix documenté). Le chemin 6.4 LTS reste vert.

**Dépend de :** aucune (peut sortir en 0.2.0 après la release initiale BKL-270).

### BKL-272 - [i18n/P3] Locales du bundle — parité EasyAdmin (~20 locales)

**Statut : ✅ Livré (2026-07-17, PR #322, /orchestrate-us).** 12 locales ajoutées — `ar` (RTL), cs, da, el, fi, hu, ja, ko, ru, tr, uk, zh_CN — chacune avec EXACTEMENT les 212 clés du référentiel `en` (zéro trou, zéro vide), portant le bundle de 8 à 20 locales. `LocaleParityTest` et `RtlDirectionTest` (hérités BKL-255/BKL-258, glob sur `translations/*.yaml` + `rtl_locales` par défaut incluant `ar`) couvrent automatiquement les nouvelles locales — aucune modification de test nécessaire. `CONTRIBUTING.md` documente l'origine machine des 12 nouvelles locales et appelle à relecture native. Les 8 locales existantes sont intactes. Suite complète **2566 verts**.

Le bundle expédie 8 locales (`translations/` : en, fr, + de/es/it/pt/nl/pl ajoutées par BKL-255) contre ~20 pour EasyAdmin — avantage EasyAdmin acté sur la ligne i18n de la page de comparaison. Par ailleurs le support RTL est livré (BKL-258, `lumine_admin.rtl_locales`) mais **aucune locale RTL n'est expédiée** — la feature n'est réellement exerçable qu'avec une trad arabe ou hébraïque.

**Comportement attendu :**

1. **Vérifier la liste réelle des locales EasyAdmin 5** avant de choisir, puis ajouter ~12 locales en priorisant : `ar` (RTL), puis cs, da, el, fi, hu, ja, ko, nb, ro, ru, sv, tr, uk, zh_CN selon la liste EA.
2. Étendre `LocaleParityTest` (BKL-255) à toutes les nouvelles locales — clés complètes, zéro trou.
3. `ar` : au moins un test fonctionnel prouvant le rendu `dir="rtl"` de la démo via `lumine_admin.rtl_locales` (première locale RTL réelle du bundle).
4. Documenter l'origine des traductions (machine vs relecture native) dans CONTRIBUTING pour appeler des contributions de locuteurs natifs.

**Contraintes :** langues à apostrophes → guillemets doubles YAML ([[feedback_yaml_single_quote_apostrophe]]). Ne pas toucher aux 8 locales existantes.

**Dépend de :** aucune.

### BKL-273 - [feature/P4] ModalAction — implémenter TooltipActionInterface (withTooltip no-op silencieux)

**Statut : ✅ Livré (2026-07-17, PR #321, /orchestrate-us).** `ModalAction implements TooltipActionInterface` via `TooltipActionTrait` (`withTooltip(string): static` / `getTooltip(): ?string`, pattern `AbstractAction`/`RowAction` — constructeur `::make()` inchangé, aucune collision). Démo : `OrderResource::cancelOrderAction()->withTooltip(...)` + clés EN/FR. Tests unitaire (fluent + getTooltip) + fonctionnel (attribut `title` traduit et échappé `html_attr`). **Bonus** : bug préexistant corrigé sur le chemin de rendu réellement exercé (`|trans` manquant avant `|e('html_attr')` sur le tooltip modal, `modalActionTooltip`/`primaryTooltip` + show.html.twig). `rowActionTooltip`/`groupItemTooltip` flaggés en tâche séparée (hors scope). Suite complète **2542 verts** au moment de la livraison.

Constat de BKL-246 (2026-07-02) : `templates/components/table.html.twig` rend déjà un tooltip pour les actions modales, gardé par `instanceof TooltipActionInterface` — mais `ModalAction` n'implémente PAS cette interface (elle n'a que `ShortcutCapableInterface` et n'utilise pas `TooltipActionTrait`). Le rendu est prêt, la classe ne peut pas l'alimenter ; c'est pour cette raison que la démo BKL-246 a mis le tooltip sur Export plutôt que sur une action modale.

**Comportement attendu :**

1. `ModalAction implements TooltipActionInterface` via `TooltipActionTrait` (pattern identique à `AbstractAction`/`RowAction` — `withTooltip(string): static` / `getTooltip(): ?string`).
2. Aucun changement template attendu (`table.html.twig` garde déjà par `instanceof`) — le vérifier.
3. Démo : `withTooltip()` sur une ModalAction existante (ex. l'action d'annulation d'`OrderResource`) + clés de trad FR/EN.
4. Tests : unitaire (fluent + getTooltip) + fonctionnel (attribut `title` rendu et échappé `html_attr`).

**Contraintes :** re-vérifier l'état réel du code avant d'implémenter — le constat date de BKL-246 ([[feedback_backlog_status_drift_verify_code]]).

**Dépend de :** aucune.

### BKL-275 - [infra/P3] Couture GenericDataQuery pour resources non-Doctrine dans une app Doctrine — migrer Weather hors du side-channel

**Statut : ✅ Livré (2026-07-16, branche `feat/bkl-275-generic-query-routing`, pipeline /deliver-us)** — Routage per-resource : `shouldUseGenericQuery()` mémoïsé dans `ResourceListComponent` (getTotal/getPageEntities routés, getTabBadgeCounts/getSummaries dégradent à vide) + guards `isTransient()` dans `AdminController::export()`/`findAdjacentRecords()`, `GlobalSearchComponent::getResults()`, `AutocompleteController::autocomplete()` — chemin Doctrine inchangé pour les entités mappées, aucune nouvelle API publique. `InMemoryCriteriaEvaluator` promu `src/DataProvider/` (non-final, `@internal` retiré, documenté dans `docs/public-api.md`), fixture conservée en alias `extends` vide ; **normalisation générique BackedEnum côté record ajoutée à l'évaluateur** (le `SelectFilter` émet la valeur string, le DTO porte l'enum — l'ancien `applyInMemoryFilter` comparait `->value`). Weather migré : side-channel `setWeatherCriteria`/`$pendingCriteria`/`applyInMemoryFilter`/marqueur QB vide supprimés, `findDataCollection()` override supprimé (aucun appelant restant, vérifié), `countDataCollection()` conservé (fallback dashboard), docblock « BKL-230 » corrigé. 3 nouvelles classes de test (21 tests) : query prod-type capturée (`getExpressions()`), routage transient vs mappé (avec `setSecurity()` explicite), couverture évaluateur. Suite complète **2510 verts** (base `app_test_nr` vierge), `WeatherResourceTest`/charts **inchangés**. Review : 1 non-blocker `[design]` **accepté puis acté dans BKL-274 (item 6)** (duplication du tri entre `WeatherDataProvider::filterAndSort()` et la fixture `InMemoryDataProvider::applySorts()` — le fix propre = promouvoir le tri dans l'évaluateur public, hors périmètre BKL-275) ; bug pré-existant hors périmètre flaggé en tâche séparée (`ResourceListComponent::getIdField()` gate seulement `$em === null`, code mort aujourd'hui).

Constat vérifié dans le code (2026-07-16) : le domaine Météo utilise encore le **side-channel pré-BKL-266** — `WeatherResource::buildFilteredQueryBuilder()` stocke les critères via `WeatherDataProvider::setWeatherCriteria()` puis retourne un **QueryBuilder vide comme marqueur** (`app/src/Admin/WeatherResource.php:113-124`) ; `WeatherDataProvider::findCollection()` détecte « `DoctrineDataQuery` à root entities vides » et applique un filtre/tri/pagination **écrit à la main** (`applyInMemoryFilter()`), dupliquant ce que l'arbre `Criteria` (BKL-265) + `InMemoryCriteriaEvaluator` (BKL-266) savent déjà faire. **Cause racine côté bundle** : `ResourceListComponent` et `AdminController::export()` ne construisent un `GenericDataQuery` que quand `$em === null` — dans une app Doctrine (la démo), une resource DTO n'a **aucun moyen supporté** d'emprunter le chemin neutre. Le docblock du provider renvoie d'ailleurs à un « BKL-230 per-resource registry » périmé (BKL-230 a été réutilisé pour les titres de dashboard).

**Comportement attendu :**

1. **Bundle — routage per-resource vers le chemin neutre** : quand `$em !== null` mais que la classe de la resource n'est **pas une entité Doctrine mappée**, construire un `GenericDataQuery` (via `AbstractResource::buildGenericDataQuery()`, BKL-268) au lieu du `DoctrineDataQuery`. Mécanisme recommandé : auto-détection via `$em->getMetadataFactory()->isTransient($entityClass)` (aucune nouvelle API publique) ; n'introduire un hook opt-in explicite que si l'auto-détection s'avère piégeuse. **Inventorier TOUS les points de décision avant de coder** : `ResourceListComponent` (liste + count + reorderable fallback), `AdminController::export()`, branches agnostiques GlobalSearch/Autocomplete (BKL-266) — chaque branche routée de façon cohérente (une branche oubliée = feature silencieusement cassée, cf [[feedback_getcolumnlayout_permission_filter]]).
2. **Bundle — promouvoir `InMemoryCriteriaEvaluator`** de `tests/Fixtures/` vers `src/DataProvider/` (API publique, documentée dans `docs/`/`website/` § custom data provider) : c'est la brique dont tout auteur de provider custom (in-memory, API distante, fichier) a besoin pour exécuter l'arbre `Criteria` sans le retraduire — et la démo ne peut pas consommer une classe de `tests/`. Fixtures de test mises à jour pour l'importer depuis `src/`.
3. **Démo — migrer `WeatherDataProvider`** : `findCollection()`/`countCollection()` gardent sur **`instanceof GenericDataQuery` — le type de base envoyé par la PROD, pas un sous-type de test ([[feedback_agnostic_provider_executes_production_query]])** — et évaluent search/filtres/tri/pagination via l'évaluateur promu. Supprimer `setWeatherCriteria()`/`$pendingCriteria`/`applyInMemoryFilter()` et l'override `buildFilteredQueryBuilder()` (marqueur QB vide) de `WeatherResource` ; réévaluer les overrides `findDataCollection()` (throw) et `countDataCollection()` — supprimer ce qui devient mort avec le nouveau routage (vérifier les appelants réels avant). Corriger le docblock « BKL-230 » périmé.
4. **Tests** : (a) chemin Doctrine inchangé — les resources entité passent toujours par `buildFilteredQueryBuilder` (suite complète verte, baseline) ; (b) `WeatherResourceTest` + e2e Weather verts **sans modification** (preuve de non-régression liste/filtre/tri/pagination) ; (c) nouveau test : le provider Weather reçoit un `GenericDataQuery` et le test asserte l'**Expression capturée** ([[feedback_neutral_criteria_expression_tree]]) ; (d) test bundle du routage : resource DTO + EM présent → chemin neutre ; (e) tests de l'évaluateur suivent la promotion dans la suite bundle.

**Contraintes :** changement de `src/` sur un point chaud (routage des queries) → pipeline avec review adversariale, pas d'implémentation inline. Ne pas élargir `DataProviderInterface` (si une interface devait bouger : grep TOUTES les impls d'abord — [[feedback_interface_return_type_widening]]). Toute méthode d'`AbstractResource` touchée qui lit `$this->security` → penser `setSecurity()` dans les tests à registry manuel ([[feedback_extracted_resource_method_security_wiring]]).

**Dépend de :** aucune. **Bloque BKL-274** (l'API réelle se branche sur un provider déjà débarrassé du side-channel).

### BKL-274 - [demo/P3] Weather — brancher le WeatherDataProvider sur une vraie API météo (Open-Meteo)

**Statut : ✅ Livré (2026-07-16, branche `feat/bkl-274-open-meteo-provider`, pipeline /deliver-us)** — OpenMeteoForecastSource (client scoped `open_meteo.client`, 10 villes en 1 appel, mapping WMO→WeatherCondition total avec default, cache `cache.app` TTL 1h) ; WeatherDataProvider lazy/memoïsé, fallback déterministe + 1 warning loggé sur tout Throwable, overlay persist/remove conservé ; source câblée uniquement en when@dev/when@prod (les 3 envs de test gardent le fallback, zéro réseau, zéro réplication de config) ; item 6 : `InMemoryCriteriaEvaluator::sort()` public, les deux consommateurs délèguent ; fixture Open-Meteo réelle enregistrée + 15 nouveaux tests réseau-free ; attribution CC BY 4.0 sur le dashboard Weather + demo.mdx.

Le domaine Météo de la démo (BKL-229/263) prouve la couture `DataProviderInterface` sans Doctrine, mais sur des **données in-memory générées** (`WeatherDataProvider::buildInitialForecasts()` : 10 villes × 7 jours, oscillation déterministe). Un « 2ᵉ provider réel » adossé à une vraie API HTTP prouverait la couture contre un backend distant (I/O réseau, latence, indisponibilité) — bien plus convaincant en vitrine (« vos données peuvent venir de n'importe où, pas seulement d'une base ») et zéro nouveau domaine à inventer. API cible : **Open-Meteo** (`api.open-meteo.com/v1/forecast`) — gratuite, **sans clé API**, usage non-commercial, supporte plusieurs points lat/lon par appel (les 10 villes en 1 requête).

**Comportement attendu :**

1. **Fetch réel** : `WeatherDataProvider` obtient ses prévisions via `HttpClientInterface` (client scopé dédié) — lat/lon des 10 villes existantes codées en dur (pas de géocodage), horizon `FORECAST_HORIZON_DAYS` conservé. Mapping vers le DTO `WeatherForecast` existant : `daily=temperature_2m_max,temperature_2m_min,weather_code,wind_speed_10m_max` + humidité (moyenne quotidienne si l'API l'expose en `daily`, sinon agréger l'horaire — **vérifier l'API réelle avant**, ne pas inventer de valeurs) ; codes météo WMO → enum `WeatherCondition` existant (Sunny/Cloudy/Rainy/Stormy/Snowy).
2. **Cache** : réponses cachées (`cache.app`, TTL ≥ 1 h) — fair-use Open-Meteo, et la liste/les widgets ne doivent pas déclencher un appel HTTP par requête de page.
3. **Fallback déterministe** : en cas d'échec réseau/timeout/réponse invalide, retomber sur le générateur actuel (`buildInitialForecasts()` conservé) + log warning. La démo doit fonctionner **hors ligne** à l'identique d'aujourd'hui.
4. **Tests sans réseau (CI)** : `MockHttpClient` + fixture JSON enregistrée pour tester le mapping (codes WMO → conditions, températures, multi-villes) et le chemin de fallback. En environnement `test`, forcer le fallback déterministe (ou le mock) via la config — `WeatherResourceTest` (villes Athens/Lisbon en page 1, cf BKL-263) et les e2e doivent rester verts **sans aucune modification** : c'est la preuve de non-régression.
5. **Vitrine** : mettre à jour le descripteur `ShowcaseFeature` du domaine Weather (« custom data provider » → « live API data provider ») + la page `website/src/content/docs/demo.mdx` ; mentionner la source « Powered by Open-Meteo » sur le dashboard Weather (attribution demandée par leur licence — vérifier les termes).
6. **DRY du tri in-memory (finding review PR #317, acté)** : promouvoir le tri dans l'évaluateur public — p. ex. `InMemoryCriteriaEvaluator::sort(GenericDataQuery, array $records): array` (ou un petit exécuteur complet filtre+tri+pagination) — en unifiant la sémantique **riche** de `WeatherDataProvider::filterAndSort()` (BackedEnum via `->value`, `DateTimeImmutable`, numeric-aware, tie-break stable) avec `applySorts()` de la fixture `tests/Fixtures/InMemoryDataProvider` ; les deux consommateurs (fixture bundle + provider Weather) s'y branchent, la duplication disparaît. Tests unitaires dédiés sur le helper (enum/date/numeric/stabilité). Origine : non-blocker `[design]` DRY accepté sur PR #317 — le fix propre exigeait d'élargir l'API publique de l'évaluateur, hors périmètre de BKL-275.

**Contraintes :** `persist()`/`remove()` : l'API est en lecture seule — conserver le comportement overlay in-memory actuel (les enregistrements créés localement s'ajoutent par-dessus les données API) et le couvrir d'un test ; vérifier d'abord quelles actions `WeatherResource` expose réellement. Aucune modification de `src/` (démo uniquement). Aucune clé/secret à gérer (choix Open-Meteo).

**Dépend de :** **BKL-275** (migration préalable vers la couture `GenericDataQuery` : le fetch API se branche sur un provider déjà débarrassé du side-channel `setWeatherCriteria` — la correction du docblock « BKL-230 » périmé part avec BKL-275).

### BKL-259 - [demo/P2] Démontrer les permissions au niveau champ (setPermission) dans la démo

**Statut : ✅ Livré (PR #301, 2026-07-09)** — Analyse d'écart 2026-07-08 (post-livraison BKL-258) : la démo exploite désormais quasiment toute la surface du bundle (tous les fields, filtres, entries infolist, layouts de filtres, `visibleWhen`/`disabledWhen`/`requiresConfirmation`/`validateUsing`/`withBadge` sur les actions). **Un vrai gap subsiste côté champs** : `SecuredFieldInterface`/`SecuredFieldTrait` (`setPermission(string $role | Expression $expr)` + `getPermission()`) n'est démontré **nulle part** dans `app/src/` (vérifié : `grep -rn setPermission app/src/Admin/` → aucune occurrence hors cache de build). C'est la dernière capacité transverse de champ sans vitrine. La feature bundle existe et est documentée (sync docs `docs/security.md`, campagne DOC-SYNC-01) — il ne manque que la démonstration + les fixtures de rôles qui la rendent observable.

**Comportement attendu :**

1. Appliquer `setPermission()` sur des champs **sensibles** de resources existantes, avec les **deux formes** de l'API :
   - forme **rôle** (string) : ex. `EmployeeResource.salary` → visible seulement pour `ROLE_HR` (ou `ROLE_ADMIN`) ; `UserResource.roles` → `ROLE_SUPER_ADMIN`.
   - forme **expression** (`new \Symfony\Component\ExpressionLanguage\Expression(...)`) : au moins un champ gardé par une expression (ex. `"is_granted('ROLE_HR') or is_granted('ROLE_ADMIN')"`), pour montrer la variante avancée. **Vérifier d'abord** que `symfony/expression-language` est bien installé (sinon l'ajouter à `app/composer.json`, cf [[feedback_optional_dependency_loadextension]]).
2. **Fixtures de rôles** (`app/src/DataFixtures/AppFixtures.php`) : ajouter au moins un utilisateur démo au rôle distinct (ex. `hr@example.com` / `ROLE_HR`) **sans renommer** l'existant, pour qu'un visiteur observe la différence de rendu en se connectant tour à tour. Documenter les identifiants dans `website/src/content/docs/demo.mdx` (bloc credentials).
3. Vérifier **le point d'application** dans le bundle (`grep getPermission src/` — probablement filtré dans `FieldCollection`/`AdminController`/`InfolistRenderer`) pour choisir des champs effectivement gardés dans les contextes voulus (liste, form new/edit, show) et ne pas promettre un masquage non implémenté.
4. **Afficher la feature dans l'encart « Fonctionnalités démontrées » de chaque page concernée** (mécanisme `getShowcasedFeatures()` → bloc `_page_showcase`, BKL-241/242) : nouveau case `ShowcaseFeature::FieldPermissions` (match exhaustif `category()`/`docPage()` — [[feedback_showcasefeature_match_exhaustive]]), déclaré dans le `getShowcasedFeatures()` des resources concernées + clés `showcase.*` FR/EN + lien doc. Le test fonctionnel asserte la présence du marqueur DOM `data-lumine-showcase` avec le libellé sur la page.

**Contraintes :** démo uniquement (`app/` + fixtures + traductions), **aucune modification de `src/`** — si le masquage s'avère non implémenté dans un contexte visé, re-découper en ticket bundle séparé plutôt que de bricoler. Ne pas casser les e2e existants (les specs cherchent l'employée « alice » et se connectent en `admin@example.com` — ajouter, ne pas renommer ; [[feedback_createadminuser_unique_email]]). Test fonctionnel : le champ gardé est **présent** pour un utilisateur autorisé et **absent** (`assertSelectorNotExists`) pour un utilisateur non autorisé, en show ET en edit. Apostrophes FR → guillemets doubles YAML ([[feedback_yaml_single_quote_apostrophe]]).

**Dépend de :** aucune.

### BKL-260 - [demo/P3] Hooks de cycle de vie des actions (before, after) + badge coloré + notifications

**Statut : ✅ Livré (PR #303, 2026-07-09)** — Analyse d'écart 2026-07-08 : sur `LifecycleActionInterface`, seule `validateUsing()` est démontrée (`ProductResource`) ; **`before(callable)` et `after(callable)` ne le sont nulle part** (vérifié : `grep -rn '->before(\|->after(' app/src/Admin/` → vide). De même, sur `BadgeCapableInterface`, `withBadge()` est démontré (Order, Employee) mais **`withBadgeColor()` non**. Enfin le bundle embarque un sous-système de notifications complet (`NotificationService`, `NotificationController`, `NotificationExtension` Twig, `SessionNotificationStorage` → cloche + compteur non-lu dans le layout, testé e2e BKL-208) mais **aucune action métier de la démo ne dispatche de notification réelle** (`grep -rn 'NotificationService\|->notify(' app/src/` → vide). Trois finitions cohérentes à regrouper.

**Comportement attendu :**

1. **Hooks `before()`/`after()`** sur une action existante à effet de bord clair — ex. `OrderResource::cancelOrder` (ModalAction) ou `ArticleResource` publish/duplicate : `before()` pour une pré-vérification / journalisation, `after()` pour l'effet de bord post-exécution.
2. **Notification depuis `after()`** : dispatcher une notification via `NotificationService` (toast + cloche) après l'action, pour que la cloche reflète une **activité réelle** de la démo. **Vérifier d'abord** le wiring/seed existant de la cloche ([[feedback_backlog_status_drift_verify_code]]) : si elle n'est aujourd'hui alimentée que par des données de session/fixtures, ce ticket la rend dynamique.
3. **`withBadgeColor()`** sur un badge d'action déjà porté par `withBadge()` (ex. compteur de commandes en attente) → badge coloré, pour compléter la vitrine de l'API badge d'action.
4. **Afficher les features dans l'encart « Fonctionnalités démontrées » des pages concernées** (via `getShowcasedFeatures()` → bloc `_page_showcase`, BKL-241/242) : case(s) `ShowcaseFeature` (`action_lifecycle`, `notifications` — match exhaustif) sur les resources concernées + clés `showcase.*` FR/EN + liens doc. Test : marqueur `data-lumine-showcase` avec le libellé sur la page.

**Contraintes :** démo uniquement, **aucune modification de `src/`**. Vérifier **comment atteindre `NotificationService`** depuis le handler d'action : les closures de `ModalAction`/`RowAction` reçoivent `$em` (pas le service de notif) — si l'injection n'est pas propre depuis la closure, préférer un `EventListener`/`EventSubscriber` sur le changement de statut du domaine ([[feedback_event_subscriber_test_psr4]]) plutôt que de forcer une dépendance. Aucune régression sur les tests d'action existants (comportement de `cancelOrder`/publish inchangé). Test fonctionnel : après l'action, une notification existe en storage / le compteur cloche s'incrémente ; classe de couleur du badge assertée. Idempotence de l'`after()` si l'action peut être rejouée ([[feedback_em_clear_after_catch]]).

**Dépend de :** aucune (indépendante de BKL-259).

### BKL-261 - [design/P3] Passe de design de l'admin via /frontend-design

**Statut : ✅ Livré (PR #308, 2026-07-09)** — L'UI admin (templates du bundle `templates/` + `app/assets/styles/app.css`, Tailwind CSS v4) a grandi feature-first : elle est fonctionnelle et cohérente mais son identité visuelle reste proche des défauts Tailwind. Objectif : une **passe de design délibérée et distinctive** en s'appuyant sur le skill `/frontend-design`, sans régresser l'accessibilité, le RTL (BKL-258) ni le dark mode.

**Comportement attendu :**

1. Lancer **`/frontend-design`** pour poser une direction assumée (échelle typographique, accents de couleur/marque au-delà du seul `primary`, rythme d'espacement, élévations/ombres, états hover/focus/disabled) et produire une courte note de rationale design.
2. Appliquer aux surfaces clés : **login**, **dashboard** (cartes stats / widgets / charts), **liste** (toolbar, table, empty states, pagination), **formulaires** (Section/Tabs/Wizard), **sidebar & navigation**, **modales/slide-over**, encarts vitrine (`_page_showcase`, `_callout`).
3. Préserver strictement : Tailwind v4 + **logical properties** (RTL — ne pas réintroduire de classes physiques `ml-*/pl-*/left-*`, [[feedback_sidebar_css_transition_prefers_reduced]]), **dark mode** (persistance localStorage), **a11y** (ARIA, `inert`, `prefers-reduced-motion` — [[feedback_stimulus_prefers_reduced_motion]]). Styliser par **classes CSS**, jamais d'inline `style` (synergie BKL-262).
4. Rebuild Tailwind après modifications (`rm -rf app/public/assets` + `tailwind:build` + `importmap:install` — [[feedback_tailwind_assetmap_rebuild]]).

**Contraintes :** **aucun changement de comportement** — marqueurs LiveComponent, attributs `data-*`, cibles Stimulus, blocs Twig et hooks de test préservés → la suite fonctionnelle reste verte (comparer avant/après, [[feedback_test_baseline_comparison]]). Changements concentrés dans `templates/` + `app.css` (+ overrides démo). Vérification visuelle via `/verify` ou preview (`preview_start` — [[reference_preview_launch_json_docker]]) sur login / dashboard / liste / form, en clair ET en dark. Périmètre = rafraîchissement visuel, **pas** une ré-architecture des templates.

**Dépend de :** idéalement après BKL-262 (partir d'une base sans styles inline) ; sinon indépendante.

### BKL-262 - [chore/P3] Passer /twig-declass sur le bundle et l'app de démo

**Statut : ✅ Livré (PR #300, 2026-07-09)** — Convention projet : pas d'inline `style="..."` sauf valeur réellement dynamique. Audit rapide 2026-07-08 : `app/templates/` = **0** style inline ; `templates/` (bundle) = **1** restant → `templates/infolist/_entry.html.twig:55` (`style="grid-column: span {{ item.entry.getColumnSpan() }} ..."`). Ce cas est **dynamique** (span calculé) → per la règle projet + le skill, il devient une **CSS custom property** (pas une classe statique). Faire tourner `/twig-declass` pour confirmer exhaustivement (le grep manuel peut manquer `style='…'` simple-quote ou des styles posés en JS) et migrer proprement.

**Comportement attendu :**

1. `/twig-declass --check` sur `templates/` (bundle) **et** `app/templates/` (démo) → rapport d'audit (le skill auto-détecte le setup Tailwind/AssetMapper et saute les templates d'email).
2. Migrer les occurrences trouvées vers des classes ; pour le `grid-column` dynamique de `_entry.html.twig`, exposer une **custom property** (ex. `--lumine-col-span`) consommée par une classe utilitaire, plutôt qu'un `style` inline — le skill gère la conversion dynamique→variable.
3. Rebuild Tailwind si de nouvelles classes sont introduites ; vérifier que le rendu des column-spans de l'infolist est **inchangé**.

**Contraintes :** ne pas toucher aux templates d'email (le skill les ignore) ; **aucune régression visuelle** (comparer le rendu des spans infolist avant/après) ; suite fonctionnelle verte. Périmètre volontairement petit (1 fichier connu côté bundle) mais il établit la **baseline propre** et documente l'état « 0 inline style » des deux côtés.

**Dépend de :** aucune. À séquencer **avant** BKL-261 pour que la passe de design démarre sur une base déjà « declassée ».

### BKL-263 - [demo/P2] Weather — fixtures enrichies + graphiques du dashboard

**Statut : ✅ Livré (PR #302, 2026-07-09)** — Le domaine Weather est la **vitrine du DataProvider custom non-Doctrine** (DEC-017, `WeatherDataProvider` in-memory). Pourtant `WeatherDashboard` n'a aujourd'hui **qu'une seule `StatsCard`** (« Cities monitored » = 7) et **aucun graphique** (vérifié : `grep -c Chart app/src/Admin/WeatherDashboard.php` → 0), alors que le bundle fournit Line/Bar/Pie (Chart.js) déjà exploités par `AppDashboard`. Les fixtures (`WeatherDataProvider::buildInitialForecasts`) sont 20 lignes générées procéduralement avec des températures peu réalistes (modulo `% 20`) sur un horizon plat de 7 jours. Le DTO `WeatherForecast` porte pourtant une matière riche (min/max temp, humidité, vent, condition) qui mérite un dashboard aussi vivant que l'e-commerce.

**Comportement attendu :**

1. **Fixtures enrichies** (`WeatherDataProvider::buildInitialForecasts`) : plus de villes + un vrai **prévisionnel multi-jours par ville** (ex. horizon 7 jours × N villes), températures **plausibles** (min < max, humidité/vent cohérents avec la condition, léger réalisme saisonnier), conditions variées. Données **déterministes** (pas d'aléatoire). Préserver les contrats existants : recherche `city`/`country`, filtres `condition`/`city`, tri, et `findOne(id)` (ids stables).
2. **Graphiques sur `WeatherDashboard`** : `LineChart` (tendance de température sur l'horizon — ex. min/max moyens par jour), `BarChart` (temp max moyenne ou humidité par ville), `PieChart` (répartition des conditions sur le jeu de données), + 2-3 `StatsCard` supplémentaires (temp moyenne, ville la plus humide/ventée, nombre de jours prévus).
3. **Widgets pilotés par la donnée** : les charts doivent lire la donnée **in-memory**. Les closures de charts de dashboard reçoivent `$em` (Doctrine), pas le provider DTO → réutiliser le **pattern d'injection de service dans les widgets** (BKL-222 / `ServiceAwareWidget`) : un widget custom (ex. `WeatherStatsWidget`, class-string dans `configureWidgets()`) qui reçoit `WeatherDataProvider` par DI et calcule les agrégats. Trancher le wiring le plus propre à l'architecture.
4. **Afficher les features dans l'encart « Fonctionnalités démontrées » du dashboard** (via `getShowcasedFeatures()` → bloc `_page_showcase`, BKL-241/242 — `WeatherDashboard` implémente déjà le hook : `StatsCards` + `RequireRole`) : y **ajouter** `ShowcaseFeature::Charts`/`LineChart`… (match exhaustif) + clés `showcase.*` FR/EN + note doc ; conserver `requiredRole: ROLE_ADMIN` sur le dashboard. Test : marqueur `data-lumine-showcase` avec les nouveaux libellés.

**Contraintes :** **aucune modification de `src/`** (charts + injection de service dans les widgets sont des capacités bundle déjà livrées ; la démo ne fait que les câbler) — si un chart widget ne peut structurellement pas lire un provider custom, le **documenter** en écho au TODO déjà présent dans `WeatherDataProvider` (registre de provider par resource) et re-découper en ticket bundle. Fixtures : ne pas casser la liste/tri/filtre de `WeatherResource` ni le `findOne` par id. Test fonctionnel : `WeatherDashboard` rend ≥1 chart de chaque type + les stats, avec des **données non vides** ; e2e optionnel. Apostrophes FR → guillemets doubles YAML.

**Dépend de :** aucune (DataProvider custom + widgets charts + injection de service déjà en place).

### BKL-252 - [feature/P2] Alignement EA5 — fields triviaux manquants (Url, Telephone, Percent, Hidden, Id)

**Statut : ✅ Livré (2026-07-08, PR #294)** — 5 fields (Url, Telephone, Percent, Hidden, Id) + démo UserResource/ProductResource. Matrice ComparisonPage à mettre à jour par l'orchestrateur (ligne Fields). — Issu de la matrice de comparaison BKL-251 : EasyAdmin 5 fournit ~13 types de fields absents de Lumine. Ce ticket couvre la famille « triviale » (aucune dépendance, variantes de fields existants).

**Comportement attendu :**

1. `UrlField` (`src/Field/UrlField.php`) — modèle : `EmailField`. Form : `input type="url"` (`UrlType`). Liste/show : lien cliquable `target="_blank" rel="noopener noreferrer"`, tronqué au-delà d'une longueur raisonnable.
2. `TelephoneField` — form : `TelType`. Liste/show : lien `tel:`.
3. `PercentField` — modèle : `NumberField`/`MoneyField`. Form : `PercentType` avec option `withStoredAsFractional(bool)` (0.15 ↔ 15 %). Liste/show : suffixe `%`, décimales configurables `withDecimals(int)`.
4. `HiddenField` — form : `HiddenType` ; masqué par défaut en liste/show (équivalent `hideOnIndex()`+`hideOnDetail()` d'office).
5. `IdField` — lecture seule (PK), `readOnly` par défaut, masqué sur les forms par défaut, `Copyable` (réutiliser `CopyableFieldTrait`).

**Contraintes :** chaque field = classe finale étendant `AbstractField`, setters fluents `with*` ([[feedback_twig_setter_naming]]), template(s) dans `templates/fields/`, tests unitaires + rendu fonctionnel, entrée dans `docs/fields.md`, démo sur une resource existante (`getShowcasedFeatures()` + case `ShowcaseFeature` si pertinent). À la livraison, **mettre à jour la matrice de `ComparisonPage`** (BKL-251) : cellules « Types fournis » des deux colonnes.

**Dépend de :** aucune.

### BKL-253 - [feature/P2] Alignement EA5 — fields Intl (Country, Currency, Language, Locale, Timezone)

**Statut : ✅ Livré (2026-07-08, PR #297)** — 5 fields Intl + `symfony/intl` en dépendance explicite + démo SettingsResource. Matrice ComparisonPage à mettre à jour par l'orchestrateur (ligne Fields). — Issu de la matrice BKL-251. Famille des fields adossés au composant `symfony/intl` (EasyAdmin les fournit tous les cinq).

**Comportement attendu :**

1. `CountryField` — choix parmi `Countries::getNames(locale courante)` ; rendu liste/show : nom localisé + drapeau emoji optionnel `withFlag(bool)`.
2. `CurrencyField` — `Currencies::getNames()` ; rendu : code ISO ou nom localisé (`withDisplayFormat('code'|'name'|'symbol')`).
3. `LanguageField` — `Languages::getNames()`.
4. `LocaleField` — `Locales::getNames()`.
5. `TimezoneField` — `TimezoneType` Symfony, groupé par continent.

**Contraintes :** base commune = `ChoiceField` (étendre ou composer — trancher à l'architecture) ; `symfony/intl` en dépendance **explicite** de `composer.json` (vérifier s'il est déjà transitif) ; labels rendus dans la locale de l'admin courant ; recherche/filtre compatibles (valeur stockée = code ISO). Tests unitaires + fonctionnels, `docs/fields.md`, démo (ex. `EmployeeResource` ou `SettingsResource`). Mettre à jour la matrice `ComparisonPage` à la livraison.

**Dépend de :** aucune (parallélisable avec BKL-252).

### BKL-254 - [feature/P3] Alignement EA5 — fields riches (CodeEditor, Avatar, Array)

**Statut : ✅ Livré (2026-07-08, PR #299)** — CodeEditorField (CodeMirror 6 via importmap, packages `@codemirror/*` individuels), AvatarField (repli initiales), ArrayField (réutilise RepeaterType). Matrice ComparisonPage à mettre à jour par l'orchestrateur (ligne Fields). — Issu de la matrice BKL-251. Famille « riche » : chaque field demande soit une lib JS, soit une vraie décision UX.

**Comportement attendu :**

1. `CodeEditorField` — édition de code avec coloration syntaxique. Approche : CodeMirror 6 via importmap + contrôleur Stimulus **lazy** (`stimulusFetch: 'lazy'`), langages configurables `withLanguage(string)`, thème clair/sombre suivant le dark mode admin. ⚠️ passer par le skill `/symfony-ux` et respecter la dette [[project_ux_compliance_debt]] (pas de nouvelle dérive).
2. `AvatarField` — variante d'`ImageField` : rendu rond en liste/show, taille configurable, fallback initiales (à partir d'un champ nom configurable) quand pas d'image.
3. `ArrayField` — édition d'un tableau de scalaires (lignes ajout/suppression, contrôleur Stimulus existant du `RepeaterField` si réutilisable) ; distinct de `KeyValueField` (paires clé/valeur) ; rendu liste : badges ou liste séparée par virgules, tronquée.

**Contraintes :** mêmes exigences que BKL-252 (finale, `with*`, templates, tests, docs, démo, showcase). CodeMirror : vérifier la compatibilité importmap/AssetMapper AVANT de choisir la lib (sinon alternative légère). Mettre à jour la matrice `ComparisonPage` à la livraison.

**Dépend de :** aucune, mais livrer APRÈS BKL-252/253 (priorité aux quick wins).

### BKL-255 - [i18n/P2] Alignement EA5 — locales du bundle au-delà de EN/FR

**Statut : ✅ Livré (2026-07-08, PR #293)** — 6 locales (de, es, it, pt, nl, pl) + test de parité des clés. Matrice ComparisonPage à mettre à jour par l'orchestrateur (ligne i18n). — Issu de la matrice BKL-251 (ligne « i18n », avantage EasyAdmin : ~20+ locales communautaires vs 2). Le domaine `LumineAdminBundle` n'existe qu'en `en` et `fr` (`translations/LumineAdminBundle.{en,fr}.yaml`).

**Comportement attendu :**

1. Ajouter au minimum **6 locales** : `de`, `es`, `it`, `pt`, `nl`, `pl` (traduction du fichier `en` complet, ~même volume que les 8,3 K existants).
2. Test unitaire de parité des clés : chaque locale expose exactement le même arbre de clés que `en` (échec explicite si une clé manque/diverge) — protège les ajouts futurs.
3. `docs/configuration.md` : documenter la liste des locales fournies et comment contribuer une locale.

**Contraintes :** traduction automatique acceptable en première passe MAIS relecture des termes métier admin (« record », « soft delete », « bulk »…) pour rester idiomatique ; pluriels ICU préservés ; apostrophes en guillemets doubles YAML ([[feedback_yaml_single_quote_apostrophe]] vaut pour toutes les langues à apostrophe). La démo (`app/translations/messages.*`) n'est PAS dans le périmètre (elle reste EN/FR). Mettre à jour la matrice `ComparisonPage` à la livraison (ligne i18n : avantage easyadmin → tie selon le nombre atteint).

**Dépend de :** aucune.

### BKL-256 - [feature/P3] Alignement EA5 — form theme admin pour formulaires Symfony arbitraires

**Statut : ✅ Livré (2026-07-08, PR #296)** — Form theme public `@LumineAdmin/form_theme.html.twig` + page démo contact-form + doc. Matrice ComparisonPage à mettre à jour par l'orchestrateur (ligne Config/Pages). — Issu de la matrice BKL-251. EasyAdmin 5.0.14 permet de rendre n'importe quel formulaire Symfony avec le design du backend. Lumine a `#[AdminAction]` (BKL-224) pour intégrer une action controller dans le layout, mais un `FormType` Symfony arbitraire rendu dans une telle page n'hérite pas du style admin (inputs Tailwind, labels, erreurs, dark mode).

**Comportement attendu :**

1. Extraire/exposer un **form theme Twig public** `@LumineAdmin/form_theme.html.twig` couvrant les types Symfony courants (text, choice, checkbox, date, file, collection, erreurs, help) avec les classes Tailwind du design system admin (dark mode inclus). Point de départ : le rendu de formulaire existant des pages resource (form theme interne actuel — l'auditer avant, ne pas dupliquer).
2. Documentation `docs/pages.md` : recette « rendre un form Symfony dans une page `#[AdminAction]`/`#[AsAdminPage]` » (`{% form_theme form '@LumineAdmin/form_theme.html.twig' %}` ou config globale `twig.form_themes`).
3. Démo : une page custom de la démo rend un `FormType` non lié à une resource, stylé admin.

**Contraintes :** ne PAS casser le rendu des forms resource existants (si le theme interne est réutilisé, tests de non-régression sur edit/new). Test fonctionnel sur la page démo (classes attendues sur input + label + bloc erreur). Mettre à jour la matrice `ComparisonPage` à la livraison.

**Dépend de :** aucune.

### BKL-257 - [ux/P3] Alignement EA5 — split buttons sur `ActionGroup`

**Statut : ✅ Livré (2026-07-08, PR #295)** — `ActionGroup::withPrimaryAction()`, rendu split button rétrocompatible, démo OrderResource. Matrice ComparisonPage à mettre à jour par l'orchestrateur (ligne Actions). — Issu de la matrice BKL-251. EasyAdmin 5.0 introduit les « split buttons » (bouton principal cliquable + caret ouvrant le dropdown). L'`ActionGroup` Lumine rend uniquement un dropdown complet.

**Comportement attendu :**

1. `ActionGroup::withPrimaryAction(ActionInterface $action)` (ou premier élément promu via `withSplit(bool)`) : l'action principale devient un bouton direct, le reste sous le caret.
2. Template : réutiliser le contrôleur Stimulus dropdown existant ([[feedback_dropdown_keydown_wrapper]]) ; a11y : caret = `aria-haspopup`/`aria-expanded`, bouton principal garde son rôle propre.
3. Démo sur une resource existante + test fonctionnel (bouton principal soumet/naviguer sans ouvrir le dropdown ; caret ouvre le menu).

**Contraintes :** rétrocompatible (sans opt-in, rendu actuel inchangé). Respecter permissions par action existantes ([[feedback_action_group_role_twig]]). Mettre à jour la matrice `ComparisonPage` à la livraison.

**Dépend de :** aucune.

### BKL-258 - [ux/P3] Alignement EA5 — support RTL

**Statut : ✅ Livré (2026-07-08, PR #298)** — Audit `docs/rtl.md` (104 classes / 19 templates), migration 100% vers logical properties Tailwind v4, `dir` toggle via `lumine_admin.rtl_locales`, test fonctionnel. Matrice ComparisonPage à mettre à jour par l'orchestrateur (ligne UX/Thème → tie). — Issu de la matrice BKL-251 (ligne « UX/Thème » : EasyAdmin a le RTL natif). Chantier transverse : tous les templates du bundle utilisent des classes directionnelles physiques.

**Comportement attendu :**

1. **Audit** : inventorier dans `templates/` les classes physiques (`ml-*`, `mr-*`, `pl-*`, `pr-*`, `left-*`, `right-*`, `text-left`, `text-right`, `border-l`, `border-r`, `rounded-l`, `rounded-r`…) → produire la liste chiffrée (ce ticket peut être re-découpé après l'audit si le volume l'exige).
2. **Migration** vers les logical properties Tailwind v4 (`ms-*`, `me-*`, `ps-*`, `pe-*`, `start-*`, `end-*`, `text-start`, `text-end`, `border-s`, `border-e`, `rounded-s`, `rounded-e`).
3. `dir="rtl"` posé sur `<html>` du layout quand la locale admin est RTL (ar, he, fa…) — détection via une liste de locales RTL configurable.
4. Vérification : capture/e2e sur 2-3 pages clés (liste, form, dashboard) en `dir="rtl"` — sidebar, dropdowns, modales et tables ne doivent pas se casser.

**Contraintes :** aucune régression LTR (suite fonctionnelle complète verte) ; la sidebar/transitions Stimulus utilisent des translations X — vérifier les `translate-x` négatifs en RTL. Synergie avec BKL-255 (une locale RTL réelle, ex. `ar`, rendrait la démo testable de bout en bout — optionnel ici). Mettre à jour la matrice `ComparisonPage` à la livraison (ligne UX : tie → à réévaluer).

**Dépend de :** rien de bloquant ; idéalement après BKL-255.

### BKL-251 - [demo/P2] Page de comparaison LumineAdminBundle vs EasyAdminBundle 5 ✅

**Statut : ✅ Livré (2026-07-08)** — `ComparisonPage` (`/admin/comparison`, groupe Configuration, order 11, icône `squares-2x2`) + `comparison.html.twig` + traductions EN/FR + `ComparisonPageTest` (suite verte : 2150 tests, 0 échec). URL du dashboard widgets générée via `admin_dashboard_slug` (slug `ecommerce`). — La démo dispose d'une FeaturesPage (BKL-243) qui indexe les capacités du bundle, mais rien ne positionne LumineAdminBundle face à la référence du marché Symfony. Objectif : une **vraie page de comparaison honnête** (les deux colonnes gagnent chacune des lignes) versus **EasyAdminBundle 5.1.0** (dernière version, sortie 2026-06-20).

**Comportement attendu :**

1. **Nouvelle page statique** `ComparisonPage` (`app/src/Admin/ComparisonPage.php`) suivant exactement le pattern de `FeaturesPage` (BKL-243) :
   - `#[AsAdminPage(route: '/comparison', title: 'page.comparison.title', label: 'page.comparison.label', icon: 'scale', group: 'nav.group.configuration', order: ...)]` — placée juste après la FeaturesPage dans le groupe Configuration.
   - Route auto-générée `admin_page_comparison` → `/admin/comparison` (aucun routing manuel, `AdminRouteLoader` s'en charge).
   - Les données de comparaison vivent dans `getContext()` sous forme de structure PHP typée (liste de catégories → liste de lignes `{aspect, lumine, easyadmin, advantage}`), labels via clés i18n. `advantage` ∈ `lumine|easyadmin|tie` pour le rendu visuel.
2. **Template** `app/templates/admin/comparison.html.twig` (`{% extends '@LumineAdmin/layout.html.twig' %}`) :
   - En-tête : positionnement (« LumineAdminBundle vs EasyAdminBundle 5.1 »), date de la comparaison et versions comparées affichées (EasyAdmin 5.1.0 — juin 2026), lien vers <https://github.com/EasyCorp/EasyAdminBundle>.
   - Une table par catégorie (voir matrice ci-dessous), 3 colonnes : Aspect / LumineAdminBundle / EasyAdminBundle 5, avec badge visuel sur la colonne avantagée (✓ vert des deux côtés quand `tie`). Dark mode Tailwind respecté (classes `dark:` comme `features.html.twig`).
   - Encart final honnête « Quand choisir EasyAdmin ? » (maturité, écosystème, communauté) et « Quand choisir Lumine ? ».
   - Liens croisés : chaque ligne où Lumine a une démo pointe vers la resource/dashboard de démo (réutiliser les URLs connues : `/admin/product`, `/admin/order`, dashboards, etc.) — au minimum pour les lignes différenciantes (wizard, relation manager, widgets, import/export, soft delete, recherche globale).
3. **Traductions** EN + FR (`app/translations/messages.{en,fr}.yaml`) : `page.comparison.title`, `page.comparison.label`, intro, libellés de catégories/lignes/notes. Apostrophes FR → guillemets doubles YAML.
4. **Test fonctionnel** `tests/Functional/ComparisonPageTest.php` (WebTestCase, pattern `ShopClusterPageTest`) : page 200 en admin, 302 anonyme, `h1` attendu, présence des tables de catégories (ancres/ids), présence d'au moins un badge « avantage » de chaque type, lien vers le repo EasyAdmin.

**Matrice de comparaison à embarquer (données vérifiées le 2026-07-08 — sources : doc officielle EasyAdmin 5.x sur symfony.com, annonce EasyAdmin 5.0 de J. Eguiluz, releases GitHub v5.0.0→v5.1.0) :**

| Catégorie | Aspect | LumineAdminBundle | EasyAdminBundle 5.1 | Avantage |
|---|---|---|---|---|
| Prérequis & stack | PHP / Symfony | PHP 8.3+, Symfony 7.x | PHP 8.2+, Symfony 6.4/7.x/8.x | easyadmin (couverture versions) |
| Prérequis & stack | Couche données | ORM-agnostique (`DataProviderInterface`, DEC-017) — Doctrine ORM optionnel, démo DTO météo sans Doctrine | Doctrine ORM uniquement (ODM non supporté) | lumine |
| Prérequis & stack | Frontend | Tailwind CSS v4, Symfony UX LiveComponent + Stimulus, Chart.js | Bootstrap 5, Twig Components, RTL natif | tie (Tailwind/UX moderne vs RTL + maturité) |
| Configuration | Déclaration | Attributs `#[AsAdminResource]` / `#[AsDashboard]` / `#[AsAdminPage]`, auto-discovery + registres | CRUD controllers hérités (`configureFields()` etc.), `#[AdminDashboard]`, pretty URLs | tie |
| Configuration | Pages custom | `#[AsAdminPage]` (sidebar auto) + `#[AdminAction]` + cluster landing pages | `#[AdminRoute]` (nouveauté 5.0) intègre tout contrôleur Symfony dans le layout | tie |
| Fields | Types fournis | 27 types dont différenciants : `BuilderField` (page builder), `RepeaterField`, `KeyValueField`, `TagsField`, `RangeField`, `MediaField`, `EnumField` natif | ~30 types dont différenciants : `CountryField`, `CurrencyField`, `LanguageField`, `LocaleField`, `TimezoneField`, `PercentField`, `CodeEditorField`, `AvatarField`, `ArrayField` | tie (périmètres différents — l'annoncer tel quel) |
| Fields | Capacités transverses | Traits : copyable, groupable (lignes), réactif (`ReactiveFieldTrait`), résumable (`TableSummary`), stacked columns, visibilité conditionnelle `hideWhen/showWhen` | Visibilité par page (`hideOnIndex`, `onlyOnDetail`…), configurators | lumine |
| Formulaires | Layouts | `Section`, `Tabs` (persistance hash), **`Wizard` multi-étapes avec validation progressive** | Tabs, columns, fieldsets, rows (grille Bootstrap) — pas de wizard | lumine |
| Listes | Tableaux | Table tabs, groupes de lignes, colonnes toggleables, résumés de colonnes, réordonnancement drag & drop, polling | Tri multi-colonnes, pagination classique | lumine |
| Filtres | Types & rendu | 8 filtres + `QueryBuilderFilter` custom, 3 layouts (`Inline`, `CollapsiblePanel`, `AboveContent`), état URL via LiveComponent | Filtres prêts à l'emploi (texte, bool, date, num, entité) + filtres custom, y c. propriétés non mappées | tie |
| Actions | Palette | 17 types : CRUD, bulk custom, `ModalAction` (formulaire en modale), `ReplicateAction`, `ActionGroup`, force delete | CRUD, custom, batch ; 5.0 : groupes en dropdown, split buttons, messages de confirmation custom | lumine |
| Import/Export | Natif | Export CSV natif + XLSX (phpspreadsheet optionnel, protection injection CSV), `ImportAction` CSV avec mapping | Rien en natif — bundles tiers/extensions requis | lumine |
| Détail (show) | Infolist | 10 types d'entries (`BadgeEntry`, `TableEntry`, `RepeatableEntry`, `KeyValueEntry`…), sections collapsibles | Page detail = mêmes fields en lecture seule | lumine |
| Relations | Gestion | `RelationField`, `OneToManyField` inline, **`RelationManager`** (CRUD complet de la relation depuis la fiche, contrôle ownership) | `AssociationField` (+ autocomplete configurable en 5.0), `CollectionField` — pas de relation manager | lumine |
| Dashboards | Widgets | Widgets natifs : stats cards (tendance), Line/Bar/Pie (Chart.js), tableaux, widgets service-aware (DI), **filtres de dashboard partagés**, multi-dashboards par domaine | Multi-dashboards supportés, mais aucun widget natif — contenu du dashboard à templater soi-même (chart.js à intégrer manuellement) | lumine |
| Recherche | Portée | Live search par resource (debounce) + **recherche globale cross-resources** (soft-delete aware) | Recherche par CRUD (multi-champs, y c. relations) — pas de recherche globale native | lumine |
| Sécurité | Permissions | `guard_role` global, hooks resource + record-level (`canEditRecord`…), rôle par action, voters Symfony | Permissions menu/action/field/entité + voters custom — granularité équivalente | tie |
| Cycle de vie | Soft delete | Natif : `SoftDeletableInterface` (ou duck-typing `deletedAt`), corbeille, restore, force delete | Absent — à implémenter soi-même (events Doctrine) | lumine |
| UX | Thème | Dark mode (persistance localStorage), a11y travaillée (ARIA, inert, prefers-reduced-motion) | Dark mode natif, RTL natif, personnalisation via variables CSS | tie |
| i18n | Langues UI | EN + FR fournis | ~20+ locales fournies par la communauté | easyadmin |
| Écosystème | Maturité | Bundle récent, démo exhaustive, mais communauté naissante | Référence de facto depuis 2015, dizaines de milliers de projets, doc symfony.com, releases sécurité régulières | easyadmin |
| Tests | Outillage | WebTestCase + suite fonctionnelle/unitaire, Vitest pour les contrôleurs Stimulus | Utilitaires de test dédiés + assertions fournies par le bundle | tie |

**Contraintes :**
- Honnêteté : conserver les lignes où EasyAdmin gagne (versions supportées, i18n, RTL, maturité/écosystème) — pas une page marketing à sens unique.
- Aucune modification du bundle (`src/`) : uniquement l'app démo + tests.
- `getShowcasedFeatures()` non requis (la page n'est pas une resource) mais la page doit apparaître dans la sidebar, groupe Configuration.

**Dépend de :** BKL-243 (pattern FeaturesPage, livré).

### BKL-250 - [demo/P3] Fixtures démo évolutives : dates relatives + catalogue produits étoffé ✅

**Statut : ✅ Livré (2026-07-06, PR #291)** — Suite de l'état des lieux post-vitrine : les dashboards restaient représentatifs *au moment de l'écriture des fixtures* mais se dégradaient avec le temps (dernière commande figée au 2026-04-01, embauche la plus récente en 2023), et le catalogue de 7 produits restait mince face à la démo Filament.

**Comportement livré :**

1. **Dates relatives partout** (`app/src/DataFixtures/AppFixtures.php`) — deux helpers privés :
   - `monthsAgo(int $months, int $day)` — ancré sur le 1er du mois courant (pas de débordement fin de mois) ; utilisé pour les `publishedAt` des 24 articles (12 mois glissants → le LineChart `articles_by_month` est toujours plein) et les dates des enregistrements soft-deleted.
   - `daysFromToday(int $offset)` — commandes (23, réparties sur 8 mois glissants jusqu'à J-1, statuts cohérents avec l'âge : ancien = Delivered, récent = Pending), congés (passé = Approved/Rejected, futur = Pending), `deletedAt`.
   - Embauches : chaînes relatives (`'-6 weeks'` … `'-10 years -2 months'`) → le widget `RecentHiresWidget` montre toujours des embauches fraîches.
2. **Contenus intemporels** — titres/slugs/keywords saisonniers dé-datés (« Black Friday 2025 » → « Ventes flash », « Noël 2025 » → « Idées cadeaux high-tech », etc.) pour rester cohérents avec des dates glissantes.
3. **Catalogue étoffé** — 7 → 24 produits, 3 → 5 catégories (+ `Stockage`, `Mobilité`), 4 produits remisés via `applyDiscount()` (contrainte `ProductDiscountFixtureTest` : « Webcam HD 1080p » -20% et « Casque audio » -15% préservés), mix in/out of stock (3 hors stock). Commandes réparties sur les 24 produits.

**Contraintes vérifiées :** noms attendus par `ProductDiscountFixtureTest` et par les specs e2e (`globalSearch` cherche « hub » et « alice ») préservés ; aucun produit nommé exactement « Laptop Pro » (collision avec `AdminControllerTest`).

**Dépend de :** aucune.
