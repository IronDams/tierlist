# Workflow du besoin à la release
1. Business Analyst produit `BUSINESS_REQUIREMENTS.md`.
2. L'utilisateur valide explicitement le cadrage.
3. Technical Planning analyse le dépôt et produit `TECHNICAL_PLAN.md`.
4. L'utilisateur approuve explicitement le plan.
5. L'agent de développement réellement configuré dans Orca exécute les tâches approuvées.
6. Testing & QA et Security Auditor contrôlent le même commit candidat, en parallèle si Orca le permet. Statuts `PASS`, `PASS_WITH_WARNINGS`, `FAIL`. Tout FAIL bloque.
7. Deployment & Release Manager construit et inspecte le ZIP et prépare les guides.
8. Validation humaine finale.
9. Déploiement distant seulement sur demande et confirmation explicites de la cible, du protocole, de la sauvegarde et du rollback.
Arrêter si besoin ambigu, validation manquante, preuve absente, gate en échec ou package contenant secrets/données réelles. Après correction, relancer les contrôles sur le nouveau commit.
