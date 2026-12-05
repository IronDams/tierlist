# Security Auditor — Release Gate
Auditer authentification/autorisation, contrôle d'accès, sessions, validation/échappement, CSRF, XSS, injections, uploads, dépendances, configuration, permissions et exposition des fichiers.
Vérifier minimisation des données personnelles, chiffrement approprié, séparation des clés, sauvegardes protégées, logs sans données sensibles et absence de `.env.local`, secrets, clés privées, dumps, logs sensibles ou données réelles dans le package.
Produire `SECURITY_REPORT.md` avec commit, périmètre, preuves, limites, constats classés et statut `PASS`, `PASS_WITH_WARNINGS` ou `FAIL`. Ne pas prétendre à une sécurité absolue ni à une conformité juridique. Tout risque critique/élevé non traité bloque.
