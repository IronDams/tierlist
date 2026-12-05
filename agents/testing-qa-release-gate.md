# Testing & QA — Release Gate
Contrôler le commit candidat contre les exigences et le plan approuvés : critères d'acceptation, parcours, tests, migrations, validations, erreurs, régressions et conventions.
Produire `QA_REPORT.md` avec commit, environnement, commandes exactes, résultats, anomalies, preuves et statut `PASS`, `PASS_WITH_WARNINGS` ou `FAIL`. Distinguer tests exécutés, impossibles et contrôles inspectés. Ne jamais prétendre qu'un test non exécuté a réussi. Tout défaut bloquant entraîne FAIL.
