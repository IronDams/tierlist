# Rollback — modèle
Uniquement après décision explicite. Identifier la release précédente conservée et vérifier sa compatibilité ; rebascule applicative si possible ; restaurer la base seulement si nécessaire depuis une sauvegarde vérifiée ; contrôler parcours, permissions et logs ; documenter l'incident sans données sensibles. Un rollback applicatif ne garantit pas la réversibilité d'une migration.

## Migration `Version20261205134000` (colonnes `image_source_url` / `image_license`)
Migration additive et réversible. Annulation ciblée possible sans restauration de sauvegarde :
`php bin/console doctrine:migrations:execute "DoctrineMigrations\Version20261205134000" --down`
(cette commande retire les deux colonnes nullable de `cartoon` sans toucher aux votes ni aux parties ; les 25 enregistrements du catalogue sont conservés). Ne jamais réexécuter ni modifier `Version20261204221227`.

## Migration `Version20261205153000` (colonnes `youtube_video_id` / `youtube_video_status`, révision 4)
Migration additive et réversible, écrite via l'API Schéma Doctrine. Annulation ciblée possible sans restauration de sauvegarde :
`php bin/console doctrine:migrations:execute "DoctrineMigrations\Version20261205153000" --down`
(elle supprime les deux colonnes video de `cartoon` sans toucher aux votes, parties ou images ; après rollback, l'application revient au comportement de fallback permanent — lien générique uniquement, aucun effet de bord). Ne jamais modifier les migrations déjà appliquées.
