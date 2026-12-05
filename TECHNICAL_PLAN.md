# Technical Plan — Tier List Dessins Animés (1980–2000, FR/RU) en mode Party

**Statut** : `APPROVED_BY_USER`
**Rôle** : Technical Planning  
**Date** : 2026-12-05 (révision 3 — rebase sur l'état réel du dépôt)
**Référence cadrage** : [BUSINESS_REQUIREMENTS.md](BUSINESS_REQUIREMENTS.md) (`VALIDATED_BY_USER`, 2026-12-05 : 25 titres approuvés, `BR-04` confirmé `S=5..D=1` arrondi au plus proche)
**Commit de référence** : `c377fee051b44a67edcb203122f6a1b7719554ba` (implémentation `TECH-001..TECH-007`)

> ⚠️ **Plan révisé nécessitant une approbation explicite de l'utilisateur avant tout développement supplémentaire.**
> Cette révision est **incrémentale** : les tâches originales `TECH-001..TECH-007` sont **réalisées et validées dans le dépôt** (commit `c377fee`) ; le plan ne prévoit **aucune réinitialisation** et ne replanifie que le delta du périmètre validé :
> (1) table en temps réel des choix individuels (`FR-08`), (2) images réelles uniquement sous licence vérifiable autorisant la redistribution, avec traçabilité source/licence (`FR-09`, `BR-07`).
> Aucune image réelle n'a été téléchargée ni vérifiée à ce stade ; le plan n'en revendique aucune.

---

## 1. État initial constaté (Preuves — commit `c377fee`)
- **Dépôt** : application Symfony **implémentée** (contrairement à la révision 2 qui décrivait un squelette absent — constat corrigé).
  - `composer.json` : `symfony/framework-bundle` **`7.4.*`** (version installée **7.4.25**), `doctrine/orm ^3.8`, `doctrine/doctrine-migrations-bundle ^3.7`, `symfony/asset-mapper`, `symfony/translation`, `symfony/security-csrf`, `symfony/validator`, `monolog`, `php >= 8.2`.
  - Entités présentes : `src/Entity/Cartoon.php`, `PartySession.php`, `Participant.php`, `Vote.php` + 4 repositories.
  - Contrôleurs présents : `HomeController`, `PartyHostController`, `PartyPlayController`, `PartyApiController`.
  - Services présents : `TierCalculator`, `PartyCodeGenerator`, `CartoonCatalogSeeder`, `SeedCartoonsCommand`, `LocaleSubscriber`.
  - **Migration appliquée** : `migrations/Version20261204221227.php` — crée le schéma initial (4 tables, contrainte d'unicité vote) **sans** colonnes de provenance.
  - **`Cartoon` actuel** : `slug`, `titleFr`, `titleRu`, `releaseYear`, `imagePath`, `genericUrl`, `sortOrder` — **pas de `imageSourceUrl` ni `imageLicense`**.
  - **API `/api/party/{code}/state`** (src/Controller/PartyApiController.php:24) : expose `participants` (pseudonymes uniquement, **sans tiers individuels**), `voteCount`, `hasVoted`/`myVote` du demandeur, `roundResult`, `board`. **Le tableau par participant et par tier (`FR-08`) n'existe pas encore** ; l'endpoint n'exige pas encore de token de session.
  - **Vote immuable (`BR-05`) déjà implémenté** : `POST /api/party/{code}/vote` rejette un second vote du même participant/cartoon par `409 Conflict` (PartyApiController.php:165-167) ; unicité DB en dernier recours.
  - Assets : 25 vignettes **placeholder SVG** dans `public/images/cartoons/`, `assets/js`, `assets/styles`, templates `party/host|play|results.html.twig` (**pas de fragment `votes_table`**), traductions FR/RU.
  - Tests présents : `tests/Unit/TierCalculatorTest.php`, `tests/Unit/PartyCodeGeneratorTest.php`, `tests/Functional/PartyFlowTest.php`. **Absents** : tests d'autorisation/exposition de la table des votes, test du builder de table.
- **Environnement local** : PHP 8.3.28 (Laragon), Composer 2.8.4.
- **Contraintes Hostinger confirmées** (cf. [deployment/hostinger-shared-hosting.md](deployment/hostinger-shared-hosting.md)) : PHP **8.3.37**, MariaDB **11.8.9**, document root `public_html/` ; application placée hors document root (`../mandarin_app/`), seul le contenu de `public/` déposé dans `public_html/`.
- **Imagère (constat explicite)** : **aucune source d'image ni licence vérifiée** pour les 25 œuvres ; seuls les placeholders SVG existent et doivent être conservés par défaut.

---

## 2. Approche technique justifiée (delta)
- **Stack conservée** (approuvée et déjà en production de code) : Symfony 7.4, Twig + AssetMapper, Doctrine ORM/Migrations, Translation FR/RU, polling HTTP JSON (~2 s) vers `/api/party/{code}/state` — pas de WebSocket/Mercure, compatible mutualisé Hostinger.
- **`FR-08` — table des votes en direct** : extension **incrémentale** de l'endpoint `state` existant : ajout d'une structure `votesTable` (par participant du tour courant : `tier` ou `not_voted`) construite par un service dédié `VotesTableViewBuilder`. Le mécanisme de polling existant (`party.js`) restitue la table à chaque cycle (~2 s) ; l'émetteur voit déjà son vote instantanément (`hasVoted`/`myVote`). Aucune nouvelle dépendance.
- **Autorisation de l'endpoint `state` (nouvelle exigence)** : l'endpoint est aujourd'hui public ; il devra exiger un **token de session valide** (participant rattaché à la session ou hôte) avant de diffuser `votesTable` — sans casser les écrans existants (hôte et joueurs possèdent déjà leur token en session Symfony).
- **`FR-09` / `BR-07` — images** : règle inchangée — **placeholder SVG existant par défaut pour les 25 œuvres** ; image réelle uniquement si licence **vérifiée autorisant explicitement la redistribution**, avec source/licence tracés. Aucun téléchargement pendant la planification ; vérification œuvre par œuvre = tâche de développement dédiée (`TECH-011`).
- **Migration incrémentale** : ajout des colonnes de provenance par une **nouvelle migration réversible** ; la migration appliquée `Version20261204221227` n'est **jamais modifiée ni réécrite**.

---

## 3. Architecture cible — fichiers concernés (delta uniquement)
```text
migrations/
  Version20261205*.php      # NOUVELLE migration réversible : image_source_url, image_license (cartoon)
src/
  Entity/Cartoon.php        # + imageSourceUrl (string 500, nullable), imageLicense (string 255, nullable)
  Service/
    VotesTableViewBuilder.php   # NOUVEAU : table {nickname, tier|"not_voted"} du tour courant
  Controller/PartyApiController.php
    # state : + votesTable, + contrôle d'accès par token de session, + Cache-Control: no-store
templates/party/
  play.html.twig / host.html.twig   # intégration de la table en direct (FR-08)
  _votes_table.html.twig            # NOUVEAU fragment (rendu serveur ou client)
  _image_credit.html.twig           # NOUVEAU : badge « placeholder » ou crédit licence selon imageLicense
translations/
  messages.fr.yaml / messages.ru.yaml  # + libellés table, « n'a pas encore voté », crédits
assets/js/party.js                  # rendu de votesTable au polling (aucune logique de vote modifiée)
docs/
  IMAGE_PROVENANCE.md               # NOUVEAU manifest : placeholder | source + licence + preuve + date
tests/
  Unit/VotesTableViewBuilderTest.php      # NOUVEAU
  Functional/VotesTableAccessTest.php     # NOUVEAU : autorisation + exposition FR-08
```
Fichiers **explicitement non modifiés** : `migrations/Version20261204221227.php`, les 25 SVG placeholders (hors intégration future d'images vérifiées), la logique du POST `/vote`.

---

## 4. Modèle de données et migrations (avec Rollback)

### Schéma existant (inchangé, commit `c377fee`)
- `Cartoon` : `id`, `slug` (unique), `titleFr`, `titleRu`, `releaseYear`, `imagePath`, `genericUrl`, `sortOrder`.
- `PartySession` : `code` (unique), `hostToken`, `status`, `currentCartoonIndex`, `roundStatus`, horodatages.
- `Participant` : `partySession` (CASCADE), `nickname`, `participantToken`, `joinedAt`, unique `(party_session_id, nickname)`.
- `Vote` : `partySession`, `participant`, `cartoon` (CASCADE), `tierValue` (5..1), `votedAt`, **unique** `(party_session_id, participant_id, cartoon_id)` = `BR-05`. Vote **immuable** (aucune route de modification ; 2e POST ⇒ 409).

### Nouvelle migration de provenance (`TECH-008`)
- Nouvelle classe `Version20261205*` :
  - `up()` : `ALTER TABLE cartoon ADD image_source_url VARCHAR(500) DEFAULT NULL` + `ADD image_license VARCHAR(255) DEFAULT NULL` (noms/longueurs exacts selon conventions Doctrine : `imageSourceUrl`, `imageLicense`).
  - `down()` : `ALTER TABLE cartoon DROP image_source_url, DROP image_license` — réversibilité complète.
- **Garanties** :
  - Colonnes **nullables** (`NULL` = placeholder) ⇒ **aucune perte ni réécriture des 25 enregistrements existants** ; valeur par défaut `NULL` pour tous.
  - `Version20261204221227` reste **figée** (jamais éditée) ; seule la nouvelle migration est ajoutée à la chaîne.
  - `doctrine:migrations:status` doit montrer la chaîne cohérente ; `doctrine:schema:validate` OK après `up`.
- Après migration, l'intégration d'une image réelle vérifiée = mise à jour de **données** (source + licence + fichier), sans nouvelle migration de schéma.

### Exposition des données de vote (`FR-08`) — autorisation
- `GET /api/party/{code}/state` : accès réservé aux membres de la session (participant via `participant_token_{code}` en session, ou hôte via token hôte) ; sinon `404` (session inexistante) / `403` (token étranger ou absent). Les écrans hôte/joueur existants fournissent déjà ces tokens — pas de régression attendue, testée (`VotesTableAccessTest`).
- `votesTable` du tour courant : **uniquement** `nickname` + `tier` (`"S"|"A"|"B"|"C"|"D"|"not_voted"`) par participant. **Jamais** de tokens, d'ids internes, ni de données hors session. Réponse `Cache-Control: no-store`.

### Rollback
- Exécuter `doctrine:migrations:execute --down` avec le nom exact de la nouvelle classe de migration ; cela supprime les colonnes de provenance sans toucher aux données de votes/parties. Restaurer une sauvegarde BDD si nécessaire ([deployment/rollback.md](deployment/rollback.md)).
- Rollback applicatif = re-déploiement du ZIP précédent sans écraser les releases existantes ; les placeholders restent la seule imagère ⇒ aucun effet de bord graphique.

---

## 5. Sécurité, confidentialité et secrets
- **Écart identifié à combler (régression possible évitée)** : l'endpoint `state` est aujourd'hui public ; la révision impose l'autorisation par token de session **avant** d'exposer `votesTable` (`TECH-009`). Jusqu'à l'implémentation, aucune donnée individuelle de vote n'est exposée (la structure n'existe pas encore dans le payload).
- **Minimisation** : `votesTable` limitée à pseudonyme + tier/`not_voted` du tour courant ; pas de tokens/ids dans le JSON ; pseudonymes éphémères, visibles uniquement entre membres de la même session (comportement validé, cadrage §13.4).
- **Conservé** : CSRF formulaires ; validation `tierValue` ∈ `[1..5]` ; pseudo 1–30 ; `genericUrl` `https://` ; **`imageSourceUrl` aussi validé `https://`** ; logs sans secrets ni jetons.
- **Droits d'auteur** : aucune image réelle sans licence vérifiée redistribuable + preuve dans `docs/IMAGE_PROVENANCE.md` ; crédits affichés si la licence l'exige.
- **Secrets** : `APP_SECRET`/`DATABASE_URL` uniquement dans `.env.local` (jamais commités, jamais dans le ZIP).

---

## 6. Tâches ordonnées (`TECH-*`)

### Réalisées (aucune replanification, preuve : commit `c377fee`)
| ID | Tâche | Statut |
|---|---|---|
| `TECH-001` | Initialisation Symfony 7.4 (Twig/Doctrine/AssetMapper/Translation/PHPUnit) | ✅ Fait |
| `TECH-002` | Entités, repositories, migration initiale `Version20261204221227` | ✅ Fait |
| `TECH-003` | Catalogue 25 œuvres semé + 25 placeholders SVG | ✅ Fait |
| `TECH-004` | `PartyCodeGenerator` + `TierCalculator` (`S=5..D=1`, arrondi au plus proche, 0 vote ⇒ non classé) | ✅ Fait |
| `TECH-005` | Contrôleurs + API (création, connexion, vote unique immuable 409, avancement hôte) | ✅ Fait |
| `TECH-006` | API d'état + polling (`party.js`) | ✅ Fait |
| `TECH-007` | Vues FR/RU, CSS responsive, guides deployment, pré-QA initiale | ✅ Fait |

### Nouvelles tâches incrémentales (périmètre validé 2026-12-05)
| ID | Tâche | Dépendances | Critères de fin & Tests |
|---|---|---|---|
| `TECH-008` | Nouvelle migration réversible ajoutant `imageSourceUrl`/`imageLicense` (nullables) à `cartoon` + getters/setters entité. **Ne jamais modifier `Version20261204221227`** | Approbation du plan | `doctrine:schema:validate` OK ; migration `up` puis `down` testées ; les 25 enregistrements existants conservés (valeurs `NULL`) ; chaîne de migrations cohérente (`migrations:status`) |
| `TECH-009` | **`FR-08` backend** : `VotesTableViewBuilder` ; payload `state` + `votesTable` (`{nickname, tier|not_voted}` du tour courant) ; **contrôle d'accès par token de session sur `state`** ; `Cache-Control: no-store` ; payload minimisé | `TECH-008` | `VotesTableViewBuilderTest` (unit) : pseudo avec tier / `not_voted` / ordre stable ; `VotesTableAccessTest` (fonctionnel) : 404 session inconnue, 403 token absent/étranger, `votesTable` sans token/ids, mise à jour après vote, **2e vote toujours 409** (BR-05, immuabilité préservée), hôte ET joueurs voient la table |
| `TECH-010` | **`FR-08` frontend** : fragment `votes_table.html.twig` intégré à `play.html.twig` et `host.html.twig` ; rendu `votesTable` dans `party.js` au polling ; libellés FR/RU (« n'a pas encore voté », entêtes) ; responsive ; badge « placeholder » / crédit licence selon `imageLicense` (fragment `_image_credit.html.twig`) | `TECH-009` | Table visible hôte + joueurs, actualisée à chaque cycle (~2 s), vote émetteur instantané ; bascule FR/RU complète ; aucune erreur JS ; suite PHPUnit existante toujours verte |
| `TECH-011` | **`FR-09`/`BR-07` — vérification des droits d'images** (processus, pas de code) : checklist par œuvre (source, texte de licence, autorisation explicite de redistribution, preuve + date + vérificateur) ; manifest `docs/IMAGE_PROVENANCE.md` initial à `PLACEHOLDER` pour les 25 œuvres ; intégration d'une image réelle seulement si `VERIFIED_REDISTRIBUTABLE` (mise à jour données + fichier + crédits) | `TECH-008` (parallélisable avec `TECH-009`–`TECH-010`) | Manifest à jour œuvre par œuvre ; **0 image réelle sans preuve** ; défaut placeholder intact ; aucun téléchargement pendant la planification |
| `TECH-012` | Pré-QA et packaging : suite PHPUnit complète, contrôle secrets, audit cohérence base ↔ fichiers ↔ manifest ; mise à jour `deployment/` si nécessaire | `TECH-010`, `TECH-011` | Suite verte ; ZIP sans secrets/données réelles ; manifest audité ; seul `public_html/` exposé (structure Hostinger inchangée) |

---

## 7. Critères d'acceptation (mappés au cadrage §9)
- **Table en direct (`FR-08`)** : pendant chaque tour, tous les membres de la session (hôte inclus) voient la table des choix individuels du dessin animé courant : chaque participant avec `S|A|B|C|D` ou « n'a pas encore voté » ; actualisée à chaque cycle de polling après chaque vote ; l'émetteur voit son vote immédiatement.
- **Vote unique immuable (`BR-05`)** : déjà implémenté et préservé — 2e tentative ⇒ `409`, aucun état altéré, aucune route de modification ; la table ne reflète jamais un vote en cours de modification.
- **Autorisation (`NFR-01`)** : sans token de session valide, `state` (et donc la table de votes) est inaccessible ; le payload ne contient aucun jeton ni identifiant technique ; aucune visibilité hors session.
- **Moyenne (`BR-04` confirmé)** : `S=5, A=4, B=3, C=2, D=1`, arrondi au plus proche ; 0 vote ⇒ non classé (`BR-06`) — déjà implémenté, tests unitaires existants.
- **Images (`FR-09`, `BR-07`)** : les 25 œuvres affichent le placeholder SVG existant avec mention « placeholder » par défaut ; une image réelle n'apparaît que si `imageSourceUrl` + `imageLicense` sont renseignés et couverts par une preuve dans `docs/IMAGE_PROVENANCE.md` (licence autorisant explicitement la redistribution) ; crédits affichés si requis.
- **Reste du périmètre** (inchangé, approuvé) : bilinguisme FR/RU, code + pseudo, défilement hôte, vignette + titre + lien générique, tier list collective et finale — déjà opérationnels.

## 8. Stratégie QA et Sécurité (post-développement)
- **Testing & QA** : suite PHPUnit complète (existante + `VotesTableViewBuilderTest`, `VotesTableAccessTest`) ; vérification FR/RU (libellés table + crédits), comportement du polling, responsive mobile/desktop, non-régression des écrans existants (l'ajout du contrôle d'accès sur `state` ne doit pas casser hôte/joueur).
- **Security Auditor** : contrôle d'accès `state`, minimisation du payload, absence de secrets/jetons dans logs et dépôt, CSRF, XSS/injection SQL, `no-store`, validation `imageSourceUrl` (`https://`).
- **Audit droits d'images** : cohérence base ↔ `public/images/cartoons/` ↔ `docs/IMAGE_PROVENANCE.md` ; toute image réelle sans preuve de licence redistribuable = **FAIL** (retour au placeholder).

## 9. Droits d'images — vérification de provenance (processus `TECH-011`)
1. Par œuvre (25) : rechercher une ressource graphique sous licence **libre et explicitement redistribuable** (domaine public établi, CC BY/CC0 avec preuve, ou ressource fournie/validée par le propriétaire du projet) — ou pas d'image.
2. Enregistrer dans `docs/IMAGE_PROVENANCE.md` : œuvre, URL source exacte, nom de licence, lien/texte du texte de licence, date + vérificateur, décision `VERIFIED_REDISTRIBUTABLE` / `PLACEHOLDER`.
3. Intégration si vérifiée : copie locale dans `public/images/cartoons/`, mise à jour `imageSourceUrl`/`imageLicense` (commande de données idempotente), crédits si la licence l'exige. **Aucun hotlink.**
4. Licence introuvable, ambiguë ou non redistribuable ⇒ **placeholder conservé**.
5. **Statut initial : `PLACEHOLDER` pour les 25 œuvres.** Aucune source pré-qualifiée dans ce plan ; aucune image téléchargée pendant la planification.

## 10. Risques, mitigations, rollback et packaging Hostinger
- **Risque : régression sur `state`** (ajout d'autorisation) — écrans existants déjà pourvus de tokens ; tests fonctionnels de non-régression obligatoires (`TECH-009`).
- **Risque : temps réel** — polling ~2 s, latence bornée, validée avec l'utilisateur ; endpoint léger indexé, `no-store`, arrêt en `finished` (déjà en place).
- **Risque : droits d'images** — défaut placeholder strict + preuve obligatoire + audit bloquant ; aucune dépendance à des images réelles.
- **Risque : migration** — colonnes nullables, `ALTER TABLE` additif sans perte ; `down()` testé ; migration appliquée jamais réécrite.
- **Rollback** : `migrations:execute --down` sur la nouvelle migration ; restauration de sauvegarde BDD si nécessaire ; re-déploiement du ZIP précédent sans écraser les releases ([deployment/rollback.md](deployment/rollback.md)).
- **Packaging Hostinger** : structure inchangée (`mandarin_app/` hors document root, `public_html/` = contenu de `public/`) ; ZIP sans `.env.local`, `var/cache|log`, `.git/`, tests, données réelles ; inspection + validation humaine avant tout déploiement (déploiement distant seulement sur demande explicite).

## 11. Décisions à valider par l'utilisateur
1. ~~Version PHP / BDD Hostinger~~ : confirmé (PHP 8.3.37, MariaDB 11.8.9).
2. ~~Catalogue 25 titres / règle `BR-04`~~ : confirmé (2026-12-05).
3. **Approbation du présent plan révisé (révision 3, incrémentale)** : approuvé explicitement par l'utilisateur le 2026-12-05 pour le delta `TECH-008` → `TECH-012` sur la base du commit `c377fee`.

## 12. Hypothèses retenues pour le delta
1. **Latence de la table en direct** : le polling existant (~2 s) est conservé, conformément au plan initial approuvé et aux limites de l'hébergement mutualisé.
2. **Immutabilité du vote** : le vote reste strictement immuable ; un second vote est rejeté (`409`), comme dans l'application actuelle et `BR-05`.
3. **Visibilité après le tour** : le tableau individuel est limité au tour courant ; les résultats finaux restent agrégés, sans nouvel historique nominatif, conformément à `FR-08` et à la minimisation des données.
4. **Crédits des images** : la source et la licence sont toujours consignées dans le manifeste ; l'interface affiche les crédits exigés par la licence de l'image utilisée.
5. **Vérification des images** : l'agent de développement vérifiera les sources publiques et leurs licences ; une image sans preuve suffisante reste un placeholder. Les fichiers autorisés fournis par le propriétaire pourront aussi être vérifiés.

Ces hypothèses font partie du périmètre proposé et seront confirmées par l'approbation explicite du présent plan révisé.
