# Cahier des Charges Fonctionnel & Technique — Système de Gestion de Stock et Gestion Commerciale

**Projet :** Système Professionnel de Gestion de Stock & Gestion Commerciale  
**Emplacement :** `/Users/nadamahlia/Herd/mon-projet`  
**Devise métier :** Dinar Algérien (`DZD` / `DA`)  
**Conventions linguistiques :** Interface utilisateur 100 % en **français** · Code source, migrations, modèles et routes en **anglais**  
**Dernière mise à jour :** Décembre 2026  

---

## Table des matières

1. [Présentation générale & objectifs métier](#1-présentation-générale--objectifs-métier)
2. [Stack technique & contraintes d'ingénierie](#2-stack-technique--contraintes-dingénierie)
3. [Architecture de la base de données (implémentée)](#3-architecture-de-la-base-de-données-implémentée)
4. [Fonctionnalités implémentées (détail exhaustif)](#4-fonctionnalités-implémentées-détail-exhaustif)
   - 4.1 Authentification, rôles et autorisations
   - 4.2 Layout applicatif & ergonomie (`StockLayout`)
   - 4.3 Référentiels de classification (Familles, Sous-familles, Marques, Unités)
   - 4.4 Catalogue Produits & Types de produits (`ProductType`)
   - 4.5 Gestion des Variantes de produits (`product_variants` — Module 1.1)
   - 4.6 Moteur `DataTable` générique Backend & Frontend (Module 1.3)
   - 4.7 Module Commandes & Activités directes (`Orders`)
   - 4.8 Jeu de données réaliste (`InventoryCatalogSeeder`)
5. [Routes & Endpoints de l'application](#5-routes--endpoints-de-lapplication)
6. [Couverture de tests automatisés](#6-couverture-de-tests-automatisés)
7. [Règles d'architecture verrouillées & Feuille de route (suite du projet)](#7-règles-darchitecture-verrouillées--feuille-de-route-suite-du-projet)

---

## 1. Présentation générale & objectifs métier

L'application est un système professionnel de **gestion de stock multi-entrepôts et de gestion commerciale** adapté aux entreprises algériennes travaillant en **Dinar Algérien (DZD)**.

### Principes fondamentaux du métier
- **Séparation Produit parent / Variante physique** :
  - Le **Produit (`products`)** représente la fiche commerciale générale (désignation, famille, sous-famille, marque, unité de mesure, type de gestion).
  - La **Variante (`product_variants`)** représente l'article physique réel tenu en stock (ex. *MacBook Air → M2 / 16 Go / 512 Go · Minuit*), doté de son propre SKU et éventuellement de son propre tarif d'achat et de vente.
  - Même un produit simple sans déclinaison possède automatiquement **une variante par défaut (`Standard`)**, afin que l'ensemble du futur moteur de stock, des codes-barres, des achats et des ventes manipule uniformément un `product_variant_id`.
- **Calcul de rentabilité préparé dès le catalogue** :
  - Chaque fiche produit (et chaque variante) distingue le **coût d'achat / coût de revient (`purchase_cost`)** et le **prix de vente (`selling_price` / `price`)** en DZD.
  - Pour les prestations de type **Service (`service`)**, il n'y a aucune variante ni mouvement de stock physique, mais `purchase_cost` représente le coût de la main-d'œuvre / prestation pour le calcul de marge.
- **Préservation du module `Orders`** :
  - Le module `Orders` (`OrderController`, table `orders`, statuts `available` / `sold`) est conservé intact et protégé contre toute suppression accidentelle de produits liés.

---

## 2. Stack technique & contraintes d'ingénierie

| Couche | Technologie / Règle |
|---|---|
| **Backend** | PHP `8.4.27`, Laravel `13.38.0` |
| **Base de données** | **PostgreSQL** en développement/production · **SQLite `:memory:`** pour les tests PHPUnit |
| **Portabilité SQL** | Aucune requête spécifique à un SGBD sans équivalent portable ou branche explicite par driver (`pgsql` vs `sqlite`) |
| **Précision monétaire** | Types `DECIMAL(12,2)` en base, aucun calcul financier flottant approximatif, arrondi centralisé dans `App\Support\Decimal` |
| **Frontend** | React `19.2`, TypeScript `5.7`, Inertia.js `v3`, Vite `8` (`vite-plus`) |
| **UI & Icônes** | Tailwind CSS `3.4` uniquement (**zéro style inline** `style={{...}}` autorisé), icônes **`lucide-react`** exclusivement |
| **Export tableur** | `maatwebsite/excel` `^4.0` (`PhpSpreadsheet` `5.12`) + streaming CSV UTF-8 BOM pour les gros volumes |
| **Tests automatisés** | Backend : **PHPUnit `12.5`** · Frontend : **Vitest `4.1`** + **React Testing Library** + `jsdom` |
| **Serveurs locaux** | Application : `http://127.0.0.1:8000` · Vite HMR : `http://[::1]:5173` |

---

## 3. Architecture de la base de données (implémentée)

### Diagramme relationnel actuel

```mermaid
erDiagram
    USERS ||--o{ PRODUCTS : "owns (user_id)"
    USERS ||--o{ ORDERS : "buys / sells"
    FAMILIES ||--o{ SUB_FAMILIES : "contains"
    FAMILIES ||--o{ PRODUCTS : "classifies"
    SUB_FAMILIES ||--o{ PRODUCTS : "refines"
    BRANDS ||--o{ PRODUCTS : "brands"
    UNITS ||--o{ PRODUCTS : "measures"
    PRODUCTS ||--o{ PRODUCT_VARIANTS : "declines into"
    PRODUCTS ||--o| ORDERS : "referenced in"
```

### Détail table par table

#### 3.1 `users`
- `id` (`bigint`, PK)
- `name` (`varchar(255)`)
- `email` (`varchar(255)`, `unique`)
- `password` (`varchar(255)`)
- `role` (`varchar`, défaut `'user'` — valeurs utilisées : `'admin'`, `'user'`)
- Colonnes d'authentification avancée : `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`, table associée `passkeys`
- `timestamps`

#### 3.2 `families`
- `id` (`bigint`, PK)
- `name` (`varchar(255)`)
- `timestamps`

#### 3.3 `sub_families`
- `id` (`bigint`, PK)
- `name` (`varchar(255)`)
- `family_id` (`foreignId` → `families.id`, **`restrictOnDelete()`**)
- `timestamps`
- **Contrainte d'unicité composite** : `UNIQUE (family_id, name)` (une même sous-famille ne peut pas être dupliquée dans la même famille, mais deux familles différentes peuvent avoir une sous-famille portant le même nom).

#### 3.4 `brands`
- `id` (`bigint`, PK)
- `name` (`varchar(255)`, **`unique`**)
- `is_active` (`boolean`, défaut `true`)
- `timestamps`

#### 3.5 `units`
- `id` (`bigint`, PK)
- `name` (`varchar(255)`, ex. `Pièce`, `Mètre`, `Kilogramme`, `Litre`, `Boîte`)
- `symbol` (`varchar(20)`, **`unique`**, ex. `pcs`, `m`, `kg`, `L`, `box`)
- `allows_decimal` (`boolean`, défaut `false` — `true` pour `m`, `kg`, `L` ; `false` pour `pcs`, `box`)
- `is_active` (`boolean`, défaut `true`)
- `timestamps`

#### 3.6 `products`
- `id` (`bigint`, PK)
- `user_id` (`foreignId` → `users.id`, nullable)
- `family_id` (`foreignId` → `families.id`, obligatoire)
- `sub_family_id` (`foreignId` → `sub_families.id`, nullable, **`restrictOnDelete()`**)
- `product_type` (`varchar(32)`, défaut `'simple'` — casté vers `App\Enums\ProductType`)
- `brand_id` (`foreignId` → `brands.id`, nullable, **`restrictOnDelete()`**)
- `unit_id` (`foreignId` → `units.id`, nullable, **`restrictOnDelete()`**)
- `name` (`varchar(255)`, obligatoire)
- `sku` (`varchar(100)`, nullable, **`unique`**)
- `model` (`varchar(255)`, nullable)
- `color` (`varchar(100)`, nullable)
- `purchase_cost` (`decimal(12,2)`, nullable — coût d'achat ou coût de prestation en DZD)
- `selling_price` (`decimal(12,2)`, nullable — prix de vente commercial en DZD)
- `price` (`decimal(12,2)`, nullable — tarif d'annonce / vente en DZD)
- `image_link` (`text`, nullable)
- `description` (`text`, nullable, max 5000 caractères côté validation)
- `status` (`varchar`, `'available'` ou `'sold'`)
- `is_active` (`boolean`, défaut `true` — actif au catalogue ou archivé)
- `timestamps`

#### 3.7 `product_variants`
- `id` (`bigint`, PK)
- `product_id` (`foreignId` → `products.id`, **`cascadeOnDelete()`**, indexé sur `product_id`)
- `name` (`varchar(255)`, obligatoire, ex. `Standard`, `M2 / 16 Go / 512 Go · Minuit`, `1.5 mm² · Rouge`)
- `sku` (`varchar(100)`, nullable, **`unique`**)
- `color` (`varchar(100)`, nullable)
- `size` (`varchar(100)`, nullable — taille, capacité, section, puissance…)
- `purchase_cost` (`decimal(12,2)`, nullable — hérite du produit parent si `null`)
- `selling_price` (`decimal(12,2)`, nullable — hérite du produit parent si `null`)
- `is_active` (`boolean`, défaut `true`)
- `is_default` (`boolean`, défaut `false`)
- `timestamps`
- `deleted_at` (`timestamp`, nullable — **Soft Deletes**)
- **Index unique partiel multi-SGBD (PostgreSQL & SQLite)** :
  `CREATE UNIQUE INDEX product_variants_one_default_per_product ON product_variants (product_id) WHERE is_default = true AND deleted_at IS NULL`
  → Garantit au niveau moteur SQL qu'un produit ne peut jamais avoir plus d'une variante par défaut active.

#### 3.8 `orders`
- `id` (`bigint`, PK)
- `buyer_id` (`foreignId` → `users.id`)
- `seller_id` (`foreignId` → `users.id`)
- `product_id` (`foreignId` → `products.id`, `unique`)
- `product_name` (`varchar(255)` — snapshot historique du nom au moment de la commande)
- `price` (`decimal(12,2)` — snapshot historique du tarif)
- `status` (`varchar`, ex. `'pending'`)
- `timestamps`

---

## 4. Fonctionnalités implémentées (détail exhaustif)

### 4.1 Authentification, rôles et autorisations
- **Rôles utilisateurs** :
  - `admin` : accès complet à tous les produits, toutes les variantes, actions groupées sur tout le catalogue et droit exclusif d'export Excel.
  - `user` : peut créer des produits et modifier/supprimer uniquement les produits et variantes dont il est propriétaire (`product.user_id === user.id`).
- **Policies & Gates Laravel** :
  - `App\Policies\ProductVariantPolicy` : contrôle les actions `create`, `update`, `delete` sur les variantes (admin ou propriétaire du produit parent ; renvoie `403 Forbidden` aux autres utilisateurs).
  - Gate `export-products` (définie dans `AppServiceProvider`) : réservée strictement au rôle `admin` (`403` pour un utilisateur standard, et masquage automatique du bouton dans React via la prop `can.export`).

---

### 4.2 Layout applicatif & ergonomie (`StockLayout.tsx`)
- **Sidebar latérale fixe sur grand écran** et **menu tiroir (drawer) responsive sur mobile** avec fermeture au clic extérieur.
- Navigation directe entre les sections du catalogue :
  - `Produits` (`/products`)
  - `Sous-familles` (`/sub-families`)
  - `Marques` (`/brands`)
  - `Unités` (`/units`)
  - `Commandes` (`/orders`)
- Affichage de l'utilisateur connecté (initiales, nom, email, badge rôle) et bouton de déconnexion sécurisé (`POST /logout`).
- Partage global des messages flash Inertia (`flash.success`, `flash.error`, `flash.bulkReport`) dans `HandleInertiaRequests`.

---

### 4.3 Référentiels de classification

1. **Familles (`FamilyController`, `Families/Create.tsx`)** :
   - Création de familles principales de produits.
2. **Sous-familles (`SubFamilyController`, `SubFamilies/{Index,Create,Edit}.tsx`)** :
   - CRUD complet rattaché à une famille parente.
   - Protection par clé étrangère `restrictOnDelete()` en base.
3. **Marques (`BrandController`, `Brands/{Index,Create,Edit}.tsx`)** :
   - CRUD complet avec statut `is_active` et compteur du nombre de produits liés (`withCount('products')`).
   - Nettoyage `trim()` du nom et unicité stricte (ignorant la marque courante en édition).
   - **Protection à la suppression** : impossible de supprimer une marque rattachée à au moins un produit (message d'erreur explicite).
   - Dans le formulaire produit, seules les marques actives sont proposées (sauf si le produit édité utilise déjà une marque désactivée entre-temps, qui reste alors sélectionnable pour ne pas casser l'édition).
4. **Unités de mesure (`UnitController`, `UnitSeeder`, `Units/{Index,Create,Edit}.tsx`)** :
   - 5 unités standards pré-initialisées par `UnitSeeder` :
     - `Pièce` (`pcs`, entier)
     - `Mètre` (`m`, décimal autorisé)
     - `Kilogramme` (`kg`, décimal autorisé)
     - `Litre` (`L`, décimal autorisé)
     - `Boîte` (`box`, entier)
   - CRUD complet avec unicité du `symbol`, indicateur `allows_decimal` (préparant les quantités `decimal(15,3)` de la Phase 2) et **protection à la suppression** si des produits l'utilisent.

---

### 4.4 Catalogue Produits & Types de produits (`ProductType`)

#### Les 5 types de gestion (`App\Enums\ProductType`)
| Valeur | Libellé français | Comportement métier |
|---|---|---|
| `simple` | Produit simple (quantité) | Suivi standard à l'unité ou à la boîte, variantes supportées |
| `bulk` | Vrac / mesuré (m, kg, L) | Quantités fractionnaires (`m`, `kg`, `L`), variantes supportées |
| `batch` | Suivi par lot / expiration (FEFO) | Préparé pour le suivi par lot et date de péremption (First Expired, First Out) |
| `serialized` | Sérialisé (N° série / IMEI) | Préparé pour le suivi unitaire par numéro de série / IMEI |
| `service` | Service / prestation virtuelle | **Aucun stock physique, aucune variante de stock**, `purchase_cost` = coût de revient de la prestation |

#### Formulaire produit unifié (`ProductForm.tsx`, `Products/Create.tsx`, `Products/Edit.tsx`)
- **Cascade dynamique Famille → Sous-famille** :
  - Côté React : changer de famille filtre instantanément la liste des sous-familles et réinitialise une sous-famille devenue incohérente.
  - Côté Laravel (`ProductController::validateProduct`) : validation `Rule::exists('sub_families', 'id')` vérifiant que la sous-famille appartient bien à `family_id`, avec garde `whereRaw('1 = 0')` si `family_id` est non numérique (évitant toute erreur de cast `bigint` sur PostgreSQL).
- **Normalisation & unicité croisée du SKU** :
  - Un SKU composé uniquement d'espaces est converti en `null` avant validation.
  - Le SKU d'un produit ne peut égaler ni le `products.sku` d'un autre produit, ni le `product_variants.sku` d'une autre variante.
- **Aperçu d'image** en édition lorsque `image_link` est renseigné.

---

### 4.5 Gestion des Variantes de produits (`product_variants` — Module 1.1)

1. **Création automatique & Backfill sans perte** :
   - `ProductObserver::created()` crée automatiquement une variante `Standard` (`is_default = true`) pour tout nouveau produit dont le type n'est pas `service`, en copiant `sku`, `color` et `is_active`.
   - Si un produit existant de type `service` est reclassé vers un type stockable, `ProductObserver::updated()` lui crée automatiquement sa variante par défaut.
   - La migration `2026_12_01_124200_backfill_default_product_variants` peuple la variante par défaut pour tous les produits préexistants par lots de 200 (`chunkById`) et dispose d'un `down()` réversible sans perte sur `products`.
2. **Synchronisation bidirectionnelle du SKU par défaut** :
   - Modifier `products.sku` met automatiquement à jour `defaultVariant.sku` via `saveQuietly()`.
   - Modifier le SKU de la variante par défaut dans `ProductVariantController::update()` met automatiquement à jour `products.sku` dans la même transaction DB.
3. **Unicité croisée complète des SKU** :
   - Une variante non-défaut ne peut utiliser ni le SKU d'une autre variante, ni le SKU d'aucun produit (y compris le sien, déjà réservé à la variante par défaut).
4. **Héritage des prix en DZD** :
   - `ProductVariant::effectivePurchaseCost()` retourne le `purchase_cost` de la variante s'il est défini, sinon celui du produit parent.
   - `ProductVariant::effectiveSellingPrice()` retourne le `selling_price` de la variante s'il est défini, sinon `selling_price` (ou `price`) du produit parent.
   - L'interface affiche clairement la mention `(hérité)` lorsqu'une variante utilise le tarif parent.
5. **Protection à la suppression & Soft Delete** :
   - La variante par défaut (`is_default = true`) ne peut jamais être supprimée (bouton désactivé dans l'UI + rejet serveur).
   - Point d'extension `ProductVariant::isReferenced()` / `canBeDeleted()` déjà en place pour bloquer la suppression dès qu'une variante aura des mouvements de stock ou documents commerciaux en Phase 2+.
   - Toute suppression autorisée effectue un **Soft Delete** (`deleted_at`).
6. **Interface dans `Products/Edit.tsx` (`ProductVariantsSection.tsx`) & badge dans `Products/Index.tsx`** :
   - Ajout, modification inline, activation/désactivation en un clic et suppression protégée.
   - Pour les produits `service` : affichage d'un bandeau explicatif dédié à la place du formulaire de variantes.
   - Sur la liste des produits : badge `X variantes` dès qu'un produit possède plusieurs déclinaisons.

---

### 4.6 Moteur `DataTable` générique Backend & Frontend (Module 1.3)

Conçu comme une brique d'infrastructure réutilisable pour tous les futurs tableaux de l'ERP (mouvements de stock, lots, fournisseurs, clients, factures d'achat et de vente).

#### A. Architecture Backend (`app/DataTable/`)
1. **Déclaration par liste blanche stricte (`Column.php` & `DataTableResource.php`)** :
   - Types supportés : `text`, `numeric`, `boolean`, `date`.
   - Support des colonnes calculées SQL définies côté serveur (`expression()`, ex. `COALESCE(products.selling_price, products.price)`) et des colonnes de relations (`relation('family', 'name')`, `relation('unit', 'symbol')`, `relation('brand', 'name')` via `whereHas` / `doesntHave`).
   - Validation stricte du format des clés de colonnes (`/^[a-z][a-z0-9_]*$/`).
2. **Validation & Rejet HTTP 422 (`QueryFilter.php` & `InvalidDataTableQuery.php`)** :
   - Toute colonne inconnue ou non filtrable, tout opérateur inconnu ou incompatible avec le type de la colonne (ex. `contains` sur un nombre ou `gt` sur du texte), toute valeur mal typée (date invalide, nombre non numérique), tout tri non autorisé ou tout `per_page` hors liste renvoie immédiatement un **code HTTP 422** (en JSON ou Inertia). Rien provenant de l'utilisateur n'est jamais interpolé dans le SQL.
3. **Opérateurs supportés par type** :
   - **Texte (`text`)** : `contains` (**recherche multi-mots automatique en `ET`** : taper `MacBook Air` cherche `%MacBook%` ET `%Air%`), `not_contains` (inclut aussi les lignes `NULL`), `starts_with`, `ends_with`, `is_null`, `not_null`.
   - **Numérique (`numeric`) & Date (`date`)** : `eq`, `neq`, `gt`, `lt`, `gte`, `lte`, `is_null`, `not_null` (possibilité de combiner 2 bornes en `ET` sur la même colonne pour créer une tranche).
   - **Booléen (`boolean`)** : `eq`, `is_null`, `not_null`.
   - Rétrocompatibilité conservée pour les alias `equals` → `eq`, `not_equals` → `neq`, `is_not_null` → `not_null` et le format JSON stringifié.
4. **Insensibilité à la casse & échappement des jokers SQL (`%`, `_`, `\`)** :
   - Sur **PostgreSQL** : utilisation native de `ILIKE` / `NOT ILIKE` avec `ESCAPE '\'`.
   - Sur **SQLite** : enregistrement à la volée d'une fonction Unicode `dt_lower` (`mb_strtolower` UTF-8) pour gérer les caractères accentués français (`É` = `é`, `À` = `à`) exactement comme PostgreSQL, avec `ESCAPE '\'`.
   - Les caractères `%`, `_` et `\` saisis par l'utilisateur sont systématiquement échappés (`100%` cherche littéralement le texte `100%`).
5. **Tri déterministe & Pagination serveur stricte (`config/datatable.php`)** :
   - Tri ascendant / descendant avec `NULLS LAST` + **tie-breaker déterministe** sur la clé primaire (`ORDER BY ... id DESC`) garantissant l'absence de doublons ou de sauts entre pages et lors des exports par chunks.
   - `per_page` restreint à `[10, 25, 50, 100]`, défaut `25`.
   - Si l'utilisateur demande une `page` supérieure à `lastPage`, le serveur ramène automatiquement à la dernière page existante.
6. **Agrégats déclaratifs calculés 100 % en SQL (`DataTable.php`)** :
   - Fonctions supportées : `sum`, `count`, `avg`, `min`, `max`.
   - Trois niveaux calculés en SQL (jamais additionnés côté client JavaScript) :
     1. **Total de la page** (`aggregates.page`) : sur les IDs affichés dans la page courante.
     2. **Total global filtré** (`aggregates.global`) : une seule requête SQL `SELECT SUM(...), COUNT(...)` sur l'ensemble du jeu filtré toutes pages confondues.
     3. **Total de la sélection** (`GET /products/aggregates` → `selectionAggregates()`) : calcul SQL exact sur les lignes cochées par l'utilisateur, même réparties sur plusieurs pages (ou sur `all = true` moins `excluded_ids`).
7. **Export Excel & Streaming gros volumes (`DataTableExporter.php` & `DataTableSheetExport.php`)** :
   - Protégé par la Gate `export-products` (`admin` uniquement).
   - Respecte les filtres actifs (colonnes + statiques), l'ordre de tri, les **colonnes visibles choisies par l'utilisateur** (`columns[]` validées contre la liste blanche) et la **sélection éventuelle** (`ids[]` ou `all=1` + `excluded_ids[]`).
   - En dessous ou égal au seuil configurable `DATATABLE_EXPORT_STREAM_THRESHOLD` (`5000` par défaut) : génère un vrai fichier **`.xlsx`** via `maatwebsite/excel` (`FromQuery`, `WithHeadings`, `WithMapping`, `WithCustomChunkSize`, `ShouldAutoSize`) avec en-tête `X-Export-Mode: excel`.
   - Au-delà du seuil : bascule automatiquement en **streaming par blocs (`StreamedResponse`)** au format CSV UTF-8 avec BOM Excel (`;`) et en-tête `X-Export-Mode: streamed`, garantissant une empreinte mémoire constante.
8. **Actions groupées sécurisées (`BulkActionRunner.php`)** :
   - Accepte soit une liste explicite `ids[]`, soit `all = true` (auquel cas le serveur recalcule la requête filtrée sans faire confiance au client, en excluant éventuellement `excluded_ids[]`).
   - Capture préalable des IDs cibles avant mutation pour éviter tout décalage de pagination pendant la suppression ou la modification.
   - Vérification **ligne par ligne** des permissions (`admin` ou propriétaire) et des règles métier :
     - `activate` : rend le produit actif au catalogue (`is_active = true`).
     - `deactivate` : archive le produit (`is_active = false`).
     - `delete` : **refuse ligne par ligne tout produit lié à une commande (`orders`)** afin de préserver l'intégrité historique, et supprime uniquement les produits libres autorisés.
   - Retourne un rapport complet `{ action, total, succeeded, refused, refused_rows: [{ id, label, reason }] }`.

#### B. Architecture Frontend (`resources/js/components/DataTable/`)
1. **Hook `useDataTable.ts`** :
   - Synchronisation complète avec l'URL (liens partageables) en forçant `queryStringArrayFormat: 'indices'` (`?filters[0][column]=...`) pour une compatibilité totale avec `parse_str` de PHP.
   - **Debounce de 350 ms** sur la saisie texte et numérique ; **application immédiate (0 ms)** sur les listes déroulantes, cases, dates, opérateurs sans valeur (`Est vide` / `Non vide`) et lors de l'appui sur la touche **`Entrée`**.
   - Sélectionner un opérateur nécessitant une valeur tant que le champ valeur est vide affiche le champ de saisie sans déclencher de requête réseau inutile.
   - **Annulation & protection anti-réponse périmée** : chaque nouvelle requête annule immédiatement le `CancelToken` Inertia en vol ET incrémente un compteur monotone (`requestSeqRef`), garantissant qu'aucune réponse ancienne ne peut écraser un résultat plus récent.
   - **Retour automatique à la page 1** dès qu'un filtre, un tri ou `per_page` change.
2. **Composants UI modulaires (Tailwind CSS + `lucide-react`, zéro style inline)** :
   - `DataTable.tsx` : en-têtes cliquables pour le tri (`asc`/`desc`), indicateur de chargement non destructif (« Mise à jour des résultats… » conservant les lignes affichées, le focus et le scroll), clic sur bouton `⋮` **et clic droit (`onContextMenu`)** sur chaque ligne pour ouvrir le menu contextuel filtré selon les droits, ligne de détails dépliable.
   - `DataTableFilters.tsx` : filtres typés sous chaque colonne, sans doublon ; bouton **« + Ajouter une borne (ET) »** affiché uniquement sur les colonnes `numeric` et `date` pour créer des tranches ; badges récapitulatifs des filtres actifs, compteur et bouton « Réinitialiser ».
   - `DataTableColumnToggle.tsx` : bouton œil (`Eye`) permettant d'afficher/masquer les colonnes (empêchant de masquer la toute dernière colonne visible), mémorisé dans `localStorage` par table et par utilisateur (`datatable:columns:{table}:{userId}`).
   - `DataTableBulkBar.tsx` : sélection de la page, sélection conservée en changeant de page, bouton **« Sélectionner tous les Z résultats filtrés »**, modale de confirmation avant exécution et bannière de rapport détaillant les lignes réussies et les motifs de refus.
   - `DataTableSummary.tsx` : pied de tableau affichant **Total sélection (N)** (dès qu'au moins une ligne est cochée, via `/products/aggregates` avec `AbortController`), **Total de la page** et **Total global (filtré)**.
   - `DataTablePagination.tsx` : affichage `X–Y sur Z`, sélecteur `10 / 25 / 50 / 100` lignes par page, champ de saut direct à une page et boutons Première / Précédente / Suivante / Dernière.
   - `DataTableExportButton.tsx` : génération dynamique du lien d'export Excel incluant filtres, tri, colonnes visibles et sélection.

---

### 4.7 Module Commandes & Activités directes (`Orders`)
- Contrôleur `OrderController` (`store`, `index`) et page `Orders/Index.tsx`.
- Transaction atomique `DB::transaction` avec verrouillage pessimiste `lockForUpdate()` sur le produit :
  - Interdit d'acheter sa propre annonce.
  - Vérifie la disponibilité (`status === 'available'`) et la présence d'un tarif.
  - Enregistre le snapshot (`product_name`, `price`, `buyer_id`, `seller_id`, `status = 'pending'`) et passe le produit à `'sold'`.
- Double pagination indépendante sur `Orders/Index` (`purchases_page` pour *Mes achats*, `sales_page` pour *Mes ventes*).

---

### 4.8 Jeu de données réaliste (`InventoryCatalogSeeder`)
- Préserve intégralement les comptes utilisateurs et sessions existants.
- Initialise proprement en une transaction :
  - **5 unités** (`pcs`, `m`, `kg`, `L`, `box`).
  - **22 marques** professionnelles (`Apple`, `Samsung`, `Lenovo`, `HP`, `Dell`, `Asus`, `Acer`, `Logitech`, `Xiaomi`, `Sony`, `Canon`, `Epson`, `TP-Link`, `Hikvision`, `APC`, `Kingston`, `Seagate`, `Condor`, `Iris`, `Schneider`, `Legrand`, `Bosch`).
  - **8 familles** et **22 sous-familles** cohérentes (*Informatique*, *Téléphonie & Tablettes*, *Réseau & Sécurité*, *Impression & Bureautique*, *Électricité & Câblage*, *Électroménager*, *Consommables & Fluides*, *Prestations & Services*).
  - **176 produits parents généraux** couvrant les 5 `ProductType` (`simple`, `bulk` au mètre/kg/litre, `batch` en boîtes/flacons, `serialized` IT/électroménager, et `10` prestations `service`), avec **0 champ vide** sur `sku`, `unit_id`, `purchase_cost` et `selling_price` en DZD.
  - **281 variantes structurées** avec leurs propres SKU, tailles/capacités, couleurs et tarifs DZD (76 produits multi-variantes, 90 produits mono-variante `Standard`, 10 services sans variante).

---

## 5. Routes & Endpoints de l'application

| Méthode | URI | Nom de route | Contrôleur / Action | Accès |
|---|---|---|---|---|
| `GET` | `/` | — | Page d'accueil `Welcome` | Public |
| `GET` | `/dashboard` | `dashboard` | `Dashboard` | `auth`, `verified` |
| `GET` | `/products` | `products.index` | `ProductController@index` (DataTable) | `auth` |
| `GET` | `/products/create` | `products.create` | `ProductController@create` | `auth` (`admin`/`user`) |
| `POST` | `/products` | `products.store` | `ProductController@store` | `auth` (`admin`/`user`) |
| `GET` | `/products/{product}/edit` | `products.edit` | `ProductController@edit` | `auth` (admin / propriétaire) |
| `PUT` | `/products/{product}` | `products.update` | `ProductController@update` | `auth` (admin / propriétaire) |
| `DELETE` | `/products/{product}` | `products.destroy` | `ProductController@destroy` | `auth` (admin / propriétaire) |
| `GET` | `/products/export` | `products.export` | `ProductController@export` | `auth` + Gate `export-products` (`admin`) |
| `GET` | `/products/aggregates` | `products.aggregates` | `ProductController@selectionAggregates` | `auth` |
| `POST` | `/products/bulk` | `products.bulk` | `ProductController@bulk` | `auth` (droits vérifiés ligne par ligne) |
| `POST` | `/products/{product}/variants` | `products.variants.store` | `ProductVariantController@store` | `auth` + `ProductVariantPolicy` |
| `PUT` | `/products/{product}/variants/{variant}` | `products.variants.update` | `ProductVariantController@update` | `auth` + `ProductVariantPolicy` |
| `DELETE` | `/products/{product}/variants/{variant}` | `products.variants.destroy` | `ProductVariantController@destroy` | `auth` + `ProductVariantPolicy` |
| `GET/POST` | `/families/create`, `/families` | `families.*` | `FamilyController` | `auth` |
| `RESOURCE` | `/sub-families` | `sub-families.*` | `SubFamilyController` | `auth` |
| `RESOURCE` | `/brands` (sauf `show`) | `brands.*` | `BrandController` | `auth` |
| `RESOURCE` | `/units` (sauf `show`) | `units.*` | `UnitController` | `auth` |
| `POST` | `/products/{product}/buy` | `orders.store` | `OrderController@store` | `auth` |
| `GET` | `/orders` | `orders.index` | `OrderController@index` | `auth` |
| `GET` | `/datatable-test` | `datatable.test` | Démo bac à sable `DataTableTest` | `auth` |

---

## 6. Couverture de tests automatisés

### Tests Backend PHPUnit (42 tests Catalogue/Variantes/DataTable — 485 assertions — 100 % verts)
1. **`tests/Feature/ProductFamilySubFamilyTest.php`** : création et mise à jour de produits avec famille/sous-famille, rejet d'une sous-famille appartenant à une autre famille, filtrage par famille/sous-famille.
2. **`tests/Feature/CatalogBrandsUnitsTest.php`** : CRUD Marques et Unités, unicité, seeding des 5 unités, protection contre la suppression d'une marque ou unité liée à un produit.
3. **`tests/Feature/ProductFilterSortTest.php`** : filtres combinés (classification, marque, unité, plage de prix DZD, statut actif, recherche globale) et tris.
4. **`tests/Feature/ProductVariantTest.php`** (8 tests) : création automatique de la variante par défaut, synchronisation bidirectionnelle du SKU, blocage sur produit `service`, CRUD + Soft Delete + interdiction de supprimer la variante par défaut, unicité croisée des SKU `products` ↔ `product_variants`, recherche par SKU de variante, autorisations Policy (`admin` / propriétaire / `403`), réversibilité du backfill.
5. **`tests/Feature/DataTable/ProductsDataTableTest.php`** (14 tests) : tous les opérateurs (`text` y compris multi-mots, `numeric`, `boolean`, `date`), filtrage sur relations `whereHas`, échappement de `%` et `_`, combinaison `ET` inter/intra-colonnes, rétrocompatibilité alias/JSON, rejets stricts `422` (tentatives d'injection SQL, mauvais types, tri/page/`per_page` invalides), clamping de `page`, tri générique `asc`/`desc`, cohérence mathématique des agrégats SQL page vs global sur plusieurs pages, et agrégats SQL sur sélection (`/products/aggregates`).
6. **`tests/Feature/DataTable/ProductsExportBulkTest.php`** (5 tests) : Gate `export-products` réservée aux admins, export `.xlsx` fidèle aux filtres/tri/colonnes/sélection, bascule automatique en streaming CSV au-delà du seuil, actions groupées par IDs avec protection des commandes `orders`, actions groupées sur « tous les résultats filtrés » recalculés côté serveur.

### Tests Frontend Vitest (6 tests — 100 % verts)
- **`resources/js/components/DataTable/__tests__/DataTable.test.tsx`** :
  1. Debounce de 350 ms sur texte/nombre, envoi immédiat sur touche `Entrée` et sur filtres date/booléen.
  2. Annulation du `CancelToken` de la requête en vol et rejet strict des réponses périmées arrivant dans le désordre.
  3. Retour automatique à la page 1 lors d'un changement de filtre, de tri ou de `per_page`.
  4. Conservation de la sélection d'une page à l'autre + mode « sélectionner tous les résultats » avec exclusions.
  5. Affichage des lignes de synthèse, mémorisation de la visibilité des colonnes par utilisateur dans `localStorage`, et ouverture du menu contextuel filtré par permissions au clic droit.
  6. Sérialisation d'URL au format `indices` (`?filters[0][column]=...`) compatible avec PHP `parse_str`.

---

## 7. Règles d'architecture verrouillées & Feuille de route (suite du projet)

### Décisions transverses obligatoires pour toutes les prochaines phases
1. **Rattachement du stock à la variante (`product_variant_id`)** : tout code de stock, code-barres, lot, numéro de série, ligne d'achat et ligne de vente pointe sur `product_variant_id`.
2. **Quantités décimales** : toutes les colonnes de quantités de stock seront en **`DECIMAL(15,3)`** pour supporter le vrac (`m`, `kg`, `L`).
3. **Grand livre de stock immuable** : `stock_movements` est la source unique de vérité (*append-only*, jamais modifié ni supprimé). `stock_balances` est un cache dérivé mis à jour uniquement par `StockService` dans une transaction DB avec verrouillage `lockForUpdate()`.
4. **Valorisation des stocks** : Coût Moyen Pondéré (CMP / PMP) calculé par variante et par entrepôt.
5. **Cycle de vie des documents commerciaux** : états `draft → validated → cancelled`, immuables après validation, annulation uniquement par mouvements inverses, numérotation séquentielle annuelle sans trou par type de document. Les brouillons (`draft`) et les produits `service` ne génèrent jamais de mouvement physique.
6. **Extensibilité fiscale algérienne** : ne jamais coder de taux ou montants en dur afin de permettre l'ajout ultérieur de la TVA (9 % / 19 %) et du timbre fiscal sur espèces.

### Prochaines étapes de développement

- **Module 1.2 — Codes-barres (`product_barcodes`)** *(prochaine étape immédiate)* :
  - Table `product_barcodes` rattachée à `product_variant_id` (`code` unique globalement, `type` enum `ean13` / `code128`, `is_primary` obligatoire par variante, `is_internal`).
  - Classe dédiée de validation unitaire (clé de contrôle EAN-13 modulo 10, jeu ASCII valide et longueur bornée pour Code 128).
  - Génération de codes internes par séquence/compteur en base (`INT-...` en Code 128 par défaut, `20...` + clé en EAN-13 en option), toujours marqués `is_internal = true` avec libellé explicite **« Code interne »** (jamais présentés comme des codes GS1 officiels).
  - Champ de saisie/scan compatible douchette USB (mode clavier + validation par `Entrée`) retrouvant instantanément la variante/produit correspondant.
  - Import CSV de codes-barres existants avec rapport d'erreurs ligne par ligne (clé EAN invalide, doublon, variante introuvable).
  - Page d'impression d'étiquettes CSS `@media print` avec rendu vectoriel **SVG** via `picqer/php-barcode-generator`.
- **Phase 2 — Entrepôts & Moteur de Stock** :
  - `warehouses`, `stock_balances`, `stock_movements`, transferts inter-entrepôts, réservations, interdiction de stock négatif sauf autorisation explicite.
  - Gestion des lots / dates d'expiration (`stock_lots`) avec allocation automatique **FEFO**.
  - Suivi individuel des numéros de série / IMEI (`stock_serials`) pour les produits `serialized`.
  - Inventaires physiques (`inventory_counts`).
- **Phase 3 — Tiers, Achats & Ventes Commerciales** :
  - Fiches Fournisseurs & Clients, historiques, règlements et suivi des soldes / créances / dettes.
  - Achats (bons/factures, remises, frais d'approche, réceptions partielles ou totales → entrée en stock + recalcul CMP, paiements fournisseurs).
  - Ventes commerciales (séparées de `orders` : documents multi-lignes, scan code-barres, allocation FEFO, sélection N° série, sortie de stock atomique, paiements clients et retours).
- **Phase 4 — Coûts, Rentabilité & Tableau de Bord** :
  - Charges d'exploitation, main-d'œuvre, sous-traitance, pertes/casses distinctes des dépenses financières réelles.
  - Calcul de marge nette (incluant le `purchase_cost` des prestations `service`), alertes de stock bas et de péremption, statistiques et rapports exportables.
