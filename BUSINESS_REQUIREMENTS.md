# Business Requirements — Tier List Dessins Animés (1980–2000, France & Russie) en mode Party

**Statut** : `READY_FOR_USER_VALIDATION`  
**Rôle** : Business Analyst  
**Date** : 2026-12-04

---

## 1. Contexte et objectifs (Faits)
- Créer une application web de **tier list** portant sur les **dessins animés des années 1980 à 2000** connus en commun en **France et en Russie**.
- Proposer un **mode party à plusieurs** piloté par l'hôte (façon Kahoot) : les dessins animés défilent un par un et les participants votent en direct.
- Permettre la **connexion à une partie via un code** (comme sur Kahoot) accompagné d'un **pseudonyme**.
- Proposer une **interface bilingue (Français / Russe)**.
- **Aucune donnée sensible** ne doit être collectée ou traitée.
- Contexte dépôt : application destinée à être hébergée sur **Hostinger** (cf. [AGENTS.md](AGENTS.md)).

---

## 2. Acteurs et rôles
- **Hôte / Créateur de partie** : crée une session de tier list, obtient le code de partie à partager, lance la partie et fait défiler les dessins animés tour par tour.
- **Participant / Joueur** : rejoint une partie existante en saisissant le **code de partie** et un **pseudonyme**, puis vote en direct pour le rang de chaque dessin animé.

---

## 3. Périmètre et exclusions

### Inclus
- Interface bilingue **Français / Russe** (sélecteur de langue).
- Création de partie par un hôte avec génération d'un **code de session**.
- Connexion des participants via **code de partie + pseudonyme**.
- Défilement des dessins animés **un par un** piloté par l'hôte (mode Kahoot).
- Vote en direct des participants sur les rangs classiques **`S`, `A`, `B`, `C`, `D`**.
- Calcul du rang final de chaque dessin animé par **moyenne des votes**.
- Affichage pour chaque œuvre : **vignette/image**, **titre** (FR/RU) et **lien générique** (ex. lien externe d'information ou générique).
- Catalogue prédéfini de dessins animés 1980–2000 communs France / Russie (liste proposée en §11 à valider).

### Exclusions
- Collecte ou stockage de données sensibles (mots de passe, emails, données bancaires, données personnelles identifiantes).
- Création de compte utilisateur obligatoire.
- Chat texte/vocal intégré.

---

## 4. Parcours utilisateurs principaux
1. **Choix de langue** : L'utilisateur (hôte ou joueur) peut basculer l'interface entre **Français** et **Russe**.
2. **Création de partie** : L'hôte crée une partie → un code unique est généré → l'hôte partage le code et attend les joueurs dans le salon.
3. **Connexion par code** : Le participant saisit le **code de partie** et son **pseudonyme** → rejoint le salon d'attente.
4. **Tour de vote (mode Kahoot)** : L'hôte démarre la partie et passe au dessin animé suivant ; chaque participant voit la vignette, le titre et le lien générique, et vote en direct pour un rang (`S`, `A`, `B`, `C`, `D`).
5. **Calcul et affichage** : À la clôture du tour, le rang retenu est calculé par **moyenne des votes** et l'œuvre est placée dans la tier list collective.
6. **Restitution finale** : Une fois tous les dessins animés passés, la tier list complète de la partie est affichée.

---

## 5. Exigences fonctionnelles (`FR-*`)
- **`FR-01`** : L'application doit proposer une interface bilingue **Français / Russe** (libellés d'interface et titres des œuvres).
- **`FR-02`** : Un hôte doit pouvoir créer une session multijoueur identifiée par un code de partie unique.
- **`FR-03`** : Un participant doit pouvoir rejoindre une session en saisissant le **code de partie** et un **pseudonyme** (sans compte ni mot de passe).
- **`FR-04`** : L'hôte doit pouvoir lancer la partie et faire défiler les dessins animés un par un.
- **`FR-05`** : Pour chaque dessin animé affiché, les participants doivent voir sa **vignette/image**, son **titre** et un **lien générique**, et pouvoir voter une fois par tour parmi `S`, `A`, `B`, `C`, `D`.
- **`FR-06`** : Le rang final d'un dessin animé doit être calculé par la **moyenne des votes** des participants du tour.
- **`FR-07`** : L'application doit afficher la tier list collective mise à jour (rangs `S`, `A`, `B`, `C`, `D`) jusqu'à la vue finale complète.

---

