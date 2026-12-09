# Image provenance manifest (FR-09 / BR-07 — TECH-011)

**Statut global révisé : `PLACEHOLDER` pour les 25 œuvres actives et pour les œuvres historiques conservées. Aucune image réelle téléchargée. Aucun hotlink.**

- Application : Tier List Dessins Animés 1990–2009 (FR/RU), avec historique non actif conservé.
- Décision par défaut : chaque œuvre affiche le **placeholder SVG existant** (`public/images/cartoons/<slug>.svg`).
- Une image réelle ne sera intégrée que si son statut passe à `VERIFIED_REDISTRIBUTABLE` (ci-dessous), avec mise à jour des colonnes `image_source_url` / `image_license` (données, pas de schéma), copie locale du fichier dans `public/images/cartoons/` et crédits affichés si la licence l'exige (fragment `templates/party/_image_credit.html.twig`).

## Méthode de vérification (par œuvre)

1. Rechercher une ressource graphique dont la **redistribution est explicitement autorisée** : domaine public établi, CC0 / CC BY / CC BY-SA **fournis ou autorisés par le détenteur des droits de l'œuvre**, ou ressource fournie par le propriétaire du projet.
2. Consigner : source exacte, texte/lien de licence, preuve, date, vérificateur, décision.
3. Licence introuvable, ambiguë, « usage éditorial seulement », ou accordée par un tiers sans droits sur l'œuvre ⇒ `PLACEHOLDER` conservé.

## Constat de vérification en ligne (2026-12-05, agent de développement)

