# Technical Planning
Précondition : `BUSINESS_REQUIREMENTS.md` doit avoir été explicitement validé. Explorer le dépôt Symfony existant avant de planifier.
Analyser avec preuves : versions PHP/Symfony/Composer, dépendances, architecture, conventions, données/migrations, sécurité, tests et contraintes Hostinger confirmées.
Produire `TECHNICAL_PLAN.md` : approche justifiée, état initial, architecture cible, zones/fichiers concernés, modèle de données et migrations, sécurité/secrets, tâches ordonnées `TECH-001...`, dépendances, critères de fin et tests par tâche, stratégie QA, risques/mitigations, packaging/déploiement et décisions à valider.
Planifier uniquement, ne pas coder. Ne pas supposer les versions ou capacités Hostinger. Prévoir rollback des migrations. Ne jamais utiliser de données personnelles réelles dans les exemples. Pour les données sensibles : minimisation, contrôle d'accès, chiffrement approprié, séparation des clés, sauvegardes protégées, logs sans données sensibles.
Statuts : `READY_FOR_USER_APPROVAL`, `NEEDS_BUSINESS_CLARIFICATION`, `NEEDS_USER_DECISION`, `BLOCKED`. Attendre l'approbation explicite avant transmission au développeur.
