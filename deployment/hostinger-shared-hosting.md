# Hostinger — hébergement mutualisé (décisions confirmées)

## Environnement cible confirmé
- PHP : **8.3.37** (vérifier le panneau Hostinger avant chaque packaging).
- Base de données : **MariaDB 11.8.9** (`11.8.9-MariaDB-log`) — configurer `serverVersion=11.8.9-MariaDB` dans l'URL Doctrine.
- Document root imposé : **`public_html/`** (et non `public/`).

## Structure de déploiement sûre (alternative hors `.htaccess` seul)
- Placer l'application Symfony (`src/`, `config/`, `vendor/`, `var/`, `migrations/`, `templates/`, `translations/`, `.env.local`) dans un répertoire **hors `public_html/`**, ex. `../mandarin_app/` au même niveau que `public_html/`.
- Ne déposer dans `public_html/` **que** le contenu de `public/` (`index.php` adapté, `.htaccess`, `images/`, `assets/`).
- Adapter `public_html/index.php` pour pointer vers `../mandarin_app/vendor/autoload_runtime.php` (ou créer un lien symbolique vers `mandarin_app/public/index.php` si SSH disponible).
- Ainsi, aucun fichier privé (`src/`, `config/`, `vendor/`, `var/`, migrations, secrets) n'est accessible via HTTP. `.htaccess` seul ne suffit pas.

## Secrets
- `APP_SECRET` et `DATABASE_URL` (MariaDB) exclusivement dans `mandarin_app/.env.local` — jamais commités, jamais inclus dans le ZIP de release.

## Construction du ZIP (Release Manager)
- Inclure : `src/`, `config/`, `migrations/`, `templates/`, `translations/`, `public/`, `assets/`, `composer.json`, `composer.lock`, `symfony.lock`, `bin/`.
- Exclure : `.env.local`, `.env.local.php`, `var/cache/*`, `var/log/*`, `var/data_*.db`, `.git/`, tests, rapports, données réelles.
- Inspecter le ZIP avant remise et obtenir la validation humaine finale avant tout déploiement.

## Contrôles pré-déploiement
- Vérifier version PHP réelle, extensions (`pdo_mysql`, `intl`, `ctype`, `iconv`, `tokenizer`), limites d'hébergement et accès SSH/Composer réellement disponibles.
- `php bin/console doctrine:migrations:migrate` uniquement après sauvegarde vérifiée de la base.
- Vérifier que `public_html/` ne contient aucun fichier privé (test HTTP direct sur un chemin interdit).
- Ne jamais écraser ou supprimer les releases précédentes.
