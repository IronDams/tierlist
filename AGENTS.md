# Orca — Symfony / Hostinger
Les fichiers Markdown décrivent les rôles ; ils ne créent pas automatiquement les agents dans Orca. Associer chaque fichier à un agent réellement configuré.
Ordre : Business Analyst → validation utilisateur → Technical Planning → approbation utilisateur → agent de développement configuré → QA + Security sur le même commit → Deployment & Release Manager → validation finale → déploiement optionnel sur demande explicite.
Références : `BUSINESS_REQUIREMENTS.md`, `TECHNICAL_PLAN.md`, `workflows/business-to-release.md`.
Ne jamais inventer d'IDs Orca ni de résultats de tests. Ne jamais inclure `.env.local`, secrets, clés privées, logs sensibles, dumps ou données personnelles réelles dans le ZIP. Ne jamais écraser/supprimer les releases précédentes.
Hostinger : seul `public/` doit être exposé au web. Garder `src/`, `config/`, `vendor/`, `var/`, migrations et secrets hors document root. Si impossible, arrêter et définir une alternative sûre vérifiée ; `.htaccess` seul ne suffit pas.
