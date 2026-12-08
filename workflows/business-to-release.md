# Workflow du besoin à la release
1. Business Analyst produit `BUSINESS_REQUIREMENTS.md`.
2. L'utilisateur valide explicitement le cadrage.
3. Technical Planning analyse le dépôt et produit `TECHNICAL_PLAN.md`.
4. L'utilisateur approuve explicitement le plan.
5. L'agent de développement réellement configuré dans Orca exécute les tâches approuvées et crée un commit distinct après chaque élément fonctionnel indépendant, une fois ses tests ciblés réussis. Chaque commit contient uniquement le changement fonctionnel et sa documentation/tests directement liés.
6. Testing & QA et Security Auditor contrôlent le même commit candidat final, en parallèle si Orca le permet. Statuts `PASS`, `PASS_WITH_WARNINGS`, `FAIL`. Tout FAIL bloque. Toute modification après les gates nécessite un nouveau contrôle sur le nouveau commit.
7. Deployment & Release Manager construit et inspecte le ZIP et prépare les guides.
8. Validation humaine finale.
9. Déploiement distant seulement sur demande et confirmation explicites de la cible, du protocole, de la sauvegarde et du rollback.
Arrêter si besoin ambigu, validation manquante, preuve absente, gate en échec ou package contenant secrets/données réelles. Après correction, relancer les contrôles sur le nouveau commit.
