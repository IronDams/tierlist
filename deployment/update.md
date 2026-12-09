# Mise à jour — modèle
Identifier la release actuelle et sauvegarder fichiers/base ; construire une nouvelle release dans un répertoire distinct ; vérifier commit, rapports et package ; configurer secrets hors document root ; exécuter migrations selon procédure validée ; basculer sans écraser l'ancienne release ; vérifier parcours et logs ; conserver l'ancienne release jusqu'à validation. Ne pas lancer de migration destructive sans restauration testée.

## Chaîne de migrations actuelle
- `Version20261204221227` — schéma initial, construit via l'API Schéma Doctrine avec les tables parentes créées avant leurs tables dépendantes ; portable SQLite/MariaDB.
- `Version20261205134000` — ajout nullable `cartoon.image_source_url` / `cartoon.image_license` (TECH-008, réversible par suppression de colonnes via l'API Schéma, aucun impact sur les 25 enregistrements). Annulation : voir `deployment/rollback.md`.
- `Version20261205153000` — ajout nullable `cartoon.youtube_video_id` / `cartoon.youtube_video_status` (TECH-013, révision 4 lecteur YouTube `FR-10`, écrite via l'API Schéma Doctrine pour portabilité SQLite/MariaDB, aucun impact sur les 25 enregistrements). Annulation : voir `deployment/rollback.md`.
- `Version20261209100000` — ajout `cartoon.is_active` et `party_session.catalog_snapshot_ids`; snapshot préalable de chaque partie existante avec ses identifiants ordonnés. Lancer ensuite `php bin/console app:seed-cartoons` pour rendre exactement 25 œuvres actives.

La portabilité de la chaîne a été corrigée avant tout déploiement MariaDB. Vérification locale sur MariaDB 11.8.9 : les quatre migrations `up` et `down`, `doctrine:schema:validate`, le seed répété (25 œuvres actives) et le backfill d'un instantané de 25 œuvres sont passés. Ce test local ne remplace pas une vérification d'accès et de sauvegarde sur Hostinger.

Ces versions ne doivent plus être modifiées après la première release. Les bases existantes qui enregistrent déjà ces versions ne rejouent pas leurs migrations `up()` ; vérifier `doctrine:migrations:status` et le schéma réel avant une mise à jour. Pour une base neuve, exécuter toute la chaîne après création de la base et sauvegarde conforme à la procédure.

## Données vidéo (`FR-10`, révision 4)
Après la migration, les 25 œuvres démarrent avec `youtube_video_id`/`youtube_video_status` à `NULL` (fallback : lien générique, aucun lecteur affiché). L'enregistrement d'une vidéo se fait uniquement via la commande validée `php bin/console app:cartoon:set-video ...` après test d'intégration positif, traçé dans `docs/VIDEO_SOURCES.md` (0 ID sans preuve datée).
