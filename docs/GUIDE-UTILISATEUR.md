# Guide utilisateur — Application de démonstration LumineAdminBundle

Ce guide présente, fonctionnalité par fonctionnalité, **comment utiliser** l'interface d'administration
de la démo LumineAdminBundle, avec une capture d'écran du résultat pour chaque cas.

- **URL** : <http://localhost:8081>
- **Identifiants** : `admin@example.com` / `admin`

> 💡 Sur **chaque page**, un encart bleu **« Fonctionnalités démontrées »** liste les capacités du bundle
> illustrées par cette page, avec un lien vers la documentation correspondante. C'est le fil conducteur de la démo.

---

## Sommaire

1. [Connexion](#1-connexion)
2. [Tableaux de bord](#2-tableaux-de-bord)
3. [Parcourir une liste](#3-parcourir-une-liste)
4. [Filtrer une liste](#4-filtrer-une-liste)
5. [Onglets de statut, regroupement & temps réel](#5-onglets-de-statut-regroupement--temps-réel)
6. [Recherche globale](#6-recherche-globale)
7. [Créer / modifier — formulaire à onglets & champs riches](#7-créer--modifier--formulaire-à-onglets--champs-riches)
8. [Créer / modifier — assistant multi-étapes & relations](#8-créer--modifier--assistant-multi-étapes--relations)
9. [Consulter le détail (infolist)](#9-consulter-le-détail-infolist)
10. [Actions groupées (sélection multiple)](#10-actions-groupées-sélection-multiple)
11. [Réordonner par glisser-déposer](#11-réordonner-par-glisser-déposer)
12. [Notifications](#12-notifications)
13. [Paramètres avancés (couleur, curseur, clé-valeur)](#13-paramètres-avancés)
14. [Météo — données sans base de données](#14-météo--données-sans-base-de-données)
15. [Mode sombre & langue](#15-mode-sombre--langue)
16. [Export, import & corbeille](#16-export-import--corbeille)
17. [Sécurité — permissions par champ](#17-sécurité--permissions-par-champ)

---

## 1. Connexion

**Comment faire** : ouvrez <http://localhost:8081>, saisissez l'e-mail et le mot de passe, puis cliquez sur **Se connecter**. Vous arrivez sur le tableau de bord E-commerce.

![Page de connexion](images/guide/01-login.png)

---

## 2. Tableaux de bord

La barre latérale propose trois tableaux de bord (groupe **DASHBOARDS**) : **E-commerce**, **Human Resources** et **Weather**.

### E-commerce
**Comment faire** : cliquez sur **E-commerce**. Le tableau de bord affiche des **cartes de statistiques** (avec tendance), des **graphiques** (courbe, camemberts, barres), un tableau des dernières commandes cliquables et un widget de chiffre d'affaires. En haut, les **filtres de tableau de bord** (dates + statut) recalculent les widgets : renseignez-les puis cliquez sur **Apply**.

![Tableau de bord E-commerce](images/guide/02-dashboard-ecommerce.png)

### Weather (graphiques)
**Comment faire** : cliquez sur **Weather**. Ce tableau de bord agrège 70 prévisions (10 villes × 7 jours) en **courbe** (température par jour), **barres** (température par ville), **camembert** (répartition des conditions) et cartes de synthèse (ville la plus humide / la plus ventée).

![Tableau de bord Météo](images/guide/03-dashboard-weather.png)

### Human Resources
**Comment faire** : cliquez sur **Human Resources** pour suivre les demandes de congés en attente, les embauches récentes et les effectifs.

![Tableau de bord RH](images/guide/04-dashboard-hr.png)

---

## 3. Parcourir une liste

**Comment faire** : dans **CATALOG → Products**. La page combine plusieurs aides à la lecture :
- **cartes de statistiques** en tête, qui **reflètent la recherche et les filtres actifs** ;
- barre de **recherche** instantanée (la liste se met à jour à la frappe) ;
- bouton **Columns ▾** pour **afficher/masquer des colonnes** (préférence mémorisée dans le navigateur) ;
- tri en cliquant sur l'en-tête d'une colonne, et pagination en bas.

![Liste des produits](images/guide/05-list-product.png)

---

## 4. Filtrer une liste

**Comment faire** : sur la liste **Products**, cliquez sur le bandeau **Filters** pour **déplier le panneau**. Renseignez un ou plusieurs critères (nom, en stock, fourchette de prix, dates, catégorie, tags multiples), et utilisez éventuellement les **filtres avancés** (« Match all/any of the following rules »). Les résultats — et les cartes de stats — se mettent à jour aussitôt.

![Panneau de filtres déplié](images/guide/06-list-filters.png)

---

## 5. Onglets de statut, regroupement & temps réel

**Comment faire** : ouvrez **ORDERS → Orders**. Au-dessus du tableau :
- des **onglets de statut** (All / Pending / Confirmed / Shipped / Delivered / Cancelled) avec un compteur — cliquez pour filtrer ;
- un menu **grouping** pour **regrouper les lignes** ;
- la mention **Auto-refresh: 30s** : la liste se **rafraîchit automatiquement** (temps réel) ;
- une case **Show deleted** pour afficher les enregistrements en corbeille (voir §16).

![Onglets de statut sur la liste des commandes](images/guide/07-table-tabs.png)

---

## 6. Recherche globale

**Comment faire** : cliquez dans le champ **Global search…** en haut à droite (ou `Ctrl/Cmd + K`) et tapez votre requête (ex. `hub`). Les résultats sont **regroupés par ressource** (Produits, Articles…), avec au plus 5 résultats par ressource. Cliquez un résultat pour y accéder.

![Recherche globale](images/guide/08-global-search.png)

---

## 7. Créer / modifier — formulaire à onglets & champs riches

**Comment faire** : dans **CONTENT → Articles**, ouvrez un article puis l'onglet **Edit**. Le formulaire est organisé en **onglets** (Content / Publication / Metadata) et démontre les champs riches du bundle :
- **éditeur de texte enrichi** (gras/italique/listes) ;
- **éditeur de code** avec coloration syntaxique ;
- **champ tableau** (« Key points » : ajout/suppression de lignes) ;
- **slug** généré automatiquement, **champ tags**, téléversement d'image ;
- un **encart d'aide** contextuel en tête de section.

Enregistrez avec **Save** (ou *Save and continue / create another / view*).

![Formulaire Article à onglets](images/guide/09-form-article.png)

---

## 8. Créer / modifier — assistant multi-étapes & relations

**Comment faire** : dans **ORDERS → Orders**, ouvrez une commande → **Edit**. Le formulaire est un **assistant multi-étapes** (1 Customer → 2 Information → 3 Items) : remplissez une étape puis **Next**. Sous le formulaire, le **gestionnaire de relation** « Items » permet d'ajouter/éditer/supprimer les lignes de commande sans quitter la page. En haut à droite : **Duplicate** (réplication) et la navigation précédent/suivant entre enregistrements.

![Formulaire assistant + relations](images/guide/10-form-wizard.png)

---

## 9. Consulter le détail (infolist)

**Comment faire** : sur un enregistrement, cliquez sur l'onglet **View** (ou le bouton Voir d'une ligne). La page **détail** présente les données en lecture seule via une *infolist* : badges colorés, icônes, tableaux, listes répétables et paires clé-valeur.

![Vue détail infolist](images/guide/11-show-infolist.png)

---

## 10. Actions groupées (sélection multiple)

**Comment faire** : sur une liste (ex. **Products**), cochez la case d'une ou plusieurs lignes (ou la case d'en-tête pour tout sélectionner). Une barre d'**actions groupées** apparaît pour appliquer une opération à la sélection (ex. suppression en masse).

![Sélection multiple](images/guide/12-bulk-actions.png)

---

## 11. Réordonner par glisser-déposer

**Comment faire** : dans **CATALOG → Tags**, saisissez la poignée de déplacement d'une ligne et **glissez-la** à la position voulue. Le nouvel ordre est enregistré automatiquement. *(Le réordonnancement est désactivé tant qu'un filtre, une recherche ou une page > 1 sont actifs.)*

![Réordonnancement des tags](images/guide/13-reorder-tag.png)

---

## 12. Notifications

**Comment faire** : cliquez sur l'icône **cloche** en haut à droite pour ouvrir le centre de notifications. Vous pouvez **marquer tout comme lu** ou **tout effacer**. Le compteur de non-lus s'incrémente lorsqu'une action métier émet une notification.

![Centre de notifications](images/guide/15-notifications.png)

---

## 13. Paramètres avancés

**Comment faire** : dans **CONFIGURATION → Settings**, ouvrez le paramétrage puis **Edit**. On y trouve des champs spécialisés : **sélecteur de couleur**, **curseur (range)** et **éditeur clé-valeur**.

![Formulaire de paramètres](images/guide/14-settings-form.png)

---

## 14. Météo — données sans base de données

**Comment faire** : ouvrez **Weather Forecasts** (groupe Forecasts). Cette ressource illustre un **fournisseur de données personnalisé** : les données ne viennent pas de Doctrine mais d'un service en mémoire — et pourtant la liste, la recherche, les filtres et le tri fonctionnent normalement.

![Liste des prévisions météo](images/guide/16-weather-list.png)

---

## 15. Mode sombre & langue

**Comment faire** :
- **Mode sombre** : cliquez sur l'icône **lune/soleil** en haut à droite. Le thème bascule et votre choix est mémorisé.
- **Langue** : utilisez le sélecteur **English / French** à côté. Toute l'interface est traduite.

![Interface en mode sombre](images/guide/17-dark-mode.png)

---

## 16. Export, import & corbeille

- **Exporter** : sur une liste, cliquez **Export CSV** ou **Export Excel** (l'export respecte la recherche et les filtres actifs).
- **Importer** : les ressources qui l'autorisent (ex. Users) affichent un bouton d'**import CSV**. La page rappelle les **colonnes attendues** (ici `name, email, roles`) ; choisissez un fichier puis cliquez sur **Import**.
- **Corbeille (soft delete)** : supprimer un enregistrement le place en corbeille ; cochez **Show deleted** sur la liste pour l'afficher, puis **restaurez-le** ou effectuez une **suppression définitive** (*force delete*).

![Import CSV des utilisateurs](images/guide/20-import-csv.png)

---

## 17. Sécurité — permissions par champ

Certains champs sensibles ne sont visibles que pour les rôles autorisés. Dans la démo, le **salaire** d'un employé n'est exposé qu'aux utilisateurs disposant du rôle `ROLE_HR`.

**Comment le vérifier** : ouvrez la même fiche employé (**Human Resources → Employees → un employé → View**) avec deux comptes différents.

Connecté en **`admin@example.com`** (sans `ROLE_HR`), la section « Employment » n'affiche **pas** le salaire :

![Fiche employé vue par un administrateur — salaire masqué](images/guide/18-perm-admin.png)

Connecté en **`hr@example.com`** (`ROLE_HR`), le **salaire apparaît** (72 000,00 €) :

![Fiche employé vue par les RH — salaire visible](images/guide/19-perm-hr.png)

Le même principe s'applique aux formulaires (création/édition) et aux listes : un champ protégé disparaît entièrement pour les utilisateurs non autorisés.

---

### Récapitulatif des rôles de démonstration

| Utilisateur | Mot de passe | Rôle | Sert à démontrer |
|---|---|---|---|
| `admin@example.com` | `admin` | `ROLE_SUPER_ADMIN` | accès complet |
| `hr@example.com` | `hr` | `ROLE_HR` | **permissions au niveau champ** (le salaire d'un employé n'est visible qu'avec `ROLE_HR`, cf. §17) |
