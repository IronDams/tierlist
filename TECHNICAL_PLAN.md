# Technical Plan — Tier List Dessins Animés (1990–2009, FR/RU) en mode Party

**Statut courant** : `APPROVED_BY_USER` (révision 9 — portabilité MariaDB avant déploiement, 2026-12-09)
**Rôle** : Technical Planning
**Date** : 2026-12-09 (révision 9 — correction de la chaîne de migrations)
**Référence cadrage** : [BUSINESS_REQUIREMENTS.md](BUSINESS_REQUIREMENTS.md) (`VALIDATED_BY_USER` pour le périmètre provisoire et la dérogation au blocage des sources)
**Commit de référence** : `ccd6118` (HEAD observé lors de la préparation de la révision 7 ; cadrage local non commité)

> **Plan révision 4 approuvé explicitement par l'utilisateur le 2026-12-05.**
> Révision **incrémentale** sur l'application réellement implémentée : **aucune réinitialisation**, aucune replanification du périmètre déjà livré.
> Résolution des statuts d'approbation antérieurs :
> - Révision 3 (`APPROVED_BY_USER`, 2026-12-05) couvrait uniquement le delta `TECH-008`→`TECH-012` sur le commit `c377fee` ; **cette approbation est consommée** : `TECH-008..012` sont implémentés et commités (`94b337f`). Elle **ne couvre pas** la fonctionnalité lecteur YouTube.
> - `BUSINESS_REQUIREMENTS.md` a depuis été mis à jour (`FR-10`, `BR-08`, `NFR-05`) et **explicitement validé** par l'utilisateur (2026-12-05) : le précondition du rôle Technical Planning est rempli.
> - La présente révision 4 planifie **uniquement le delta lecteur YouTube** ; son approbation autorise le développement de `TECH-013`→`TECH-018`.
>
> **Révision 5 — sections §13–17** planifie le delta catalogue approuvé le 2026-12-08 (`FR-11`, `BR-01`).
> **Révision 6 — §18** planifie uniquement le chargement à la demande des miniatures YouTube. La révision 5 reste approuvée ; la présente révision n'autorise aucun développement avant approbation explicite.
> **Révision 7 — §19** étend le delta catalogue de dix à onze remplacements en retirant aussi Super Baloo et en proposant Beyblade. Elle a été approuvée le 2026-12-09 ; son gate `TECH-019` était initialement bloquant.
> **Révision 8 — §20** consigne la décision utilisateur du 2026-12-09 de ne pas attendre les sources de `TECH-019` pour l'implémentation. `TECH-019` se poursuit sans bloquer le développement ; les données non vérifiées restent signalées comme telles.
> **Révision 9 — §21** corrige la portabilité des migrations avant le premier déploiement MariaDB. L'utilisateur confirme que cette chaîne n'a jamais été exécutée sur MariaDB et autorise une instance locale temporaire pour les tests. Les bases existantes qui ont déjà enregistré une version de migration ne rejouent pas son `up()`.

---

