# Business Requirements — Tier List Dessins Animés (1990–2009, France & Russie) en mode Party

**Statut** : `VALIDATED_BY_USER`
**Rôle** : Business Analyst  
**Date** : 2026-12-08 (catalogue 1990–2009 et affichage contrôlé des miniatures YouTube validés par l'utilisateur)

---

## 1. Contexte et objectifs (faits et proposition)
- Objectif proposé pour cette évolution, à valider : créer une application web de **tier list** portant sur des **dessins animés sortis entre 1990 et 2009** et connus en commun en **France et en Russie**.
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
- **Table en temps réel des choix de chaque participant** : dès l'arrivée d'un vote, tous les participants voient immédiatement le rang choisi par chaque participant (et qui n'a pas encore voté) pour le dessin animé en cours.
- Calcul du rang final de chaque dessin animé par **moyenne des votes**.
- Affichage pour chaque œuvre : **vignette/image**, **titre** (FR/RU) et **lien générique** (ex. lien externe d'information ou générique).
- **Lecteur vidéo et vignette YouTube** : pour chaque dessin animé disposant d'une vidéo de générique identifiée, possibilité d'afficher le lecteur YouTube officiel ainsi que sa vignette. La vignette n'est demandée à YouTube qu'après un clic explicite sur « Afficher la vignette » ; la lecture reste une action séparée et ne démarre jamais automatiquement. L'application ne télécharge ni ne stocke la vignette ou le fichier vidéo. Pour les œuvres sans vidéo clairement pertinente et utilisable identifiée, ou dont l'intégration est indisponible/bloquée, le lien générique / placeholder existant reste le fallback (cf. `FR-10`, `BR-08`).
- **Images (dessins animés)** : utilisation d'images de dessins animés **réelles uniquement si une licence vérifiable autorise leur redistribution** ; sinon, affichage de l'**image placeholder existante**. Traçabilité de la **source** et de la **licence** de chaque image.
- Catalogue prédéfini de **25** dessins animés sortis entre 1990 et 2009, connus en commun en France et en Russie (proposition en §11 à valider).

### Exclusions
- Collecte ou stockage de données sensibles (mots de passe, emails, données bancaires, données personnelles identifiantes).
- Création de compte utilisateur obligatoire.
- Chat texte/vocal intégré.

---

## 4. Parcours utilisateurs principaux
1. **Choix de langue** : L'utilisateur (hôte ou joueur) peut basculer l'interface entre **Français** et **Russe**.
2. **Création de partie** : L'hôte crée une partie → un code unique est généré → l'hôte partage le code et attend les joueurs dans le salon.
3. **Connexion par code** : Le participant saisit le **code de partie** et son **pseudonyme** → rejoint le salon d'attente.
4. **Tour de vote (mode Kahoot)** : L'hôte démarre la partie et passe au dessin animé suivant ; chaque participant voit la vignette locale, le titre et le lien générique, et vote en direct pour un rang (`S`, `A`, `B`, `C`, `D`). Si une vidéo de générique pertinente est identifiée, un bouton permet de demander sa vignette YouTube ; le navigateur ne contacte YouTube qu'après ce clic explicite. La lecture se lance séparément, uniquement après un clic sur Lecture. Si l'image est indisponible, un message bilingue l'indique et le bouton de lecture / lien générique reste utilisable. Sans vidéo identifiée ou intégrable, le lien générique / placeholder existant est affiché.
5. **Suivi en direct des votes** : Pendant le tour, tous les participants voient en temps réel un tableau des choix : chaque participant avec le rang qu'il a sélectionné, ou une mention « n'a pas encore voté » tant qu'il n'a pas voté pour le dessin animé en cours.
6. **Calcul et affichage** : À la clôture du tour, le rang retenu est calculé par **moyenne des votes** et l'œuvre est placée dans la tier list collective.
7. **Restitution finale** : Une fois tous les dessins animés passés, la tier list complète de la partie est affichée.

---

## 5. Exigences fonctionnelles (`FR-*`)
- **`FR-01`** : L'application doit proposer une interface bilingue **Français / Russe** (libellés d'interface et titres des œuvres).
- **`FR-02`** : Un hôte doit pouvoir créer une session multijoueur identifiée par un code de partie unique.
- **`FR-03`** : Un participant doit pouvoir rejoindre une session en saisissant le **code de partie** et un **pseudonyme** (sans compte ni mot de passe).
- **`FR-04`** : L'hôte doit pouvoir lancer la partie et faire défiler les dessins animés un par un.
- **`FR-05`** : Pour chaque dessin animé affiché, les participants doivent voir sa **vignette/image**, son **titre** et un **lien générique**, et pouvoir voter une fois par tour parmi `S`, `A`, `B`, `C`, `D`.
- **`FR-06`** : Le rang final d'un dessin animé doit être calculé par la **moyenne des votes** des participants du tour.
- **`FR-07`** : L'application doit afficher la tier list collective mise à jour (rangs `S`, `A`, `B`, `C`, `D`) jusqu'à la vue finale complète.
- **`FR-08`** : Pendant chaque tour, l'application doit afficher à **tous les participants une table en temps réel des choix individuels** : pour le dessin animé en cours, chaque participant apparaît avec le rang qu'il a sélectionné (`S`, `A`, `B`, `C`, `D`) ou avec une mention « n'a pas encore voté ». Cette table doit se mettre à jour **immédiatement à l'arrivée de chaque vote**, sans attendre la clôture du tour. La table ne doit jamais afficher un vote en cours de modification ni permettre de modifier le vote d'autrui (une seule voix par personne et par dessin animé, cf. `BR-05`).
- **`FR-09`** : Pour chaque œuvre du catalogue, l'application doit conserver la **source** et la **licence** de l'image utilisée. Une image réelle de dessin animé ne peut être utilisée que si une **licence vérifiable autorise sa redistribution** ; à défaut, l'application doit utiliser l'**image placeholder existante**.
- **`FR-10`** : Pour chaque dessin animé du catalogue, l'application doit pouvoir afficher un **lecteur YouTube officiel intégré** jouant une **vidéo pertinente de générique / générique de fin (opening/credits)** associée à l'œuvre, selon les règles suivantes :
  - Pour une vidéo au statut `vidéo_identifiée`, un bouton local **« Afficher la vignette » / « Показать миниатюру »** permet de charger sa vignette depuis YouTube uniquement après un clic explicite de l'utilisateur. Aucune requête vers le domaine de miniature n'est déclenchée avant ce clic.
  - La vignette est affichée uniquement comme aperçu du lecteur YouTube, pas comme image de l'œuvre ; elle est fournie directement par YouTube. L'application ne télécharge ni ne stocke la vignette ou le fichier vidéo. Le cache éventuel du navigateur reste sous le contrôle du navigateur.
  - La vidéo est diffusée via le **lecteur YouTube officiel** (intégration fournie par YouTube). Après chargement de la vignette, la lecture nécessite une action distincte ; aucune lecture automatique n'est permise.
  - Si le chargement de la vignette échoue, l'interface affiche **« Vignette indisponible » / « Миниатюра недоступна »** et conserve l'accès au lecteur / lien générique.
  - La lecture est **déclenchée manuellement par l'utilisateur** : **aucune lecture automatique** (autoplay) au chargement de la fiche ou à l'arrivée sur un tour.
  - L'intégration utilise, si cela est faisable et conforme aux **conditions d'utilisation de YouTube**, le domaine à **confidentialité améliorée** (`youtube-nocookie.com`) plutôt que `youtube.com`.
  - Pour chaque œuvre, l'**état de la source vidéo est enregistré** : `vidéo_identifiée` (vidéo clairement pertinente et intégrable trouvée), `vidéo_non_identifiée` (aucune vidéo clairement pertinente et utilisable identifiée) ou `intégration_bloquée` (vidéo pertinente existe mais l'intégration/le lecteur est indisponible ou bloqué par le propriétaire des droits).
  - Lorsqu'aucune vidéo pertinente n'est identifiée ou que l'intégration est bloquée, l'application conserve le **lien générique / placeholder existant** comme affichage de repli ; le lecteur intégré n'est simplement pas affiché pour cette œuvre. *(Il n'est pas établi à ce stade qu'une vidéo YouTube valide et intégrable existe pour chacune des 25 œuvres — cf. §10.)*
- **`FR-11`** : Le catalogue doit contenir exactement **25 œuvres**, dont l'année de première diffusion originale est comprise entre **1990 et 2009 inclus**. Chaque œuvre doit être connue en France et en Russie ; les titres FR/RU et l'année sont ceux de la liste validée au §11.

---

## 6. Exigences non fonctionnelles (`NFR-*`)
- **`NFR-01` (Sécurité / Confidentialité)** : Aucune donnée sensible ne doit être collectée, stockée ou exposée.
- **`NFR-02` (Hébergement)** : Solution compatible avec un hébergement **Hostinger** (seul `public/` exposé au web, cf. `AGENTS.md`).
- **`NFR-03` (Ergonomie)** : Interface responsive adaptée au mobile (pour les joueurs qui votent comme sur Kahoot) et au desktop (pour l'hôte).
- **`NFR-04` (Synchronisation)** : Rafraîchissement fluide de l'état de la partie (passage au tour suivant, compteur de votes, résultats) compatible avec l'environnement cible.
- **`NFR-05` (Confidentialité / tiers externes — YouTube)** : Aucun appel réseau à YouTube ou à son domaine d'images n'est effectué pour la vignette avant le clic explicite de l'utilisateur sur **« Afficher la vignette »**. Après ce clic, le navigateur charge l'image directement depuis `i.ytimg.com` ; cette requête peut transmettre à ce tiers des données techniques, dont l'adresse IP. La lecture YouTube requiert une action séparée et peut également entraîner des connexions vers YouTube/Google et la transmission de données techniques. L'application ne collecte aucune donnée métier supplémentaire, ne télécharge pas l'image sur son serveur et ne la stocke pas. L'utilisation de `youtube-nocookie.com` pour le lecteur atténue — sans supprimer — l'exposition et reste soumise aux conditions d'utilisation de YouTube.

---

## 7. Règles métier (`BR-*`)
- **`BR-01`** : Les 25 œuvres du catalogue sont des dessins animés de la période **1990–2009 incluse**, connus en commun en **France et en Russie**. L'année indiquée est l'année de première diffusion originale.
- **`BR-02`** : L'accès à une partie requiert uniquement un **code de session** et un **pseudonyme** (non vide, sans unicité globale imposée hors session).
- **`BR-03`** : Les rangs disponibles sont **`S`, `A`, `B`, `C`, `D`**.
- **`BR-04`** : Le rang retenu à l'issue d'un tour est déterminé par la **moyenne des votes** (correspondance numérique standard : ex. `S=5, A=4, B=3, C=2, D=1`, arrondie à l'entier le plus proche pour déterminer le tier). *(Hypothèse d'échelle numérique à confirmer lors de la validation).*
- **`BR-05`** : Chaque participant ne peut voter qu'une seule fois par dessin animé sur un tour donné.
- **`BR-06`** : Si aucun vote n'est enregistré sur un tour, le dessin animé n'est pas classé (ou reste non classé dans le récapitulatif).
- **`BR-07`** : Une **image réelle de dessin animé** ne peut être intégrée que si sa **licence est vérifiée et autorise explicitement la redistribution** ; dans le cas contraire (licence introuvable, incertaine ou non redistribuable), l'**image placeholder existante** doit être utilisée. Chaque image doit avoir sa **source** et sa **licence** documentées (ou la mention « placeholder »).
- **`BR-08`** : L'intégration et l'affichage du lecteur YouTube ne confèrent aucun droit de télécharger ou stocker des miniatures, illustrations ou fichiers vidéo. Exception de périmètre validée pour `FR-10` : l'application peut demander et afficher la vignette YouTube du lecteur **uniquement après un clic explicite** de l'utilisateur, en l'affichant directement depuis YouTube et sans la réutiliser comme image de l'œuvre. L'application ne la copie ni ne la stocke côté serveur ; le cache éventuel du navigateur est accepté. Cette exception ne modifie pas `FR-09` / `BR-07` : l'image de l'œuvre reste soumise à une licence de redistribution vérifiable ou doit être remplacée par le placeholder.

---

## 8. Données et sensibilité
- **Données manipulées** :
  - Code de partie (éphémère).
  - Pseudonyme du participant (éphémère, choisi librement pour la session).
  - Votes par tour et résultats de la tier list.
  - Catalogue des dessins animés (titre FR, titre RU, année, vignette/image, lien générique, **source de l'image, licence de l'image**, **référence vidéo YouTube (identifiant de vidéo, le cas échéant) et état de la source vidéo** : `vidéo_identifiée` / `vidéo_non_identifiée` / `intégration_bloquée`).
- **Sensibilité** : Faible. Aucune donnée personnelle sensible ni donnée d'authentification. La référence vidéo est un simple identifiant/URL public YouTube ; le contenu lu provient de YouTube (tiers externe, cf. `NFR-05`).

---

## 9. Critères d'acceptation
- L'interface est utilisable en **Français** et en **Russe**.
- Un hôte peut créer une partie, obtenir un code, et voir les joueurs connectés avec leur pseudonyme.
- Un joueur peut rejoindre la partie avec le code + un pseudonyme sans fournir de donnée sensible.
- L'hôte fait défiler les dessins animés un par un ; chaque fiche affiche vignette/image, titre et lien générique.
- Les joueurs votent en direct sur `S, A, B, C, D` ; la moyenne des votes détermine le rang final dans la tier list collective.
- Pendant chaque tour, **tous les participants voient une table en temps réel des choix individuels** pour le dessin animé en cours : chaque participant y figure avec son rang sélectionné, ou avec la mention « n'a pas encore voté ». La table se met à jour immédiatement dès qu'un vote arrive.
- Un participant ne peut voter qu'une seule fois par dessin animé (cf. `BR-05`) ; la table des choix reflète ce vote unique et n'est pas altérable par les autres participants.
- Pour chaque œuvre : si une image réelle est affichée, sa source et sa licence (autorisant la redistribution) sont documentées ; sinon l'image placeholder existante est affichée.
- **Lecteur YouTube (nouveau)** : pour une œuvre dont l'état de source vidéo est `vidéo_identifiée`, la fiche affiche un lecteur YouTube intégré (de préférence via `youtube-nocookie.com`) ; **aucune lecture ne démarre automatiquement** — la vidéo ne se lance que si l'utilisateur clique sur lecture ; aucun fichier vidéo ni miniature YouTube n'est téléchargé ou stocké par l'application. Pour une œuvre en `vidéo_non_identifiée` ou `intégration_bloquée`, la fiche affiche le lien générique / placeholder existant à la place du lecteur, et l'état de la source vidéo est enregistré.
- **Vignette YouTube** : sur les écrans Hôte et Participant, aucun chargement réseau de vignette ne se produit avant le clic sur « Afficher la vignette ». Après clic, la vignette n'est chargée que depuis `i.ytimg.com`; elle n'est pas persistée par l'application. Un échec produit le libellé bilingue « Vignette indisponible » et n'empêche ni l'accès au lecteur ni au lien générique. La lecture nécessite toujours un second clic et ne démarre jamais automatiquement.
- La tier list finale complète est affichée en fin de partie.
- Le catalogue validé comprend exactement 25 œuvres, toutes sorties entre 1990 et 2009 inclus ; aucune œuvre sortie dans les années 1980 ne reste dans la liste.

---

## 10. Hypothèses, risques et dépendances

### Hypothèses
- L'échelle de calcul de la moyenne des votes est `S=5, A=4, B=3, C=2, D=1` avec arrondi au rang le plus proche.
- Les liens génériques sont des URLs externes (ex. YouTube / fiche encyclopédique) ouvertes dans un nouvel onglet, sans hébergement de fichiers vidéo dans l'application.
- Une **image placeholder existante** est disponible et peut être utilisée pour toute œuvre sans image réelle sous licence redistribuable.
- Le lecteur YouTube officiel (iframe d'intégration) permet l'affichage des vidéos sans téléchargement ni stockage de fichiers ; l'utilisation du domaine `youtube-nocookie.com` est faisable et conforme aux conditions d'utilisation de YouTube (à confirmer lors du Technical Planning, cf. `FR-10`).
- Pour cette proposition, le nombre actuel de **25 œuvres** est conservé ; seules les dix œuvres datées des années 1980 sont remplacées. Les nouvelles œuvres proposées couvrent les années 1990 et 2000.

### Limitation imagère (constat explicite)
- **Aucune source d'image ni licence n'a encore été vérifiée** pour les 25 œuvres du catalogue (§11). **Il n'est pas établi que les 25 visuels réels sont disponibles** sous une licence autorisant la redistribution.
- En l'état, seule l'**image placeholder existante** peut être utilisée par défaut ; une image réelle ne sera intégrée que si sa **source et sa licence** sont vérifiées et autorisent explicitement la redistribution (cf. `FR-09`, `BR-07`).

### Limitation source vidéo (constat explicite)
- **Aucune recherche de vidéo YouTube n'a encore été effectuée** pour les 25 œuvres. **Il n'est pas établi qu'une vidéo YouTube valide, pertinente et intégrable (opening/générique) existe pour chacune des 25 œuvres** : certaines vidéos peuvent être introuvables, non pertinentes, retirées, géo-restreintes ou avoir l'intégration désactivée par le propriétaire des droits.
- Pour chaque œuvre, l'**état de la source vidéo** (`vidéo_identifiée` / `vidéo_non_identifiée` / `intégration_bloquée`) sera déterminé œuvre par œuvre pendant la planification et l'implémentation. Les œuvres sans vidéo identifiable ou avec intégration bloquée conserveront le **lien générique / placeholder existant** (cf. `FR-10`, `BR-08`).

### Risques
- **Droits sur les vignettes/images** : L'utilisation d'images protégées nécessite soit des visuels libres de droits / illustrations génériques / placeholders stylisés, soit des ressources explicitement fournies/validées par le propriétaire du projet.
- **Temps réel sur Hostinger** : Un hébergement mutualisé peut limiter les WebSockets persistants ; le mécanisme de synchronisation (polling / SSE) sera dimensionné lors du Technical Planning.
- **Lecteur YouTube — disponibilité et intégration (nouveau)** : une vidéo pertinente peut être **retirée, rendue privée, géo-restreinte ou avoir l'intégration désactivée** à tout moment par le propriétaire des droits ou YouTube ; le lecteur peut donc ne pas fonctionner pour certaines œuvres. Un mécanisme de repli (lien générique / placeholder, cf. `FR-10`) atténue ce risque.
- **Lecteur YouTube — conformité aux conditions d'utilisation (nouveau)** : l'intégration doit respecter les conditions d'utilisation et les règles d'intégration de YouTube (lecteur officiel, pas de modification du lecteur, pas de contournement de la lecture automatique ou des restrictions). Une évolution des conditions de YouTube peut affecter la fonctionnalité.
- **Vidéo YouTube — vie privée et tiers externe (nouveau)** : le contenu vidéo est **servi par YouTube** ; l'affichage ou la lecture du lecteur intégré établit des connexions vers YouTube/Google (cookies, données techniques), cf. `NFR-05`.
- **Vignette YouTube après consentement** : le clic explicite déclenche une requête directe du navigateur vers `i.ytimg.com`, qui peut recevoir l'adresse IP et des données techniques ; le cache HTTP standard du navigateur est possible. L'application ne contrôle pas les pratiques du tiers.

### Dépendances
- Validation par l'utilisateur de la liste proposée des dessins animés (§11).
- Validation de la provenance des vignettes/images et des liens génériques.
- **Vérification des sources et licences des images** pour déterminer, œuvre par œuvre, si une image réelle redistribuable est disponible (sinon placeholder, cf. `FR-09`, `BR-07`).
- **Identification œuvre par œuvre des vidéos YouTube pertinentes** (opening/générique) et de leur **intégrabilité**, avec enregistrement de l'état de la source vidéo (cf. `FR-10`) ; sans identification ni intégration possible pour une œuvre, le fallback existant s'applique.

---

## 11. Proposition de catalogue à valider (25 dessins animés, 1990–2009, France & Russie)

Le périmètre validé est le remplacement des dix œuvres sorties dans les années 1980, en conservant les quinze œuvres déjà datées de 1990 ou après. L'utilisateur a validé le nombre de 25 œuvres, la période 1990–2009 incluse et les dix remplaçantes ci-dessous le 2026-12-08. La date de première diffusion originale et la présence/notoriété dans les deux pays restent à vérifier à partir de sources avant implémentation.

| # | Titre FR | Titre RU | Année |
|---|---|---|---|
| 1 | Super Baloo | Чудеса на виражах | 1990 |
| 2 | Myster Mask | Чёрный Плащ | 1991 |
| 3 | Les Aventures de Tintin | Приключения Тинтина | 1991 |
| 4 | Les Razmoket | Ох уж эти детки! | 1991 |
| 5 | Batman (la série animée) | Бэтмен | 1992 |
| 6 | Sailor Moon | Сейлор Мун | 1992 |
| 7 | Animaniacs | Озорные анимашки | 1993 |
| 8 | Le Bus magique | Волшебный школьный автобус | 1994 |
| 9 | Spider-Man (l'homme-araignée) | Человек-паук | 1994 |
| 10 | Timon et Pumbaa | Тимон и Пумба | 1995 |
| 11 | Minus et Cortex | Пинки и Брейн | 1995 |
| 12 | Le Laboratoire de Dexter | Лаборатория Декстера | 1996 |
| 13 | Hé Arnold! | Эй, Арнольд! | 1996 |
| 14 | Pokémon | Покемон | 1997 |
| 15 | Les Supers Nanas | Суперкрошки | 1998 |
| 16 | Oggy et les Cafards | Огги и тараканы | 1998 |
| 17 | Digimon Adventure | Дигимон | 1999 |
| 18 | Futurama | Футурама | 1999 |
| 19 | Bob l'éponge | Губка Боб Квадратные Штаны | 1999 |
| 20 | Les Aventures de Jackie Chan | Приключения Джеки Чана | 2000 |
| 21 | Totally Spies! | Тотали Спайс | 2001 |
| 22 | Kim Possible | Ким Пять-с-плюсом | 2002 |
| 23 | Code Lyoko | Код Лиоко | 2003 |
| 24 | Winx Club | Клуб Винкс | 2004 |
| 25 | Avatar, le dernier maître de l'air | Аватар: Легенда об Аанге | 2005 |

*(Note : la liste ci-dessus est une proposition initiale à valider, modifier ou compléter par l'utilisateur).*

---

## 12. Résumé des changements (clarifications utilisateur 2026-12-05)

1. **Table en temps réel des choix individuels (nouveau `FR-08`)** : pendant chaque tour, tous les participants voient immédiatement, à l'arrivée de chaque vote, le rang choisi par chaque participant et qui n'a pas encore voté pour le dessin animé en cours. Le vote unique par personne et par dessin animé (`BR-05`) est préservé.
2. **Images : licence vérifiable obligatoire (nouveaux `FR-09`, `BR-07`)** : image réelle uniquement si une licence vérifiable autorise la redistribution, avec traçabilité de la source et de la licence ; sinon, **image placeholder existante**.
3. **Limitation imagère enregistrée (§10)** : les sources/licences des 25 visuels restent à vérifier ; il n'est pas affirmé que les 25 images réelles sont disponibles.
4. Critères d'acceptation (§9) et parcours (§4) enrichis en conséquence. Exigences existantes (`FR-*`, `BR-*`, `NFR-*`) préservées.

## 13. Décisions utilisateur et prochaine validation

À confirmer avant Technical Planning :
1. **Confirmer la règle de moyenne** `S=5, A=4, B=3, C=2, D=1` avec arrondi au plus proche (`BR-04`, hypothèse).
2. **Catalogue** : valider / modifier la liste des 25 dessins animés (§11).
3. **Lecteur YouTube (nouveau)** : valider le cadrage de `FR-10` — lecteur YouTube officiel intégré pour une vidéo de générique pertinente par œuvre, sans lecture automatique, sans téléchargement/stockage de fichiers YouTube, avec confidentialité améliorée (`youtube-nocookie.com`) si faisable et conforme aux conditions de YouTube, et fallback lien générique / placeholder + état de source vidéo enregistré (`vidéo_identifiée` / `vidéo_non_identifiée` / `intégration_bloquée`) pour les œuvres sans vidéo identifiable ou intégrable. *(La recherche des vidéos et l'établissement de l'état par œuvre resteront à effectuer après validation — il n'est pas affirmé qu'une vidéo valide existe pour les 25 titres.)*

Clarifications déjà apportées pour cette mise à jour :
4. **Images** : la règle est validée — utiliser uniquement des images dont la licence vérifiée autorise la redistribution, avec placeholder si aucune image admissible n'est trouvée. La vérification œuvre par œuvre est à effectuer pendant la planification et l'implémentation.
5. **Votes** : la visibilité en direct pour tous les participants est validée.
6. **Vidéo (nouveau, cadrage demandé par l'utilisateur)** : intégration d'un lecteur YouTube officiel pour un opening/générique pertinent par œuvre ; pas de lecture automatique ; pas de téléchargement ni de stockage de miniatures ou fichiers YouTube ; lecteur à confidentialité améliorée si possible dans le respect des conditions YouTube ; l'intégration vidéo est distincte des droits de téléchargement/réutilisation des visuels (`BR-08`) et l'exigence de licence d'image (`FR-09`, `BR-07`) est préservée.
7. **Miniature YouTube (delta validé le 2026-12-08)** : l'utilisateur a validé le chargement uniquement après clic explicite sur « Afficher la vignette ». Le navigateur demande alors l'image à `i.ytimg.com`; aucun téléchargement ni stockage applicatif n'est autorisé, et le cache standard du navigateur est accepté. En cas d'échec, l'interface affiche un message bilingue ; le lecteur reste accessible par une action séparée. Cette exception ne modifie pas les règles de licence des images d'œuvres.

## 14. Résumé des changements (fonctionnalité lecteur YouTube, 2026-12-05)

1. **Lecteur YouTube intégré (nouveau `FR-10`)** : pour chaque œuvre, un lecteur YouTube officiel intégré peut jouer une vidéo pertinente de générique/opening/credits, **sans autoplay** (l'utilisateur démarre la lecture), **sans téléchargement ni stockage** de miniatures ou fichiers vidéo, et via le domaine à **confidentialité améliorée** `youtube-nocookie.com` si faisable et conforme aux conditions d'utilisation de YouTube.
2. **Fallback et état par œuvre** : pour les titres sans vidéo clairement pertinente et utilisable identifiée, ou dont l'intégration est indisponible/bloquée, le **lien générique / placeholder existant** est conservé ; l'**état de la source vidéo** est enregistré pour chaque œuvre (`vidéo_identifiée` / `vidéo_non_identifiée` / `intégration_bloquée`). **Il n'est pas établi qu'une vidéo valide existe pour chacune des 25 œuvres** (cf. §10).
3. **Réserve tiers externe (nouveau `NFR-05`)** : le contenu vidéo est servi par YouTube ; l'affichage/la lecture du lecteur intégré induit des connexions réseau vers YouTube (cookies, données techniques). Réserve ajoutée aux NFR et aux risques.
4. **Droits d'image préservés et clarifiés (nouveau `BR-08`)** : l'intégration vidéo est **séparée** des droits de téléchargement/réutilisation des visuels ; l'exigence de licence d'image (`FR-09`, `BR-07`) s'applique intégralement indépendamment de la vidéo.
5. Données (§8), critères d'acceptation (§9), hypothèses/risques/dépendances (§10) et parcours (§4) enrichis en conséquence. Toutes les exigences existantes sont préservées.
6. **Aucune implémentation ni plan technique n'a été réalisé** : passage au Technical Planning uniquement après validation explicite de ce document par l'utilisateur.

> Prochaine étape : validation explicite de l'utilisateur de ce document (statut `READY_FOR_USER_VALIDATION`), puis Technical Planning. Aucun développement ni plan technique avant cette validation.

## 15. Modification proposée du catalogue (2026-12-08)

La demande est de remplacer les dessins animés des années 1980 par des dessins animés des années 1990 ou 2000. Cette proposition conserve 25 entrées, remplace les dix titres de 1980–1989 et ne modifie pas les quinze titres déjà sortis à partir de 1990. Le périmètre proposé est 1990–2009 inclus, avec ordre chronologique dans la liste du §11.

| Titre des années 1980 retiré | Remplaçant proposé |
|---|---|
| Les Aventures de Tom Sawyer (1980) | Les Razmoket (1991) |
| Les Schtroumpfs (1981) | Le Bus magique (1994) |
| Inspecteur Gadget (1983) | Hé Arnold! (1996) |
| Les Bisounours (1985) | Digimon Adventure (1999) |
| Les Gummi (1985) | Futurama (1999) |
| Il était une fois... la Vie (1987) | Totally Spies! (2001) |
| La Bande à Picsou (1987) | Kim Possible (2002) |
| Tortues Ninja (1987) | Code Lyoko (2003) |
| Les Nouvelles Aventures de Winnie l'ourson (1988) | Winx Club (2004) |
| Tic et Tac, les rangers du risque (1989) | Avatar, le dernier maître de l'air (2005) |

### Décisions à valider

Validation utilisateur reçue le 2026-12-08 : l'utilisateur approuve le cadrage, le maintien de 25 œuvres, la plage 1990–2009 incluse et les dix titres remplaçants proposés. Les vérifications de sources sur les années et la disponibilité/notoriété dans les deux pays restent requises avant implémentation.

**Statut :** `VALIDATED_BY_USER`. Cette mise à jour est un cadrage métier uniquement ; aucun développement, changement de seed ou migration n'est autorisé avant approbation explicite du plan technique.

## 16. Delta fonctionnel — vignette YouTube à la demande (2026-12-08)

- **Décision utilisateur** : la vignette ne se charge qu'après un clic explicite sur « Afficher la vignette » / « Показать миниатюру » ; le clic de lecture reste distinct. L'utilisateur a validé la proposition fonctionnelle du Business Analyst le 2026-12-08.
- **Périmètre** : vidéos déjà au statut `identified` uniquement ; aucune affirmation qu'une vidéo ou vignette valide existe pour les 25 œuvres. Les autres statuts gardent le lien générique / placeholder.
- **Critères d'acceptation** : interface FR/RU sur les vues Hôte et Participant ; aucune requête d'image YouTube avant le clic ; source fixe `i.ytimg.com` ; message « Vignette indisponible » / « Миниатюра недоступна » si l'image échoue ; l'image est affichée seulement comme aperçu de la vidéo ; l'application ne la stocke pas ; la lecture reste manuelle.
- **Vie privée** : la requête après clic expose l'adresse IP et des informations techniques au service tiers ; le cache du navigateur est accepté. La divulgation correspondante doit être visible avant l'action.
- **Statut** : `VALIDATED_BY_USER` pour ce delta. Technical Planning a préparé la révision 6 de `TECHNICAL_PLAN.md`; son approbation est requise avant tout développement.