## 6. Exigences non fonctionnelles (`NFR-*`)
- **`NFR-01` (Sécurité / Confidentialité)** : Aucune donnée sensible ne doit être collectée, stockée ou exposée.
- **`NFR-02` (Hébergement)** : Solution compatible avec un hébergement **Hostinger** (seul `public/` exposé au web, cf. `AGENTS.md`).
- **`NFR-03` (Ergonomie)** : Interface responsive adaptée au mobile (pour les joueurs qui votent comme sur Kahoot) et au desktop (pour l'hôte).
- **`NFR-04` (Synchronisation)** : Rafraîchissement fluide de l'état de la partie (passage au tour suivant, compteur de votes, résultats) compatible avec l'environnement cible.

---

## 7. Règles métier (`BR-*`)
- **`BR-01`** : Les œuvres du catalogue sont des dessins animés de la période **1980–2000** connus en commun en **France et en Russie**.
- **`BR-02`** : L'accès à une partie requiert uniquement un **code de session** et un **pseudonyme** (non vide, sans unicité globale imposée hors session).
- **`BR-03`** : Les rangs disponibles sont **`S`, `A`, `B`, `C`, `D`**.
- **`BR-04`** : Le rang retenu à l'issue d'un tour est déterminé par la **moyenne des votes** (correspondance numérique standard : ex. `S=5, A=4, B=3, C=2, D=1`, arrondie à l'entier le plus proche pour déterminer le tier). *(Hypothèse d'échelle numérique à confirmer lors de la validation).*
- **`BR-05`** : Chaque participant ne peut voter qu'une seule fois par dessin animé sur un tour donné.
- **`BR-06`** : Si aucun vote n'est enregistré sur un tour, le dessin animé n'est pas classé (ou reste non classé dans le récapitulatif).

---

## 8. Données et sensibilité
- **Données manipulées** :
  - Code de partie (éphémère).
  - Pseudonyme du participant (éphémère, choisi librement pour la session).
  - Votes par tour et résultats de la tier list.
  - Catalogue des dessins animés (titre FR, titre RU, année, vignette/image, lien générique).
- **Sensibilité** : Faible. Aucune donnée personnelle sensible ni donnée d'authentification.

---

## 9. Critères d'acceptation
- L'interface est utilisable en **Français** et en **Russe**.
- Un hôte peut créer une partie, obtenir un code, et voir les joueurs connectés avec leur pseudonyme.
- Un joueur peut rejoindre la partie avec le code + un pseudonyme sans fournir de donnée sensible.
- L'hôte fait défiler les dessins animés un par un ; chaque fiche affiche vignette/image, titre et lien générique.
- Les joueurs votent en direct sur `S, A, B, C, D` ; la moyenne des votes détermine le rang final dans la tier list collective.
- La tier list finale complète est affichée en fin de partie.

---

## 10. Hypothèses, risques et dépendances

### Hypothèses
- L'échelle de calcul de la moyenne des votes est `S=5, A=4, B=3, C=2, D=1` avec arrondi au rang le plus proche.
- Les liens génériques sont des URLs externes (ex. YouTube / fiche encyclopédique) ouvertes dans un nouvel onglet, sans hébergement de fichiers vidéo dans l'application.

### Risques
- **Droits sur les vignettes/images** : L'utilisation d'images protégées nécessite soit des visuels libres de droits / illustrations génériques / placeholders stylisés, soit des ressources explicitement fournies/validées par le propriétaire du projet.
- **Temps réel sur Hostinger** : Un hébergement mutualisé peut limiter les WebSockets persistants ; le mécanisme de synchronisation (polling / SSE) sera dimensionné lors du Technical Planning.

### Dépendances
- Validation par l'utilisateur de la liste proposée des dessins animés (§11).
- Validation de la provenance des vignettes/images et des liens génériques.

---

## 11. Proposition de catalogue à valider (25 dessins animés, 1980–2000, France & Russie)

| # | Titre FR | Titre RU | Année |
|---|---|---|---|
| 1 | Les Aventures de Tom Sawyer | Приключения Тома Сойера | 1980 |
| 2 | Les Schtroumpfs | Смурфики | 1981 |
| 3 | Inspecteur Gadget | Инспектор Гаджет | 1983 |
| 4 | Les Bisounours | Заботливые мишки | 1985 |
| 5 | Les Gummi | Приключения мишек Гамми | 1985 |
| 6 | Il était une fois... la Vie | Жил-был человек / Жизнь (Жил-был... жизнь) | 1987 |
| 7 | La Bande à Picsou | Утиные истории | 1987 |
| 8 | Tortues Ninja | Черепашки-ниндзя | 1987 |
| 9 | Les Nouvelles Aventures de Winnie l'ourson | Новые приключения Винни-Пуха | 1988 |
| 10 | Tic et Tac, les rangers du risque | Чип и Дейл спешат на помощь | 1989 |
| 11 | Super Baloo | Чудеса на виражах | 1990 |
| 12 | Myster Mask | Чёрный Плащ | 1991 |
| 13 | Les Aventures de Tintin | Приключения Тинтина | 1991 |
| 14 | Batman (la série animée) | Бэтмен | 1992 |
| 15 | Sailor Moon | Сейлор Мун | 1992 |
| 16 | Animaniacs | Озорные анимашки | 1993 |
| 17 | Spider-Man (l'homme-araignée) | Человек-паук | 1994 |
| 18 | Timon et Pumbaa | Тимон и Пумба | 1995 |
| 19 | Minus et Cortex | Пинки и Брейн | 1995 |
| 20 | Le Laboratoire de Dexter | Лаборатория Декстера | 1996 |
| 21 | Pokémon | Покемон | 1997 |
| 22 | Les Supers Nanas | Суперкрошки | 1998 |
| 23 | Oggy et les Cafards | Огги и тараканы | 1998 |
| 24 | Bob l'éponge | Губка Боб Квадратные Штаны | 1999 |
| 25 | Les Aventures de Jackie Chan | Приключения Джеки Чана | 2000 |

*(Note : la liste ci-dessus est une proposition initiale à valider, modifier ou compléter par l'utilisateur).*
