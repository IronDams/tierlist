# Technical Plan — Tier List Dessins Animés (1980–2000, FR/RU) en mode Party

**Statut** : `APPROVED_BY_USER`  
**Rôle** : Technical Planning  
**Date** : 2026-12-04  
**Référence cadrage** : [BUSINESS_REQUIREMENTS.md](BUSINESS_REQUIREMENTS.md) (validé par l'utilisateur)

---

## 1. État initial constaté (Preuves)
- **Dépôt** : Aucun squelette Symfony ni `composer.json` présent à la racine (`AGENTS.md`, `BUSINESS_REQUIREMENTS.md`, `README.md`, `agents/`, `checklists/`, `deployment/`, `workflows/`).
- **Environnement local observé** :
  - `php -v` : **PHP 8.3.28** (`C:\laragon\bin\php\php-8.3.28-Win32-vs16-x64\php.exe`)
  - `composer --version` : **Composer 2.8.4**
- **Contraintes Hostinger** (cf. [deployment/hostinger-shared-hosting.md](deployment/hostinger-shared-hosting.md)) :
  - **Version PHP cible confirmée** : **PHP 8.3.37**.
  - **Base de données cible confirmée** : **MariaDB 11.8.9 (`11.8.9-MariaDB-log`)**.
  - **Document root imposé** : **`public_html/`** est exposé au web au lieu de `public/`.
  - **Alternative sûre retenue (hors `.htaccess` seul)** : Placer l'application Symfony (`src/`, `config/`, `vendor/`, `var/`, `migrations/`, `.env.local`) dans un répertoire **hors `public_html/`** (ex. `../mandarin_app/` au même niveau que `public_html/`), et ne déposer dans `public_html/` **que** le contenu de `public/` (`index.php`, `.htaccess`, `images/`, `assets/`), avec `public_html/index.php` pointant vers `../mandarin_app/vendor/autoload_runtime.php`. Ainsi, aucun fichier privé n'est accessible via HTTP.

---

## 2. Approche technique justifiée
- **Framework** : **Symfony 7.2** (pleinement compatible avec **PHP 8.3.28** local et **PHP 8.3.37** sur Hostinger).
- **Frontend & Assets** : **Twig + Symfony AssetMapper** (zéro dépendance Node.js/Webpack pour le build de production, déploiement ZIP simplifié sur Hostinger mutualisé) + CSS responsive mobile-first (interface joueur type Kahoot) et desktop (vue hôte).
- **Synchronisation mode Party (Option B)** : **Polling HTTP JSON** léger côté client (`fetch` toutes les 1,5–2 s vers `/api/party/{code}/state`) plutôt que WebSockets/Mercure, afin de garantir la compatibilité avec un hébergement mutualisé Hostinger sans daemon persistant.
- **Base de données** : **Doctrine ORM + Doctrine Migrations** configuré pour **MariaDB 11.8.9** (`serverVersion=11.8.9-MariaDB`) en cible Hostinger, et SQLite pour les tests automatisés PHPUnit.
- **Bilinguisme FR / RU** : Composant **Symfony Translation** (`messages.fr.yaml`, `messages.ru.yaml`) + sélecteur de langue (`fr` / `ru`) conservé en session HTTP.
- **Vignettes & liens génériques** : Vignettes SVG stylisées hébergées localement dans `public/images/cartoons/` (évite tout blocage CORS/hotlink ou problème de droits sur des captures tierces) + lien générique externe (`https://`, ouvert avec `target="_blank" rel="noopener noreferrer"`).

---

## 3. Architecture cible et zones/fichiers concernés
```text
public/                     # Seul dossier exposé au web (Hostinger document root)
  index.php
  images/cartoons/*.svg     # 25 vignettes locales
src/
  Controller/
    HomeController.php      # Accueil + choix langue + création/rejointe partie
    PartyHostController.php # Création partie, salon hôte, passage au tour suivant, résultat
    PartyPlayController.php # Connexion code+pseudo, écran de vote mobile/desktop
    PartyApiController.php  # Endpoints JSON (état de session, vote, clôture/avance tour)
  Entity/
    Cartoon.php
    PartySession.php
    Participant.php
    Vote.php
  Repository/
    CartoonRepository.php
    PartySessionRepository.php
    ParticipantRepository.php
    VoteRepository.php
  Service/
    PartyCodeGenerator.php  # Génération de code court type Kahoot (ex: 6 caractères)
    TierCalculator.php      # Calcul moyenne des votes (S=5..D=1) + arrondi au tier
    CartoonCatalogSeeder.php# Chargement idempotent des 25 dessins animés validés
  DataFixtures/ ou Command/
    SeedCartoonsCommand.php # Commande `app:seed-cartoons` (exécutable en prod/install)
migrations/
  Version*.php              # Migrations réversibles (`up()` et `down()`)
templates/
  base.html.twig
  home/index.html.twig
  party/host.html.twig
  party/play.html.twig
  party/results.html.twig
translations/
  messages.fr.yaml
  messages.ru.yaml
assets/
  styles/app.css
  controllers/ ou js/party.js
tests/
  Unit/TierCalculatorTest.php
  Unit/PartyCodeGeneratorTest.php
  Functional/PartyFlowTest.php
```

---

## 4. Modèle de données et migrations (avec Rollback)

### Entités
1. **`Cartoon`**
   - `id` (int, PK)
   - `slug` (string, unique, 64)
   - `titleFr` (string, 150)
   - `titleRu` (string, 150)
   - `releaseYear` (smallint : 1980–2000)
   - `imagePath` (string, 255)
   - `genericUrl` (string, 500)
   - `sortOrder` (smallint)
2. **`PartySession`**
   - `id` (int, PK)
   - `code` (string, unique, 8 — ex. 6 caractères alphanumériques sans ambiguïté `0/O/1/I`)
   - `hostToken` (string, 64 — jeton aléatoire stocké en session navigateur de l'hôte pour autoriser le pilotage sans compte)
   - `status` (string, 20 : `waiting`, `playing`, `finished`)
   - `currentCartoonIndex` (smallint, default 0)
   - `roundStatus` (string, 20 : `voting`, `revealed`)
   - `createdAt` (datetime_immutable)
   - `updatedAt` (datetime_immutable)
3. **`Participant`**
   - `id` (int, PK)
   - `partySession` (ManyToOne → `PartySession`, `onDelete="CASCADE"`)
   - `nickname` (string, 30)
   - `participantToken` (string, 64 — jeton aléatoire éphémère de session)
   - `joinedAt` (datetime_immutable)
   - Index unique `(party_session_id, nickname)` pour éviter les doublons de pseudo dans une même partie.
4. **`Vote`**
   - `id` (int, PK)
   - `partySession` (ManyToOne → `PartySession`, `onDelete="CASCADE"`)
   - `participant` (ManyToOne → `Participant`, `onDelete="CASCADE"`)
   - `cartoon` (ManyToOne → `Cartoon`, `onDelete="CASCADE"`)
   - `tierValue` (smallint : `5=S, 4=A, 3=B, 2=C, 1=D`)
   - `votedAt` (datetime_immutable)
   - Contrainte d'unicité `(party_session_id, participant_id, cartoon_id)` garantissant `BR-05` (1 vote par participant et par dessin animé).

### Stratégie de migration & Rollback
- Chaque modification de schéma passe par une migration Doctrine versionnée dans `migrations/`.
- Chaque classe `Version*` implémente explicitement `up()` et `down()` (ex. `DROP TABLE vote`, `DROP TABLE participant`, `DROP TABLE party_session`, `DROP TABLE cartoon`).
- Procédure rollback : `php bin/console doctrine:migrations:execute --down 'DoctrineMigrations\Version...'` après restauration de la sauvegarde BDD si nécessaire.

---

## 5. Sécurité, confidentialité et secrets
- **Aucune donnée sensible** (`NFR-01`) : pas d'email, pas de mot de passe, pas de donnée personnelle. Les jetons `hostToken` et `participantToken` sont des identifiants techniques aléatoires (`random_bytes(32)`) éphémères stockés en session Symfony.
- **Contrôle d'accès** :
  - Seul le détenteur du `hostToken` valide en session peut démarrer la partie, clôturer un tour ou passer au dessin animé suivant.
  - Seul un `participantToken` rattaché à la `PartySession` peut soumettre un vote.
- **Protection des formulaires & API** :
  - Protection CSRF sur les formulaires HTML.
  - Validation stricte des entrées : code de partie alphanumérique, pseudo nettoyé (1–30 caractères, échappé automatiquement par Twig), `tierValue` contraint dans `[1..5]`.
  - Validation stricte des URLs `genericUrl` (schéma `https://` uniquement).
- **Secrets** : `APP_SECRET` et `DATABASE_URL` exclusivement dans `.env.local` sur le serveur (jamais commités, jamais inclus dans le ZIP de release).
- **Logs** : Aucun secret ni jeton de session loggé.

---

## 6. Tâches ordonnées (`TECH-*`)

| ID | Tâche | Dépendances | Critères de fin & Tests |
|---|---|---|---|
| `TECH-001` | Initialiser le projet Symfony (`webapp` minimal / Twig / Doctrine / AssetMapper / Translation / PHPUnit) et configurer `.gitignore` + `.env` | Plan approuvé | `php bin/console about` OK ; `.env.local` ignoré par Git ; seul `public/` exposé |
| `TECH-002` | Créer les entités (`Cartoon`, `PartySession`, `Participant`, `Vote`), les repositories et la migration initiale réversible (`up`/`down`) | `TECH-001` | `doctrine:schema:validate` OK ; migration `up` et `down` testées |
| `TECH-003` | Implémenter le catalogue des 25 dessins animés validés (`SeedCartoonsCommand` + 25 vignettes SVG dans `public/images/cartoons/` + liens génériques `https://`) | `TECH-002` | Commande `app:seed-cartoons` idempotente ; 25 œuvres FR/RU présentes |
| `TECH-004` | Implémenter `PartyCodeGenerator` et `TierCalculator` (moyenne `S=5..D=1`, arrondi au tier le plus proche, gestion 0 vote) | `TECH-002` | Tests unitaires `TierCalculatorTest` et `PartyCodeGeneratorTest` verts |
| `TECH-005` | Implémenter les contrôleurs et API (`HomeController`, `PartyHostController`, `PartyPlayController`, `PartyApiController`) avec contrôle d'accès par tokens de session | `TECH-003`, `TECH-004` | Tests fonctionnels `PartyFlowTest` : création, connexion code+pseudo, vote unique, calcul moyenne, fin de partie |
| `TECH-006` | Implémenter les vues Twig bilingues (`translations/messages.fr.yaml`, `messages.ru.yaml`), le CSS responsive et le polling JS (`party.js`) | `TECH-005` | Bascule FR/RU fonctionnelle ; écrans hôte, joueur, salon et tier list finale opérationnels sans erreur JS |
| `TECH-007` | Mettre à jour les guides `deployment/` si nécessaire et préparer la vérification pré-QA (linter, PHPUnit, check secrets) | `TECH-006` | Suite PHPUnit complète verte ; aucun secret ou donnée réelle dans le dépôt |

---

## 7. Stratégie QA et Sécurité (post-développement)
- **Testing & QA** :
  - Exécution de la suite PHPUnit complète (`TierCalculatorTest`, `PartyCodeGeneratorTest`, `PartyFlowTest`).
  - Vérification des traductions FR/RU, du défilement des 25 œuvres, du calcul de moyenne et du responsive mobile/desktop.
- **Security Auditor** :
  - Vérification de l'isolation `public/`, absence de secrets/tokens dans les logs ou le dépôt, contrôle d'accès hôte/participant, validation des entrées et absence de XSS/injection SQL.

---

## 8. Risques, mitigations et packaging/déploiement
- **Risque : Version PHP sur Hostinger < 8.2** → *Mitigation* : Vérifier le panneau Hostinger avant le packaging ; si PHP 8.1, utiliser Symfony 6.4 LTS.
- **Risque : Charge polling avec de nombreux joueurs** → *Mitigation* : Endpoint `/api/party/{code}/state` léger (requête indexée par `code`), intervalle 2 s, arrêt automatique du polling en statut `finished`.
- **Packaging Hostinger (`public_html/`)** :
  - Dans le dépôt et les tests locaux, la structure standard Symfony (`public/`) est conservée.
  - Pour le livrable/guide Hostinger : séparation stricte entre `mandarin_app/` (hors document root : `src/`, `config/`, `vendor/`, `var/`, `migrations/`, `templates/`, `translations/`) et `public_html/` (contenu de `public/` uniquement, avec `index.php` adapté vers `../mandarin_app/vendor/autoload_runtime.php` — ou lien symbolique si SSH disponible).
  - Construction du ZIP sans `.env.local`, `var/cache/*`, `var/log/*`, `.git/`, ni tests/données réelles ; inspection du ZIP et validation humaine finale avant tout déploiement.

---

## 9. Décisions à valider par l'utilisateur
1. ~~**Version PHP / BDD sur Hostinger**~~ : **Confirmé** — PHP **8.3.37** et **MariaDB 11.8.9** (`11.8.9-MariaDB-log`).
2. ~~**Vignettes**~~ : **Confirmé** — 25 vignettes SVG stylisées générées localement dans `public/images/cartoons/`.
3. **Approbation du plan** : Approuvez-vous ce `TECHNICAL_PLAN.md` pour lancer le développement (`TECH-001` à `TECH-007`) ?
