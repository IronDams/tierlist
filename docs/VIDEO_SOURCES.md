# Manifeste sources vidéo YouTube — `FR-10` / `BR-08` / `NFR-05`

**Statut** : `NULL` (non évalué) pour les **25/25** œuvres actives — **aucune vidéo pré-identifiée dans cette révision**.
**Rôle** : Développement (TECH-017) — processus de vérification et traçabilité.
**Date** : 2026-12-05.

---

## 1. Constat explicite (aucune prétention)

- **Aucune recherche de vidéo n'a été validée par un test d'intégration positif à ce jour** : il n'est **pas établi** qu'une vidéo YouTube valide, pertinente et intégrable (générique/opening/credits) existe pour chacune des 25 œuvres.
- En conséquence, **aucun ID vidéo n'est enregistré en base** : les 25 œuvres ont `youtube_video_id = NULL` et `youtube_video_status = NULL`, ce qui correspond au **fallback** (lien générique existant, comportement inchangé).
- Règle du plan (§6, TECH-017) : **0 ID enregistré sans test d'intégration positif daté**. Ce test exige un lecteur officiel réellement chargé (iframe `youtube-nocookie.com`) constaté par le vérificateur — il n'a pas pu être réalisé dans l'environnement de développement actuel.

## 2. Statuts (`youtube_video_status`)

