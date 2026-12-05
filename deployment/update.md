# Mise à jour — modèle
Identifier la release actuelle et sauvegarder fichiers/base ; construire une nouvelle release dans un répertoire distinct ; vérifier commit, rapports et package ; configurer secrets hors document root ; exécuter migrations selon procédure validée ; basculer sans écraser l'ancienne release ; vérifier parcours et logs ; conserver l'ancienne release jusqu'à validation. Ne pas lancer de migration destructive sans restauration testée.

## Chaîne de migrations actuelle
- `Version20261204221227` — schéma initial (figée, jamais modifiée).
- `Version20261205134000` — ajout nullable `cartoon.image_source_url` / `cartoon.image_license` (TECH-008, réversible, aucun impact sur les 25 enregistrements). Annulation : voir `deployment/rollback.md`.
