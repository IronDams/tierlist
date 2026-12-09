# Rollback — modèle
Uniquement après décision explicite. Identifier la release précédente conservée et vérifier sa compatibilité ; rebascule applicative si possible ; restaurer la base seulement si nécessaire depuis une sauvegarde vérifiée ; contrôler parcours, permissions et logs ; documenter l'incident sans données sensibles. Un rollback applicatif ne garantit pas la réversibilité d'une migration.

## Migration `Version20261205134000` (colonnes `image_source_url` / `image_license`)
Migration additive et réversible. Annulation ciblée possible sans restauration de sauvegarde :
`php bin/console doctrine:migrations:execute "DoctrineMigrations\Version20261205134000" --down`
(cette commande retire les deux colonnes nullable de `cartoon` sans toucher aux votes ni aux parties ; les 25 enregistrements du catalogue sont conservés). Ne jamais exécuter la migration initiale `Version20261204221227` en `down` sur une base contenant des données.

## Migration `Version20261205153000` (colonnes `youtube_video_id` / `youtube_video_status`, révision 4)
Migration additive et réversible, écrite via l'API Schéma Doctrine. Annulation ciblée possible sans restauration de sauvegarde :
`php bin/console doctrine:migrations:execute "DoctrineMigrations\Version20261205153000" --down`
(elle supprime les deux colonnes video de `cartoon` sans toucher aux votes, parties ou images ; après rollback, l'application revient au comportement de fallback permanent — lien générique uniquement, aucun effet de bord). Ne jamais modifier les migrations déjà appliquées.

## Migration `Version20261209100000` (catalogue actif et snapshots de parties)
Cette migration retire en `down()` les colonnes `cartoon.is_active` et `party_session.catalog_snapshot_ids`, avec avertissements explicites.

Après une migration ayant permis la création de parties/votes sur le nouveau catalogue, ne pas utiliser le `down()` comme rollback destructeur. Restaurer d'abord une sauvegarde vérifiée complète ou corriger en avant. Le `down()` seul ne restaure pas les anciennes lignes actives, les titres retirés ni les snapshots applicatifs après modification.

Avant tout rollback, conserver une sauvegarde vérifiée de la base, des fichiers publics et du commit précédent. Ne jamais supprimer les lignes `Cartoon`, leurs `Vote` ou leurs SVG historiques.