## 1. État initial constaté (Preuves — commit `94b337f`)
- **Stack** : `composer.json` — `symfony/framework-bundle` **`7.4.*`** (7.4.25 installée), `doctrine/orm ^3.8`, `doctrine/doctrine-migrations-bundle ^3.7`, AssetMapper, Translation FR/RU, security-csrf, validator, monolog, `php >= 8.2`. PHP local 8.3.28 (Laragon).
- **Livré** : `TECH-001..TECH-007` (commit `c377fee`) + `TECH-008..TECH-012` (commit `94b337f`, message de commit factuel : live votes table, state authorization, image provenance).
- **Migration appliquées** : `Version20261204221227` (schéma initial, 4 tables) puis `Version20261205134000` (colonnes `image_source_url`/`image_license` nullables). **Aucune migration ne sera réécrite.**
- **`Cartoon` actuel** (src/Entity/Cartoon.php) : `slug`, `titleFr`, `titleRu`, `releaseYear`, `imagePath`, `genericUrl`, `sortOrder`, `imageSourceUrl` (500, nullable), `imageLicense` (255, nullable). **Aucune colonne vidéo YouTube.**
- **API `GET /api/party/{code}/state`** (src/Controller/PartyApiController.php:25) : autorisée par token de session (404 session inconnue, 403 token absent/étranger), `Cache-Control: no-store`, expose `currentCartoon` (id, slug, titres, année, `imagePath`, `genericUrl`, `imageUrl`, `imageLicense`), `votesTable` (`{nickname, tier|not_voted}`), `board`. **Aucune donnée vidéo exposée à ce stade.**
- **Vote immuable `BR-05`** : préservé (409 sur second vote, PartyApiController.php:183-185).
- **Imagère (`FR-09`/`BR-07`)** : manifest `docs/IMAGE_PROVENANCE.md` à `PLACEHOLDER` pour les **25/25** œuvres (aucune preuve de licence redistribuable trouvée ; limitation de vérification en ligne consignée). Règle image **inchangée** dans cette révision.
- **CSP** : **aucune** `Content-Security-Policy` n'est configurée aujourd'hui (config/packages/*.yaml, aucun en-tête).
- **Environnement BDD** : local = **SQLite** (syntaxe visible dans le `down()` de `Version20261205134000`) ; production Hostinger = **MariaDB 11.8.9**, PHP 8.3.37, document root `public_html/`, application hors document root ([deployment/hostinger-shared-hosting.md](deployment/hostinger-shared-hosting.md)).
- **Tests présents** : `Unit/TierCalculatorTest`, `Unit/PartyCodeGeneratorTest`, `Unit/VotesTableViewBuilderTest`, `Functional/PartyFlowTest`, `Functional/VotesTableAccessTest`. Aucune infrastructure de test JS.
- **Rapports QA/Sécurité non commités présents à la racine** : `QA_REPORT_94b337f.md`, `SECURITY_REPORT_94b337f.md` (fichiers de travail, non intégrés au ZIP).

---

## 2. Approche technique justifiée (delta `FR-10`)
- **Stack conservée** : Symfony 7.4, Twig + AssetMapper, Doctrine Migrations, polling JSON existant (~2 s), FR/RU. **Aucune nouvelle dépendance Composer** : le lecteur YouTube est un **iframe officiel** servi par YouTube, conforme à la doc d'intégration YouTube ; pas de SDK requis.
- **`youtube-nocookie.com` — faisabilité** : le mode « confidentialité améliorée » est un mode officiel d'intégration YouTube (même iframe `embed`, domaine remplacé). **Faisable et conforme aux conditions d'utilisation** si le lecteur est utilisé sans modification (pas de paramétrage hors doc, pas de contournement). Il sera **appliqué par défaut** ; si une vidéo impose `youtube.com` ou refuse l'intégration, statut `embed_blocked` → fallback (cf. ci-dessous).
- **Modèle de données** : l'application ne stocke que l'**identifiant de vidéo** (11 caractères) + l'**état de source**. L'URL de lecteur est **dérivée** côté serveur (`https://www.youtube-nocookie.com/embed/{id}?rel=0`), **jamais stockée** — garantit l'absence de token/donnée utilisateur dans l'URL et une sanitisation unique. **Aucun fichier vidéo ni miniature YouTube téléchargé ou stocké** (`BR-08`, `FR-10`).
- **États de source vidéo** (`youtubeVideoStatus`) : `identified` (vidéo pertinente + intégration vérifiée), `not_identified` (aucune vidéo identifiée), `embed_blocked` (vidéo existe mais intégration indisponible/bloquée). `NULL` = non encore évalué ⇒ comportement identique à `not_identified` (fallback).
- **Lecture manuelle stricte (no autoplay)** : pas de paramètre `autoplay=1`, jamais ; la lecture démarre uniquement sur action de l'utilisateur.
- **Confidentialité renforcée (au-delà de `NFR-05`)** : approche retenue = **façade « cliquer-pour-charger »** — la fiche n'embarque **aucun iframe** au chargement ; un bouton local (play) insère l'iframe à la demande. Résultat : **aucune connexion vers YouTube/Google tant que l'utilisateur n'a pas agi** (ni cookies, ni IP transmise), et **aucune miniature YouTube utilisée** (la façade utilise l'imagerie locale existante, pas `i.ytimg.com` — utiliser une miniature YouTube serait une réutilisation de visuel, exclue par `BR-08`). Alternative plus simple (iframe `loading="lazy"` direct) : rejetée car elle ouvre une connexion tierce au seul affichage de la fiche, ce que `NFR-05` veut éviter par défaut.
- **Fallback (`FR-10`)** : pour `not_identified` / `embed_blocked` / `NULL`, le lecteur n'est **pas affiché** ; le **lien générique existant** (actuellement recherche YouTube par titre, `https://`, PartyApiController + seeder) reste la solution de repli, inchangé.
- **Divulgation tiers (`NFR-05`)** : un libellé bilingue visible à côté du lecteur informe que le contenu est servi par YouTube (tiers externe) et que la lecture établit des connexions vers YouTube (cookies, données techniques).
- **`BR-08` — séparation des droits** : la vérification des sources vidéo (tâche `TECH-017`) porte sur la **conformité d'intégration du lecteur officiel YouTube** (vidéo pertinente, intégration permise, chaîne officielle/autorisée si possible). Elle **ne remplace jamais** la vérification de licence d'image (`TECH-011`/`FR-09`/`BR-07`) : la vignette affichée reste placeholder ou image réelle sous licence redistribuable vérifiée, **indépendamment** de la présence d'une vidéo.
- **CSP** : le lecteur nécessite `frame-src` vers `https://www.youtube-nocookie.com`. Une CSP est ajoutée **incrémentalement** (voir `TECH-015`), sans casser les styles/JS existants.

---

## 3. Architecture cible — fichiers concernés (delta uniquement)
```text
migrations/
  Version2026120515*.php        # NOUVELLE migration réversible : youtube_video_id, youtube_video_status (cartoon)
src/
  Entity/Cartoon.php            # + youtubeVideoId (string 16, nullable), youtubeVideoStatus (string 32, nullable)
  Service/
    YoutubeVideoResolver.php    # NOUVEAU : validation/sanitisation ID, parsing URL, statut autorisé, URL lecteur dérivée (nocookie, sans autoplay)
  Controller/PartyApiController.php
    # state : currentCartoon + {youtubeVideoId, youtubeVideoStatus} — uniquement si statut = identified
  EventSubscriber/CspSubscriber.php   # NOUVEAU : en-tête Content-Security-Policy (frame-src youtube-nocookie)
templates/party/
  _youtube_player.html.twig     # NOUVEAU : façade cliquer-pour-charger + divulgation NFR-05 ; rien si absent/bloqué
  play.html.twig / host.html.twig   # intégration du fragment (zone vidéo responsive)
assets/js/party.js              # rendu de la façade selon payload ; insertion iframe au clic uniquement
assets/styles/app.css           # responsive 16/9 (aspect-ratio), styles façade
translations/messages.fr.yaml / messages.ru.yaml  # libellés lecteur, lecture manuelle, divulgation tiers, fallback
src/Command/SetCartoonVideoCommand.php  # NOUVEAU : mise à jour de données idempotente (ID + statut par œuvre, entrée validée)
docs/
  VIDEO_SOURCES.md              # NOUVEAU manifest vidéo : œuvre, statut, ID, preuve d'intégration, date, vérificateur
deployment/
  update.md / rollback.md       # note migration révision 4
tests/
  Unit/YoutubeVideoResolverTest.php   # NOUVEAU
  Functional/YoutubePlayerStateTest.php  # NOUVEAU : exposition conditionnelle + fallback + CSP + absence d'autoplay
```
Fichiers **explicitement non modifiés** : `migrations/Version20261204221227.php`, `migrations/Version20261205134000.php`, les 25 SVG placeholders, la logique du `POST /vote`, `docs/IMAGE_PROVENANCE.md` (processus image inchangé).

---

## 4. Modèle de données et migration (avec Rollback)
### Schéma existant (inchangé)
`Cartoon`, `PartySession`, `Participant`, `Vote` décrits en révision 3 ; colonnes `image_source_url`/`image_license` déjà en place (valeurs `NULL` pour les 25 œuvres).

### Nouvelle migration (`TECH-013`) — `Version2026120515*`
- `up()` : `ALTER TABLE cartoon ADD youtube_video_id VARCHAR(16) DEFAULT NULL` + `ADD youtube_video_status VARCHAR(32) DEFAULT NULL` — **écrite avec l'API Schéma Doctrine** (`$schema->getTable('cartoon')->addColumn(...)`) pour portabilité **SQLite (tests) / MariaDB (Hostinger)** ; le `down()` SQLite brut de `Version20261205134000` est un **écart connu, non modifié**, documenté.
- `down()` : suppression des deux colonnes — réversibilité complète, aucune perte de données (colonnes nullables, 25 enregistrements conservés à `NULL`).
- Valeurs de statut autorisées (validées applicativement, pas de contrainte CHECK pour portabilité) : `identified`, `not_identified`, `embed_blocked`.
- Garanties : chaîne de migrations cohérente (`doctrine:migrations:status`), `doctrine:schema:validate` OK après `up`, `up` puis `down` testés localement.
- Mise à jour des œuvres = **commande de données** (`TECH-017`), pas de nouvelle migration de schéma.

### Exposition dans `state` (`FR-10`)
- `currentCartoon.youtubeVideoId` et `currentCartoon.youtubeVideoStatus` exposés **uniquement** si `youtubeVideoStatus === 'identified'` ; sinon champs **omis** (payload minimisé, fallback côté client). Aucun token, aucun identifiant interne, aucune URL construite côté client au-delà de l'ID.
- `Cache-Control: no-store` conservé ; la réponse reste intra-session (autorisation existante inchangée).

---

## 5. Sécurité, confidentialité et secrets
- **Validation/sanitisation (`TECH-014`)** : l'ID YouTube est validé par le service : entrée acceptée = ID brut `^[A-Za-z0-9_-]{11}$` **ou** URL `https://` YouTube (`youtube.com/watch?v=`, `youtu.be/`, `youtube-nocookie.com/embed/`) dont l'ID est extrait puis revalidé ; tout autre format ou domaine ⇒ rejet. Statut limité à l'enum autorisé. `youtubeVideoId` n'est jamais inséré dans du HTML sans échappement (sortie via `encodeURIComponent` JS / auto-échappement Twig).
- **Iframe allowlist** : `src` construit **uniquement** côté serveur depuis l'ID validé : `https://www.youtube-nocookie.com/embed/{id}?rel=0` — **sans `autoplay`**, `loading="lazy"`, `title` localisé, `referrerpolicy="strict-origin-when-cross-origin"`, `allow="fullscreen; encrypted-media"`, `allowfullscreen`. Aucun autre domaine n'est autorisé dans le fragment.
- **CSP (`TECH-015`)** : en-tête `Content-Security-Policy` via subscriber dédié : `frame-src https://www.youtube-nocookie.com`, `script-src 'self'`, `style-src 'self' 'unsafe-inline'` (styles inline existants des templates), `img-src 'self' data:`, `frame-ancestors 'self'`, `base-uri 'self'`, `form-action 'self'`, `default-src 'self'`. Politique testée sur tous les écrans existants (aucune régression host/play/results) ; `Content-Security-Policy-Report-Only` utilisé en premier temps de validation si nécessaire.
- **`NFR-05`** : divulgation bilingue affichée avec la façade ; aucune connexion tierce avant action utilisateur (façade) ; `youtube-nocookie.com` atténue sans supprimer l'exposition (réserve explicite conservée dans le cadrage).
- **Aucun token ni donnée utilisateur dans les URLs** : l'URL de lecteur ne contient que l'ID de vidéo public ; les URLs d'API restent intra-session (tokens en session PHP, jamais en query).
- **Secrets** : inchangé — `APP_SECRET`/`DATABASE_URL` dans `.env.local` uniquement, jamais commités, jamais dans le ZIP.

---

## 6. Tâches ordonnées (`TECH-*`)

### Réalisées (aucune replanification ; preuves : commits `c377fee`, `94b337f`)
| ID | Tâche | Statut |
|---|---|---|
| `TECH-001..007` | App de base (Symfony 7.4, entités/migrations, catalogue 25, API, polling, vues FR/RU, guides) | ✅ Fait |
| `TECH-008` | Migration provenance image réversible + entité | ✅ Fait (`94b337f`) |
| `TECH-009` | `FR-08` backend : `VotesTableViewBuilder`, autorisation `state`, `no-store` | ✅ Fait (`94b337f`) |
| `TECH-010` | `FR-08` frontend : table en direct, libellés FR/RU, badge/credit image | ✅ Fait (`94b337f`) |
| `TECH-011` | `FR-09`/`BR-07` : manifest image `PLACEHOLDER` 25/25 (processus, pas de code) | ✅ Fait (`94b337f`, 0 image réelle sans preuve) |
| `TECH-012` | Pré-QA + packaging + docs déploiement | ✅ Fait (`94b337f`) |

### Nouvelles tâches incrémentales (périmètre validé 2026-12-05 : `FR-10`, `BR-08`, `NFR-05`)
| ID | Tâche | Dépendances | Critères de fin & Tests |
|---|---|---|---|
| `TECH-013` | Migration réversible `Version2026120515*` : `youtube_video_id` (VARCHAR 16, NULL), `youtube_video_status` (VARCHAR 32, NULL) via API Schéma (portable SQLite/MariaDB) + champs entité. **Jamais modifier les migrations appliquées** | Approbation du plan | `schema:validate` OK ; `up`/`down` testés ; 25 enregistrements à `NULL` intacts ; chaîne cohérente |
| `TECH-014` | `YoutubeVideoResolver` : validation/sanitisation ID ou URL YouTube, enum de statut, construction URL lecteur `youtube-nocookie` **sans autoplay** | `TECH-013` | `YoutubeVideoResolverTest` (unit) : IDs valides/invalides, URLs watch/youtu.be/embed, domaine étranger rejeté, statut invalide rejeté, URL dérivée exacte sans `autoplay` |
| `TECH-015` | API `state` + CSP : exposition conditionnelle (`youtubeVideoId`/`youtubeVideoStatus` si `identified`) via resolver ; subscriber CSP (§5) ; non-régression des écrans | `TECH-014` | `YoutubePlayerStateTest` (fonctionnel) : champs absents si `NULL`/`not_identified`/`embed_blocked` (fallback), présents si `identified` ; en-tête CSP présent ; `no-store` ; sans token de session ⇒ 403 ; votesTable et 409 immuabilité inchangés |
| `TECH-016` | Frontend : fragment `_youtube_player.html.twig` (façade cliquer-pour-charger, divulgation `NFR-05`, iframe officiel au clic), `party.js` (rendu conditionnel, insertion iframe au clic, fallback lien générique), CSS responsive 16/9, libellés FR/RU, intégration host+play | `TECH-015` | Fiche sans connexion YouTube au chargement (façade) ; lecture uniquement au clic ; fallback affiché pour œuvres sans vidéo ; FR/RU complets ; responsive mobile/desktop ; suite PHPUnit verte ; aucun runner JS ajouté, façade vérifiée manuellement en QA |
| `TECH-017` | **Processus sources vidéo + données** (pas de code au-delà de la commande) : manifest `docs/VIDEO_SOURCES.md` par œuvre (statut initial `NULL`/non évalué pour les 25 — **aucune vidéo pré-identifiée dans ce plan**) ; identification opening/générique + test d'intégration réel (lecture embed OK ?) ; commande idempotente validée pour enregistrer ID + statut ; vidéos sans intégration ⇒ `embed_blocked` | `TECH-014` (parallélisable avec `TECH-015`–`TECH-016`) | Manifest œuvre par œuvre avec preuve (URL de la vidéo, résultat du test d'intégration, date, vérificateur) ; **0 ID enregistré sans test d'intégration positif** ; état `identified` ⇒ lecteur visible ; autre état ⇒ fallback ; **aucune prétention qu'une vidéo valide existe pour les 25** ; aucune miniature/fichier téléchargé ou stocké |
| `TECH-018` | Pré-QA, sécurité et packaging : suite complète, audit CSP + allowlist + validation ID, contrôle « aucun fichier/miniature YouTube dans le dépôt », mise à jour `deployment/update.md`/`rollback.md`, ZIP Hostinger | `TECH-016`, `TECH-017` | Suite verte ; ZIP sans secrets/données réelles ; audit manifest vidéo et image cohérent ; structure Hostinger inchangée |

---

## 7. Critères d'acceptation (mappés au cadrage §9)
- **Lecteur YouTube (`FR-10`)** : pour une œuvre en `identified`, la fiche (hôte et joueurs) affiche une façade locale ; au clic de l'utilisateur, le lecteur officiel s'ouvre via `https://www.youtube-nocookie.com/embed/{id}` — **aucune lecture automatique** au chargement ou au changement de tour ; aucun fichier vidéo ni miniature YouTube téléchargé ou stocké ; le lecteur n'est jamais modifié.
- **Fallback (`FR-10`)** : pour `not_identified`, `embed_blocked` ou non évalué, **aucun lecteur ni aucune trace de lecteur** à l'écran ; le lien générique existant s'affiche comme aujourd'hui.
- **État de source enregistré** (`FR-10`) : les trois statuts sont représentables en base, saisie validée, traçés dans `docs/VIDEO_SOURCES.md`.
- **`NFR-05`** : libellé bilingue de divulgation tiers visible avec la façade ; aucune requête tierce avant action utilisateur.
- **`BR-08`** : la présence d'une vidéo intégrée n'implique aucun droit sur les visuels ; la règle image (`FR-09`/`BR-07` : placeholder par défaut, image réelle uniquement sous licence redistribuable vérifiée + preuve) s'applique **indépendamment** et reste inchangée.
- **Périmètre existant préservé** : `FR-08` table en direct, `BR-05` vote unique immuable (409), `BR-04` moyenne `S=5..D=1`, bilinguisme, code + pseudo, défilement hôte, tier list — non modifiés, tests de non-régression exigés.

## 8. Stratégie QA et Sécurité (post-développement)
- **Testing & QA** : suite PHPUnit complète (+ `YoutubeVideoResolverTest`, `YoutubePlayerStateTest`) ; FR/RU ; responsive ; non-régression host/play/results avec CSP active ; vérification manuelle « aucune connexion tierce au chargement » et « lecture démarre seulement au clic » (onglet réseau) ; fallback visuel sur œuvres non évaluées (cas par défaut des 25 au départ).
- **Security Auditor** : validation ID (rejet formats/domaines étrangers), URL lecteur construite uniquement par le resolver (aucun `autoplay`, aucun domaine hors allowlist), CSP effective sans contournement (`unsafe-inline` limité aux styles), absence de token/donnée utilisateur dans toute URL, absence de tout fichier vidéo/miniature YouTube dans le dépôt et le ZIP, logs sans secrets.
- **Audit droits/manifests** : cohérence base ↔ `docs/VIDEO_SOURCES.md` (vidéo) et base ↔ `public/images/cartoons/` ↔ `docs/IMAGE_PROVENANCE.md` (image) ; toute vidéo `identified` sans preuve de test d'intégration = **FAIL** ; toute image réelle sans preuve de licence redistribuable = **FAIL** (retour placeholder). Les deux audits sont **distincts** (`BR-08`).

## 9. Droits et sources vidéo — processus de vérification (`TECH-017`)
1. Par œuvre : identifier une **vidéo officiellement publiée** (générique/opening/credits) pertinente ; privilégier la chaîne officielle ou un diffuseur autorisé ; consigner URL + chaîne.
2. **Tester l'intégration réelle** (iframe embed autorisé ? lecture hors youtube.com ? disponibilité géographique constatée) ; consigner le résultat daté.
3. Enregistrer dans `docs/VIDEO_SOURCES.md` : œuvre, URL, ID, statut (`identified`/`not_identified`/`embed_blocked`), preuve du test d'intégration, date, vérificateur.
4. Enregistrer en base via la commande validée (`TECH-017`) ; seulement les statuts de l'enum.
5. Intégration permise = **droit d'embarquer via le lecteur officiel YouTube uniquement** : aucun téléchargement, stockage ou réutilisation de fichiers vidéo ou miniatures ; cela **ne préjuge de rien** pour les images (`BR-08` — audit image séparé, inchangé).
6. **Statut initial : non évalué (`NULL`) pour les 25 œuvres.** Aucune vidéo n'a été recherchée ni vérifiée pendant la planification ; **ce plan ne revendique aucun ID valide**.

## 10. Risques, mitigations, rollback et packaging Hostinger
- **Risque : disponibilité vidéo** — une vidéo peut être retirée, privée, géo-restreinte ou bloquée à l'intégration à tout moment ; mitigation : statut `embed_blocked` + fallback lien générique ; re-vérification possible via le manifest.
- **Risque : conformité YouTube ToS** — lecteur officiel non modifié, aucun contournement ; `youtube-nocookie.com` = mode officiel ; toute évolution des conditions de YouTube peut impacter la fonctionnalité (risque consigné au cadrage).
- **Risque : tiers externe (`NFR-05`)** — façade cliquer-pour-charger ; divulgation visible ; pas de miniatures tierces.
- **Risque : régression CSP** — déploiement en deux temps (report-only si besoin), tests fonctionnels sur tous les écrans ; rollback = retrait de l'en-tête (une classe).
- **Risque : migration** — colonnes nullables additives, API Schéma portable, `down()` testé ; migrations appliquées jamais réécrites.
- **Risque : données vidéo fausses** — saisie uniquement via commande validée + preuve manifest ; audit bloquant en QA.
- **Rollback** : `doctrine:migrations:execute --down` sur `Version2026120515*` (supprime les 2 colonnes, sans toucher aux votes/parties/images) ; re-déploiement du ZIP précédent sans écraser les releases ([deployment/rollback.md](deployment/rollback.md)) ; après rollback, l'app revient au comportement actuel (fallback permanent) sans effet de bord.
- **Packaging Hostinger** : structure inchangée (`mandarin_app/` hors document root, `public_html/` = contenu de `public/`) ; ZIP sans `.env.local`, `var/`, `.git/`, tests, données réelles ; migration MariaDB exécutée via la procédure `deployment/update.md` ; inspection + validation humaine avant tout déploiement (déploiement distant seulement sur demande explicite).

## 11. Décisions validées par l'utilisateur
1. **Approbation de la présente révision 4 (delta lecteur YouTube `TECH-013`→`TECH-018`)** : approuvée explicitement par l'utilisateur le 2026-12-05. Les approbations antérieures (révision 3 sur `c377fee`) ne couvraient pas ce périmètre.
2. **D1 — Façade cliquer-pour-charger** : approuvée par validation du plan ; aucune connexion tierce avant action et aucune miniature YouTube utilisée.
3. **D2 — CSP** : approuvée par validation du plan ; appliquer la CSP stricte après vérification locale des écrans et de ses directives, avec `Report-Only` uniquement comme étape de diagnostic si nécessaire.
4. **D3 — Sources vidéo** : approuvées par validation du plan ; l'agent de développement identifie les vidéos selon `TECH-017` et documente les preuves au manifeste. Toute vidéo non vérifiable ou non intégrable reste en fallback.
5. **D4 — Tests JS automatisés** : approuvés par validation du plan ; ne pas ajouter de runner JS. PHPUnit et les contrôles QA manuels prévus couvrent le comportement.
6. ~~PHP/BDD Hostinger, catalogue, `BR-04`~~ : confirmés antérieurement (inchangés).

## 12. Hypothèses retenues pour le delta
1. **Portée du lecteur** : un seul ID de vidéo par œuvre (générique/opening ou credits), pas de playlist ; si plusieurs candidats, un seul est retenu et tracé.
2. **Statuts canoniques en anglais** (`identified`/`not_identified`/`embed_blocked`) en base, libellés FR/RU à l'affichage.
3. **`NULL` = non évalué** ⇒ fallback immédiat ; les 25 œuvres démarrent en fallback, sans impact sur les parties en cours.
4. **Le lien générique existant** (recherche YouTube par titre) reste le fallback et n'est pas remplacé.
5. **Aucune vérification vidéo ni image n'est effectuée pendant la planification** ; l'identification œuvre par œuvre est une tâche d'implémentation (`TECH-017`, avec le même régime de preuve que `TECH-011`).

Ces hypothèses et décisions sont confirmées par l'approbation explicite de la révision 4.

---

## 13. Révision 5 — état initial et portée du delta catalogue

- **Cadrage approuvé** : remplacer les dix titres 1980–1989, conserver 25 œuvres au catalogue actif et utiliser l'année de première diffusion originale entre 1990 et 2009 inclus. La liste approuvée est dans `BUSINESS_REQUIREMENTS.md` §11 ; les preuves de dates et de présence en France/Russie restent à établir avant implémentation.
- **État du code** : `CartoonCatalogSeeder::catalogData()` définit les 25 entrées et `seed()` insère/met à jour par slug mais ne retire ni ne désactive les entrées absentes. `SeedCartoonsCommand` décrit encore la période 1980–2000.
- **Dépendance comportementale** : `CartoonRepository::findAllOrdered()` est utilisé par `PartyHostController`, `PartyPlayController` et plusieurs actions de `PartyApiController`. `PartySession` ne mémorise qu'un index global (`currentCartoonIndex`), tandis que `Vote` référence directement `Cartoon` avec suppression en cascade. Une simple suppression des dix anciennes lignes ferait perdre des votes ; ajouter dix nouveaux slugs sans filtrage porterait le catalogue à 35.
- **Données liées** : les manifestes `docs/IMAGE_PROVENANCE.md` et `docs/VIDEO_SOURCES.md` décrivent 25 entrées historiques ; les visuels restent des placeholders et les sources vidéo non évaluées. Les œuvres historiques et leurs SVG doivent rester disponibles aux parties déjà créées.
- **Migrations connues** : `Version20261204221227`, `Version20261205134000`, `Version20261205153000`; SQLite local, Symfony 7.4.25 et PHP 8.3.28 observés. Aucune migration appliquée ne sera modifiée.
- **Worktree** : `HEAD` est `01cb796...`; des modifications locales non commitées existent, notamment la correction CSP/ImportMap de l'essai local, la configuration de session locale, les rapports et `public/dev-router.php`. Le développement devra les préserver ; le routeur de développement et les rapports locaux ne doivent pas entrer dans le ZIP.

## 14. Approche technique proposée

- **Catalogue courant et historique séparés sans suppression** : ajouter à `Cartoon` un booléen `isInCurrentCatalog` (vrai pour les entrées actives, faux pour les dix œuvres retirées) et à `PartySession` un instantané JSON ordonné des identifiants `Cartoon` qui composent sa partie.
- **Compatibilité des parties existantes** : la nouvelle migration ajoute les colonnes puis remplit l'instantané de chaque partie existante avec les 25 identifiants ordonnés avant toute exécution du nouveau seed. Les dix anciennes lignes et leurs SVG ne sont pas supprimés ; leurs votes et les résultats des parties historiques restent reliés aux mêmes identifiants.
- **Nouvelles parties** : à la création, la partie reçoit la liste des 25 identifiants actifs. Les écrans, l'API d'état, le vote, l'avancement des tours et les résultats résolvent les dessins animés depuis cet instantané, jamais depuis un catalogue global mutable. Un snapshot manquant ou invalide doit produire une erreur explicite, sans fallback silencieux vers toutes les lignes.
- **Seed idempotent** : les quinze œuvres conservées gardent leurs identifiants ; les dix remplaçantes ont des slugs distincts. Chaque seed synchronise les entrées actives, marque les anciennes entrées absentes comme inactives sans les effacer, et garantit exactement 25 entrées actives après deux exécutions. Les nouvelles œuvres démarrent avec placeholder SVG, provenance d'image nulle et statut vidéo `NULL`.
- **Pas de nouvelle dépendance**. Aucun changement de vote, d'autorisation par token, de calcul des tiers, de YouTube ou de règle de licence d'image.

## 15. Fichiers et tâches incrémentales

| ID | Travail | Zones concernées | Critères de fin |
|---|---|---|---|
| `TECH-019` | Vérifier les dix nouvelles entrées avant codage : année de première diffusion, titre FR/RU et preuve de diffusion/disponibilité ou notoriété dans les deux pays. | Sources de diffuseurs/archives fiables ; nouveau `docs/CATALOG_SOURCES.md` | Une source datée par fait utile ; toute entrée non vérifiable bloque et revient à l'utilisateur pour remplacement. |
| `TECH-020` | Migration additive et portable : `cartoon.is_in_current_catalog`, `party_session.catalog_snapshot` JSON ; backfill des parties existantes avec les IDs/ordre actuels. | nouvelle migration `Version20261208*`, `Cartoon.php`, `PartySession.php` | `schema:validate`, migration up/down SQLite testés ; aucun cartoon/vote/partie supprimé ; snapshot existant identique à l'ancien ordre. |
| `TECH-021` | Réconcilier le seed avec la liste approuvée et produire les placeholders des dix nouvelles œuvres. | `CartoonCatalogSeeder.php`, `SeedCartoonsCommand.php`, `CartoonRepository.php`, SVG | Deux seeds consécutifs donnent exactement 25 actifs, aucune duplication, aucun titre actif des années 80 ; 10 historiques restent inactifs et référencés. |
| `TECH-022` | Faire utiliser l'instantané de session par l'hôte, les joueurs, l'API, le vote et les résultats. | `PartyHostController.php`, `PartyPlayController.php`, `PartyApiController.php`, service/repository d'instantané | Parties historiques inchangées ; nouvelles parties voient uniquement les 25 titres approuvés ; vote et résultats restent associés au bon Cartoon. |
| `TECH-023` | Mettre à jour la traçabilité du catalogue et les tests. | `docs/CATALOG_SOURCES.md`, `IMAGE_PROVENANCE.md`, `VIDEO_SOURCES.md`, PHPUnit | Les 25 entrées actives sont documentées ; 10 anciennes entrées sont marquées historiques ; nouveaux placeholders et sources vidéo non évaluées sont explicites. |
| `TECH-024` | Préparer les preuves pour les gates et le paquetage. | `deployment/update.md`, `deployment/rollback.md`, rapports QA/Sécurité | Procédure de sauvegarde/restauration claire ; même commit candidat contrôlé par QA et Security ; ZIP sûr sans secrets/données réelles, sans `dev-router.php`, sans écraser d'anciennes releases. |

## 16. Tests, sécurité et rollback requis

- **Tests ciblés** : unité du catalogue (25 éléments, années 1990–2009, slugs uniques) ; seed deux fois ; migration qui backfill une partie/vote historique ; parcours complet FR/RU pour une nouvelle partie ; vote, clôture et résultats ; aucune œuvre 1980s dans la nouvelle partie ; ancienne partie conserve les 25 anciens identifiants et résultats.
- **Non-régression** : suite PHPUnit complète, validations PHP/Twig, migrations SQLite et compatibilité MariaDB visée par la procédure de release. Ne pas déclarer un test MariaDB exécuté si aucune instance disponible.
- **Security Auditor** : confirmer que l'instantané ne contient que des identifiants d'œuvres (pas de jetons/secrets), que les lignes historiques ne sont pas supprimées en cascade, que l'API reste protégée par token et `no-store`, et que les contenus de titres restent échappés. Vérifier également l'isolation du document root et le contenu du ZIP.
- **Rollback** : sauvegarde vérifiée de la base avant migration. La migration `down()` est testée avant le seed et reste additive/réversible. Après le seed, un retour arrière restaure la sauvegarde complète (la migration `down()` seule laisserait les nouvelles lignes et ne suffit pas). Après création de parties/votes sur le nouveau catalogue, ne pas effacer ces lignes ni exécuter un rollback destructeur : restaurer une sauvegarde contrôlée ou corriger en avant. Préserver le ZIP précédent et ne jamais écraser une release.
- **Hébergement** : seul `public/` exposé ; `src/`, `config/`, `vendor/`, `var/`, migrations et secrets restent hors document root. Aucun déploiement n'est inclus dans cette tâche.

## 17. Décisions et statut de révision 5

1. **Cadrage** : validé par l'utilisateur le 2026-12-08 (`BUSINESS_REQUIREMENTS.md`).
2. **Catalogue actif à 25 / années 1990–2009** : validé. La vérification factuelle des dix remplaçantes reste une porte d'entrée bloquante avant développement.
3. **Parties historiques** : proposition technique de les préserver via instantanés ; l'approbation du présent plan confirme cette stratégie.
4. **Agent Technical Planning dédié** : aucun bot spécialisé n'est configuré dans Orca ; ce delta de plan est donc préparé manuellement à partir de `agents/technical-planning.md`. Le bot de développement configuré et les agents QA/Security devront être identifiés par Orca avant leur étape.

**Statut de la révision 5 : `APPROVED_BY_USER`** (validation explicite reçue le 2026-12-08). Le développement catalogue est autorisé sous réserve de réussir `TECH-019` avant toute modification du code.

---

## 18. Révision 6 — chargement à la demande des miniatures YouTube

### État initial et portée

- **Cadrage validé** : le delta BR-08 / FR-10 / NFR-05 de `BUSINESS_REQUIREMENTS.md` a été validé par l'utilisateur le 2026-12-08. La vignette ne doit être demandée à YouTube qu'après un clic explicite ; afficher la miniature et lancer la vidéo sont deux actions distinctes.
- **État du code** : `YoutubeVideoResolver::expose()` ne transmet une référence vidéo validée que lorsque le statut est `identified`; l'API renvoie l'ID et l'URL de lecteur dérivée côté serveur. `party.js` insère déjà l'iframe uniquement après clic. Le fragment YouTube est commun aux vues hôte et participant.
- **CSP actuelle** : `img-src 'self' data:` bloque les miniatures distantes ; toute intégration doit autoriser uniquement l'hôte exact `https://i.ytimg.com`.
- **Données** : aucun nouveau champ, stockage, téléchargement serveur ou changement de schéma n'est nécessaire. L'application n'affirme pas qu'une vidéo existe pour chacune des 25 œuvres ; les statuts existants continuent de contrôler la disponibilité.
- **Contraintes de droits et de confidentialité** : conserver FR-09 / BR-07 pour les images de l'œuvre. La miniature est un aperçu du lecteur, chargée directement depuis YouTube après consentement explicite ; vérifier avant livraison que la méthode de chargement respecte les conditions applicables de YouTube. La requête transmet potentiellement l'adresse IP et des données techniques ; le cache HTTP normal du navigateur est accepté.

### Approche technique proposée

- Réutiliser uniquement `youtubeVideoId` déjà exposé après validation côté serveur ; construire le chemin d'image dans le navigateur à partir de cet ID selon un modèle fixe, sans accepter d'URL d'image depuis l'API.
- Dans la façade, afficher d'abord un bouton traduit **« Afficher la vignette »**. Ne pas initialiser `src`, précharger, préconnecter ou précharger de façon anticipée le domaine image. Au clic, affecter l'URL fixe `https://i.ytimg.com/vi/{id}/hqdefault.jpg`.
- À la réussite du chargement, afficher la miniature et l'action de lecture. En cas d'erreur, afficher **« Vignette indisponible »** et laisser le lecteur / lien générique accessible. L'action de lecture continue d'insérer l'iframe officielle séparément, sans autoplay.
- Réinitialiser l'image et son état lors du changement de dessin animé ou du retour à l'écran d'attente, pour éviter d'afficher une miniature précédente. Employer un `referrerpolicy` restrictif (`no-referrer`) et un attribut `alt` localisé.
- Étendre la directive CSP `img-src` avec uniquement `https://i.ytimg.com`; ne pas élargir les origines de scripts ou de frames. Aucun changement backend, migration, dépendance ou route.

### Tâche, dépendances et critères de fin

| ID | Travail | Zones concernées | Critères de fin |
|---|---|---|---|
| `TECH-025` | Intégrer le chargement volontaire de la miniature, son état d'erreur, les libellés FR/RU et l'origine CSP stricte ; préserver le bouton de lecture séparé et le fallback. | `templates/party/_youtube_player.html.twig`, `assets/js/party.js`, `assets/styles/app.css`, `src/EventSubscriber/CspSubscriber.php`, `translations/messages.fr.yaml`, `translations/messages.ru.yaml`, `tests/Functional/YoutubePlayerStateTest.php` | Aucun `src` distant ni connexion `i.ytimg.com` avant clic ; après clic, seule l'URL dérivée de l'ID validé est demandée ; erreur visible et traduite ; miniature réinitialisée entre tours ; lecture toujours manuelle ; CSP n'autorise que l'hôte image requis. |
| `TECH-026` | Vérifier le cadrage de confidentialité, les conditions d'utilisation applicables, et documenter le comportement / limites. | `BUSINESS_REQUIREMENTS.md`, `TECHNICAL_PLAN.md`, QA manuelle FR/RU | Consentement visible avant la requête ; cache navigateur accepté et aucune copie côté application ; preuve QA en FR et RU sur les vues hôte et participant ; en cas de non-conformité ou d'absence d'une méthode acceptable, bloquer et demander une nouvelle décision utilisateur. |

### Tests, sécurité et risques

- **Tests ciblés** : PHPUnit vérifie la directive CSP pour `i.ytimg.com`, l'exposition conditionnelle de l'ID validé et l'absence de `src` initial dans le fragment. Vérifications manuelles avec l'onglet Réseau dans les deux langues : aucune requête image avant le clic, image après clic, erreur simulée, changement de tour, puis lecture séparément par clic. Ne pas ajouter de runner JavaScript.
- **Sécurité** : l'URL est formée avec une constante d'hôte et l'ID 11 caractères validé par `YoutubeVideoResolver`; ne pas interpoler de texte utilisateur ni ajouter d'URL d'image arbitraire au payload. `img-src` n'autorise pas de wildcard. Pas de changement aux tokens, votes, `no-store` ou au document root.
- **Risque résiduel** : après le clic, `i.ytimg.com` reçoit potentiellement l'adresse IP et les métadonnées réseau; la politique de cache du navigateur n'est pas contrôlée par l'application. L'indisponibilité d'une miniature ne doit pas empêcher la lecture ou le fallback.
- **Roll-back** : retirer le bouton/chargement, les traductions et l'origine image CSP ; aucune migration ou donnée persistante ne nécessite de restauration. Garder la façade de lecture déjà approuvée.
- **Gates et release** : après implémentation et commit fonctionnel distinct, QA et Security contrôlent le même commit candidat. Aucun ZIP ni déploiement n'est autorisé avant les étapes habituelles et une demande explicite de déploiement.

### Décisions et statut

1. **Comportement** : validé par l'utilisateur le 2026-12-08 — clic explicite pour charger la vignette, clic distinct pour lire la vidéo.
2. **Cache navigateur** : accepté par l'utilisateur lors de la validation de la spécification fonctionnelle.
3. **Révision 5** : reste approuvée pour le catalogue ; cette révision ne change pas son périmètre.
4. **Agent Technical Planning dédié** : aucun bot spécialisé n'est configuré dans Orca ; le présent delta est préparé manuellement à partir de `agents/technical-planning.md`.

**Statut courant : `APPROVED_BY_USER`** (approbation explicite reçue le 2026-12-08). Le développement est autorisé selon `TECH-025` et `TECH-026`, avec blocage obligatoire si aucune méthode de miniature conforme aux conditions applicables de YouTube n'est confirmée.

---

## 19. Révision 7 — remplacement supplémentaire de Super Baloo

### Cadrage et état des preuves

- Le 2026-12-09, l'utilisateur a confirmé conserver 25 entrées, viser 1990–2009 inclus et remplacer également Super Baloo (1990). Il a choisi **Beyblade / Бейблэйд (année proposée : 2001)** comme candidat provisoire.
- Le périmètre catalogue passe de dix à **onze remplacements** : les dix titres de 1980–1989 et Super Baloo sortent du catalogue actif ; les quatorze autres entrées restent inchangées. Le catalogue actif conserve 25 titres.
- L'utilisateur indique disposer de preuves pour la présence en Russie des autres titres, mais aucune référence n'a été fournie dans cette validation. Les sources de diffusion/disponibilité et les années de première diffusion des onze remplaçants, dont Beyblade, restent à documenter ; elles ne bloquent plus le code selon la décision inscrite en révision 8.
- La révision 5 reste la base technique approuvée pour dix remplacements, mais n'autorise pas ce remplacement supplémentaire. La stratégie d'instantanés et d'historique reste applicable ; aucune œuvre, partie, vote ou SVG n'est supprimé.

### Ajustements au plan de travail

| Tâche | Delta révision 7 |
|---|---|
| `TECH-019` | Documenter les onze remplaçants : année originale, titre FR/RU et preuve datée de diffusion/disponibilité ou notoriété en France et en Russie. Poursuivre ce travail en parallèle ; l'absence de source ne bloque pas l'implémentation, conformément à la décision utilisateur du 2026-12-09. Ne jamais présenter comme vérifiée une donnée sans référence. |
| `TECH-020` | Même migration additive et même stratégie de backfill qu'en révision 5 ; préserver dans l'historique les onze œuvres retirées (dix titres des années 1980 et Super Baloo). |
| `TECH-021` | Ajouter les onze candidats validés avec des slugs distincts, synchroniser exactement 25 entrées actives et conserver les onze œuvres retirées comme historiques. |
| `TECH-022` | Inchangé : les parties existantes utilisent leur instantané ; les nouvelles parties ne voient que les 25 œuvres actives. |
| `TECH-023` | Tracer onze entrées historiques et les sources des 25 entrées actives ; les placeholders restent utilisés sans licence redistribuable. |
| `TECH-024` | Inchangé : rollback non destructif, QA et Security sur le même commit candidat, paquet Hostinger sûr, aucun déploiement implicite. |

### Vérifications et approbation requises

- Confirmer par tests que le catalogue actif compte exactement 25 œuvres, contient uniquement les années 1990–2009, ne contient ni les dix titres 1980–1989 ni Super Baloo, et inclut Beyblade selon le choix utilisateur. Les tests ne valident pas la diffusion ou la notoriété des œuvres.
- Vérifier l'idempotence du seed sur deux exécutions, la conservation de onze entrées historiques, des votes existants et des parties anciennes via leurs instantanés ; conserver les parcours FR/RU, tests de vote et résultats prévus en révision 5.
- Exécuter `git diff --check` sur les documents ; aucune autre validation ou modification de code n'est incluse dans cette révision de plan.

**Statut de la révision 7 : `APPROVED_BY_USER`** (approbation explicite reçue le 2026-12-09). La révision 8 précise que `TECH-019` est non bloquante pour l'implémentation.

---

## 20. Révision 8 — sources de TECH-019 non bloquantes

- **Décision utilisateur (2026-12-09)** : « N'attend pas les sources pour TECH-019 ». Cette instruction autorise la poursuite de l'implémentation sans attendre les références documentaires manquantes.
- **Effet sur le plan** : conserver `TECH-019` comme tâche de traçabilité en parallèle, mais supprimer sa dépendance préalable avec `TECH-021` (seed et nouveaux placeholders) et les tâches d'implémentation suivantes. La sélection des onze remplaçants et leurs années restent les valeurs provisoires approuvées au §19.
- **Fiabilité des données** : l'utilisateur a indiqué disposer de preuves de présence en Russie pour les autres titres, sans avoir transmis leurs références ; la présence et l'année de Beyblade n'ont pas été indépendamment établies ici. Les tests doivent vérifier le format et la cohérence du catalogue, pas prétendre prouver une diffusion non sourcée.
- **Aucune autre dérogation** : le catalogue actif reste à 25 œuvres (1990–2009), les onze œuvres retirées et leurs votes restent historiques, les instantanés de parties et le rollback non destructif restent requis. QA et Security examinent le même commit candidat après l'implémentation.

**Statut de la révision 8 : `APPROVED_BY_USER`**, sur instruction explicite de ne pas attendre les sources de `TECH-019` pour poursuivre. La recherche de sources continue séparément et n'est pas une dépendance au code.

---

## 21. Révision 9 — portabilité de la chaîne MariaDB

- **Décision utilisateur (2026-12-09)** : corriger et tester toute la chaîne sur une instance MariaDB ; l'utilisateur confirme qu'aucune de ces migrations n'a été exécutée sur MariaDB et autorise une instance MariaDB locale temporaire.
- **Correction** : reconstruire le schéma initial avec les types/contraintes de l'API Schéma Doctrine, créer les tables parentes avant leurs dépendances et rendre le rollback de provenance portable (suppression des colonnes plutôt que reconstruction SQLite de la table).
- **Compatibilité existante** : une base qui a déjà enregistré ces identifiants de migration ne rejoue pas leur méthode `up()`. Vérifier les versions et le schéma d'une base existante avant mise à jour ; ne jamais considérer la correction de source comme une migration de réparation de données.
- **Gate** : exécuter une installation vide `migrations:migrate`, valider le schéma Doctrine, exécuter la commande de seed et contrôler les tables, index, clés étrangères et 25 œuvres sur MariaDB, puis vérifier les `down()` sur la seule base jetable.
- **Résultat réel** : MariaDB `11.8.9-MariaDB` temporaire, liée à `127.0.0.1`; quatre migrations `up` et `down` validées, schéma Doctrine synchronisé, seed répété à 25 œuvres actives, et backfill confirmé avec `JSON_LENGTH(catalog_snapshot_ids)=25`.
- **Limite** : l'instance locale utilise bien la version cible `11.8.9-MariaDB`, mais les accès, permissions, sauvegardes et contraintes de l'hébergement Hostinger restent à vérifier séparément.

**Statut de la révision 9 : approuvée par la demande explicite de correction et de test sur MariaDB.**