| Statut | Signification | Effet à l'écran |
|---|---|---|
| `identified` | Vidéo pertinente trouvée **et** intégration testée positive | Façade locale → lecteur officiel `youtube-nocookie.com` au clic (jamais d'autoplay) |
| `not_identified` | Aucune vidéo clairement pertinente et utilisable identifiée | Fallback : lien générique existant, **aucun lecteur ni aucune trace de lecteur** |
| `embed_blocked` | Vidéo existe mais intégration indisponible/bloquée | Fallback : lien générique existant |
| `NULL` | Non évalué | Identique à `not_identified` (fallback) |

## 3. Processus de vérification (à exécuter œuvre par œuvre)

1. Identifier une **vidéo officiellement publiée** (générique/opening/credits) pertinente ; privilégier la **chaîne officielle** ou un diffuseur autorisé ; consigner l'URL et la chaîne.
2. **Tester l'intégration réelle** : charger `https://www.youtube-nocookie.com/embed/{ID}?rel=0` dans un navigateur et constater la lecture (hors youtube.com, pas de message « Lecture impossible ») ; consigner le résultat daté.
3. Enregistrer via la commande validée (entrée rejetée si ID/URL ou statut invalide) :
   ```bash
   php bin/console app:cartoon:set-video tom-sawyer identified "https://www.youtube.com/watch?v=XXXXXXXXXXX"
   php bin/console app:cartoon:set-video tom-sawyer not_identified
   php bin/console app:cartoon:set-video tom-sawyer embed_blocked "https://www.youtube.com/watch?v=XXXXXXXXXXX"
   php bin/console app:cartoon:set-video tom-sawyer not_identified --clear   # retour à non évalué
   ```
4. Mettre à jour le tableau §4 : œuvre, URL, ID, statut, preuve du test, date, vérificateur.
5. À tout moment, une vidéo peut être retirée/privée/géo-restreinte : re-vérifier et repasser en `embed_blocked` le cas échéant.

## 4. Tableau de traçabilité (25 œuvres)

| # | Slug | Titre FR | Statut | ID vidéo | URL | Preuve d'intégration | Date | Vérificateur |
|---|---|---|---|---|---|---|---|---|
| 1 | `tom-sawyer` | Les Aventures de Tom Sawyer | NULL (non évalué) | — | — | — | — | — |
| 2 | `les-schtroumpfs` | Les Schtroumpfs | NULL (non évalué) | — | — | — | — | — |
| 3 | `inspecteur-gadget` | Inspecteur Gadget | NULL (non évalué) | — | — | — | — | — |
| 4 | `les-bisounours` | Les Bisounours | NULL (non évalué) | — | — | — | — | — |
| 5 | `les-gummi` | Les Gummi | NULL (non évalué) | — | — | — | — | — |
| 6 | `il-etait-une-fois-la-vie` | Il était une fois... la Vie | NULL (non évalué) | — | — | — | — | — |
| 7 | `la-bande-a-picsou` | La Bande à Picsou | NULL (non évalué) | — | — | — | — | — |
| 8 | `tortues-ninja` | Tortues Ninja | NULL (non évalué) | — | — | — | — | — |
| 9 | `winnie-l-ourson` | Les Nouvelles Aventures de Winnie l'ourson | NULL (non évalué) | — | — | — | — | — |
| 10 | `tic-et-tac` | Tic et Tac, les rangers du risque | NULL (non évalué) | — | — | — | — | — |
| 11 | `super-baloo` | Super Baloo | NULL (non évalué) | — | — | — | — | — |
| 12 | `myster-mask` | Myster Mask | NULL (non évalué) | — | — | — | — | — |
| 13 | `tintin` | Les Aventures de Tintin | NULL (non évalué) | — | — | — | — | — |
| 14 | `batman-tas` | Batman (la série animée) | NULL (non évalué) | — | — | — | — | — |
| 15 | `sailor-moon` | Sailor Moon | NULL (non évalué) | — | — | — | — | — |
| 16 | `animaniacs` | Animaniacs | NULL (non évalué) | — | — | — | — | — |
| 17 | `spider-man` | Spider-Man (l'homme-araignée) | NULL (non évalué) | — | — | — | — | — |
| 18 | `timon-et-pumbaa` | Timon et Pumbaa | NULL (non évalué) | — | — | — | — | — |
| 19 | `minus-et-cortex` | Minus et Cortex | NULL (non évalué) | — | — | — | — | — |
| 20 | `laboratoire-de-dexter` | Le Laboratoire de Dexter | NULL (non évalué) | — | — | — | — | — |
| 21 | `pokemon` | Pokémon | NULL (non évalué) | — | — | — | — | — |
| 22 | `les-supers-nanas` | Les Supers Nanas | NULL (non évalué) | — | — | — | — | — |
| 23 | `oggy-et-les-cafards` | Oggy et les Cafards | NULL (non évalué) | — | — | — | — | — |
| 24 | `bob-l-eponge` | Bob l'éponge | NULL (non évalué) | — | — | — | — | — |
| 25 | `jackie-chan` | Les Aventures de Jackie Chan | NULL (non évalué) | — | — | — | — | — |

## 5. Séparation des droits (`BR-08`)

- L'intégration du **lecteur officiel YouTube** (`identified`) signifie uniquement : vidéo pertinente, intégration permise par le propriétaire des droits, lecture via le lecteur non modifié de YouTube.
- Elle **ne confère aucun droit** de télécharger, stocker ou réutiliser fichiers vidéo ou **miniatures** (aucune miniature YouTube n'est utilisée : la façade emploie l'imagerie locale existante).
- L'exigence de licence d'image (`FR-09` / `BR-07`, manifeste [IMAGE_PROVENANCE.md](IMAGE_PROVENANCE.md)) s'applique **indépendamment** et reste inchangée : les 25 vignettes restent placeholders tant qu'aucune licence redistribuable vérifiée n'est prouvée.

## 6. Confidentialité (`NFR-05`)

- La fiche n'établit **aucune connexion vers YouTube/Google au chargement** (façade cliquer-pour-charger, aucun iframe au départ, aucune miniature tierce).
- Au clic sur « Lire la vidéo », le lecteur officiel est inséré via `youtube-nocookie.com` (confidentialité améliorée) ; la lecture établit alors des connexions vers YouTube (cookies, données techniques) — réserve explicite conservée et divulguée bilinguement à côté du lecteur.
