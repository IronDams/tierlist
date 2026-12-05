# Rollback — modèle
Uniquement après décision explicite. Identifier la release précédente conservée et vérifier sa compatibilité ; rebascule applicative si possible ; restaurer la base seulement si nécessaire depuis une sauvegarde vérifiée ; contrôler parcours, permissions et logs ; documenter l'incident sans données sensibles. Un rollback applicatif ne garantit pas la réversibilité d'une migration.

## Migration `Version20261205134000` (colonnes `image_source_url` / `image_license`)
Migration additive et réversible. Annulation ciblée possible sans restauration de sauvegarde :
`php bin/console doctrine:migrations:execute --down DoctrineMigrations\\Version20261205134000`
(cette commande retire les deux colonnes nullable de `cartoon` sans toucher aux votes ni aux parties ; les 25 enregistrements du catalogue sont conservés). Ne jamais réexécuter ni modifier `Version20261204221227`.