- Recherche testée sur **Wikimedia Commons** (API `commons.wikimedia.org`, espace `File:`) pour un échantillon de franchises (ex. *Bob l'éponge* / SpongeBob SquarePants). Résultats typiques :
  - photos CC BY-SA d'**objets dérivés** (art de rue, ballons) — la photo est sous licence du photographe, mais le **personnage reste la propriété du studio** (Paramount/Nickelodeon) ;
  - fichiers « personnage » sous licence CC **revendiquée par le téléverseur**, alors que l'œuvre sous-jacente appartient au studio — une licence auto-déclarée sur une œuvre dérivée n'est **pas** une autorisation du détenteur des droits ;
  - logos et extraits des franchises — œuvres commerciales protégées.
- **Aucun** mécanisme de rediffusion offert par les détenteurs de droits (Nickelodeon/Paramount, Disney, Warner Bros., Toei, Nelvana, IMD/Peyo–IMPS, etc.) n'autorise explicitement la redistribution des visuels de personnages dans une application tierce ; les visuels de presse sont « usage éditorial uniquement ».
- **Limitation enregistrée** : le reste de la vérification par œuvre a été entravé par une limitation de débit (HTTP 429) persistante de l'API Wikimedia Commons pendant la session ; la vérification exhaustive en ligne n'a donc pas pu être complétée pour les 25 œuvres. Conformément à la règle « pas de vérification en ligne ⇒ pas d'image », les placeholders sont conservés partout.

## Conclusion

**0 / 25 image réelle intégrée ; 25 / 25 `PLACEHOLDER`.** Il n'est **pas affirmé** que les 25 œuvres puissent être sourcées. Toute intégration future exige le processus ci-dessus et une preuve documentée dans ce manifeste.

## Manifeste par œuvre

| # | Slug | Œuvre (FR) | Année | Détenteur des droits (franchise) | Source | Licence | Preuve / date / vérificateur | Décision |
|---|------|-----------|-------|----------------------------------|--------|---------|------------------------------|----------|
| 1 | `tom-sawyer` | Les Aventures de Tom Sawyer | 1980 | Nippon Animation (série © droit-holder) | — | — | — / — / — | `PLACEHOLDER` |
| 2 | `les-schtroumpfs` | Les Schtroumpfs | 1981 | Peyo / IMPS | — | — | — / — / — | `PLACEHOLDER` |
| 3 | `inspecteur-gadget` | Inspecteur Gadget | 1983 | DIC / WildBrain | — | — | — / — / — | `PLACEHOLDER` |
| 4 | `les-bisounours` | Les Bisounours | 1985 | AG Products / Those Characters | — | — | — / — / — | `PLACEHOLDER` |
| 5 | `les-gummi` | Les Gummi | 1985 | Disney | — | — | — / — / — | `PLACEHOLDER` |
| 6 | `il-etait-une-fois-la-vie` | Il était une fois... la Vie | 1987 | Procidis | — | — | — / — / — | `PLACEHOLDER` |
| 7 | `la-bande-a-picsou` | La Bande à Picsou | 1987 | Disney | — | — | — / — / — | `PLACEHOLDER` |
| 8 | `tortues-ninja` | Tortues Ninja | 1987 | Mirage Studios / Paramount | — | — | — / — / — | `PLACEHOLDER` |
| 9 | `winnie-l-ourson` | Les Nouvelles Aventures de Winnie l'ourson | 1988 | Disney | — | — | — / — / — | `PLACEHOLDER` |
| 10 | `tic-et-tac` | Tic et Tac, les rangers du risque | 1989 | Disney | — | — | — / — / — | `PLACEHOLDER` |
| 11 | `super-baloo` | Super Baloo | 1990 | Disney | — | — | — / — / — | `PLACEHOLDER` |
| 12 | `myster-mask` | Myster Mask | 1991 | Disney | — | — | — / — / — | `PLACEHOLDER` |
| 13 | `tintin` | Les Aventures de Tintin | 1991 | Moulinsart / Tintinimaginatio | — | — | — / — / — | `PLACEHOLDER` |
| 14 | `batman-tas` | Batman (la série animée) | 1992 | Warner Bros. / DC | — | — | — / — / — | `PLACEHOLDER` |
| 15 | `sailor-moon` | Sailor Moon | 1992 | Toei Animation / Naoko Takeuchi | — | — | — / — / — | `PLACEHOLDER` |
| 16 | `animaniacs` | Animaniacs | 1993 | Warner Bros. | — | — | — / — / — | `PLACEHOLDER` |
| 17 | `spider-man` | Spider-Man (l'homme-araignée) | 1994 | Marvel | — | — | — / — / — | `PLACEHOLDER` |
| 18 | `timon-et-pumbaa` | Timon et Pumbaa | 1995 | Disney | — | — | — / — / — | `PLACEHOLDER` |
| 19 | `minus-et-cortex` | Minus et Cortex | 1995 | Warner Bros. | — | — | — / — / — | `PLACEHOLDER` |
| 20 | `laboratoire-de-dexter` | Le Laboratoire de Dexter | 1996 | Cartoon Network / Warner Bros. | — | — | — / — / — | `PLACEHOLDER` |
| 21 | `pokemon` | Pokémon | 1997 | Nintendo / Creatures / GAME FREAK / TV Tokyo | — | — | — / — / — | `PLACEHOLDER` |
| 22 | `les-supers-nanas` | Les Supers Nanas | 1998 | Cartoon Network / Warner Bros. | — | — | — / — / — | `PLACEHOLDER` |
| 23 | `oggy-et-les-cafards` | Oggy et les Cafards | 1998 | Xilam | — | — | — / — / — | `PLACEHOLDER` |
| 24 | `bob-l-eponge` | Bob l'éponge | 1999 | Nickelodeon / Paramount | Recherche Commons testée (API `list=search`, `srnamespace=6`) : uniquement licences CC auto-déclarées sur l'art du studio ou photos d'objets dérivés | — | 2026-12-05 / agent de développement | `PLACEHOLDER` |
| 25 | `jackie-chan` | Les Aventures de Jackie Chan | 2000 | Sony Pictures / Adelaide Productions | — | — | — / — / — | `PLACEHOLDER` |

Légende décisions :

- `PLACEHOLDER` — image réelle **non autorisée / non vérifiée** ; le SVG d'attente est affiché avec le badge « Image d'attente (placeholder) ».
- `VERIFIED_REDISTRIBUTABLE` — image réelle intégrable : source + licence exacte + preuve + date + vérificateur renseignés ; crédits affichés si la licence l'exige.
