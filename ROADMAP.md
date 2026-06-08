# LumineAdminBundle Roadmap

Derniere mise a jour : 2026-06-08

Ce fichier decrit les jalons produit et maintenabilite. Les taches concretes vivent dans `BACKLOG.md`. Les decisions durables vivent dans `DECISIONS.md`.

## Vision

LumineAdminBundle doit etre un bundle Symfony admin maintenable, documente et testable, avec une DX proche des attentes modernes des panels admin, tout en restant idiomatique Symfony :

- ressources PHP explicites;
- configuration Symfony claire;
- UI server-rendered avec Symfony UX;
- assets distribuables sans build opaque;
- API publique stable et documentee;
- demo app utilisable comme reference d'integration.

## M0 - Realignement mainteneur

Objectif : remplacer les sources historiques contradictoires par une gouvernance claire.

Statut : en cours

Livrables :

- `docs/internal/maintainer-audit.md` cree;
- `BACKLOG.md` remplace par un backlog operationnel courant;
- `ROADMAP.md`, `DECISIONS.md`, `RELEASE_CHECKLIST.md` crees;
- anciens backlogs marques comme historiques;
- `.codex/roadmap.md` ou instructions projet realignees.

Critere de sortie :

- un nouveau contributeur sait ou lire les taches, les jalons, les decisions et les gates release.

## M1 - Release discipline

Objectif : rendre les changements reviewables et validables localement/CI.

Statut : a faire

Livrables :

- `bin/agent-check` implemente;
- CI alignee avec `bin/agent-check`;
- static analysis ajoutee;
- coding-style gate ajoute ou decision explicite de report;
- frontend asset validation ajoutee si les assets fournis l'exigent;
- deprecation policy definie.

Critere de sortie :

- chaque PR peut etre validee par une commande locale Docker et par CI.

## M2 - Documentation publique complete

Objectif : documenter l'etat reel du bundle avant toute stabilisation d'API.

Statut : a faire

Livrables :

- `docs/resources.md`;
- `docs/actions.md`;
- `docs/filters.md`;
- `docs/layouts.md`;
- `docs/relations.md`;
- `docs/dashboard.md`;
- `docs/security.md`;
- `docs/assets.md`;
- README et `docs/configuration.md` synchronises avec les routes et requirements reels.

Critere de sortie :

- toute API publique visible dans README ou demo a une page de reference maintenue.

## M3 - Stabilisation API et BC

Objectif : separer clairement API publique, extension points et implementation interne.

Statut : a faire

Livrables :

- politique BC documentee;
- classes publiques annotees/documentees;
- comportements ambigus tranches : export permission, modal action permission, IDs string/UUID;
- suppression complete d'Alpine.js — migration Stimulus (B5-02 lumine-confirm-modal, B5-03 lumine-layout, B5-04 lumine-collapsible) — decision DEC-006;
- erreurs de configuration durcies : duplicate slugs, global search fields invalides, relation manager invalides;
- tests de non-regression pour chaque comportement stabilise.

Critere de sortie :

- le mainteneur peut refuser ou accepter une modification en s'appuyant sur une politique API ecrite.

## M4 - Demo app comme contrat d'integration

Objectif : faire de l'app de demo une vitrine fiable, sobre et non ambigue.

Statut : a faire

Livrables :

- navigation demo nettoyee;
- workflows avances couverts par smoke tests;
- donnees fixtures coherentes;
- exemples demo distinguent clairement raccourcis pedagogiques et pratiques recommandees;
- documentation lie chaque grosse feature a une resource demo.

Critere de sortie :

- la demo est a la fois reference visuelle, reference DX et fixture d'integration.

## M5 - Publication stabilisee

Objectif : preparer une release publique credible.

Statut : a faire apres M1-M4

Livrables :

- CHANGELOG a jour;
- composer `suggest` et requirements coherents;
- docs publiees;
- checklist release verte;
- risques BC connus documentes;
- version cible definie.

Critere de sortie :

- une release peut etre taggee sans dependance a des notes historiques contradictoires.

## Idees futures hors stabilisation

Ces sujets ne doivent pas passer devant M1-M5 sans decision explicite :

- support complet UUID/string IDs;
- UX Icons pour remplacer les SVG inline;
- suppression complete d'Alpine au profit de Stimulus — planifie M3 (DEC-006);
- permissions par voter/policy Symfony plus fines;
- relation fields avec autocomplete AJAX;
- colonnes inline toggle;
- summarizers SQL;
- import/export plus extensibles;
- documentation website dediee.
