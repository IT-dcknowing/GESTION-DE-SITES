# État des lieux du projet — le fil à reprendre

*Tenu à jour à la fin de chaque séance de travail. Dernière mise à jour : **24 novembre 2026** (44e passe).*

Ce fichier existe pour une seule raison : **qu'une nouvelle séance, sur n'importe quel poste,
reprenne le travail là où il s'est arrêté, sans rien réapprendre et sans rien défaire.** Il dit
où en est chaque module, ce qui est en cours, ce qui a été décidé, ce qui attend une décision,
et les règles qu'on ne transgresse pas.

**À lire en premier, dans cet ordre :** [REPRENDRE-ICI.md](REPRENDRE-ICI.md) — deux cents
lignes, où l'on en est et ce qui reste → ce fichier, pour le détail d'un point précis → le
document du chantier en cours (aujourd'hui [ETAT-DES-IMPAYES.md](ETAT-DES-IMPAYES.md)) →
[ARCHITECTURE.md](ARCHITECTURE.md) si l'on touche à la structure.

Ce fichier est la **mémoire longue** : il garde l'histoire de chaque décision et des mesures qui
l'ont motivée. Il ne se lit pas en entier pour commencer une séance — c'est à cela que sert
`REPRENDRE-ICI.md`.

**À faire en dernier, à chaque séance :** mettre à jour les §§ 4, 5 et 6 ci-dessous et la date,
**puis les §§ 3, 4 et 5 de `REPRENDRE-ICI.md`**.

---

## 1. Le projet en dix lignes

**GESTION-DE-SITES** — application de gestion multi-entreprises pour des garages automobiles.
Premier client réel : **L'Artisan Automobile** (Côte d'Ivoire) — trois villes (Abidjan avec deux
ateliers, Bouaké, San-Pédro).

| | |
|---|---|
| Pile | Laravel 13, Livewire 4, Volt (composants mono-fichier), `nwidart/laravel-modules` |
| Droits | Spatie laravel-permission **par équipe** (`entreprise_id`) ; équipe `0` = plateforme |
| Base | MySQL en ligne ; SQLite en mémoire pour les tests |
| Tests | `php artisan test` — 820 tests, 813 réussis, **0 échec** ; les 7 erreurs WebPush (courbe P-256 absente du poste) sont connues et sans conséquence |
| Dépôts | `IT-dcknowing/GESTION-DE-SITES` et `meledjeabrahamagnimel-lgtm/GESTION-DE-SITES` (deux URL de push sur `origin`) |
| Production | `gestionsites.dc-knowing.com` — `~/public_html/GESTION-DE-SITES` |
| Développement | `gestion-dev.dc-knowing.com` — `~/public_html/gestion-dev/GESTION-DE-SITES`, copie de la base de production, protégé par mot de passe navigateur |
| Local | `C:\laragon\www\GESTION-DE-SITES`, base `gestionsites` |

Déployer : [MISE-A-JOUR-SERVEUR.md](MISE-A-JOUR-SERVEUR.md). Monter le serveur de dev :
[ENVIRONNEMENT-DE-DEV.md](ENVIRONNEMENT-DE-DEV.md).

---

## 2. Les règles qui ne se discutent plus

Posées par le propriétaire du projet. Elles priment sur toute habitude.

1. **La base en ligne porte des données réelles.** Migrations **additives** uniquement (tables
   neuves, colonnes nullables, contraintes relâchées). Jamais de seeder, de purge ni de
   `migrate:fresh` sur un serveur. Une commande qui écrit des données s'exécute **d'abord en
   constat** et ne s'écrit **pas** dans `app:deployer`.
2. **Ne jamais agir sur les données d'une interface qui en contient déjà.**
3. **Sécurité d'abord** : autorisation vérifiée à la route *et* dans l'action, périmètre lu sur
   l'identité du lecteur et jamais sur un paramètre reçu, transactions et verrous sur les
   écritures concurrentes, aucune donnée sensible dans les pages d'erreur.
4. **Une branche git par module.** Le travail d'un module se fait et se commite sur sa branche.
5. **Commits autorisés** sur la branche du module (et fusion sur `main` quand elle est demandée).
   Le **push** est bloqué côté assistant par le classifieur : c'est le propriétaire qui pousse.
6. **Jamais de déploiement par zip.** `git pull` + `php artisan app:deployer`, sur le dev d'abord.
7. **Pas de dialogue navigateur** (`confirm`, `alert`) ; filtres instantanés ; écrans communs
   repliés sous « Paramètres ».
8. **Le chemin critique marche sans JavaScript** : le dépôt d'import est un vrai POST.
9. **Écrire comme le code existant** : commentaires en français, qui expliquent *pourquoi* et
   citent la mesure qui a motivé le choix.

---

## 3. Les modules

```
Noyau            le socle : modèles, migrations, services, écrans communs
SuperAdmin       la plateforme : entreprises, accès, codes, traçabilité, maintenance
Gerant           la direction : tableau de bord, paramètres, réaffectations
Superviseur      le pilotage de la ville : indicateurs, accès, annuaire
ResponsableSite  la saisie du jour
Comptabilite     la caisse : encaissements, décaissements
Commercial       le terrain : performance, prospections, notes
Recouvrement     la poursuite des créances
Import           la reprise des fichiers du logiciel d'atelier
```

| Module | État | Écrans |
|---|---|---|
| **Noyau** | stable | connexion, Google OAuth, inscription, mot de passe, messages, notifications, mon espace, mon profil, loupe ville/exercice, pages de panne |
| **SuperAdmin** | stable | tableau de bord, entreprises, accès (liste/création/modification), administrateurs, codes atelier, journal, traçabilité, maintenance, mode « switch » |
| **Gerant** | stable | tableau de bord, paramètres (référentiels), réaffecter |
| **Superviseur** | **en évolution** | prospects, devis, chiffre d'affaires, commerciaux, charges, trésorerie, caisse, fournisseurs, parc véhicules (+ fiche), clients, entrées/sorties, **état des impayés**, **état initial**, **rapprochement CA/impayés**, accès, annuaire |
| **ResponsableSite** | stable | saisie du jour, fiche de prospection |
| **Comptabilite** | stable | tableau de bord, encaissements, décaissements |
| **Commercial** | stable | ma performance, mes prospections, mes notes |
| **Recouvrement** | stable | tableau de bord, dossier, saisie, synthèse, balance âgée, courtiers, clients & tiers, extrait de compte, relances, encaissements, audit, téléchargements |
| **Import** | stable | dépôt, informations, traitements, lots (+ rejets, corrections, traçabilité), codes |

### Les rôles

`super_admin` (plateforme) · `gerant` · `responsable_ville` (superviseur de ville) ·
`responsable_site` · `responsable_commercial` · `commercial` · `caissier` ·
`superviseur_recouvrement` · `agent_recouvrement`.

Source unique : `ProvisionneurEntreprise::ROLES`. Libellés : `LibellesRoles`. Rangs :
`HierarchieAcces::RANGS`. Rôles qui vendent : `RolesCommerciaux::TOUS`. **Tout nouveau rôle
doit être inscrit dans ces quatre listes et dans `RedirectionController`** — sinon il ne peut pas
se connecter ; `AtterrissageDeChaqueRoleTest` le détecte.

### Les formats d'import (dans l'ordre où il faut les déposer)

`parc` → `devis` → `factures` (CATTC) → `impayes` → `fournisseurs` →
`balance-fournisseurs` → `reglements-fournisseurs` → `caisse` → `journal-caisse` →
`entrees` → `sorties`. Source : `Registre::DISPONIBLES`.

**Un seul format n'est pas un tableur** : `journal-caisse` lit un **PDF**, parce que le
logiciel d'atelier ne sort pas cet état autrement et que Bouaké et San-Pédro n'ont que lui.
Voir `LecteurPdf`.

---

## 4. Chronologie récente

| Date | Commit | Branche | Ce qui a été fait |
|---|---|---|---|
| 14/09 | `5bc97b9` | main | recouvrement, imports, page de panne |
| 14/09 | `91f09b9` | main | un responsable pour plusieurs ateliers ; rôle `responsable_commercial` |
| 14/09 | `d7405b5` | main | protection du serveur de dev |
| 14/09 | `abeada1` | main | documentation de déploiement et du serveur de dev |
| 14/09 | `ff648c2` | main | le responsable commercial pouvait tout sauf se connecter |
| 14/09 | `e43bad0` | main | « Ma performance » pour tous ceux qui vendent |
| 15/09 | `6013a36` | **impayes** | état des impayés, état initial, rapprochement, colonnes du CATTC |
| 15/09 | `517416e` | **impayes** | formulaire en deux rangées, `ETAT-DES-IMPAYES.md` |
| 16/09 | `e1e3782` | **impayes** | FICORE retiré ; définition « facture déposée » ; ce fichier |
| 16/09 | `686810b` | **impayes** | âge depuis le dépôt ; ville des factures ; Détail, Modifier, Porter ; date de réception obligatoire |
| 16/09 | `5064774` | **impayes** | le détail d'une créance a sa page (`/impayes/creance/{id}`) |
| 16/09 | `eaf14b2` | **import** (depuis `main`) | la lecture démarre au dépôt ; barre de progression réelle ; « Traiter maintenant » / « Tout traiter » retirés ; « Annuler l'import » |
| 16/09 | `eaf14b2` | **main** | le propriétaire fusionne `import` seul dans `main` et déploie : le menu perd *État des impayés* et *Rapprochement*, restés sur `impayes` |
| 17/09 | `4c80ffc` | **impayes** | `main` (donc `import`) fusionné dans `impayes` ; seul conflit : la liste des commandes du NoyauServiceProvider |
| 17/09 | voir `git log` | **impayes** | Porter : listes client → facture (numéro de saisie) cherchables, champs préremplis, composant à part ; bouton « Porter à l'état » sur le chiffre d'affaires ; état et chiffre d'affaires calculés en base ; index `encaissements (facture_id, montant)` ; caches reconstruits au déploiement |
| 17/09 | voir `git log` | **impayes** | Porter = le formulaire de saisie prérempli (avance montrée et déduite) ; « + Ajouter une créance » s'ouvre sans le serveur ; menu préchargé au survol ; un dépôt endormi repart seul (`lots_import.controle`) ; rubrique *Vitesse* du diagnostic |
| 17/09 | `aa6332a` | **main** | le propriétaire fusionne et pousse : `main`, `impayes` et `origin` au même point |
| 18/09 | `63c0b66` | **plan** | relevé des fichiers réels, plan de travail d'une semaine (PDF + classeur de suivi) et courrier à l'éditeur du logiciel (§ 6) ; `DocumentPdf` gagne l'en-tête à deux marques et les cellules qui reviennent à la ligne |
| 21/09 | `8b611d9` | **creances** | jour 1 du plan : `factures.depose_chez` prend la tête du tiers payant ; la créance déposée n'est comptée que chez le dépositaire ; « Porter à l'état » disparaît des factures réglées ; sept tests verrouillent la règle |
| 21/09 | `282538e` | **creances** | jour 2 : le filtre « du … au … » descend au jour (et s'ouvre enfin) ; suppression d'une créance réservée au gérant ; extrait de compte complété ; fournisseurs emportables avec leur déjà payé |
| 21/09 | `ea7a480` | **creances** | jour 3 : écran *Caisse par véhicule* (fiche, caisse, factures, notes) ; « Autres » détaillé et bouton *Détail* en trésorerie ; les cinq écrans d'argent ouverts au comptable |
| 21/09 | `b8ac87c` | **creances** | trois constats de l'écran : l'état des impayés se filtre « du … au … » (sur le dépôt, sinon l'édition), la colonne des boutons se colle au bord droit, une carte en grille peut enfin se rétrécir |
| 21/09 | `a924584` | **creances** | jour 4 : la prospection dit quel véhicule elle vise ; rapprochement prospection / devis par fiche, plaque ou nom, dans une fenêtre réglable ; écran de confirmation, refus mémorisé |
| 21/09 | `4c0d120` | **creances** | jour 5 : le barème de commission devient une donnée (grilles, tranches, date d'effet) ; page du barème réservée au gérant, avec essai ; colonnes *Barème*, *Commission* et *Cumul* sur l'écran Commerciaux |
| 21/09 | `110cee2` | **creances** | la grille dit elle-même quels rôles elle rémunère (plus aucune règle de rémunération dans le code) ; second maillon *devis → facture*, qui porte le commercial jusqu'à l'assiette du barème |
| 21/09 | `16a60e2` | **creances** | correction : l'écran de rapprochement comparait tout à tout et bloquait le serveur (donc toute l'application) ; index par fiche, numéro, plaque et nom |
| 21/09 | `b0f010c` | **creances** | jour 6 : la balance et les règlements fournisseurs exportés du logiciel d'atelier entrent (deux formats, deux tables, migration `2026_09_21_000006`) |
| 22/09 | `5698290` | **creances** | retours du propriétaire : le n° de devis exigé au passage en devis ; barème refait et cloisonné par exercice ; balance et règlements ont leur page, avec l'écart entre solde annoncé et recalcul |
| 23/09 | `2156dfc` | **creances** | vitesse : les jours ne se comptent plus par Carbon, et les consolidations ne construisent plus d'objets (« Clients & tiers » 4,8 s → 0,7 s) ; « Où vous joindre » demande son numéro à qui n'en a pas ; section **Code-import** sur l'écran des codes — un code se déclare à la main, s'aligne dans un tableau et sert aux imports comme n'importe quel autre ; le suivi fournisseur entre en entier — feuille `DETAIL`, 40 colonnes, deux classeurs fondus sans doublon |
| 23/09 | `5bb665e` | **creances** | seconde passe de vitesse : les créances ouvertes se lisent aussi sans objets — synthèse 1,5 s → 0,66 s, balance âgée 1,15 s → 0,59 s, tableau de bord 2,2 s → 1,64 s ; un test confronte les deux lectures |
| 24/09 | voir `git log` | **creances** | le **journal de caisse imprimé** entre : lecteur de PDF, format `journal-caisse`, 533 mouvements à Bouaké et 571 à San-Pédro, zéro écart sur la chaîne des soldes ; l'écran *Caisse* refait sur les colonnes du fichier (n° de pièce, motif, remettant/bénéficiaire, solde progressif, nom de la caisse, solde avant période) ; le classeur d'Abidjan livre enfin son « SOLDE D'OUVERTURE » |
| 24/09 | voir `git log` | **creances** | le **suivi fournisseur se tient par année**, comme l'état des impayés : report automatique de ce qui n'est pas soldé, colonne *Report*, page de détail par pièce (`/fournisseurs/piece/{id}`), saisie à la main d'une facture reçue entre deux dépôts |
| 24/09 | voir `git log` | **creances** | la feuille **« Liste fournisseurs »** devient un référentiel : terme de règlement, TVA, plafond d'encours, lus au même dépôt que les factures ; l'échéance attendue apparaît là où le fichier n'en donne pas (5 184 pièces sur 7 350), sans jamais s'écrire ; page `/fournisseurs/referentiel`, qui nomme aussi les 45 fournisseurs facturés absents de la liste |
| 24/09 | voir `git log` | **creances** | **les colonnes d'une page listent d'abord celles du fichier** : les entrées et sorties reçoivent les quatre colonnes qui n'avaient nulle part où aller (travaux, propriétaire, déposant, **date de livraison prévue — 147 sur 147**), et l'indicateur « promesse de sortie dépassée » devient calculable — **60 véhicules** ; les pages de détail lisent désormais `colonnes()` du format, ce qui rend sept colonnes fournisseur oubliées, dont « TVA 2 » |
| 24/09 | voir `git log` | **creances** | le **n° de fiche de réception** devient la clé qui relie les états : la fiche du parc montre son devis, sa facture et ses mouvements, et le numéro s'ouvre d'un clic depuis les devis, le chiffre d'affaires et les entrées/sorties. Le rapprochement se fait par égalité — mesuré identique à une forme normalisée, donc aucune colonne de plus |
| 24/09 | voir `git log` | **creances** | un fichier **écarté le dit et dit pourquoi** : troisième catégorie `Registre::ECARTES`, les fiches de réception y figurent avec la raison de la décision du 18/09 ; trois types d'import retrouvent leur compteur et deux commentaires périmés sont corrigés |
| 24/09 | voir `git log` | **creances** | **retours du propriétaire, en sept lots** : pagination en français et sans saut de page, « Caisse par véhicule » hors du menu, journal des modifications lisible, référentiel fournisseur corrigeable avec sa trace, motif obligatoire sur tout règlement, **le barème court jusqu'à ce qu'un autre le remplace**, détail d'une facture depuis le chiffre d'affaires, rapprochement coché et paginé, bornes de date sur les clients / le rapprochement / les impayés, et le classeur du plan retrouve sa mise en forme |
| 24/09 | voir `git log` | **recouvrement** | **seconde série de corrections du propriétaire** : la boîte de confirmation remarche après une navigation, le barème sépare ses deux rôles et comble le trou 25–30 M, « tout cocher » porte sur tout le filtre et chaque geste réussi le dit en vert, le journal cesse de lire une création comme une modification, et les filtres du tableau de bord du recouvrement ne rechargent plus la page (**3,2 s → 0,55 s** de calcul) |
| 29/09 | voir `git log` | **caisse-saisie-et-identite** | le **filtre libre marchait dans le vide** — Livewire lit le point d'un nom de colonne comme un chemin — et son panneau **recouvrait le tableau** ; la **caisse se saisit** (encaissement, décaissement) et ses **deux tableaux n'en font plus qu'un**, avec colonne Origine et filtre ; « Autre filtre » sur **six écrans de plus**, recouvrement compris ; **écran de connexion refait** sur la maquette, décor dessiné ; **pages d'erreur refaites** avec l'ouvrier au casque et les coordonnées de l'assistance |
| 28/09 | voir `git log` | **filtres-et-tresorerie** | les **compteurs des filtres disent ce que le tableau rend** (« Réglées (85) » au-dessus de « Détail (2) ») ; le **versement a sa page** et sa référence porte l'année ; **cocher ne parle plus au serveur** (400 ms mesurées par case) ; un bandeau dit « **enregistrement en cours** » ; bouton « **Autre filtre** » sur sept écrans, une à deux cases selon le type de la donnée ; **détail d'un encaissement en page** et colonne **Origine** ; **Caisse et Trésorerie disent ce qu'elles ne voient pas**, avec le pont des espèces saisies ; le **code d'une fiche fournisseur naît avec elle** |
| 28/09 | voir `git log` | **encaissement-et-tiers** | **un versement solde plusieurs factures** — sélection à cocher, répartition « la plus ancienne d'abord », référence de règlement global et colonne dans l'état ; l'**encaissement du recouvrement refait sur le modèle des impayés** (banque, dépositaire, dates, déduction instantanée) ; la **relance cite les factures cochées** ; **un code par tiers et par fournisseur**, avec avertissement de ressemblance qui ne bloque pas ; **liste des fournisseurs** et ajout ; la **prospection attend son devis** et le récupère seule à l'import ; trois sections de la saisie du responsable masquées ; le détail d'une créance porte enfin toutes les colonnes |
| 28/09 | voir `git log` | **fournisseurs-et-tracabilite** | la **clé de rapprochement des fournisseurs n'était pas infaillible** : les deux classeurs n'écrivent pas le n° de pièce pareil, et 562 factures seraient entrées deux fois — le numéro se compare désormais par son noyau ; **aucun des deux classeurs n'est « celui de sa ville »** ; les **devis importés retrouvent leur commercial** (2 432 sur 2 432 n'en avaient aucun) ; le commercial se désigne par le **code de la plateforme** et non par « C-0010 » ; **« Traité par »** dans les tableaux, avec les dates dans le détail seulement ; **page de détail d'un devis** ; cocher « devis après passage » **demande enfin son numéro**, et « passage » se coche sur une ligne transmise ; « Créer une facture » masquée du recouvrement |
| 25/09 | voir `git log` | **finitions-du-25** | « **Créer une facture** » ne réagissait pas : `wire:model.blur` n'écoute que `blur`, et le champ masqué des listes cherchables ne le reçoit jamais — la valeur ne partait pas, et le refus ne s'affichait nulle part ; **les trois formulaires du recouvrement se vident** après enregistrement ; **tableau initial des fournisseurs** (`/fournisseurs/tableau-initial`), le pendant de celui des impayés ; « Référentiel » devient « **Conditions de règlement** » ; **la loupe ville lit enfin le périmètre** du lecteur ; **une seule numérotation** de facture et **une seule expression** de « réglée » ; le journal de caisse annonce **Excel avant PDF** |
| 24/09 | voir `git log` | **caisse-tableur-et-fournisseurs** | le **journal de caisse se lit aussi en tableur**, sous le même type que le PDF (sept mouvements comparés ligne à ligne, identiques) ; la **saisie d'une pièce fournisseur couvre les quarante colonnes** des deux classeurs, repliées par blocs, et demande l'atelier là où la ville en compte deux ; le **référentiel fournisseur dit enfin pourquoi il est vide** — le classeur est entré le 8/09, la feuille « Liste fournisseurs » n'est lue que depuis le 24/09, et 282 fiches attendent une relecture du même dépôt ; un **encaissement saisi sur une facture sans atelier en reçoit un**, sans quoi il n'apparaîtrait jamais en trésorerie ; le champ « Atelier » du dépôt n'oblige plus à recharger la page |
| 24/09 | voir `git log` | **corrections-du-soir** | **la création d'une facture depuis le recouvrement était cassée en production** (colonne `numero` NOT NULL jamais posée : MySQL refusait, SQLite l'acceptait, aucun test ne le voyait) ; **le bandeau vert ne s'affichait jamais après une navigation** — troisième piège de la même famille ; le filtre « Réglées » du chiffre d'affaires lisait l'état des impayés au lieu des encaissements (2 480 annoncées, 7 616 réelles) ; l'extrait de compte filtre à la frappe et n'offre plus que les tiers qui portent une facture (273 au lieu de 2 446) ; le dépôt avertit quand le fichier n'est pas de l'exercice déclaré ; « Rectification » entre au barème, à côté de « Enregistrer la modification » |
| 24/09 | voir `git log` | **bareme-et-filtres** | **« Première activation » du barème** : une grille posée au 1er janvier couvre l'année entière, imports compris, tandis qu'« Enregistrer » reste le geste de la correction, daté du jour ; les **filtres du tableau de bord du recouvrement agissent sur tous les chiffres**, et plus seulement sur le tableau ; l'écran de dépôt n'annonce la ventilation par les codes qu'aux cinq types qui en portent ; les séparateurs de la colonne libre se réduisent à la virgule, au point-virgule et au point |
| 24/09 | voir `git log` | **import** | **la fiche de réception nomme son commercial** : la colonne libre « informations sur la situation » se lit en première position (nom, code de deux lettres ou code de l'application), les noms qui prêtent à confusion deviennent une question posée sur l'écran des traitements, et le devis importé rejoint la prospection par ce chemin ; le **code de saisie suit la personne** qu'on déplace depuis l'écran des accès ; le contrôle du dépôt nomme la ville des codes en cause et non la dominante ; le dépôt atterrit sur la page « Traitement », dont le message dit enfin ce qui vient de se passer |
| 29/09 | voir `git log` | **identite-et-filtres** | **« Portées à l'état (0) » cachait une erreur de chiffre d'affaires** : 8 848 des 8 852 factures portées n'ont pas d'atelier, et un `site_id` nul n'entre dans aucun `whereIn` — **2 021 factures de 2026 sur 4 412** étaient écartées du total de l'écran ; « Autre filtre » sur les **neuf écrans restants**, dont cinq dont le tableau est calculé en mémoire et non lu en base (`FiltreLibre::filtrerCollection()`) ; la **commission n'est plus proposée en filtre** à qui n'a pas le droit de la voir ; la **liste Ville de la caisse** rendait du JSON ; un bouton **Caisse** en tête de la Trésorerie ; les filtres de `/fournisseurs` et de `/caisse` tenaient une ligne chacun à cause de `.champ { width:100% }` ; **écran de connexion** refait sur la maquette avec le rendu 3D (2 252 Ko → 82 Ko) et les outils ancrés au bloc du logo |
| 01/10 | voir `git log` | **tresorerie-caisse-et-banques** | **l'application était trente fois trop lente, et la cause n'était pas le code** : Telescope, installé le 29/09, enregistrait chaque requête et chaque requête SQL en base — 24 323 lignes — avec `APP_ENV=local` ; désactivé, les pages passent de ~30 s à moins d'une seconde. Puis trois corrections mesurées : un **index `(entreprise_id, date)`** sur les encaissements et les charges, la **trésorerie qui ne charge plus que sa page** au lieu de l'exercice entier, et les **agrégats réunis en une requête**. `/banques` passe de 1 914 à 337 ms |
| 01/10 | voir `git log` | **tresorerie-caisse-et-banques** | **le moyen de paiement se dit en trois champs qui se commandent** — support, compte, mode précis —, le **même composant sur les trois saisies** qui n'en proposaient pas deux pareilles ; les **portefeuilles mobiles deviennent des comptes** et non un moyen ; le **code d'un compte est posé par le système** ; **trois barres se replient** (recouvrement, import, bandeau) ; et la **maintenance vide ce qu'on désigne**, module par module, ce qui n'est pas coché restant intact |
| 01/10 | voir `git log` | **tresorerie-caisse-et-banques** | **reprise des corrections du propriétaire** : la Trésorerie **regroupe tout**, journal de caisse compris, et son encart « cette page ne regroupe pas tout » disparaît ; Caisse et Banques **quittent le menu** et ne s'ouvrent plus que depuis elle ; les **tableaux superposés deviennent deux boutons** ; « Ventiler » **ne recharge plus la page** ; l'**import du relevé bancaire est écrit** — table `pieces_bancaires`, compte déclaré au dépôt, huit colonnes ; la **ville quitte le formulaire de banque** et les comptes déclarés se proposent partout |
| 01/10 | voir `git log` | **tresorerie-caisse-et-banques** | la **Trésorerie devient un tableau de bord** : quatre cases disent où est l'argent — caisse, banque, mobile money, moyen non précisé — et chacune pose son filtre ; **écran Banques** avec un bouton par banque et des indicateurs qui suivent, qui **range ce qu'il reconnaît et montre le reste** (quatorze orthographes pour quatre banques) ; le **moyen commande le support** à la saisie — caisse ou banque, jamais les deux, par la structure et non par un verrou ; le **relevé bancaire** est déclaré au registre avec ses huit colonnes, avant d'être écrit |
| 01/10 | voir `git log` | **tresorerie-caisse-et-banques** | **la Trésorerie affichait 35 265 270 F d'encaissements au lieu de 5 518 858 674 F** — 7 627 des 7 714 règlements n'ont pas d'atelier, et un `site_id` nul n'entre dans aucun `whereIn` : la page en montrait **87 sur 7 714**, soit 0,6 % de la réalité ; un encaissement se place désormais par **la ville de sa facture** (`PerimetreDeTresorerie`) ; la **Caisse se lit en trois vues** — consolidée, saisie ici, importée — dont les indicateurs changent avec la vue, parce que le solde d'avant, celui de fin et l'écart se lisent sur la chaîne des soldes du journal, que la saisie n'a pas ; **« Ventiler »** descend enfin au tableau qu'il filtre |
| 02/10 | voir `git log` | **tresorerie-caisse-et-banques** | **trois boutons répondaient enfin, et le quatrième défaut n'était pas celui qu'on croyait.** Le bouton du bandeau n'avait jamais rien replié : le `<nav>` porte `style="display:flex"` **en ligne**, et un style en ligne l'emporte sur toute règle de feuille de style — la correction de la veille était juste et sans effet. **Confirmer ne faisait rien** sur quatre boutons : la boîte annule le clic en capture, et `relancer()` ne savait reposer qu'un lien ou un bouton de formulaire — pas un `wire:click` hors formulaire. Touchait **Maintenance** (« Vider les ensembles cochés ») et surtout le **Barème de commission**, dont le fichier ne contient aucun `<form>` : « Première activation », « Récrire la grille » et « Poser une nouvelle grille » demandaient confirmation puis ne partaient pas. Puis la vitesse, mesurée : les cases de la maintenance coûtaient **113 requêtes par clic** (un `computed` de vingt et un `count(*)` relu six fois par rendu) → **2** ; `Exercice::actuel()` était résolu **trois à six fois par clic** → une fois par requête ; et les courbes demandaient **une somme par point** sur six écrans → une requête chacune (`SerieParPoint`). `/tresorerie` passe de **53 à 22 requêtes** par changement de filtre |
| 02/10 | voir `git log` | **tresorerie-caisse-et-banques** | **« Le système annonce une anomalie qui n'en est pas une », et c'était exact.** L'écran de caisse donnait 652 917 F d'écart sur un classeur dont le solde de 696 075 F est juste. L'addition n'était pas en cause : **l'ordre des lignes et le périmètre du cumul** l'étaient. La chaîne était suivie par **date** — elle partait donc d'une ligne datée du **31/12/1899** (le zéro d'Excel, sur un feuillet « DEC 25 ») et finissait sur une ligne datée du **15/10/2026** appartenant au feuillet « JANV 26 » : deux lignes du milieu, prises pour les bornes. Et elle **traversait les feuillets**, alors que chacun repart de son propre fonds de caisse. Reprise feuillet par feuillet dans l'ordre du fichier, la même base donne `MARS 26` **sans aucun écart**, et trois questions bornées ailleurs (1 000 F, 271 425 F, 2 000 000 F). Chaque ligne porte désormais **notre solde, son sens D/C et le solde annoncé**, avec le désaccord marqué là où il commence. La règle est écrite pour qui relit un classeur : [LE-SOLDE-DE-CAISSE.md](LE-SOLDE-DE-CAISSE.md), cinq pièges, chacun tenu par un test |
| 02/10 | voir `git log` | **tresorerie-caisse-et-banques** | **Les avoirs entrent — et le vrai blocage n'était pas l'import.** 43 lignes négatives étaient refusées depuis le premier dépôt, pour −46 808 080 F ; on croyait à un choix prudent. C'en était un, mais **`factures.montant` et `encaissements.montant` étaient `bigint unsigned`** : la base ne pouvait pas écrire un négatif, et aucun code n'aurait pu l'accepter. Migration d'élargissement (aucune ligne lue ni réécrite), colonne `est_avoir`, et le refus levé aux deux imports. Le propriétaire a tranché après dépouillement du classeur, et sa règle vit dans `NatureDeLaCreance` : **44 avoirs** (montant TTC négatif, −47 489 460 F), **29 trop-perçus** (TTC positif, plus encaissé que facturé, à signaler et non à annuler), **12 arrondis**. Et **le texte ne décide de rien** : 47 lignes portent « facture d'avoir à établir », ce sont des avoirs *annoncés*, et les ramasser avec les vrais doublerait la correction. Trouvé en écrivant le test : en francs entiers, la bande des arrondis se réduit à **−1** exactement |
| 02/10 | voir `git log` | **tresorerie-caisse-et-banques** | **La trésorerie listait moins que ce qu'elle comptait, et je me suis trompé de classeur.** Le journal de caisse était entré dans les **totaux** le 01/10 et dans **aucune des deux listes** : le serveur affichait « Décaissements (0) » sous un total de sorties de 436 783 059 F. Les deux tableaux fusionnent désormais les trois sources par une requête `UNION` triée et paginée **en base** — charger dix mille lignes pour en afficher dix remettrait ce qu'on venait d'en retirer —, avec une colonne d'origine à trois valeurs. **Et une correction qui me revient** : les trois écarts par feuillet annoncés plus haut (1 000 F, 271 425 F, 2 000 000 F) décrivent `CAISSE DU 01012026 AU 16032026.xlsx`, le classeur **tenu à la main**, seul présent en base locale — et non `ETAT_Caisse-ABIDJAN DU 170326 AU 250926.xlsx`, celui du logiciel que le propriétaire importe. Les deux corrections de logique valent pour les deux fichiers ; les chiffres, non. L'écran nomme maintenant chaque chaîne avec **son fichier déposé**, pour qu'on ne puisse plus les confondre à l'œil |
| 05/10 | voir `git log` | **correspondances-factures** | **Chaque commercial coche les factures nées de ses prospections.** 11 229 factures sur 11 332 ne sont comptées à personne en local : avant le 22/09, rien ne reliait une prospection à son devis. Écran `/correspondances` (toutes les factures non affectées, case + « Coché par » qui paraît à la coche, « Saisi par » et « Lieu du saisisseur » lus dans le code de deux lettres de la fiche) ; la ligne validée disparaît chez les commerciaux et reste chez les responsables, **seuls à pouvoir annuler**. Boutons **« Mes correspondances »** (ce que j'ai coché, annulations comprises) et **« Les correspondances »** (responsables : filtres du tableau de bord, récapitulatif par commercial). Table additive `correspondances_factures`. Piège : `Site::visiblesPour()` ne rend rien au simple commercial — périmètre vide sans la ville de sa fiche. Voir § 6, « Les correspondances » |
| 07/10 | voir `git log` | **claude/friendly-archimedes-nisgxa** | **Le tableau par atelier du gérant coûte cinq requêtes au lieu de six par atelier.** Mesuré par un rendu Livewire réel, cinq ateliers, un changement de filtre : **48 requêtes avant, 23 après** — les 25 de moins sont exactement les 30 du tableau ramenées à 5. Le calcul passe dans `SyntheseParAtelier` (`group by site_id`, charges et sorties dans une même requête) ; `LaSyntheseParAtelierCoutCinqRequetesTest` garde la boucle d'avant et la compare atelier par atelier, colonne par colonne, filtres activité et commercial compris. Voir § 6, « Hors chantier » |
| 07/10 | voir `git log` | **claude/friendly-archimedes-nisgxa** | **Seconde partie du plan, sections 10 à 17 faites.** Banques : plus de montant sur les boutons ; pour une banque, règlements face au relevé (crédits, solde annoncé, écart) et factures pas encore réglées ; « Affecter à » et « Modifier » sur les libellés non rangés (table `libelles_de_banque`). Charges : reprise de sorties du journal de caisse, colonne Origine (`charges.mouvement_caisse_id`). Deux migrations additives à passer en ligne. Voir § 6, « seconde partie » |
| 08/10 | voir `git log` | **claude/friendly-archimedes-nisgxa** | **Taux de transformation des devis : validés ou facturés** (il était à 0 % : tout devis importé est « En attente ») ; l'encaissé prend l'activité de sa facture ; la comptabilité a tout le module recouvrement. Index additif à passer en ligne. Voir § 6, « plan du 08/10 » |
| 09/10 | voir `git log` | **claude/friendly-archimedes-nisgxa** | **Incidents retrouvables par leur référence** (Maintenance → Incidents, fiche par référence, migrations en attente) ; `/banques` et les écrans du 07/10 tolèrent une migration non passée ; tableau de bord de la comptabilité : périmètre par ville, jour = fin de période, encours complet. Migration additive `incidents`. Voir § 6, « plan du 09/10 » |
| 09/10 | voir `git log` | **claude/friendly-archimedes-nisgxa** | **Les vraies causes, lues dans la liste des incidents en ligne** : GROUP BY refusé par MySQL (`/banques`), `factures_visees` trop court (relances), date en chaîne (tableau de bord du recouvrement) — corrigés ; une panne réglée quitte la liste (« Corrigé », ou d'elle-même une fois la correction en ligne). Migration additive `incidents_regles` |
| 12/10 | voir `git log` | **claude/friendly-archimedes-nisgxa** | **Le CA vrai** (fichier du CA ou saisie), l'atelier du CA par la fiche puis le devis ; page Devis juste (validés ou facturés, délai par la fiche) ; charges par origine ; trésorerie sans ambiguïté ; prospections passées en devis aux correspondances ; e-mail aux caractères invisibles ; configuration en cache. Voir § 6, « plan du 12/10 » |
| 12/10 | voir `git log` | **claude/friendly-archimedes-nisgxa** | **Synthèse en deux sections** (CA / état des impayés) ; suivi fournisseurs sans facture écartée ; plan fournisseurs précisé (fichier de suivi de base, « Régler », lettrage, avoirs, KPI des différences) |
| 12/10 | voir `git log` | **claude/friendly-archimedes-nisgxa** | **Les factures FNE des fournisseurs** : scraper des achats repris de Selflow, relevé rangé par exercice (avoirs compris, négatifs), rapprochement au suivi dans les deux sens, « Porter au suivi », « Régler » et lettrage, KPI des différences ; e-mail : tous les caractères de mise en forme retirés, lettres non latines refusées en les nommant ; page CA fermée au responsable commercial. Migration `2026_10_12_000001` |
| 13/10 | voir `git log` | **claude/friendly-archimedes-nisgxa** | **Le relevé FNE tourne seul** : scraper à compte unique (plus de file Selflow), `fne:actualiser` planifié (7 h–19 h lun→sam, complet à 2 h 30), bouton Actualiser, `CONSIGNES.md` concrètes. **Fournisseurs : une facture d'une autre ville** va à la ville qui a commandé, avec « reçue par » (`recue_par_ville_id`). **Plus aucun arrondi de montant** : colonnes `decimal(18,4)`, `App\Support\Montant` / `montant_de()`, cast `App\Casts\Montant`, ~500 `(int)` et `number_format(…, 0)` remplacés ; clés de rapprochement laissées au franc exprès. Migrations `2026_10_13_000001` et `000002` |
| 14/10 | voir `git log` | **claude/arrondis-doublons-charges-k1upa9** | **Doublons d'import gardés, montrés, intégrables** : une ligne de la base ne sert qu'une fois par dépôt (`Format::premiereLibre`) ; la ligne répétée dans un fichier ne réécrit plus la première, elle va dans `doublons_import` ; composant `commun.doublons-d-import` (KPI importé / retenu / écarté / intégré, tableau écarté ↔ retenu, bouton **Intégrer**) sur CA, impayés, devis, caisse, banques, fournisseurs ; `aPeuPres` ne fusionne plus deux montants à moins de 0,50 F. **Charges selon la caisse** : carte cliquable → catégories (`CategorieDeSortie`, lues dans motif / libellé / bénéficiaire), bouton « Charges selon la caisse » au tableau ; carte FNE branchée sur `factures_fne`. **Affichage général des prospections** (`/affichage-general`). **Objectifs mensuels de l'entreprise** par tranches et période (`/parametres/objectifs`, carte au tableau de bord du gérant). Migrations additives `2026_10_14_000001` et `000002` |
| 15/10 | voir `git log` | **claude/arrondis-doublons-charges-k1upa9** | **Doublons revus** : au premier import rien n'est écarté, la ligne répétée est importée et listée « supposée doublon à preuve du contraire » avec sa raison ; garder la première, la seconde ou les deux ; la ligne retirée ne revient pas. **Accès concernés par les objectifs** (case à la création, Super admin › Accès › Rattrapage). Page d'erreur sans mention technique. Consignes `node` cPanel. Plan spécial Excel à part (`PLANS-SPECIAUX/`). Migrations `2026_10_15_000001` et `000002` |
| 16-18/10 | voir `git log` | **claude/arrondis-doublons-charges-k1upa9** | **Relevé FNE en ligne** (Chromium par les bibliothèques de Selflow, `FNE_LIBS`), `GUIDE-COMPLET.md` ; relevé automatique allumé dès que le `.env` du scraper existe, `node` trouvé seul ; bouton **Voir** (détail et lignes de chaque facture FNE) ; **Porter** préremplit le formulaire du suivi ; rapprochement par le n° FNE lu dans les lignes importées ; **les fournisseurs sont des charges** (`ChargesFournisseurs`) : page Charges tableau de bord de toutes les charges, tableau unique filtré par provenance, totaux au CA, à l'accueil du gérant, à la synthèse par atelier. Aucune migration |
| 20/10 | voir `git log` | **claude/arrondis-doublons-charges-k1upa9** | **Fournisseurs bouclés** : « Conditions de règlement » retirée, « Détails », Porter en lecture seule (relu côté serveur, pièce verrouillée), formulaire réduit à l'essentiel, KPI des normalisés, **balance produite par le système** (âgée) à côté de l'importée, règlement relié à la sortie de caisse qui le paie. **Charges = toutes les sorties de caisse + les saisies** (`ChargesDeLaPeriode`), le suivi fournisseurs à côté (la règle du 18/10 est remplacée) ; cartes et graphique remplis par la caisse. **Trésorerie réelle** (`TresorerieReelle`) : journal + relevés + saisies, courbe et listes. Accueil du gérant : cartes plus larges, **objectifs du mois par employé concerné**. `(int)` retirés de « Facturé » (fournisseurs, impayés) et d'objectifs arrondis. Migration additive `2026_10_20_000001` |
| 21/10 | — | `claude/app-documentation-360-zt9ll8` | `PRESENTATION-360.md` : présentation à 360° de l'application à transmettre à un tiers, l'accent sur les importations et les charges ; aucun code touché |
| 22/10 | voir `git log` | **claude/compassionate-galileo-tly6ai** | **Retours du 22/10.** Fournisseurs : « Factures reçues » et « À qui nous devons le plus » deviennent **deux boutons d'un seul tableau** ; le tableau montre **toutes** les factures (suivi + FNE pas encore au suivi, union paginée en base), filtre de provenance, « Toutes » par défaut ; formulaire : précisions du classeur rétablies **sauf Mois, Code pièce, Résultat indicatif**. Charges : **la caisse partagée par son libellé** en charges administratives / charges fournisseurs (`CategorieDeSortie::volet`), cartes **suivi fournisseurs, FNE, banque** côte à côte, sans lettrage ni addition (`ChargesParSource`). Page FNE : filtres **tiers, n° FNE, dates, montant de A à B**. Accueil du gérant : **Charges — synthèse par source**. **Rôle Trésorerie** et **rôles configurables** (Maintenance › Rôles et pages : nom, sections et pages cochées, Modifier) — `CatalogueDesPages`, middleware `role:` remplacé par `RoleOuPagesOuvertes`. Migration additive `2026_10_22_000001` (table neuve `roles_configures`). **Tests écrits mais non lancés** : Composer bloqué par le réseau du conteneur |
| 23/10 | voir `git log` | **claude/compassionate-galileo-tly6ai** | **Retours du 23/10.** « Autres » expliqué sur chaque carte (ligne + « ⋯ »), « + » au résultat net ; **versements et transferts hors des charges** ; débits de banque retenus par libellé ; provenances du tableau des charges renommées ; « Classer des sorties » retiré de l'écran ; part des catégories à deux décimales ; « Fournisseurs » → **Charges fournisseurs**, hors du menu, ajout en deux voies (FNE / saisie) ; liste des fournisseurs avec les émetteurs FNE et « Accepter » ; tableau initial « commandé pour / reçu par » ; **grand livre fournisseur** ; **décaissements fournisseurs de la caisse** avec « Suivre » et lettrage ; **avoir négatif** à l'état des impayés ; « logiciel comptable » → logiciel d'atelier partout. Aucune migration. Tests écrits, non lancés (réseau du conteneur) |
| 26/10 | voir `git log` | **claude/compassionate-galileo-tly6ai** | **Retours du 26/10.** **Charges = sorties de caisse administratives + charges saisies + chaque pièce du suivi fournisseurs** (choix du propriétaire) : les sorties de caisse fournisseurs se montrent sans compter (`ChargesDeLaPeriode::sortiesDeCaisse` / `suivi`, `ChargesParSource::tout()['retenu']` = le même total ; page Charges, CA, accueil du gérant). **Rapprochement suivi ↔ FNE visible** : colonne ✔/✘ et lien vers la contrepartie des deux côtés, filtres rapprochées / non rapprochées (le rapprochement lui-même était déjà automatique, `AchatsFne::rapprocher`). **Maintenance › Habilitations** : modifier / supprimer accordés ou retirés à un rôle ou à un compte (`HabilitationsDActions`, créances et pièces fournisseurs) ; **supprimer une pièce fournisseur** (saisie, sans règlement ; FNE détachée). Migration additive `2026_10_26_000001` (table neuve `habilitations_actions`). Tests écrits, non lancés (réseau du conteneur) |
| 26/10 (suite) | voir `git log` | **claude/compassionate-galileo-tly6ai** | **Portefeuille clients des commerciaux** : affectation (gérant, superviseur de ville, responsable commercial — `/portefeuilles-clients`), clients prospectés repris, un client = un commercial ; page **Mes clients** du commercial avec relances (objet, canal, résultat, prochaine relance, statut) — `PortefeuilleCommercial`, migration additive `2026_10_26_000002` (`clients_commerciaux`, `relances_commerciales`). **Flux de trésorerie** de l'accueil du gérant sur `TresorerieReelle`. Formulaire des habilitations aux champs de la maison. FNE : borne du relevé complet au 01/01/2020, la page dit la plus ancienne facture reçue. Tests écrits, non lancés |
| 26/10 (fin) | voir `git log` | **claude/compassionate-galileo-tly6ai** | **Relevé FNE sans 503** : le bouton « Actualiser » dépose une demande servie par `schedule:run` (`fne:actualiser --si-demande`, chaque minute), plus de navigateur lancé depuis le web ; Chromium en `nice -n 19`, sans images/polices/médias, tas JS borné |
| 27/10 | voir `git log` | **claude/compassionate-galileo-tly6ai** | **Fusion / correction des clients de l'état des impayés** (`FusionDesClients`, page `impayes-fusion`, habilitation `clients_impayes.fusionner`). **Avoir par son bouton** (`pilotage.impayes-avoir`, plafond = facture moins avoirs déjà faits, migration additive `2026_10_27_000001` `factures.avoir_de_id`) ; le formulaire de créance refuse un négatif neuf ; faux « règlement dépasse le reste (0 F) » corrigé. Import : compte bancaire gardé par « Importer quand même », « Description » = libellé, dates en lettres. Apostrophes doublement échappées (`texte_d_attribut`). Tests écrits, non lancés |
| 27/10 (suite) | voir `git log` | **claude/compassionate-galileo-tly6ai** | Imports : formats frères reconnus seuls (caisse ↔ état de caisse, relevé ↔ banque), « Banque — pièces du logiciel » hors de la liste. Avoir : n° non modifiable. Affectations : *Tous les clients* (prospecté par, suivi par, affecter à qui l'on veut). **Écritures comptables — paramétrage** (`PlanComptable`, `comptes_comptables`, migration additive `2026_10_27_000002`) |
| 27/10 (soir) | voir `git log` | **claude/compassionate-galileo-tly6ai** | Banques et Caisse : sélecteur **Année** tiré des données (`PeriodeCalculateur::plage` gagne `$anneePropre`) ; solde annoncé borné à la période (`RapprochementDeTresorerie::releves`). Relevé FNE en service sur la production ; type « Banque — pièces du logiciel » remis dans la liste |
| 28/10 | voir `git log` | **recouvrement-des-commerciaux** | **Trois pannes** : `/devis/{id}` (classe `PisteDeLaFiche` importée de `Tracabilite` au lieu d'`Exploitation`) ; fusion / correction « count(): null given » (`reset()` Volt remet un état à `null` — piège 25 de REPRENDRE-ICI). **La page se partage** (décision du propriétaire, dans ce sens après une première version inverse) : l'état des impayés garde la **fusion** seule (`impayes-fusion`, logique du 27/10, ancienne adresse redirigée) ; la **correction** passe au Recouvrement, sur ses données (`recouvrement.correction`, `CorrectionDesTiers`, rien n'est supprimé ; habilitation neuve `tiers_recouvrement.corriger`, gérant seul). **Recouvrement des commerciaux** : commercial, responsable commercial et responsable de site sur cinq écrans (tableau de bord, saisie — relance seule —, balance, courtiers, extrait), bornés à leurs clients (`PerimetreCommercialDuRecouvrement` dans `Recouvrement::requete()`) ; `?relance=` ouvre la saisie sur un tiers ; colonne Impayés et boutons Impayés / Relancer dans Mes clients et Portefeuilles clients. Aucune migration. **Suite complète lancée** : 27 échecs, tous antérieurs (identiques sur `main`) |
| 29/10 | voir `git log` | **portefeuilles-et-pages-des-commerciaux** | **Portefeuilles clients en trois boutons** (tous les clients / relances récentes / clients suivis, un tableau à la fois, `?vue=`). **Pages par défaut des commerciaux** (commercial, responsable commercial, responsable de site) : portefeuilles (le commercial en lecture, le responsable de site affecte), correspondances, **suivi des correspondances** (lecture pour le commercial, annulation aux responsables). Aucune migration. Suite : 26 échecs, tous antérieurs |
| 02/11 | voir `git log` | **fusion-et-correction-des-deux-cotes** | **Fusion et correction des deux côtés** (état des impayés et recouvrement), **la correction efface le nom faux** (`EffacerUnNomDeClient` : relances, référentiel, code tiers, portefeuille), la fusion ne supprime rien. Pages `impayes-fusion` (`/impayes/fusion-correction`) et `recouvrement.fusion-correction` (`FusionCorrectionDesTiers`), anciennes adresses redirigées. Aucune migration |
| 23/09 | voir `git diff` | **SuperAdmin / Noyau** | un **commercial peut être rattaché facultativement à un site précis** de sa ville, notamment Abidjan ; le formulaire création/modification propose les sites quand la ville en compte plusieurs, et le serveur vérifie l'appartenance du site à la ville et à l'entreprise |

**Incident du 14/09** : la production a été mise en ligne par zip et a reçu le `.env` local ;
site tombé une journée. Réparé, et règle 6 posée. Voir MISE-A-JOUR-SERVEUR.md § 2.

---

## 5. Le chantier en cours : l'état des impayés

> **Au 02/11, la branche de travail est `fusion-et-correction-des-deux-cotes`** : fusion et correction
> des deux côtés, la correction efface le nom faux (§ 4, ligne du 02/11 ; § 6, lignes 115 et 116).
> Livrée en bundle : le propriétaire pousse depuis son poste sur les deux dépôts.
>
> **Au 29/10, la branche de travail était `portefeuilles-et-pages-des-commerciaux`** : portefeuilles en
> trois boutons, pages par défaut des commerciaux (§ 4, ligne du 29/10 ; § 6, lignes 113 et 114).
>
> **Au 28/10, la branche de travail était `recouvrement-des-commerciaux`** : pannes du devis et de la
> fusion / correction, correction des clients au Recouvrement, recouvrement borné des commerciaux (§ 4, ligne
> du 28/10 ; § 6, « Le plan du 28/10 »). Aucune migration. Commitée en local : la session n'avait pas
> l'écriture sur GitHub — à pousser par le propriétaire sur les deux dépôts.
>
> **Au 26/10, la branche de travail était `claude/compassionate-galileo-tly6ai`**, fusionnée dans
> `main` et poussée sur les deux dépôts : charges comptées sur le suivi fournisseurs, rapprochement
> suivi ↔ FNE visible, habilitations de modification et de suppression (§ 4, ligne du 26/10 ; § 6,
> lignes 104 à 107). Migration additive `2026_10_26_000001` à passer en ligne (`app:deployer`).
>
> **Au 07/10, la dernière branche est `claude/friendly-archimedes-nisgxa`** (fusionnée dans
> `main` et poussée le 07/10) : le tableau par atelier de l'accueil du gérant, réécrit en
> `group by site_id` — § 6, « Hors chantier ». Aucune migration. Avant elle,
> `correspondances-factures` (05/10), dont la migration `2026_10_05_000001` reste à passer en
> ligne. Le chantier des impayés ci-dessous est clos ; il reste lu pour ses règles.

**Branche `impayes`**, poussée le 16/09, **toujours pas fusionnée dans `main`** : c'est pourquoi,
après la fusion de `import` seul, le menu *Indicateurs* du serveur n'a ni *État des impayés* ni
*Rapprochement*. Depuis le 17/09 elle contient `main` (donc `import`) : `git merge impayes` sur
`main` est une avance simple. Détail complet : [ETAT-DES-IMPAYES.md](ETAT-DES-IMPAYES.md).

### Ce qui est fait

- Trois écrans dans **Indicateurs** : *État des impayés*, *Tableau état initial*,
  *Rapprochement CA / impayés* — ouverts au gérant, superviseur de ville, responsable de site.
- Saisie d'une créance : seize colonnes du classeur, deux rangées, référence `IMP-JJMM-NNNN`.
- Reconduction d'une année sur l'autre **en lecture** (aucune ligne recopiée).
- L'écran *Chiffre d'affaires* montre les colonnes du CATTC et filtre par origine.
- Commande `impayes:ranger-les-colonnes` (constat par défaut, `--appliquer` pour écrire).
- Migration `2026_09_15_000001` : dix colonnes nullables sur `factures`, type de compteur en
  texte.
- **23/09 — hors impayés** : le formulaire des accès Super Admin permet désormais de rattacher
  facultativement un commercial à un site précis de sa ville ; le choix vide conserve le
  périmètre de la ville entière. Validation serveur ajoutée dans `ChoixDeVille`.

### Ce qui est décidé

- **L'état des impayés recense les factures physiquement déposées chez le client.** Tout s'y
  saisit à la main, numéro de facture compris. La date de réception = la date du dépôt.
- **On garde les deux formulaires** : bloc « Facture » du Recouvrement (créance découverte en
  relançant) et saisie de l'état des impayés (facture déposée). Ils ne consignent pas le même
  fait ; l'état garde donc son propre marqueur `exercice_impayes`.
- Le nom de l'écran est **« État des impayés »** (FICORE retiré).
- **16/09 — l'âge d'une créance part du dépôt** (date de réception), de l'édition à défaut,
  pour **tout** le recouvrement (`Recouvrement::dateDeDepart()`). Fait.
- **16/09 — « Porter une facture existante »** construit (CATTC, saisie du jour, bloc Facture
  du recouvrement → état, avec le règlement déjà reçu). Fait.
- **16/09 — date de réception obligatoire** à la saisie et au portage. Fait.
- **16/09 — la ville du recouvrement** : sélecteur sur le tableau de bord ; `factures.ville_id`
  (la colonne SITE des fichiers nomme une ville, Abidjan a deux ateliers). Fait.

### Fait le 16/09 (deuxième séance)

- Tableau de l'état : toutes les colonnes du classeur, dont **Commentaires** ; boutons
  **Détail** — une page propre, `/impayes/creance/{id}` (origine, règlements, historique avant/après) et **Modifier** (clé d'import
  verrouillée côté serveur sur les lignes reprises ; « nouveau règlement » ajoute un
  encaissement ; périmètre relu à chaque action).
- Migration `2026_09_16_000001` (`factures.ville_id`, additive) ; commande
  `factures:poser-la-ville` (constat par défaut) ; l'import écrit la ville **établie** par le
  fichier, jamais la ville présumée du dépôt.
- Recouvrement : filtre ville par ville **ou** atelier ; encaissements filtrés par ville
  (tableau de bord, écran Encaissements) ; « déposée le » sous l'âge dans dossier et extrait.
- Une facture portée à l'état entre au recouvrement (`Facture::scopeAvecHistoriqueDeReglement`).
- Défaut corrigé : `reset()` de Volt remettait les champs à null — la seconde créance d'une
  série se voyait réclamer un mode de règlement.
- En local seulement : les deux fichiers d'origine (`PLAN/MODULE-2`, empreintes vérifiées) ont
  été relus pour écrire ville et date de réception ; le lot local n° 20 est passé un instant en
  « échec » (fichier stocké absent) et a été rétabli à partir de ses compteurs.
- Tests : `DepotEtVilleDesCreancesTest` (18) ; suite complète 561 tests, 554 réussis, 0 échec.

### Fait le 17/09

- **Porter une facture existante** devient deux listes qu'on fouille par l'intérieur : le
  **client** (425 en local, avec le nombre de factures), puis **ses factures**, désignées par
  leur **numéro de saisie** (`F-…`, n° de facture, date, immatriculation, montant). La facture
  choisie remplit atelier, ville, n° de sinistre, banque et date de réception connue, et affiche
  le reste en lecture. Composant à part, `pilotage.impayes-porter` : un choix ne redessine plus
  le tableau de l'état. Arrivée directe par `/impayes?porter={id}`.
- **Chiffre d'affaires** : colonne « État des impayés » — **Porter à l'état** (ouvre le panneau
  sur la facture) ou « À l'état 2026 » (lien vers le détail). Masquée au responsable commercial.
- Date de réception : **déjà obligatoire** depuis le 16/09, à la saisie comme au portage —
  vérifié, testé.
- **Vitesse**, mesurée en local : l'état des impayés ne charge plus ses 8 852 lignes à chaque
  clic (solde, report, totaux et page calculés en base — `EtatDesImpayes::totauxEnBase`,
  `filtrerLeSolde`, confrontés par test à la règle PHP) : ~780 → ~530 ms par interaction. Le
  chiffre d'affaires : 42 requêtes et 1,4 s → 19 requêtes et ~0,5 s (totaux groupés, graphique
  en deux lectures au lieu de deux par point, tableau paginé en base). Migration
  `2026_09_17_000001` (index). `app:deployer` reconstruit les caches de routes, évènements et
  gabarits.
- `x-select-cherchable` : ses ressources passent dans `select-cherchable-ressources`, incluses
  par l'écran ; le script se garde contre une double inclusion et se rebranche après chaque
  échange Livewire (crochet `commit`). Vérifié dans Chrome sans tête (hors Livewire).
- Tests : `DepotEtVilleDesCreancesTest` (24) ; suite complète 576 tests, 569 réussis, 7 erreurs
  WebPush connues (clé P-256 locale), 0 échec.

### Fait le 17/09 (deuxième passe — retours d'usage)

- **Porter est devenu le formulaire de saisie, rempli d'avance** : mêmes deux rangées, mêmes
  mots que « Nouvelle créance ». Quatre cases sont figées — date d'édition, numéro, montant
  (ils appartiennent à l'écran qui a créé la facture) et, sur une ligne reprise d'un fichier,
  l'immatriculation (clé d'import). Deux cases nouvelles : **Avance déjà encaissée** et
  **Reste à payer**, et le règlement saisi ne peut pas dépasser ce reste.
- **« + Ajouter une créance » n'appelle plus le serveur** : le formulaire est rendu replié et le
  clic le déplie (`x-show` sur `$wire`, `$set(..., false)`). Le serveur n'est appelé que pour
  sortir d'une modification en cours. La date d'édition est posée au montage.
- **Menu préchargé au survol** (`wire:navigate.hover`) : la page est là avant le clic.
- **Import — un dépôt endormi repart seul.** Un fichier déposé le 16/09 attendait encore le
  lendemain : déposé par l'ancien chemin, sur un poste sans ouvrier de file, plus rien ne
  pouvait le prendre. `SuiviDuTraitement::reveiller()` le relance quand on regarde son écran,
  une fois par minute au plus. Migration `2026_09_17_000002` : `lots_import.controle`, pour
  qu'une relance tardive n'écrive pas ce qui avait été demandé comme une simulation.
- **`app:diagnostic` a une rubrique *Vitesse*** : OPcache, caches de routes et d'évènements,
  gabarits compilés, magasin de cache.
- Reste à faire côté hébergement, et c'est le premier poste : **OPcache** sur le PHP qui sert
  les pages, et `CACHE_STORE=file`. Voir MISE-A-JOUR-SERVEUR.md.

### Ce qui attend une décision

1. Les arbitrages pris sans confirmation, listés au § 6 d'ETAT-DES-IMPAYES.md (année = année
   de la facture ; état initial en lecture seule ; fermé au responsable commercial ; série
   `IMP-` ; atelier facultatif en modification ; relances non filtrées par ville).
2. **Fusion de `impayes` dans `main`** (`git checkout main && git merge impayes`, avance simple),
   puis déploiement (dev d'abord) et, sur chaque serveur : `impayes:ranger-les-colonnes` puis
   `factures:poser-la-ville` (constat, puis `--appliquer`). Voir MISE-A-JOUR-SERVEUR.md, 17/09.
3. Côté hébergement, facultatif : OPcache, `CACHE_STORE=file`.

### Chiffres de référence (à ne pas remesurer)

Classeur recalculé : 6 329 977 795 F facturés, 5 535 425 213 F réglés, **798 999 354 F** de
reste sur 1 332 créances ouvertes. Reprise en base : 791 268 390 F. CATTC repris : 2026
seulement, 2 375 lignes, 1 384 588 526 F. Pont immatriculation + montant : 71 % (78 % sur la
plaque). Écart 2026 : 95 176 169 F sur 424 factures. 103 factures du Recouvrement
(40 424 806 F) hors de l'état — normal depuis la définition « facture déposée ».
Colonne SITE du classeur (lue par l'import) : ABIDJAN 5 097, SAN PEDRO 4, vide 3 771 → en
local 274 créances ouvertes (134 509 255 F) « ville à préciser », visibles dans toutes les
villes. Âge depuis le dépôt : 8 factures ouvertes sur 1 341 changent de niveau.

---

## 5 bis. Branche `import` — la lecture démarre au dépôt

**Branche `import`, fusionnée dans `main` le 16/09 par le propriétaire et déployée** (la
migration `2026_09_16_000002` est passée sur le serveur). Fusionnée aussi dans `impayes` le
17/09.

- **Défaut signalé** : après « Lancer l'import », il fallait cliquer « Traiter maintenant » ou
  « Tout traiter », et la barre restait figée.
- **Fait** : `LanceurDeTraitement` lance `php artisan import:traiter-lot {id}` détaché au dépôt
  (file d'attente gardée comme filet ; repli après réponse) ; `SuiviDuTraitement` — prise
  atomique du lot, avancée et demande d'arrêt dans le **cache fichier** (la ligne du lot est
  verrouillée par la transaction : 10 clés étrangères y pointent) ; `lignes_estimees` lu dans
  `<dimension>` du `.xlsx` (migration `2026_09_16_000002`) ; composant
  `x-import::progression` sur dépôt, traitements et détail du lot ; bouton **Annuler l'import**
  (geste `arreter`) ; route `POST /import/traitements` supprimée ; les corrections relancent
  par le même chemin.
- **Serveur** : `IMPORT_PHP_CLI` si le PHP ligne de commande n'est pas `/usr/local/bin/php` ;
  le cron `queue:work` reste. Voir MISE-A-JOUR-SERVEUR.md (sur la branche `import`).
- **Vérifié en local** par le vrai chemin détaché (0 → 37 % → 76 % → fin). Tests :
  `LectureImmediateDesImportsTest` (10) ; suite de la branche 535 / 528 / 0 échec.
- **À vérifier sur le serveur de dev** : que `exec` est permis et que la barre avance.

## 6. Le plan de la semaine — onze chantiers pour boucler L'Artisan

**Trois documents produits le 18/09**, hors du dépôt, dans `C:\BUREAU\GESTION-DE-SITES\` :

- `PLAN-DE-TRAVAIL-ARTISAN-2026-09-18.pdf` (7 pages) — ce qui est en service, les onze
  chantiers, les fichiers tenus à la main, l'inventaire du dossier IMPORT, le barème et le
  déroulé de la semaine.
- `ARTISAN-PLAN-RESTANT/plan-a-jour.xlsx` (nommé `PLAN-DE-TRAVAIL-ARTISAN-2026-09-18.xlsx`
  jusqu'au 24/09, renommé à la demande du propriétaire ; sa mise en forme vient du gabarit
  `modele-mise-en-forme.xlsx` posé à côté de lui) — le même plan pour le suivi : un chantier par
  ligne, groupés par module avec une ligne vide entre deux modules, colonne **Statut** à liste
  déroulante (À faire · En cours · Bloqué · À valider · Terminé · Abandonné) et colonnes
  **Début** / **Fin** au format date.
- `COURRIER-M-FOFANA-2026-09-18.pdf` (2 pages) — à l'en-tête du cabinet **DC-KNOWING** et de
  L'Artisan, signé AGNIMEL : les états qui manquent en un tableau (module, état, ce qui manque,
  notre demande) et les API en un second, champ par champ.

Les deux PDF sont fabriqués par `Modules/Noyau/app/Commun/Services/DocumentPdf.php` et le
classeur par la même mécanique OOXML que `Exportateur` — aucune dépendance ajoutée. Les scripts
qui les produisent vivent dans le dossier scratchpad de la séance et ne sont pas versionnés ;
le logo du cabinet est déposé à côté des documents (`logo-dc-knowing.png`).

**Deux ajouts au générateur PDF** (`DocumentPdf`), tous deux facultatifs, rien de changé pour
les documents existants : `enTeteADeuxMarques()` — un logo à chaque extrémité, le titre au
milieu, le destinataire sous le cadre — et l'option `multiligne` de `tableau()`, qui replie une
cellule au lieu de la tronquer. Sans elle, une colonne qui porte une phrase perdait justement
ce qu'on voulait dire.

| # | Chantier | Ce qu'il faut faire |
|---|---|---|
| 1 | **Le payeur** | ✅ **Fait le 21/09.** La règle devient déposant → courtier → assureur → client, écrite une seule fois (`Facture::tiersPayant()`) et confrontée à sa traduction SQL (`Recouvrement::EXPRESSION_TIERS_PAYANT`) par un test |
| 2 | **Facture déposée chez un tiers** | ✅ **Fait le 21/09.** `factures.depose_chez` (migration additive `2026_09_21_000001`), saisie dans l'état, dans « Porter » et dans le bloc facture du recouvrement, lue dans le tableau de l'état, trouvée par la recherche ; balance âgée, relances, extrait et annuaire la comptent chez le seul dépositaire |
| 2 bis | **Une facture réglée n'a rien à faire dans le recouvrement** | ✅ **Fait le 21/09.** « Porter à l'état » laisse la place à « Réglée » quand il ne reste rien ; la mention « Soldée » devient une pastille. Le registre garde ses créances soldées — voir l'encadré ci-dessous |
| 3 | **Extrait de compte** | ✅ **Fait le 21/09.** Date de facturation (qui dit enfin laquelle), date de dépôt, n° de sinistre, et le tiers « pour le compte de » — à l'écran **et** dans le fichier emporté, qui n'en avait aucune |
| 4 | **Prospection → devis → facture** | ✅ **Fait les 21 et 22/09, les deux maillons.** **Tranché autrement le 22/09** : quand le commercial coche « devis après passage », il tient le devis — le **n° du devis devient obligatoire à cet instant** (`prospections.n_devis`, migration `2026_09_22_000001`), et le rapprochement n'a plus rien à deviner. Le numéro du devis plutôt que celui de la fiche, parce qu'il désigne **un** devis quand une fiche peut en porter plusieurs ; le champ accepte néanmoins un n° de fiche, pour ne pas bloquer qui n'a que lui. La piste « devis déclaré » passe en tête du rapprochement, devant la fiche, la plaque et le nom. La prospection porte `immatriculation` et `n_fiche_reception`, tous deux facultatifs (migration additive `2026_09_21_000003`). `RapprochementProspectionDevis` propose trois pistes, de la plus sûre à la plus faible — même fiche, même plaque (lue sur la fiche du devis), même client — dans une fenêtre réglable (15 jours par défaut, jamais vers le passé). Écran `/rapprochement-prospections-devis` : on confirme ou l'on écarte, ligne par ligne ; le refus se garde avec son auteur (`rapprochements_ecartes`). Confirmer porte le devis au commercial de la prospection. Fermé au commercial lui-même. **Second maillon ajouté le soir** : `RapprochementDevisFacture` relie la facture à son devis (par la fiche que `reference_devis` contient réellement, par le numéro du devis, ou par la plaque) et lui porte son commercial — c'est ce geste qui fait exister la commission. Second volet du même écran, table `ecarts_devis_facture` (migration `2026_09_21_000005`) |
| 5 | **Deux gestes** | ✅ **Fait le 21/09.** `SuppressionDUneCreance` : gérant seul, rien de réglé, rien d'importé, confirmation sur la ligne, ligne entière au journal. Filtre « du … au … » au jour sur les douze écrans — **et réparé** : voir l'encadré |
| 6 | **N° de fiche de réception** | ✅ **Fait le 24/09** — voir « Le n° de fiche de réception, clé de rapprochement » plus bas. Relevé corrigé : présent dans le parc, les entrées, les sorties, les fiches, les devis et les factures ; **absent chez les fournisseurs et absent de la caisse** — le relevé du 18/09 l'annonçait « dans le libellé pour la caisse », or aucun des 1 155 libellés ni aucun des motifs n'en porte. Depuis le 21/09 il est aussi **saisissable sur la prospection**, où il manquait ; c'est le seul endroit où il servait de clé et n'existait pas |
| 7 | **Caisse par véhicule** | ✅ **Fait le 21/09.** Page `/caisse/vehicule` : la plaque ramène sa fiche de réception, ses mouvements de caisse, ses factures avec leur reste à payer, et ses notes. Table `notes_vehicule` (migration `2026_09_21_000002`) : les notes s'empilent, chacune avec son auteur |
| 8 | **Trésorerie** | ✅ **Fait le 21/09.** Bouton *Détail* sur chaque encaissement et décaissement (référence, origine — saisie avec son code auteur ou fichier importé —, atelier, facture réglée) ; bloc « Ce que “Autres” recouvre », poste par poste. `PeutVenirDUnImport` gagne la relation `lot()`, qui manquait |
| 9 | **Fournisseurs** | ✅ **Fait le 21/09.** « Déjà payé » et sa part de l'engagé dans le tableau de tête ; export créé (`fournisseurs.telecharger`) — l'écran était le seul tableau sans aucun téléchargement |
| 10 | **Commerciaux** | ✅ **Fait les 21 et 22/09.** **Page refaite le 22/09 sur la maquette du document** : deux sections (commerciaux / responsable commercial et adjoint), chacune son tableau *Tranche CA – Taux – Commission estimée*, son bouton **Enregistrer**, son bouton **+ Ajouter** (les champs s'ouvrent sous le tableau, on valide ou l'on annule) et son bouton **Notes** — les cinq phrases du document sont réparties entre les deux grilles, le seuil n'étant pas le même (25 M pour le responsable, 20 M pour le commercial). **Cloisonné par exercice** et non plus par date d'effet : une grille corrigée vaut aussitôt pour tout son exercice, les mois déjà passés compris. La liste des grilles, la construction manuelle et le bouton « poser la grille du document » ont été retirés ; à défaut d'enregistrement, la grille de référence s'affiche directement, prête à être corrigée. Un bouton **Barème de commission** est posé sur la ligne des filtres de l'écran *Commerciaux*, pour le gérant seul. **Rien n'est écrit en dur** : ni les taux, ni les tranches, ni l'assiette, ni **les rôles que chaque grille rémunère** — la règle « le responsable commercial a sa grille » était en PHP jusqu'au soir du 21/09, elle est désormais cochée à l'écran (`baremes_commission.roles`, migration `2026_09_21_000005`). Un taux modifié agit à l'affichage suivant : aucun cache, aucun déploiement. Le barème est une **donnée** : tables `baremes_commission` et `tranches_bareme` (migration additive `2026_09_21_000004`), avec date d'effet — une grille posée ne réécrit jamais les mois qu'une autre a couverts. Page `/parametres/bareme-commission`, gérant seul : grilles, tranches modifiables, anomalies dites en clair, essai d'un chiffre d'affaires. Sur l'écran *Commerciaux*, colonnes **Barème**, **Commission de la période** et **Cumul de l'année**, visibles du gérant seul, calculées **mois par mois** |
| 11 | **Comptabilité** | ✅ **Fait le 21/09.** Le recouvrement lui était déjà ouvert en consultation ; s'y ajoutent Caisse, Caisse par véhicule, Trésorerie, Charges et Fournisseurs, en lecture et dans son périmètre. Le parc, les clients, le chiffre d'affaires et l'état des impayés restent fermés — deux tests le vérifient |

### La question posée : les factures réglées sont-elles dans l'état des impayés ?

**Oui, elles y sont — et il faut qu'elles y restent.** L'état des impayés est un registre annuel,
comme le classeur dont il est né : il porte le facturé, l'encaissé et le reste, et le reste n'y
est jamais une colonne saisie — il se recalcule depuis les encaissements (`Recouvrement::reste()`,
plancher à zéro). Les retirer ferait perdre les totaux et le rapprochement avec le chiffre
d'affaires.

Ce qui est **déjà en place** : `statutFiltre` vaut `'ouvertes'` par défaut, donc à l'ouverture de
l'écran on ne voit que les créances non soldées ; une soldée porte la mention « Soldée » en vert
et son reste tombe à zéro ; `Recouvrement::niveau()` rend le niveau 0 « Soldée », et la balance
âgée comme l'extrait de compte les écartent (`SEUIL_SOLDE`).

Ce qui **manquait vraiment**, corrigé le 21/09 : sur l'écran du chiffre d'affaires, le bouton
« Porter à l'état » était offert dès que `exercice_impayes` était nul, **même pour une facture
entièrement réglée**. Il n'apparaît plus que s'il subsiste un reste, et affiche « Réglée » sinon —
l'encaissé est additionné en base pour le savoir (`withSum`). La mention « Soldée » est devenue une
pastille verte, aussi visible qu'une pastille de relance quand le filtre est sur « Toutes ».

**Reste à faire sur ce point** : rien. Le registre garde ses soldées, et c'est voulu.

### Le journal de caisse imprimé — fait le 24 septembre

**Le problème, posé le 21/09 et arbitré le même jour** : l'écran *Caisse* n'était alimenté
que par le classeur Excel tenu à la main d'Abidjan. Bouaké et San-Pédro n'ont pas de
classeur : elles n'ont qu'un **journal de caisse en PDF**, que rien ne lisait. Deux villes
sur trois n'avaient donc pas de caisse dans l'application.

**Il a fallu écrire un lecteur de PDF**, et c'est assumé : le logiciel d'atelier ne sort pas
cet état autrement. `Modules/Noyau/app/Imports/Lecteurs/LecteurPdf.php` n'exécute rien — ni
script, ni police, ni action — il ne lit que des positions et des caractères.

**Ce qu'on y a appris, mesuré fichier en main.**

- **Un PDF ne contient ni lignes ni colonnes**, seulement des morceaux de texte avec leur
  position. On reconstitue les rangées en regroupant ce qui partage une hauteur, et les
  colonnes en cherchant la rangée d'intitulés — la première dont toutes les cellules sont
  des mots en capitales sans un chiffre. Un titre isolé n'en compte qu'une, la ligne de la
  période porte des dates, celle du solde d'ouverture porte un montant : seule la bonne
  satisfait les trois conditions.
- **Les nombres sont alignés à droite.** « 1 » commence trente-trois points plus loin que
  « 270 000 » dans la même colonne. Sans le jeu laissé au bord gauche de chaque colonne, un
  petit montant bascule dans la colonne voisine — une entrée devient une sortie, en silence.
- **Les deux fichiers ne sont pas écrits de la même façon.** San-Pédro pose son texte avec
  `Td` et des chaînes littérales ; Bouaké avec `Tm`, dans une police à index dont il faut la
  table `ToUnicode`, et en renversant d'abord l'axe vertical de la page. Les deux écritures
  sont lues, et un test vérifie qu'elles donnent le même journal.
- **Le défaut qui a failli passer** : on découpait le flux du PDF sur les lettres `BT`…`ET`.
  Or « INTERNET » et « REMETTANT » contiennent `ET`. Toutes les lignes portant ces mots
  étaient coupées et perdues — chez San-Pédro, qui écrit en clair. Le lecteur suit désormais
  les opérateurs un à un, comme il faut.
- **L'ancre d'un mouvement est la rangée qui porte sa date et son montant**, jamais la phrase
  qui le décrit. C'est ce choix qui a rendu le défaut ci-dessus réparable : les mouvements
  sont entrés avec leur montant juste et le solde d'accord, seuls leurs numéros manquaient.
  Accrochés à leur phrase, ils auraient disparu sans laisser de trace.
- **Une annulation reprend le numéro de la pièce qu'elle annule** et porte un montant
  négatif dans sa colonne d'origine. Une entrée de −1 est enregistrée comme une sortie de 1 :
  le montant reste positif, comme partout dans cette table, et les deux lignes cessent de
  s'écraser.
- **Le numéro de pièce ne suffit pas comme clé.** Deux couples de mouvements bien distincts
  partagent un numéro chez San-Pédro (pièces 002410 et 003468) : deux sorties du même
  montant, le même jour, à deux bénéficiaires et pour deux motifs différents. La clé est donc
  la ligne entière — caisse, pièce, date, sens, montant, motif, tiers, libellé — mais **sans**
  le solde ni la page, qui dépendent du tirage et non du mouvement.

**La preuve que la lecture est juste, et elle est dans le document.** Chaque ligne affiche le
solde de la caisse après elle. En partant du solde annoncé avant la période et en appliquant
nos montants un par un, on doit retrouver chacun d'eux. Mesuré : **zéro écart sur 533
mouvements à Bouaké, zéro sur 571 à San-Pédro**. Un second dépôt du même fichier ne recrée
rien : 533 et 571 lignes inchangées.

**L'écran *Caisse* liste désormais les colonnes du fichier**, comme la règle l'exige : n° de
pièce, motif, remettant ou bénéficiaire sortis du libellé, solde progressif, nom de la caisse
et solde avant la période. Une colonne que la source ne porte pas ne s'affiche pas — le
classeur d'Abidjan n'a ni numéro ni motif, et lui réserver deux colonnes de tirets
laisserait croire à une saisie manquante. Le bloc « Où part l'argent » groupe par **motif**
là où il y en a un : grouper le détail libre donnerait quatre cent soixante-huit postes d'une
ligne.

**Le solde avant la période ne se devine pas.** Il part de ce que la source annonce — « SOLDE
AVANT LA PERIODE : 31 260 » sur le journal, « SOLDE D'OUVERTURE » en quatrième ligne de
chaque onglet du classeur — auquel s'ajoutent les mouvements survenus entre cette annonce et
le premier jour regardé. Sans annonce, la page le reconstitue **et le dit** : la caisse vivait
avant le premier fichier déposé.

**Le classeur d'Abidjan livre enfin son solde d'ouverture**, qu'on passait depuis le 8/09 :
décembre ouvre à 662 700, janvier à 293 700, février à **0** et mars à 263 100. Février n'est
donc pas la suite de janvier — c'est une information, pas une erreur de lecture.

Migration additive `2026_09_23_000001` : cinq colonnes nullables sur `mouvements_caisse`
(`numero_piece`, `type_piece`, `motif`, `role_tiers`, `caisse`), la `page` du document,
`libelle` élargi de 255 à 500, et la table neuve `ouvertures_caisse`. Tests :
`LeJournalDeCaisseEntreTest` (19). `Classeur` accepte le PDF, reconnu à sa signature `%PDF-`
et jamais à son extension.

**Reste sur ce chantier** : rien pour la caisse. Le classeur d'Abidjan et le journal des deux
autres villes sont tous deux lus, et l'écran montre ce qu'ils portent.

### Les fichiers tenus à la main, à reprendre comme les impayés

- **Suivi fournisseur, repris comme les impayés** : ✅ **Fait le 24/09.** L'écran listait
  toutes les pièces depuis 2023 dans une seule suite ; on ne peut pas arrêter un exercice sur
  une liste sans fin. Il se tient désormais par année, avec la règle de l'état des impayés :
  l'année choisie montre ce qui y a été facturé **plus ce qui traîne depuis avant**.

  **La reconduction ne recopie rien et ne déplace rien.** Une pièce garde l'année de sa
  facture, pour toujours. Recopier la ligne compterait la dette deux fois dans un total ;
  la déplacer viderait l'état de l'année passée. Le report se défait de lui-même le jour où
  la pièce est réglée — aucune bascule à lancer au 1er janvier, aucune tâche à surveiller.

  **L'année est celle de la facture, et non une colonne de plus** : les impayés ont besoin
  d'un marqueur propre parce qu'une créance peut être *portée* à l'état d'une autre année ;
  une facture fournisseur, non. Mesuré sur les 1 848 pièces reprises en local : aucune n'est
  sans date de facture. Vérifié en base (MySQL) : état 2026 → 51 pièces, toutes reportées,
  61 797 581 F dus ; état 2025 → 1 566 pièces dont 14 reportées de 2024 ; et le reste de
  l'état 2026 retombe **exactement** sur la somme de toutes les pièces encore ouvertes.

  **Trois ajouts à l'écran** : une colonne *Report* (« Reporté 2025 », déduite et jamais
  stockée), un bouton **Détail** par ligne — `/fournisseurs/piece/{id}`, où les quarante
  colonnes du fichier se lisent enfin, la refacturation et les commentaires compris —, et un
  bouton **+ Ajouter une pièce** pour une facture reçue entre deux dépôts.

  **La saisie ouvre une porte, et elle est gardée.** L'écran était en lecture seule, et
  c'est à ce titre qu'il avait été ouvert au comptable ; le responsable d'atelier continue
  de lire mais n'écrit pas (`EtatDesFournisseurs::peutEcrire()`, vérifié à la route **et**
  dans l'action). Le doublon est refusé à la frappe sur la clé de l'import — fournisseur,
  numéro, date, montant. Une ligne venue d'un fichier garde ces quatre champs verrouillés :
  les retoucher ferait qu'un prochain dépôt ne reconnaîtrait plus la ligne et la recréerait,
  et la dette compterait double. Le reste à payer ne se saisit jamais : il se déduit du
  montant et du réglé. Migration additive `2026_09_23_000002` (`factures_fournisseurs.user_id`).
  Tests : `LeSuiviFournisseurSeTientParAnneeTest` (18).

- **Suivi fournisseur, l'import** : ✅ **Fait le 23/09.** Les deux classeurs ont été redéposés sur le
  poste et s'ouvrent. Ce qu'ils ont appris, et qui démentait ce qu'on avait conclu d'un
  échantillon :

  - la feuille exploitable est **`DETAIL`**, pas « contrôle chq ». Son en-tête n'est
    simplement pas en première ligne — ligne 10 à Abidjan, ligne 9 à San Pedro, sous les
    règles d'usage du classeur et une ligne de totaux ;
  - **les deux classeurs n'ont pas les mêmes colonnes** : 39 à Abidjan, 31 à San Pedro.
    Onze n'existent qu'au premier (refacturation, quantités, marge), trois qu'au second
    (montant HT, n° FEB, arrivé à échéance). Un seul format lit l'union des deux ; une
    colonne absente reste **vide**, et non à zéro ;
  - **ils se recouvrent** : 10 147 lignes en tout, 7 397 distinctes — 2 670 lignes
    figurent dans les deux. Les importer l'un après l'autre sans clé compterait la dette
    une fois et demie ;
  - la clé valait « fournisseur + n° de pièce », et **écrasait 317 lignes réelles** : une
    facture ventilée par section, un avoir qui reprend le numéro de la pièce qu'il annule
    (le cas SOCIDA 4138005). Elle vaut désormais fournisseur + pièce + date + montant ;
  - mille lignes de formules traînent après la dernière facture. Elles remontaient au
    journal des rejets et noyaient les vrais : une ligne qui ne dit ni de qui, ni quelle
    pièce, ni combien, ni quand, n'est plus comptée du tout.

  Essai en transaction annulée sur les deux fichiers réels : **7 350 lignes**, dont 2 675
  reconnues comme déjà présentes, 108 rejets nommés, **958 409 076 F** restant dus.
  `date_echeance` passe de **zéro à 1 480 lignes renseignées** — l'écran *Fournisseurs*
  affiche donc enfin l'échu, en disant sur combien de pièces l'échéance est connue.

  Migration `2026_09_22_000003` : 24 colonnes ajoutées, `montant_refacture` et `marge`
  élargis au vide, `mode_reglement` porté à 200 caractères (le classeur y inscrit deux
  chèques), clé unique élargie.

- **Référentiel fournisseurs (feuille « Liste fournisseurs »)** : ✅ **Fait le 24/09.** C'était
  le reste à faire du chantier précédent, et il valait plus cher qu'annoncé. La colonne
  *Échéance* de l'écran *Fournisseurs* était une colonne de tirets : mesuré en local, **aucune**
  des 1 848 pièces ne portait de date d'échéance ni de délai — la colonne « délais de règlement »
  n'existe que dans le classeur de San-Pédro, et ses lignes ne la remplissent pas. Le classeur
  savait pourtant répondre : il le disait un onglet plus loin, fournisseur par fournisseur.

  - **Lue au même dépôt que les factures**, et reconnue à son contenu (l'intitulé « Type de
    règlement », qui n'existe que là) et non à son nom d'onglet. Demander de redéposer le même
    fichier en changeant de format dans une liste aurait garanti qu'on ne le ferait qu'une fois.
  - **287 fiches** pour les deux classeurs réunis — 282 à Abidjan, 216 à San-Pédro, 211 communes.
    Sur ces 211, les deux feuilles ne se contredisent que **huit fois**, dont sept où l'une des
    deux ne dit simplement rien : une valeur vide n'efface donc jamais une valeur déclarée.
  - **Ce qui est lu** : le terme de règlement (195 fiches, quatre formes — « Comptant »,
    « 30 jours », « 45 jours », « 30 jours fin de mois »), la TVA en **trois** états (67 oui,
    186 non, 34 non renseignées — dire « non » à la place du fichier serait une affirmation
    fiscale), et le plafond d'encours de six fournisseurs, recopié à la lettre : l'un l'écrit
    « 10 00 000 », et deviner s'il s'agit d'un million ou de dix effacerait la faute.
  - **L'échéance attendue**, enfin. Sur les 7 350 pièces des deux classeurs, **7 171** ont une
    fiche et **5 184** gagnent une date qu'aucune ligne ne portait. Elle est comptée à
    l'affichage et **ne s'écrit jamais** dans `date_echeance` : rangée là, elle deviendrait
    indiscernable d'une échéance réelle et servirait à relancer un fournisseur sur un délai
    qu'il n'a jamais écrit. Le filtre *Échues* et le KPI de l'échu continuent donc de ne
    regarder que les dates déclarées ; l'écran, lui, l'affiche en gris sous la mention
    « attendue », et l'export la marque « (attendue) » dans la cellule.
  - **Aucun rapprochement approché.** Le nom normalisé est la seule clé — 287 noms donnent
    287 clés distinctes, et 99 des 100 fournisseurs en base sont reconnus. « CFAO BABI » et
    « CFAO BABI MOTORS » se ressemblent ; se ressembler n'autorise pas à attribuer un délai de
    paiement. Les **45 fournisseurs facturés sans fiche (179 pièces)** sont donc *nommés* sur la
    page du référentiel, pour que le classeur soit corrigé là où il est tenu.

  Page `/fournisseurs/referentiel`, ouverte depuis l'écran *Fournisseurs* comme la balance et
  les règlements. Migration additive `2026_09_24_000001` (table `referentiel_fournisseurs`).
  Tests : `LeReferentielFournisseurEntreTest` (25).
- **Caisse** : ✅ **Fait le 24/09.** Les deux sources sont lues — le classeur tenu à la main
  d'Abidjan et le journal imprimé de Bouaké et San-Pédro — et l'écran liste les colonnes des
  fichiers. Règle appliquée : **les colonnes d'une page listent d'abord celles du fichier
  d'origine**. Détail dans la section « Le journal de caisse imprimé » ci-dessus.

  **Question posée le 21/09 — les deux sources sont-elles prises en compte ? Non, une seule.**
  L'écran *Caisse* est alimenté par le **classeur Excel tenu à la main**, un onglet par mois,
  lu par `FormatDeLaCaisse`. Le **journal de caisse en PDF** (sortie du logiciel d'atelier :
  *PÉRIODE du … au …*, *CAISSE : CAISSE BOUAKÉ*, *SOLDE AVANT LA PÉRIODE*, puis DATE /
  LIBELLÉ DE LA TRANSACTION / ENTRÉE / SORTIE / SOLDE) **n'est lu par rien** — aucun format
  d'import ne lit de PDF, et celui-ci ne porte ni immatriculation ni colonne bénéficiaire :
  le n° de pièce, le motif, le remettant et le bénéficiaire y sont **empilés dans le
  libellé**. Les deux décrivent la même caisse par deux bouts différents.

  **Arbitré par le propriétaire le 21/09, fait le 24/09** : en alignant l'écran sur le
  journal, **le sens (entrée / sortie) reste une colonne à part** et ne redevient pas un
  montant signé, **la ville reste**, **le montant reste**. Les six manques nommés — n° de
  pièce, motif, remettant ou bénéficiaire sortis du libellé, solde progressif, nom de la
  caisse, solde avant période — sont tous comblés, et le journal PDF lui-même est importé.
  Voir la section « Le journal de caisse imprimé » ci-dessus.
- **Fiches de réception** : pas d'import propre à écrire — la situation du parc porte les mêmes
  fiches avec plus de colonnes ; seul le code client lui manque. **Décidé le 18/09 : on n'attend
  pas le code client.** L'obtenir suppose que l'éditeur l'ajoute ou ouvre ses API ; d'ici là le
  rapprochement se fait par le nom ramené à une forme comparable et, pour un véhicule, par
  l'immatriculation. Le code client se posera par-dessus le jour venu, sans rien refaire.
- **Balance et règlements fournisseurs** (exports du logiciel) : ✅ **Faits les 21 et 22/09.**
  Deux pages ajoutées le 22/09, ouvertes depuis l'écran *Fournisseurs* : `/fournisseurs/balance`
  et `/fournisseurs/reglements`.

  **La balance confronte le solde annoncé à son recalcul**, comme demandé — « on garde le
  total estimé du logiciel et on compare après calcul, comme le fait la caisse avec son
  KPI ». Le fichier garde son solde, la page affiche à côté crédit − débit et l'écart, avec
  un KPI « comptes en écart » et un filtre qui les isole. Rien n'est écrasé.

  **Les règlements n'ont pas d'année** : l'export est global, et la page le dit. Les deux
  bornes de date ne servent qu'à celui qui veut réduire lui-même ce qu'il regarde. La
  remarque du 21/09 sur les lignes datées d'octobre tombe donc d'elle-même — il n'y a pas de
  période à respecter.
  `FormatDeLaBalanceFournisseur` (FOURNISSEURS, DEBIT, CREDIT, SOLDE) et
  `FormatDesReglementsFournisseurs` (DATE REGLEMENT, CODE REGLEMENT, FOURNISSEURS, MODE
  REGLEMENT, MONTANT CFA), déclarés au registre, avec leurs deux tables
  (`soldes_fournisseur`, `reglements_fournisseur`, migration additive `2026_09_21_000006`).
  Passés en simulation sur les fichiers réels : **118 lignes de balance** et **293
  règlements**, aucun rejet.

  Trois décisions y sont écrites, et tenues par des tests. Le **solde est recopié, jamais
  recalculé** : débit moins crédit ne redonne pas toujours la colonne du logiciel, et cet
  écart est une information comptable. La balance est **une photographie** : la redéposer met
  à jour le solde d'un fournisseur au lieu d'en ajouter un second. Et le **code de règlement
  est la clé** des paiements — le fichier contient deux virements du même jour, au même
  fournisseur, pour le même montant, que seul leur code distingue.

  Sur le format du fichier : **la balance est déjà fournie en tableur** (`.xlsx`), et c'est
  ce fichier-là qui est lu — 118 lignes, aucun rejet. Il n'y a donc rien à attendre de plus
  de ce côté ; c'est le **journal de caisse** qui reste en PDF, et lui seul.

### La panne qu'on a causée, et corrigée le jour même : l'application figée

**Le symptôme, signalé par le propriétaire le 21/09** : « les pages sont devenues très
lentes, rien ne passe, aucun clic ne passe, la page charge seulement, tous les boutons sont
identiques ». Mesuré : la page de connexion mettait **148 secondes** à répondre.

**La cause** : l'écran de rapprochement confrontait *chaque* facture à *chaque* devis — deux
mille factures contre deux mille six cents devis, soit cinq millions de tours de boucle
portant chacun plusieurs expressions régulières, recalculées à chaque tour. Le premier volet
faisait de même avec les prospections.

**Pourquoi toute l'application semblait morte, et pas seulement cet écran** : le serveur de
développement (`php artisan serve`) ne traite **qu'une requête à la fois**. Pendant qu'il
moulinait, toutes les autres pages, et jusqu'aux feuilles de style et au JavaScript,
attendaient leur tour — d'où les boutons sans style et les clics sans effet.

**La correction** : chaque forme comparable n'est calculée qu'une fois par devis, et rangée
dans un index (par fiche, par numéro, par plaque, par nom). Retrouver les candidats d'une
facture est devenu une lecture de table. Mesuré sur les données locales, après : **190 ms**
pour le premier volet, **884 ms** pour le second, contre plus de deux minutes. L'onglet qu'on
ne regarde pas n'est plus calculé du tout.

**Le garde-fou** : un test vérifie que le nombre de requêtes ne change pas quand la base
passe de deux lignes à cent. Il ne mesure pas un temps — qui varierait d'une machine à
l'autre — mais la propriété qu'on avait perdue : le travail ne doit pas croître avec le
volume.

### La seconde passe de vitesse, du 23 septembre

Le propriétaire signale que les pages restent lentes, « et en particulier le recouvrement ».
Mesuré sur le serveur Apache local, OPcache actif, avec les 11 332 factures de la base :
*Clients & tiers* **4,8 s**, l'état initial des impayés 2,7 s, les devis 1,8 s. Le SQL n'y
comptait que pour trois cents millisecondes ; tout le reste était du PHP.

**Deux causes, toutes deux mesurées.**

1. **Compter des jours par Carbon.** `$depart->copy()->startOfDay()->diffInDays(...)` coûte
   240 µs — deux copies d'objet, deux remises à minuit et une soustraction de calendrier. Les
   quatre écrans qui lisent tout le portefeuille l'appelaient neuf mille fois chacun, soit
   **2 147 ms par affichage** à ne faire que soustraire des dates. Écrit en numéros de jour,
   le même calcul tient en **5 ms**. `Modules/Noyau/app/Commun/Services/NombreDeJours.php`
   porte la règle, et un test confronte chacun de ses résultats à ceux de l'ancien calcul sur
   quatre cents jours de suite.

2. **Construire neuf mille objets pour additionner des entiers.** L'annuaire des tiers et le
   tableau des courtiers parcourent tout le portefeuille sans afficher une seule facture ligne
   à ligne. Chaque lecture d'attribut Eloquent coûte 9 µs, et chaque lecture d'une colonne date
   en coûte **47** — Laravel reconstruit un Carbon **à chaque accès**, sans le retenir. Ces
   écrans lisent donc désormais les lignes telles que la base les rend
   (`Recouvrement::lignesDeCreance()`), huit colonnes au lieu de quarante-cinq.

   **Aucune règle n'a bougé** : le tiers payant reste `Facture::tiersPayantParmi()`, le reste
   à payer `Recouvrement::resteDe()`, le niveau `Recouvrement::niveauPourAge()` — les mêmes
   fonctions que celles qu'appelle le chemin objet, et les mêmes tests. Les noms restent
   comparés **à la casse près**, ce qu'un `GROUP BY` de MySQL aurait perdu : « NSIA
   ASSURANCES » et « NSIA Assurances » doivent continuer de se voir, c'est la raison d'être de
   cet écran.

**Puis la même technique aux créances ouvertes**, dans la foulée : `lignesOuvertes()`
sert désormais la synthèse, la balance âgée, la saisie, l'export et le tableau de bord.
`parTiers()` et `kpis()` lisent des lignes ; le tableau de bord retient la plus vieille
créance de chaque tiers **dans la passe qui les groupe déjà**, au lieu de la rechercher
tiers par tiers ; la page d'un dossier relit les factures du seul tiers demandé au lieu de
filtrer les 1 341.

**Résultat, mesuré au même endroit, avant → après** :

| Écran | Avant | Après |
|---|---|---|
| Recouvrement — Clients & tiers | 4,8 s | **0,65 s** |
| Recouvrement — Synthèse | 1,5 s | **0,66 s** |
| Recouvrement — Balance âgée | 1,15 s | **0,59 s** |
| Recouvrement — Courtiers | 1,5 s | **0,50 s** |
| Recouvrement — Tableau de bord | 2,2 s | **1,64 s** |

Le tableau de bord reste le plus lourd du module, et c'est attendu : il croise les créances,
les relances, les encaissements et les agents. Ce qui lui reste est réparti — 232 ms pour la
lecture des créances ouvertes, 82 ms pour les encaissements de la période (un `whereDate` qui
empêche l'index de servir), le reste en rendu de ses 129 lignes.

**Un test confronte les deux lectures** : `parTiers()` et `kpis()` doivent rendre exactement
la même chose qu'on leur passe des objets ou des lignes, et l'âge d'une ligne doit valoir
celui de sa facture. Sans lui, la balance âgée et l'export du même jour pourraient cesser de
dire le même encours, et l'écart ne se verrait qu'en rapprochant deux totaux à la main.

**Un défaut trouvé en chemin, sans rapport avec la vitesse** : `PortefeuilleDeRecouvrement`
retrouvait le tiers payant d'un règlement en lisant la facture **sans la colonne
`depose_chez`**, pourtant premier candidat de la règle. Le tableau de bord créditait donc
l'encaissement au courtier, ou au client, d'une facture déposée chez un tiers — sans qu'une
seule erreur ne s'affiche.

**Ce qui reste du côté de l'hébergement**, et qui pèse sur toutes les pages sans exception :
`SESSION_DRIVER` et `CACHE_STORE` sont sur `database`. Chaque page paie donc une lecture, une
écriture et un ménage de la table des sessions.

### La panne qu'on a trouvée en chemin : l'onglet « Période » ne s'ouvrait pas

`resources/views/components/filtre-periode.blade.php` lisait `$dateDebut` et `$dateFin` sans
les déclarer dans ses `@props`, et **aucun des douze écrans ne les lui passait**. Cliquer sur
l'onglet « Période » tombait donc sur `Undefined variable $dateDebut`. Aucun test ne l'avait
vu : tous ouvraient les écrans en mode « Calendrier ». C'est ce qui se cachait derrière la
demande d'un filtre par intervalle — il existait dans le calcul (`PeriodeCalculateur`), il ne
s'affichait pas.

Corrigé, et étendu : les bornes sont déclarées, passées par les douze écrans, et lues **au
jour** (`Y-m-d`). Les valeurs écrites au mois (`Y-m`) restent comprises et ouvertes au mois
entier, pour que les liens mis en favori continuent de fonctionner.

### Les colonnes d'une page listent d'abord celles du fichier

✅ **Fait le 24/09.** La règle était écrite depuis le 18/09 et appliquée écran par écran, de
mémoire. Le relevé automatique du 24/09 — comparer `colonnes()` de chaque format à ce que les
pages nomment — dit ce que vaut la mémoire.

**Ce qui tombait au dépôt.** Les fichiers d'entrées et de sorties portent onze colonnes ;
**quatre n'avaient aucune colonne en base**. L'import ne les perdait pas tout à fait : il en
faisait une phrase, recopiée dans `observations` — « REVISION COMPLETE · Propriétaire :
LUSEO CI · Déposant : MR BETAKO · Livraison prévue : 01/09/2026 ». Le commentaire qui
l'écrivait l'avouait : « ce que le fichier porte en plus, et qu'aucune colonne n'accueille ».

Mesuré sur les deux fichiers réels redéposés en transaction annulée : 147 mouvements,
**travaux 147/147, propriétaire 145, déposant 120, date de livraison prévue 147/147**. Une
date rangée dans une phrase ne se trie pas, ne se filtre pas et ne se compare pas à
aujourd'hui — on ne pouvait donc pas poser la question du comptoir. Elle se pose désormais :
**60 véhicules** sont entrés, leur date de livraison promise est passée, et aucune sortie
n'est enregistrée pour leur fiche. L'écran a l'indicateur et le filtre ; le rapprochement se
fait sur l'absence de la ligne de sortie, et non sur le statut du parc — celui-là vient d'un
autre fichier, donc d'un autre dépôt. Migration additive `2026_09_24_000002`.

**L'écran des mouvements** montrait six des onze colonnes ; il les montre toutes (motif,
travaux, propriétaire/déposant, livraison prévue). Les lignes importées avant ce jour gardent
leur phrase, affichée telle quelle : la découper pour en répartir les morceaux supposerait
qu'on sait la relire, or le déposant y porte des retours à la ligne et des numéros de
téléphone. Le prochain dépôt du fichier remplit les colonnes.

**La règle est devenue un mécanisme.** La page de détail d'une pièce fournisseur recopiait la
liste des colonnes à la main et en avait perdu **sept sur quarante et une** — « TVA 2 »,
« DIFFERENCE », les deux montants nets, les deux n° de facture d'achat et de vente, les
observations sur la facturation client. « TVA 2 » est la plus parlante : l'import explique par
écrit qu'il conserve les deux colonnes de TVA exprès, et la page n'en montrait qu'une. Une
liste recopiée à la main diverge de sa source ; c'est sa nature.

Le trait `MontreLesColonnesDuFichier` retire la recopie : intitulés, ordre et valeurs viennent
de `colonnes()` du format. Les blocs (Identité, Dates, Montants…) nomment des **clés**, et tout
ce qu'aucun bloc ne réclame tombe dans « Autres colonnes du fichier ». Une colonne peut être
mal rangée ; elle ne peut plus disparaître — un test l'exige. La fiche du parc, qui avait
inventé ce procédé après avoir perdu deux colonnes, passe au trait partagé. Corrigé au passage :
« RESULTAT INDICATIF » n'est pas un montant malgré son nom — le classeur y écrit « Marge
positive » — et la page l'affichait à travers le formateur de francs, donc « 0 F ».

Tests : `LesColonnesDuFichierSeRetrouventALEcranTest` (16).

### Le n° de fiche de réception, clé de rapprochement

✅ **Fait le 24/09.** Une affaire commence par une fiche de réception, et son numéro se
retrouve ensuite dans la situation du parc, dans les entrées et sorties, sur le devis et sur
la facture. Chacun de ces états était lu de son côté : on pouvait voir qu'un devis existait
sans pouvoir dire si le véhicule était ressorti, ni si la facture avait suivi.

**Ce que le relevé du 24/09 a établi.** Le numéro s'écrit `FR-XX N° nnnnn`, où `XX` désigne
l'atelier : 3 318 des 3 323 fiches du parc ont cette forme, 147 mouvements sur 147, 2 422
devis sur 2 670 et 2 336 factures sur 2 386 — le reste étant le jeu de démonstration local,
qui écrit « FR-ABJ-1-422 ». Surtout : **rapprocher par égalité exacte donne exactement le même
résultat que rapprocher par forme normalisée** — 1 169 devis, 1 914 factures, 124 mouvements
dans les deux cas. Le logiciel écrit le numéro de la même façon partout.

**Aucune colonne normalisée n'est donc stockée, et aucune ligne n'est réécrite.** Une seconde
écriture du même numéro serait une seconde vérité à tenir à jour, pour un gain mesuré à zéro.
La normalisation existe dans `PisteDeLaFiche` mais ne sert qu'à reconnaître qu'une saisie est
un numéro — et à pouvoir constater le jour où les écritures divergeront.

**La fiche du parc porte la piste.** Une section « Ce que cette fiche a produit » y montre les
devis, les factures et les mouvements, avec leurs montants et leurs dates. Et **ce qui manque
est dit en toutes lettres** — « aucune facture ne cite cette fiche », « aucune sortie n'est
enregistrée » — parce qu'une page vide se confond avec une panne : 628 des 3 318 fiches n'ont
encore ni devis, ni facture, ni mouvement.

**Le numéro s'ouvre d'un clic** depuis les écrans *Devis*, *Chiffre d'affaires* et *Entrées &
sorties*, par la route `/parc-vehicules/fiche/{numero}` : la résoudre au clic évite la requête
par ligne affichée qu'aurait coûtée un lien direct. Le responsable commercial, à qui le parc
n'est pas ouvert, lit le numéro sans qu'il soit cliquable — un lien qui répond « interdit » est
une façon désagréable de dire non. Un numéro introuvable au parc dit pourquoi : 1 191 numéros
de devis et 384 de facture désignent une fiche que la situation du parc ne porte pas, cette
situation étant une extraction à une date.

**Deux constats qui corrigent le plan.**

- **La caisse ne porte pas ce numéro.** Le plan l'annonçait « dans le libellé pour la caisse ».
  Vérifié sur les 1 155 mouvements repris : **aucun** libellé et **aucun** motif n'en contient.
  Le rapprochement caisse ↔ fiche n'existe pas, et le chercher aurait coûté une requête par
  page pour ne jamais rien trouver.
- **Le parc interdit déjà deux fiches sous le même numéro** : `dossiers_vehicules` porte une
  clé unique sur (entreprise, n° de fiche). La page avait prévu d'annoncer « l'affaire a été
  rouverte » dans ce cas ; le message ne pouvait jamais s'afficher, et la requête qui le
  nourrissait cherchait ce qu'on tenait déjà. C'est un test qui l'a montré, et les deux ont
  été retirés.

Tests : `LeNumeroDeFicheRelieLesEtatsTest` (13). Aucune migration : ce chantier n'ajoute pas
une colonne.

### Un fichier écarté le dit, et dit pourquoi

✅ **Fait le 24/09.** La décision datait du 18/09 : ne pas écrire d'import pour les fiches de
réception, puisque la situation du parc porte les mêmes fiches avec dix-sept colonnes — dont
les travaux à effectuer, le statut et les sept dates. Elle était juste, et **invisible** :
écrite ici, dans le dépôt de code, et nulle part dans l'application.

Or celui qui tient un export de fiches de réception vient sur l'écran de dépôt. N'y trouvant
rien, il ne peut pas savoir si c'est un oubli ou une décision : il redemande, ou il attend.
**Une décision qui ne se lit nulle part se reprend tous les trois mois.**

Le registre des formats avait deux catégories — ce qu'on sait lire, ce qu'on saura lire — et
il en fallait une troisième : **ce qu'on a regardé puis écarté**. `Registre::ECARTES` la porte,
avec pour chaque entrée sa source et sa raison, et le tableau de bord des imports l'affiche.
Un écarté n'y est **ni un retard ni un manque** : la colonne « villes manquantes » dit « sans
objet » au lieu de peindre trois villes en rouge, et le compteur affiche un tiret au lieu de
« table à créer ».

Le code client reste le seul manque du parc, et **décidé le 18/09 : on ne l'attend pas**.
Mesuré le 24/09, il ne tiendrait de toute façon pas lieu de clé — il n'est renseigné que sur
**2 377 des 11 332 factures**.

**Deux affirmations périmées corrigées au passage**, toutes deux dans le tableau de bord des
imports :

- les entrées et sorties y portaient un commentaire disant qu'elles n'avaient « aucun lecteur,
  les fichiers sortent en PDF ». Les deux lecteurs existent ;
- **trois des onze types n'affichaient aucun compteur** — journal de caisse, balance et
  règlements fournisseurs — faute de destination déclarée, et affichaient donc « table à
  créer » en rouge alors que leurs tables sont pleines. Un test exige désormais que tout
  format importable sache où il écrit.

Tests : `UnFichierEcarteLeDitEtDitPourquoiTest` (8). Aucune migration.

### Les retours du propriétaire du 24/09

Une revue d'écran par écran, faite sur la version en service. Sept lots, tous livrés le
même jour. Ce qui suit dit surtout **pourquoi** chaque point valait d'être corrigé.

**Ce qui se lisait mal.**

- La pagination parlait anglais — « Showing 1 to 25 of 714 results ». `lang/fr.json` la
  traduit partout d'un coup.
- Sur la caisse et les fournisseurs, tourner une page **rechargeait tout et ramenait en
  haut** : le paginateur d'Eloquent rend de vraies ancres. Les deux écrans passent au
  composant maison, piloté par `$set` — on ne perd plus la ligne qu'on lisait.
- Le journal des modifications affichait « updated » et « ville_id : — → 1 ». Un journal
  qu'il faut connaître la base pour lire ne répond qu'à ceux qui n'en ont pas besoin :
  `JournalLisible` traduit le geste, le nom du champ, et remplace un identifiant de ville
  par son nom. Sur la créance et sur la pièce fournisseur.
- Sur les entrées et sorties, deux colonnes débordaient sur leurs voisines — `max-width`
  sur un `<td>` n'est qu'un avis. Et « 0 promesse dépassée » se lisait de travers : il peut
  vouloir dire « tout est tenu » ou « aucune date n'est connue ». Le KPI le dit maintenant,
  et la case de filtre ne s'affiche que lorsqu'elle a quelque chose à filtrer.
- Le délai moyen d'envoi d'un devis s'exprime en jours **et** heures : arrondi au jour, il
  affichait « 0 j » aussi bien pour six heures que pour vingt, alors que le délai visé est
  de vingt-quatre heures.

**Ce qui manquait.**

- **Le référentiel fournisseur se corrige à la main**, et chaque correction laisse sa trace
  — qui, quoi, quand, depuis quelle adresse et quel poste. La page disait « la correction se
  fait dans le classeur » : vrai, et insuffisant, puisque le classeur est tenu ailleurs. Le
  nom d'une fiche venue d'un classeur reste verrouillé — c'est la clé qui la relie à ses
  factures. Les jours et le « fin de mois » ne se saisissent pas : ils sont la lecture du
  libellé, relue ici comme à l'import.
- **Tout encaissement et tout décaissement dit son motif**, obligatoire à la saisie et
  nullable en base : les lignes déjà enregistrées ne peuvent pas en recevoir un, et le leur
  inventer serait écrire à leur place. Migration `2026_09_24_000003`.
- Le chiffre d'affaires reçoit un **filtre d'état** (portées à l'état, réglées) et un
  **bouton Détail** par ligne, qui ouvre la page d'une créance : c'est la même facture des
  deux côtés. Cette page n'acceptait que les factures portées à l'état ; elle les accepte
  toutes et dit, le cas échéant, que la facture n'y est pas encore.
- Le **rapprochement se coche** : une case par ligne, « tout cocher », « cocher les
  certains », « confirmer la sélection ». Entre « tout confirmer » et « ligne à ligne »
  manquait le geste ordinaire. Les deux tableaux sont enfin paginés.
- **Des bornes de date** sur les clients, le rapprochement et les impayés. Sur les impayés,
  un sélecteur de mois qui ne porte pas d'année : elle est déjà choisie dans le sélecteur
  d'exercice, et deux années sur un même écran finissent par diverger.

**Ce qui a été retiré.** Les fiches de réception écartées ne s'annoncent plus sur l'écran de
dépôt : la décision est prise, et cet écran répond à « qu'est-ce que je dépose ? ». Le
paragraphe qui expliquait la traçabilité sous chaque fiche de prospection disparaît aussi —
le tableau se lit seul. « Caisse par véhicule » quitte le menu des indicateurs : elle ne
répond pas à une question qu'on se pose en arrivant, mais devant une plaque.

### Le barème court jusqu'à ce qu'un autre le remplace

✅ **Fait le 24/09**, et cela **revient sur la décision du 22/09**. On avait cloisonné le
barème par exercice : une grille valait pour son année, et la corriger recalculait l'année
entière. L'usage a montré deux conséquences.

Il fallait **reposer une grille chaque 1er janvier**, et le jour où on l'oublie plus aucune
commission ne se calcule — sans que rien ne prévienne. Une grille de 2026 rémunère désormais
2027 tant que personne n'en a posé d'autre.

Et corriger la grille en novembre **recalculait les dix mois déjà annoncés** aux commerciaux,
ce qui est exactement ce qu'on ne veut pas d'une rémunération. Une grille enregistrée
aujourd'hui vaut à partir d'aujourd'hui ; les mois antérieurs gardent celle sous laquelle ils
ont été arrêtés. Remplacer n'est pas écraser : les deux grilles coexistent, et l'écran dit
depuis quand court celle d'aujourd'hui.

La date d'effet redevient la clé ; `exercice` ne cloisonne plus, il dit sous quel exercice la
grille a été posée. Les grilles existantes étant datées du 1er janvier de leur exercice, la
règle s'applique sans qu'aucune ligne soit réécrite. Migration `2026_09_24_000004` (l'index
d'unicité change de colonnes, vérifié avant d'être touché).

### Le classeur du plan garde sa mise en forme

Le script de séance régénérait le classeur par l'exportateur générique de l'application :
bandeau « GESTION-DE-SITES », largeurs standard, plus de liste déroulante sur le statut, plus
de volet figé. Le classeur du 18/09 avait sa propre mise en forme, et c'est elle qu'on veut.

On ne régénère donc plus la mise en forme : on garde le classeur d'origine — styles, colonnes
taillées pour ce tableau, volet figé sous la ligne de colonnes, liste des statuts — et l'on
n'y remplace que les lignes. Le gabarit vit à côté du plan
(`ARTISAN-PLAN-RESTANT/modele-mise-en-forme.xlsx`). Les dates redeviennent des dates : en
texte, elles ne se trieraient pas. La liste déroulante suit jusqu'à la dernière ligne.

### Où en est le plan

Le classeur `plan-a-jour.xlsx` porte le suivi : statut, date de début,
date de fin, une ligne par chantier. Au 24/09, au terme de la journée : **104 lignes
terminées, 3 à faire, 1 abandonnée et 1 sans objet** — plus rien n'attend de
validation, le courrier à M. Fofana étant parti. Les trois qui restent ne dépendent plus de
nous : deux questions à la direction, et deux réglages d'hébergement. Douze sections
se sont ajoutées au plan d'origine — la vitesse des pages, la plateforme (qui saisit, et comment le
joindre), la caisse (le journal imprimé), les fournisseurs — le registre par année, puis le
référentiel et l’échéance attendue —, les colonnes du fichier écran par écran, et le n° de
fiche comme clé de rapprochement, ce qu'on a écarté, la seconde série de retours du
propriétaire, la liaison des devis du logiciel aux prospections, et la seconde série de
corrections du 24/09, et ce qui était cassé sans qu'aucun test ne le voie.

La ligne « Obtenir les états de caisse en tableur », qui attendait une demande à la
direction, passe à **Abandonné** : elle n'a plus d'objet depuis que le journal est lu dans
son PDF. On ne laisse pas une attente derrière une chose dont on n'a plus besoin.
Le classeur vit dans `C:\BUREAU\GESTION-DE-SITES\ARTISAN-PLAN-RESTANT\`, le PDF un cran
au-dessus.

Il se refabrique par le script de la séance, qui **relit le classeur au lieu de le réécrire**
— les libellés ont été rédigés une fois, et les retaper les ferait dériver. Ce qui suppose
qu'il soit rejouable sans rien empiler : il retire les doublons qu'une exécution précédente
aurait laissés, repère la ligne de colonnes par son intitulé plutôt que par son rang, et
repose ses deux sections entières. Il ne s'écrase pas tant qu'un tableur le tient ouvert,
auquel cas la version à jour attend à côté.

### La seconde série de retours du 24/09

Sept points, relevés écran par écran sur la version en service. Chacun disait une gêne
réelle ; ce qui suit dit ce qu'on en a fait, et pourquoi.

**La boîte de confirmation ne s'ouvrait plus.** `Failed to execute 'showModal' … The element
is not in a Document`. Le script retenait la boîte au premier chargement et la rappelait
ensuite ; or `wire:navigate` remplace le corps de la page sans recharger le document, si
bien qu'au deuxième écran le script tenait un élément qui n'existait plus. Les éléments sont
désormais retrouvés **au moment du clic**, et l'écoute vit sur le document, qui survit aux
navigations. La boîte gagne au passage un mode *information* — un seul bouton « Fermer » —
qui sert aux notes du barème.

**Le barème mêlait ses deux rôles.** On avait lu « aucune commission sous 25 millions »
comme une contradiction de la grille des commerciaux, qui commence à 20. Le propriétaire a
tranché : ce sont **deux postes et deux seuils** — 20 M pour le commercial, 25 M pour le
responsable et son adjoint. Le document était cohérent ; notre lecture ne l'était pas.
Restait un vrai trou, que le propriétaire a trouvé lui-même : entre 25 et 30 M le document
ne dit rien alors qu'il annonce une commission dès 25. Un responsable à 27 M ne touchait
donc rien tout en ayant dépassé le seuil écrit au-dessus de sa propre grille. **1 %** y est
posé. C'est une donnée : elle se corrigera à l'écran, sans déploiement.

**« Tout cocher » ne cochait que la page affichée.** Le propriétaire n'était pas d'accord, et
il a raison : le tableau étant paginé, on ne voit jamais tout, et cocher vingt-cinq lignes à
la fois oblige à tourner chaque page. Ce qui borne la sélection, ce sont les filtres — ils
sont au-dessus du tableau et ils se lisent. « Tout cocher » et « cocher les certains »
portent maintenant sur tout ce que les filtres retiennent.

**Un geste réussi se dit.** Confirmer un rapprochement vide la ligne du tableau ; sans un
mot, on ne sait pas si c'est le geste qui a réussi ou le filtre qui a changé. Un bandeau vert
de trois secondes l'annonce, ici comme après chaque enregistrement des pages de modification
(pièce fournisseur, fiche fournisseur, référentiel).

**Une création n'est pas une modification.** Le journal d'une créance affichait
« Ville : vide → Abidjan » sur la ligne de création, ce qui décrit un geste que personne n'a
fait : la fiche est née avec Abidjan, elle n'a remplacé aucun vide. Une création n'a pas
d'avant — **c'est elle, l'avant**. Elle se lit donc comme un état posé, sans flèche, et les
champs restés vides ne s'y énumèrent pas. Une trace sans changement visible le dit : « rien
n'a été modifié ». `commercial_id` rejoint les identifiants traduits en noms, avec la ville,
l'atelier et le compte. Les trois écrans qui affichent ce journal passent par un composant
commun, `x-journal-changements` — la règle venait de se corriger, et écrite trois fois elle
se serait corrigée une fois et demie.

**Les filtres du tableau de bord du recouvrement rechargeaient la page.** C'étaient les
champs d'un formulaire GET : changer un mois redemandait feuilles de style, scripts, menu et
bandeau pour ne changer qu'une ligne du tableau. Ils sont liés au composant ; seule la partie
qui change est renvoyée, et la position dans la page est conservée. Le formulaire reste, avec
ses `name` et son bouton `<noscript>` : **le chemin sans script n'est pas fermé**. La
correction vaut pour les sept écrans du module, qui partagent ce bloc de filtres. La
pagination suit : elle tournait la page par `wire:navigate`, qui remontait le composant entier
et ramenait le lecteur en haut. Et tout filtre **ramène à la première page** — filtrer depuis
la page cinq rendait une page cinq qui n'existe plus, donc un tableau vide, qu'on lit
« aucun dossier ».

**Et le temps de calcul, mesuré.** La demande de vitesse du 23/09 laissait cet écran à
1,64 s. Mesuré au 24/09 : **3,2 s** de calcul pur. Deux causes, les mêmes que partout —
sept mille sept cents règlements construits en objets Eloquent (438 ms), les sept mille
factures qu'ils citent construites de même (586 ms) puis relues attribut par attribut
(315 ms), et un Carbon par règlement dans le seul graphique mensuel (305 ms). Lus tels que
la base les rend, sur les quatre colonnes utiles : **3,2 s → 0,55 s**. La règle du payeur ne
change pas d'un iota — c'est la même `Facture::tiersPayantParmi()` — et un test a confronté
les deux lectures ligne à ligne avant de garder la seconde : repères, courbe mensuelle et
cent vingt-neuf lignes **identiques**.

### La fiche de réception nomme son commercial

✅ **Fait le 24/09.** Arbitré par le propriétaire avec la direction, et c'est la réponse au
trou mesuré le 21/09 : sur 2 673 devis, **2 432 viennent de l'import et ne portent aucun
commercial**. Le chiffre de celui qui a décroché l'affaire ne les compte pas, et la
prospection reste « sans suite » alors qu'elle en a eu une.

**Le moyen ne demande aucune colonne nouvelle au logiciel d'atelier.** La fiche de réception
porte déjà une colonne libre, « INFORMATIONS SUR LA SITUATION », qui remonte telle quelle
dans l'export du parc. Quand la venue fait suite à une prospection, le saisisseur y met le
commercial **en première position** — son nom, son code de deux lettres, ou le code de
l'application — séparé du reste par une virgule, un point-virgule, un point, un tiret ou un
blanc souligné. Le reste de la colonne continue de servir à ce qu'il servait.

**La ponctuation ne coupe pas les noms.** Pris au pied de la lettre, le tiret couperait
« Marie-Claire Aya » en deux et `C-0001` par le milieu. Un tiret ou un blanc souligné ne
sépare donc qu'entouré d'espaces ou répété ; la virgule et le point-virgule, eux, séparent
toujours — on ne les rencontre pas dans un nom.

**Rien n'est deviné.** « KOFI YAO » pour « Koffi Yao » : un rapprochement automatique se
tromperait un jour, et ce jour-là il attribuerait le chiffre d'un commercial à un autre sans
qu'une ligne ne s'affiche. Ce qui ne correspond pas exactement devient une **question**,
posée sur l'écran des traitements avec les noms du référentiel classés du plus proche au plus
lointain. La réponse est retenue dans `correspondances_import` : une même faute de frappe ne
se demande jamais deux fois, et les fiches déjà lues sont reprises sans qu'on redépose le
fichier. Un plancher de ressemblance évite que « RAS » ou « véhicule livré » deviennent des
questions — une liste où neuf sur dix n'en sont pas ne se lit plus.

**Ce que cela relie.** Le devis importé cite son numéro de fiche ; la fiche nomme le
commercial ; la prospection est de ce commercial. Une piste de plus au rapprochement
prospection/devis, placée après la plaque et **hors des pistes confirmables en lot** — la
fiche désigne une personne, pas une affaire, et un commercial a plusieurs prospections.

**Mesure à garder en tête** : au 24/09, sur les 3 323 fiches en base, **3 seulement** portent
quelque chose dans cette colonne, et aucune ne nomme un commercial. La lecture ne rendra donc
rien tant que les saisisseurs n'auront pas pris l'habitude. C'est attendu : on prépare la
lecture pour que l'habitude porte dès le premier fichier. Migration `2026_09_25_000001`,
trois colonnes nullables.

### Ce qui a été corrigé autour de l'import, le 24/09

**Le code de saisie suit la personne.** On avait déplacé une employée de Bouaké à Abidjan
depuis l'écran des accès : son compte a suivi, sa fiche commerciale aussi, ses
responsabilités ont été reprises — et son **code du logiciel d'atelier est resté à Bouaké**.
Au dépôt suivant, le contrôle annonçait donc que 117 lignes sur 397 portaient un code d'une
autre ville. Le message était juste, la correction avait pourtant été faite : elle n'avait
pas été faite partout. La règle du déplacement d'un code n'existe plus qu'à un seul endroit,
et les deux chemins — l'écran des accès et la réaffectation — y passent. Les fiches déjà
rédigées ne bougent pas : elles appartiennent à l'atelier où elles ont été faites.

**La phrase du contrôle se contredisait.** Elle nommait la ville *dominante* du fichier :
quand la dominante était celle du dépôt — 280 lignes d'Abidjan contre 117 de Bouaké — on
lisait « vous déposez au titre d'Abidjan, mais 117 lignes portent des codes rattachés à
Abidjan ». Elle nomme désormais les villes **des codes en cause**, la seule information qui
aide.

**Le dépôt atterrit sur la page « Traitement ».** La lecture démarre d'elle-même au dépôt et
la barre avançait sur l'écran de dépôt : deux écrans montraient la même barre, et c'est celui
qui porte le titre « Traitement » qu'on abandonnait. Rien ne ralentit — le processus détaché
est déjà parti quand la réponse s'écrit, on change l'adresse d'arrivée, pas le moment où la
lecture commence. Le fichier qu'on vient de déposer y est encadré, et la page se rafraîchit à
la seconde tant qu'on le suit.

**Le message de cette page était statique.** « Tout ce qui a été déposé a été lu »
s'affichait aussi bien sur une plateforme où personne n'avait jamais rien déposé que juste
après un import tombé en échec. Il dit maintenant ce qui vient de se passer : rien de déposé,
dernier traitement arrêté, lecture interrompue, simulation, ou lecture terminée avec ses
compteurs.

### Ce qui suit une personne, et ce qui reste où le travail a eu lieu

Question du propriétaire le 24/09 : « si je modifie une personne étant à Bouaké à San Pédro,
ses prospections suivront ? » **Oui**, et c'est tenu par un test. Une prospection appartient à
un **commercial**, pas à une ville : la fiche commerciale ne change pas d'identifiant quand on
la déplace, donc tout ce qui pointe dessus la suit sans qu'une ligne soit réécrite.

La distinction tient en une phrase. Ce qui suit la personne décrit **où elle travaille
maintenant** : son compte, sa fiche commerciale, son code de saisie. Ce qui ne suit pas décrit
**où un travail a eu lieu** : le lieu inscrit sur une prospection déjà saisie reste celui du
jour où elle a été saisie. Déplacer l'un fausserait deux ateliers d'un coup, celui qu'on vide
et celui qu'on gonfle.

Le **rattachement facultatif au site** (branche `modif-site-precis`, déjà fusionnée dans
`main`) a été relu : le site ne se pose que s'il appartient à la ville choisie, il retombe
quand on ramène le commercial à la ville seule, et le formulaire ne propose que les ateliers
de la ville. Huit tests le tiennent désormais.

### Le barème s'active pour l'année, et se corrige pour la suite

✅ **Fait le 24/09**, et c'est la suite logique du 24/09 au matin. La règle « un barème court
jusqu'à ce qu'un autre le remplace » était juste, mais il manquait son commencement : une
grille enregistrée prenait effet **le jour de la saisie**, si bien qu'une entreprise qui
saisit son barème en septembre laissait huit mois d'imports sans commission — alors que le
barème existait, écrit dans un document, bien avant qu'on l'ait tapé ici.

Deux boutons, et ils ne font pas la même chose.

- **Première activation** pose la grille au **1er janvier de l'exercice**. C'est le geste de
  démarrage : le barème est la règle sur laquelle on se base depuis le début de l'année, et
  les fichiers qu'on importe couvrent l'année entière.
- **Enregistrer** pose la grille **à la date du jour**. C'est le geste de la correction : un
  barème peut changer en cours d'année, et ce jour-là il ne doit pas recalculer les mois déjà
  annoncés aux commerciaux. La grille d'avant reste derrière elle, et les deux coexistent.

Le bouton d'activation disparaît dès que le début de l'exercice est couvert : il n'a plus
rien à faire, et un bouton qui ne fait rien se clique quand même. À l'inverse, une grille
posée en cours d'année **le dit maintenant à l'écran** — « le début de 2026 n'est couvert par
aucune grille : ce qui a été importé avant cette date ne commissionne rien ». C'est le cas
qui se voyait le moins et qui coûtait le plus.

### Les filtres du recouvrement agissent sur tout l'écran

✅ **Fait le 24/09.** Le propriétaire cherche « SAAR » : le tableau des tiers tombe à une
ligne et « Reste à recouvrer » passe à 860 466 F — mais « Encaissé sur la période » reste à
1 141 472 574 F, « Charge par niveau » annonce toujours 100 tiers en contentieux, et « Forme
de la créance » affiche les 795 millions de l'entreprise.

Un écran où un chiffre sur deux répond au filtre est pire qu'un écran qui n'en tient aucun
compte : on ne sait plus lequel lire, et l'on compare des totaux qui ne parlent pas du même
périmètre.

Tout ce qui se lit sur les lignes suit désormais les lignes — la forme de la créance se
calcule en additionnant la ventilation par tranche que chaque ligne porte déjà. Ce qui ne
s'y lit pas — les règlements et les relances, qui vivent du côté des factures — reçoit un
filtre construit une fois pour la page. **Deux sortes de filtres, et ils ne se posent pas de
la même façon** : la recherche porte sur le nom du tiers et s'applique directement, si bien
qu'un tiers qui a tout réglé n'a plus de ligne au tableau mais ses règlements du mois
comptent quand on le cherche par son nom ; le portefeuille et le niveau, eux, sont des
propriétés de la créance ouverte et ne peuvent retenir que des tiers présents au tableau.

Sans filtre, rien n'est parcouru pour rien et les chiffres restent ceux de l'entreprise.

**Un défaut trouvé en chemin, et corrigé.** La lecture des règlements en lignes brutes du
matin avait oublié la colonne `cree_par` : le tableau « activité par agent » affichait donc
zéro encaissement pour tout le monde. Elle est rendue à la liste des colonnes lues.

### L'écran de dépôt n'annonce que ce qui va se passer

✅ **Fait le 24/09.** « Ce fichier sera ventilé par les codes du personnel » s'affichait pour
tout dépôt sans ville, quel que soit le type. Or six des onze formats ne portent **aucun
numéro de fiche de réception** : la balance fournisseurs, les règlements fournisseurs, le
journal de caisse, le classeur de caisse, l'état des impayés et les factures fournisseurs.
Aucun code n'en sort, et rien n'y sera ventilé.

Le propriétaire l'a relevé, et il a raison : leur import se passe très bien, c'est
l'explication qui décrivait un mécanisme étranger à ce qu'ils font. Un avertissement qui ne
s'applique pas à ce qu'on fait apprend à ne plus lire les avertissements.

Chaque format déclare donc s'il se range par les codes, la réponse voyage dans l'option de la
liste déroulante, et l'écran affiche l'une ou l'autre phrase — celle de la ventilation, ou
celle qui dit ce qui va réellement se passer : « ses lignes ne portent pas de numéro de fiche
[…] c'est la ville que vous déclarez qui range ce qu'il contient ». Le piège de la liste est
le **code de règlement** du logiciel d'atelier : il ressemble à un code de saisie sans en
être un, et c'est pour cela qu'il fallait le déclarer plutôt que de laisser l'écran le
supposer.

**Le nom du type « Journal de caisse — état imprimé (PDF) » a été conservé**, contrairement à
la demande, et il faut le dire : ce format lit **réellement un PDF**. C'est le seul, le
logiciel d'atelier ne sort pas cet état autrement, et 1 104 mouvements de Bouaké et San-Pédro
en viennent. Retirer la mention ferait chercher un classeur qui n'existe pas.

### Les séparateurs de la colonne libre

✅ **Corrigé le 24/09 par le propriétaire lui-même**, qui a retiré le tiret et le blanc
souligné de sa propre liste. Restent la **virgule**, le **point-virgule** et le **point** —
plus le retour à la ligne, que la colonne contient. C'est la bonne décision : le tiret vit à
l'intérieur des noms composés (« Marie-Claire Aya ») et des codes de l'application
(« C-0001 »), et le garder obligeait à une règle d'exception que personne n'aurait devinée en
saisissant. Les espaces autour du séparateur ne changent rien.

### Ce qui était cassé et qu'aucun test ne voyait

✅ **Corrigé le 24/09.** Deux défauts de production, tous deux invisibles à la suite de
tests, et tous deux signalés par l'usage.

**La création d'une facture depuis le recouvrement ne fonctionnait pas.** `factures.numero`
est NOT NULL sans valeur par défaut, et le formulaire ne le posait pas. En production —
MySQL en `STRICT_TRANS_TABLES` — l'insertion échoue : le bouton ne fait rien, sans un mot à
l'écran. **La suite tourne sur SQLite, qui accepte la même insertion sans broncher** : un
test qui comptait les lignes créées passait des deux côtés. Le nouveau test regarde la
*valeur* plutôt que le compte — c'est la seule forme qui protège quand les deux moteurs ne
s'accordent pas. Le n° de facture devient facultatif et se numérote tout seul (série `NF`),
et une **description** s'ajoute : une créance saisie ici n'a pas toujours de document
d'atelier derrière elle, et six mois plus tard personne ne sait plus pourquoi elle existe.

**Le bandeau vert ne s'affichait jamais après une navigation.** Le composant retenait la
pile d'annonces au premier chargement ; `wire:navigate` remplace le corps de la page, et au
deuxième écran la bulle était posée dans un élément détaché. Le geste était enregistré,
l'annonce bien émise — rien n'arrivait. C'est ce qui poussait à cliquer plusieurs fois sur
« Enregistrer la relance ». **Troisième défaut de la même famille**, après la boîte de
confirmation et les filtres du recouvrement : un script `data-navigate-once` ne doit jamais
retenir un élément, seulement le relire. Les annonces du serveur sortent en plus du script
posé une fois, pour être redites à chaque page.

### Le filtre « Réglées » ne parlait pas des règlements

✅ **Corrigé le 24/09.** Sur le chiffre d'affaires, « réglée » se lisait `exercice_impayes`
nul — c'est-à-dire « pas portée à l'état des impayés ». Ce n'est pas la même question, et la
réponse était fausse : une facture jamais relevée par le superviseur passait pour réglée
alors que personne n'avait payé. Le propriétaire l'a vu à l'écran : le choix « réglé »
montrait des portées, le choix « porté » montrait zéro.

Mesuré sur la base : l'ancien filtre annonçait **2 480 réglées**, il y en a **7 616**, et
**3 716** ont encore un reste. Le filtre a maintenant trois choix qui ne se déduisent pas
l'un de l'autre — réglées, reste à encaisser, portées à l'état — et le tableau reçoit deux
colonnes, **Réglé** et **Reste**, déjà chargées par la même requête.

### L'extrait de compte, et ce qu'un arrêté veut dire

✅ **Corrigé le 24/09.** Le bouton « Voir l'extrait » disparaît : choisir un tiers, c'est
demander son extrait, et un bouton qui confirme le choix qu'on vient de faire est un clic
pour rien. La liste n'offre plus que les **tiers qui portent au moins une facture** — 273 au
lieu de 2 446 : deux milliers étaient déclarés au référentiel sans qu'aucune facture ne les
cite, et les choisir rendait une page vide. Un compte entièrement soldé y reste, lui : c'est
justement le document qu'on remet à un client qui vérifie qu'il ne doit plus rien.

**Sur la période, la réponse est non, et c'est voulu.** Filtrer sur avril ne réduit pas la
liste des lignes, et ce n'est pas une panne : un extrait de compte n'est pas une fenêtre sur
un mois, c'est l'état d'un compte **à une date**. Choisir avril déplace l'arrêté au 30/04 et
montre tout ce qui précède — c'est ce qu'attend le client qui le reçoit, il veut son solde.
L'écran le dit maintenant en toutes lettres au lieu de laisser croire à un filtre mort.

### L'import doit parler de l'exercice sous lequel on le dépose

✅ **Fait le 24/09**, demandé par le propriétaire. Le contrôle préalable lit les dates d'un
échantillon du fichier et compare l'année dominante à l'exercice choisi dans le bandeau. Au
delà de la moitié des lignes d'une autre année, il pose la question — il **avertit, il ne
bloque pas**, comme le contrôle de ville : une reprise de fin d'exercice se dépose
légitimement en janvier suivant.

**Trois formats en sont exemptés**, et c'est le propriétaire qui a posé l'exception :
l'état des impayés et le suivi fournisseur portent un tableau initial de plusieurs années,
la balance fournisseurs aussi — un solde se traîne d'un exercice à l'autre. Leur reprocher
de contenir 2024 reviendrait à leur reprocher d'être ce qu'ils sont.

### Caisse et Trésorerie : deux écrans, deux sources

✅ **Dit, et corrigé là où c'était faux.** Le propriétaire dépose le journal de Bouaké, la
page *Caisse* se remplit, la page *Trésorerie* reste vide, et il demande si c'est normal.
Ça l'est : *Caisse* lit `mouvements_caisse` — ce que la caisse du logiciel d'atelier a
enregistré — tandis que *Trésorerie* lit `encaissements` et `charges` — ce que l'application
a elle-même encaissé et décaissé. Les fondre ferait compter deux fois l'argent d'Abidjan,
qui a les deux.

Mais **l'écran « Informations » annonçait le contraire** : il rangeait la caisse sous
« Trésorerie ». C'est lui qui avait induit l'erreur, et c'est corrigé. Il reçoit au passage
les **trois formats qui lui manquaient** — balance fournisseurs, règlements fournisseurs,
journal de caisse — et dit « onze fichiers » au lieu de « huit ».

**Les deux formats de caisse décrivent la même chose** et écrivent dans les mêmes tables :
ce qui les sépare est le document qu'on a en main. Leurs libellés le disent désormais dans
les mêmes mots — « Caisse — le classeur tenu à la main (Excel) » et « Caisse — le journal
imprimé par le logiciel (PDF) ». Le classeur d'Abidjan se dépose sous le premier.

### Rectifier n'est pas modifier

✅ **Fait le 24/09 au soir**, demandé par le propriétaire. Le barème reçoit un troisième
geste, et les trois disent ce qu'ils font avant de le faire — une rémunération est au bout.

- **Première activation** : la grille court depuis le 1er janvier de l'exercice.
- **Rectification** : on récrit la grille en vigueur **à sa propre date**, sans en créer une
  seconde. C'est le geste de celui qui s'aperçoit d'une faute de saisie — la grille devient
  ce qu'elle aurait dû être depuis le début, et il n'y a jamais eu deux barèmes.
- **Enregistrer la modification** : le barème a réellement changé ; la nouvelle grille prend
  effet aujourd'hui, et l'ancienne reste derrière elle pour les mois déjà arrêtés.

Chacun passe par une boîte de confirmation qui dit ce qui sera recalculé et ce qui ne le
sera pas. La boîte se centre enfin — `inset: 0` puis `margin: auto`, faute de quoi elle se
collait au coin haut gauche.

### Les champs s'alignent, et tout champ a sa colonne

✅ **Fait le 24/09** : « évite de faire des champs pas alignés, les indications sont bien,
ne change pas, mais trouve un moyen de les aligner ». Les blocs de saisie s'alignaient par
le bas : deux champs voisins dont un seul portait une indication n'avaient pas la même
hauteur, et la rangée devenait un escalier. Ils s'alignent maintenant par le haut, avec une
réserve de deux lignes pour tous les intitulés — l'indication déborde vers le bas sans rien
déplacer, et elle est d'ailleurs à sa place là. La règle vaut pour tous les écrans qui
emploient ce bloc.

Sur « Mes prospections », le **n° de fiche de réception** et le **n° du devis** prennent
leur colonne : saisir une information qu'on ne retrouve nulle part revient à la saisir pour
rien.

### Les cartes du tableau de bord tiennent leurs chiffres

✅ **Fait le 24/09.** « 1 570 866 002 F » écrit en 27 px ne tient pas dans une carte étroite :
il débordait, et la ventilation Mécanique / Sinistre cassait au milieu d'un montant. Un
nombre ne peut pas se couper — un montant coupé se lit faux — donc c'est la taille qui cède :
la carte devient sa propre référence de largeur et le chiffre s'y ajuste. Les deux lignes de
ventilation passent en libellé à gauche, montant à droite, le montant insécable.

### Le journal de caisse se lira en tableur le jour venu

✅ **Fait le 24/09**, demandé plusieurs fois par le propriétaire. Le logiciel ne sort
aujourd'hui son journal de caisse qu'en **PDF** — c'est pourquoi le lecteur de PDF existe.
Mais l'export en tableur viendra, et ce jour-là il ne doit pas falloir créer un type de
plus : c'est le même journal, la même caisse, les mêmes tables.

**Ce qui change entre les deux documents tient en une phrase.** Un état imprimé pose la
phrase du mouvement, le nom du remettant et le détail à trois hauteurs différentes ; un
tableur les met dans **une seule cellule**, séparés par des retours à la ligne. On déplie
donc la cellule du libellé, et tout le reste — la reconnaissance du motif, du tiers, le sens
lu à la colonne où le montant est posé, la chaîne des soldes — est écrit **une seule fois**
et sert aux deux. Deux lectures séparées du même journal auraient fini par diverger.

Le type s'appelle désormais « Caisse — le journal du logiciel (PDF ou Excel) », en regard de
« Caisse — le classeur tenu à la main (Excel) ». Un test importe les **sept mêmes
mouvements** sous les deux formes et compare le résultat ligne à ligne : date, sens, montant,
n° de pièce, motif, libellé, tiers, solde — **identiques**.

**Sur la lecture du PDF, et la question de l'OCR : il n'y en a pas.** Le lecteur extrait la
couche de texte du document — les caractères et leur position sur la page — et ne regarde
aucun pixel. Un OCR peut lire 8 pour 3 ; celui-ci ne le peut pas. Ce qu'il peut manquer,
c'est la **reconstitution des colonnes** quand un texte déborde, et c'est arrivé une fois
(« INTERNET » contient les lettres qui servaient à découper le flux) : sept numéros de pièce
manquaient, les montants et les soldes étaient exacts. C'est le bon sens de l'erreur — une
phrase illisible coûte une étiquette, jamais un mouvement.

### D'où viennent les fichiers : deux origines, pas trois

✅ **Corrigé le 24/09.** L'écran « Informations » parlait d'un « logiciel comptable » pour la
balance et les règlements fournisseurs. Le propriétaire l'a relevé, et il a raison : il n'y a
pas de second progiciel. Le dossier `IMPORT` le montre en clair — **un seul logiciel de
gestion**, module par module : Atelier (situation du parc, entrées, sorties), Commercial
(devis et proformas, chiffre d'affaires), Caisse (le journal), Fournisseur (la balance, les
règlements). Et **deux classeurs tenus à la main** : l'état des impayés et le suivi
fournisseur — les seuls que le logiciel ne produit pas, et les seuls qui portent plusieurs
exercices d'un coup, ce qui est exactement pourquoi ils échappent au contrôle d'exercice.

### La saisie d'une pièce fournisseur couvre le classeur

✅ **Fait le 24/09.** La table porte quarante colonnes depuis le 22/09 ; le formulaire n'en
offrait que douze. Une pièce saisie à la main était donc plus pauvre que la même venue du
classeur, et sa page de détail affichait des cases vides qu'aucun écran ne permettait de
remplir.

**La liste vient des deux classeurs**, feuille « DETAIL » en main : celui d'Abidjan
(FSF L2A) et celui de San-Pédro. On garde ce qu'ils ont en commun et l'on complète par le
surplus de chacun — le **n° de FEB** et le **montant HT** ne sont qu'à San-Pédro ; les
**quantités**, les **montants nets**, les **deux numéros de facture** et le **résultat
indicatif** ne sont qu'à Abidjan. Un seul formulaire pour les deux.

**Rien de tout cela n'est obligatoire, et le formulaire ne prend pas la page.** L'essentiel
reste visible — fournisseur, date, montant — et les précisions se déplient sous un bouton,
rangées en quatre blocs : le dossier, le règlement, les montants, la refacturation. La
marge, le taux, la différence et le reste à payer n'y figurent pas : ils se déduisent, comme
les colonnes vertes du classeur, et les saisir permettrait de les contredire.

**L'atelier se demande là où il y a un choix à faire.** Abidjan a deux ateliers, Bouaké et
San-Pédro un seul : le champ paraît pour la première, se tait pour les autres. Un atelier
qui n'appartient pas à la ville choisie est refusé plutôt que corrigé.

### Pourquoi le référentiel fournisseur est vide

✅ **Dit à l'écran le 24/09**, après une question du propriétaire : « on a fait un import des
fournisseurs, que s'est-il passé ? »

**Mesuré, et la réponse est simple.** Le classeur *FICHIER SUIVI FOURNISSEURS (FSF L2A)* est
bien entré : 1 893 lignes lues, 1 848 pièces en base. Mais il a été déposé le **8 septembre**,
et la lecture de la feuille « Liste fournisseurs » n'a été écrite que le **24 septembre**.
Le classeur est complet ; c'est nous qui ne le lisions pas encore en entier. Rejoué
aujourd'hui en simulation, il rend **282 fiches**.

**Il n'y a rien à redemander à personne** : le fichier déposé est conservé, et le geste
« Réimporter » du journal des imports suffit. L'écran le dit maintenant, avec le nom du
dépôt, sa date, et le lien pour l'ouvrir — au lieu de conseiller de compléter un classeur
qui n'a rien d'incomplet.

**Et la liste « Facturés, mais absents de la liste » change de ton quand le référentiel est
vide** : tous les fournisseurs y figurent alors, elle ne signale donc rien, elle redit le
tableau des fournisseurs. Elle le dit plutôt que de laisser lire un paragraphe qui suppose
un référentiel rempli.

**Ce qui était demandé est en place, en revanche** : le suivi fournisseur se tient **par
année avec report**, comme l'état des impayés — c'est le travail du 24/09 au matin, et les
chiffres de tête de l'écran le montrent (« Reporté des années passées »).

### Un règlement descend jusqu'à un atelier

✅ **Corrigé le 24/09**, défaut trouvé en vérifiant où vont les encaissements du recouvrement.
Ils vont bien dans `encaissements` avec leur `facture_id`, et cinq écrans les lisent. Mais
leur atelier était recopié de la facture — or **8 937 factures sur 11 332 n'en ont pas** :
la colonne SITE des exports dit « ABIDJAN », et Abidjan en a deux, si bien que l'import
s'arrête à la ville.

Conséquence : la *Trésorerie* retient les encaissements par `whereIn('site_id', …)`, et un
atelier nul n'entre dans aucun `whereIn`. Le règlement aurait été enregistré, vu par la
balance âgée, l'extrait de compte et le détail de la créance — et **jamais affiché en
trésorerie**, sans qu'une ligne ne le signale. Aucun encaissement n'avait encore été saisi
là ; le premier l'aurait rencontré.

Il descend donc jusqu'à un atelier : celui de la facture s'il est connu, sinon l'unique
atelier de sa ville, sinon celui de la personne qui encaisse. Ce qu'on ne fait pas : choisir
au hasard entre les deux ateliers d'Abidjan.

### Le bouton qui ne réagissait pas, et ce qu'il a révélé

✅ **Corrigé le 25/09.** « L'enregistrement ne passe pas, le bouton ne réagit pas », sur
« Créer une facture » du recouvrement. Le bouton réagissait ; c'est la valeur qui ne
partait pas.

**La cause, en une phrase.** Les quatre listes de tiers de ce formulaire sont des
`x-select-cherchable` alimentées par un `<datalist>` partagé, et ce cas-là — et lui seul —
branche son champ en `wire:model.blur`. Or Livewire, pour ce modificateur, **n'écoute que
`blur`** : ni `input`, ni `change`. Le champ réel est masqué et hors du parcours au
clavier, il ne reçoit donc jamais le focus, donc ne le perd jamais, donc n'émet jamais
`blur`. Le client restait vide côté serveur, `required` refusait, et rien ne s'affichait.

**Deux corrections, pas une.** Le panneau émet maintenant les **trois** évènements, dans
l'ordre où un vrai geste humain les produit — en émettre un de trop est sans effet, en
oublier un laisse la valeur dans la page. Et surtout : **un refus se lit désormais dans le
formulaire qui l'a prononcé** (`x-erreurs-du-bloc`). La carte n'affichait que deux erreurs
nommément, le n° de facture et le courtier ; les autres — client, atelier, date, montant —
partaient dans le sac des erreurs sans qu'aucune ligne ne les rende. C'est la deuxième
correction qui compte : la première ferme un défaut, la seconde empêche le prochain de
passer inaperçu.

**Et les formulaires se vident.** Demandé le même jour, et vrai des trois gestes : un
formulaire à demi rempli après coup se lit comme un formulaire pas encore enregistré, et
le geste suivant est de recliquer. Sur une relance N5, recliquer envoie deux fois
l'huissier. (`fill()` et non `reset()` : Volt ne rend pas toujours à `reset()` la valeur
déclarée dans `state()`, et un tiers remis à `null` au lieu de la chaîne vide casse le
rendu suivant.)

### Le tableau initial des fournisseurs

✅ **Fait le 25/09**, après une remarque juste : « je ne vois pas le bouton initial comme
celui des impayés ». La paire manquait. `/fournisseurs/tableau-initial` en est le pendant
exact.

**Ce qu'il montre et que l'écran par année ne peut pas montrer.** L'état des fournisseurs
retient une année **plus ce qui traîne depuis avant** : une pièce de 2023 **déjà soldée**
n'entre donc dans aucun exercice, et disparaît de tous les écrans. Acceptable pour
travailler, inacceptable pour vérifier une reprise. Ici, toutes les pièces, toutes années
mêlées, vingt-cinq colonnes du classeur, en lecture seule — les quarante se lisent sur la
page de détail. Filtres : année, ville, origine (classeur ou saisie), solde, recherche.

**Sur le « montant double » qui n'avait pas été compris**, la carte de tête le dit
maintenant en clair : les deux classeurs portent **10 147 lignes** à eux deux, mais
**7 397 distinctes** — **2 670 figurent dans les deux**. Déposés l'un après l'autre sans
précaution, ils auraient compté la même dette deux fois. Chaque pièce est donc reconnue à
quatre champs (fournisseur, n°, date, montant), et c'est aussi pourquoi ces quatre-là
restent verrouillés sur une ligne venue d'un fichier.

**Et « Référentiel » change de nom.** C'était un mot de développeur : il dit comment la
chose est rangée, pas ce qu'on y lit — au point qu'on pouvait croire y trouver les
fournisseurs sans facture. L'écran s'appelle **« Conditions de règlement des
fournisseurs »**, ce qu'il porte : à quel terme chacun se règle, et s'il facture la TVA.

### Les modules communiquent : trois règles ramenées à une

✅ **Fait le 25/09**, dans l'ordre demandé par le propriétaire (1, puis 3, puis 2).

**1. Le périmètre ville.** `VilleDeTravail` — la *loupe*, ce qu'on choisit de regarder —
listait toutes les villes actives de l'entreprise **sans regarder qui demandait**, et
vérifiait le choix de la session contre cette même liste trop large. Pour un agent de
recouvrement, dont le périmètre est l'entreprise entière, cela ne changeait rien ; pour un
responsable de ville, la même liste ouvrait la ville d'à côté — et un identifiant posé à la
main dans la session aurait tenu. La loupe **choisit désormais dans**
`PerimetreSites::villesVisibles()` ; elle ne décide plus. Le périmètre est relu à chaque
lecture, parce qu'un périmètre se rétrécit — une mutation, un rôle retiré — et que la
session, elle, ne le sait pas.

*À ne pas confondre avec* `Recouvrement::dansLaVille()`, qui n'est pas un troisième droit
mais la façon d'appliquer une ville à des factures dont 8 937 sur 11 332 n'ont pas
d'atelier. Ce sont trois choses différentes : le **droit**, la **loupe**, et la
**traduction en SQL**. Seules les deux premières devaient se parler.

**3. Un seul numéro.** Trois écrans créent une facture — la saisie du jour, le
recouvrement, l'état des impayés — et chacun recopiait la numérotation. Le numéro de
**pièce** n'avait pourtant jamais à être écrit dans un écran : `EstUneSaisieTracee` le pose
à la création, pour les cinq modèles de saisie. Les trois copies ont été retirées. Le
numéro de **document** — celui que le client lit sur son papier — a maintenant une seule
règle, `Facture::numeroDeDocument()`. Les deux existent et ne disent pas la même chose :
une facture reprise d'un fichier porte le second sans porter le premier.

**2. Une seule expression de « réglée ».** La sous-requête des encaissements était écrite
trois fois — `scopeSoldee`, `scopeAvecResteAEncaisser`, `EtatDesImpayes::filtrerLeSolde`.
Elles donnaient le même résultat, ce qui est plus inquiétant que rassurant : rien
n'obligeait la troisième à suivre le jour où l'on bougerait `SEUIL_SOLDE`. Il n'y a plus
qu'une constante, `Facture::ENCAISSE_SQL`, et un seul seuil.

### Le journal de caisse : Excel d'abord

✅ **Le 25/09.** Le type s'appelle « Caisse — le journal du logiciel (**Excel ou PDF**) »,
et l'ordre des mots n'est pas de la rédaction : « l'import se fera en Excel la plupart du
temps, donc celui de l'Excel doit être prioritaire ». Un tableur se lit par ses cellules,
un imprimé par la position de ses caractères sur la page — la première lecture ne peut pas
se tromper de colonne, la seconde le peut. Le libellé dit donc lequel apporter quand on a
le choix. L'autre type de caisse, « le classeur tenu à la main (Excel) », n'a jamais été
que du tableur. Et le lecteur `Classeur` choisit de toute façon par la **signature** du
fichier, pas par son extension : n'importe quel type accepte l'un ou l'autre.

### La clé des fournisseurs n'était pas infaillible

✅ **Corrigé le 28/09**, et c'est une question du propriétaire qui l'a trouvé : « cette
règle est-elle infaillible, et le n° est-ce le numéro de la pièce ? les deux fichiers n'ont
pas la même formalisation du numéro de saisie ». Elle ne l'était pas, et c'était exactement
par là.

**Les deux classeurs désignent la même facture de deux façons.** Mesuré sur les fichiers
réels, feuille `DETAIL` :

| Abidjan écrit | San Pédro écrit |
|---|---|
| `0001827` | `22319I091/0001827` |
| `000 1876` | `22319I091/0001876` |
| `00 32165` | `23005S023/0032165` |
| `02015` | `0 2015` |

Le préfixe est le **code du bon de commande du fournisseur**, et un seul des deux classeurs
le recopie. Ce qui identifie la pièce est ce qui suit le dernier « / », une fois retirés
les séparateurs et les zéros qui alignent la colonne.

**Ce que la comparaison littérale coûtait** : elle reconnaissait 2 648 lignes comme déjà
vues ; la comparaison au noyau en reconnaît **3 210**. **562 factures seraient donc entrées
deux fois** au dépôt du second classeur, et la dette aurait été comptée double sans qu'une
ligne ne le signale.

**Et elle ne confond rien.** Les neuf seuls cas où le noyau rapproche deux lignes qu'un
numéro littéral séparait ont été ouverts un par un : neuf fois la **même pièce écrite deux
fois dans le même classeur** — « FC26-00278 » et « FC2600278 », « 0 23982 » et « 23982 ».
Aucune facture distincte n'y perd son identité.

**Sur la base en ligne au 28/09 : zéro groupe concerné.** Un seul des deux classeurs a été
déposé (1 848 pièces). La correction ne déplace donc rien de ce qui existe — elle empêche
ce qui serait arrivé au prochain dépôt. Voir `NumeroDePiece`, et le test qui reprend les
paires réelles.

### Aucun des deux classeurs n'est « celui de sa ville »

✅ **Mesuré et dit à l'écran le 28/09.** On pouvait croire à deux périmètres — un fichier
pour San Pédro, un pour Abidjan. C'est faux, et l'inverse de ce qu'on aurait parié :

| Classeur | Abidjan | San Pédro | Bouaké | Sans ville |
|---|---:|---:|---:|---:|
| FICHIER SUIVI FOURNISSEURS (FSF L2A) | 5 461 | 852 | 30 | 1 082 |
| SanPedro_SUIVI FACTURES FOURNISSEURS SP-26 | 2 862 | 921 | — | 1 557 |

Le classeur de San Pédro porte **trois fois plus de lignes d'Abidjan que de San Pédro**. Ce
sont deux copies partiellement recouvrantes du même suivi, pas deux périmètres : il faut
**les deux**, et la ville se lit ligne à ligne dans la colonne SITE. Le tableau initial le
dit maintenant en chiffres.

### Les devis importés retrouvent leur commercial

✅ **Réparé le 28/09**, après une remarque du propriétaire : « tous les devis ne sont pas
liés à un commercial, j'espère que tu l'as pris en compte ». Il avait raison, et c'était
pire que cela — mesuré : **2 432 devis importés sur 2 432** n'avaient ni code ni
commercial, alors que leur numéro le dit tous (« PR-MT-11434 » porte MT).

**Deux causes, et une seule était un défaut de code.** L'import extrayait bien le code — il
s'en sert pour ranger la ligne dans sa ville — puis le jetait : il l'écrit désormais sur le
devis. Reste la seconde, qui n'est pas un bug : **aucun des 39 codes de l'atelier n'est
relié à un compte**, donc à un commercial. Tant que ce lien n'est pas fait, il n'y a
personne à désigner, et inventer un rattachement attribuerait un chiffre d'affaires sur une
ressemblance. Le lien se fait à l'écran, une fois par personne.

**L'écran des codes disait une promesse, il dit maintenant une mesure.** « C'est par elles
que les devis importés rejoignent leur commercial » était faux, et un écran qui promet ce
qu'il ne fait pas coûte plus cher qu'un écran qui se tait : on ne cherche pas la cause d'un
manque qu'on croit déjà couvert. Il affiche « X code(s) sur Y désignent un commercial », et
le tableau le montre code par code, avec le nombre de devis que chacun porte.

La mention « N code(s) n'apparaissent dans aucun fichier importé » a été retirée : elle
n'appelait aucune action.

### Le commercial se désigne par le code de la plateforme

✅ **Corrigé le 28/09.** Les écrans affichaient encore « C-0010 », un compteur posé à la
création de la fiche et qui ne dit rien. La maison s'est donnée depuis un code qui dit la
ville, le rôle et la personne — `A-C-KY-0007` —, celui que porte chaque saisie et que
l'écran des accès montre à la création. **C'est celui-là qu'il faut écrire dans le logiciel
d'atelier.** Deux identifiants pour la même personne, c'est un de trop : celui qu'on dicte
au téléphone n'est jamais celui qu'on cherche à l'écran.

L'ancien reste **lu** — il a été dicté et noté pendant des mois — mais il n'est plus
**affiché**. On lit large, on écrit étroit.

### « Traité par » : le nom dans le tableau, les dates dans le détail

✅ **Fait le 28/09**, demandé pour toute l'application : « dès qu'une personne aura à agir
sur une ligne, cela devra être marqué par son identifiant, et aussi le ou les dates où
elle a agi — cette information doit apparaître uniquement dans le détail ».

La répartition est la consigne, et elle est juste : un tableau répond à « qui suit ce
dossier ? », un détail à « que s'est-il passé, et quand ? ». Une colonne de dates dans un
tableau de vingt-quatre colonnes n'aiderait personne à décider.

**Rien n'est stocké pour cela** : le journal d'audit consigne déjà chaque écriture avec son
auteur et son horodatage, la ligne porte `cree_par`. `QuiAAgi` réunit les deux. Une colonne
« traité par » tenue à part aurait fini par diverger du journal — et c'est le journal qui
fait foi. Une requête par page, pas une par ligne.

Posé sur l'état des impayés et sur les devis ; le service est commun, et le composant
`x-qui-a-agi` aussi.

### Cocher « devis après passage » demande enfin son numéro

✅ **Corrigé le 28/09.** Le formulaire exigeait le n° du devis ; la case du tableau ne
l'exigeait pas — et c'est par cette case que passent presque tous les devis, puisqu'un
devis arrive après la visite, donc après la transmission. Sans ce numéro, la prospection ne
peut plus être reliée au devis importé : il ne reste que le rapprochement par la plaque et
le nom, qui se trompe dès que le même client revient dans le mois.

La case ouvre donc une question **sur la ligne** — pas une boîte du navigateur — et le
devis n'est posé qu'une fois le numéro donné.

**Et « passage » se coche sur une ligne transmise.** « C'est impossible de cliquer sur
passage » : c'était exact, et incohérent. Le passage est un **constat**, pas une
déclaration, et la case était déjà ouverte par la bande — cocher le devis mettait `passage`
à vrai. Ce qui est déclaré reste fermé : la date, le moyen, l'activité.

Les champs liés paraissent maintenant **à la coche** et non au retour du serveur (`x-show`
sur l'état que Livewire tient déjà en page). Ils restent rendus par le serveur : le
chemin sans JavaScript est intact.

### « Créer une facture » est masquée du recouvrement

✅ **Le 28/09**, à la demande du propriétaire, et **masquée, non supprimée**. Une facture
naît dans le logiciel d'atelier au bout d'une procédure — devis, validation, facturation —
et entre ici par l'import. En créer une à la main ouvrait une seconde porte sur la même
table, avec sa propre numérotation ; c'est d'ailleurs par là que le numéro manquant était
passé.

L'action reste écrite, testée et gardée par l'habilitation : le besoin peut revenir — une
reprise de garantie, une facture que le logiciel n'a pas produite. Ce qui disparaît, c'est
la porte, pas la serrure. Une constante à passer à `true` la rouvre.

### Ce qui reste à faire de la demande du 25/09

⏳ **Le lien prospection → devis → import n'est pas fait.** Demandé : qu'une prospection
passée en devis prenne le statut « en attente d'import », que la correspondance se fasse
d'elle-même au dépôt suivant, et qu'une colonne du tableau montre le numéro auquel elle a
été reliée. Les deux moitiés existent déjà — le numéro de devis est maintenant exigé à la
coche, et le devis importé porte son code — mais le rapprochement automatique reste à
écrire.

⏳ **Les sections « 2 — Devis », « Encaissements » et « Chiffre d'affaires facturé » de la
saisie du responsable** n'ont pas été retirées, et la question posée sur l'encaissement du
recouvrement — même rôle que celui des impayés ? — appelle une décision avant d'y toucher.

### Un versement solde plusieurs factures

✅ **Fait le 28/09.** « Imaginons qu'un client donne un montant de 5 000 000 pour ses
créances, et que cela concerne 3 ou plusieurs factures : il faudra permettre de
sélectionner les factures et de remplir les informations une seule fois. Maintenant la
question qui reste posée, c'est comment le montant sera sur chaque facture — le système
devra répartir. »

**La règle retenue : la plus ancienne d'abord, jusqu'à épuisement.** C'est la convention
comptable ordinaire, et c'est la seule qui serve le recouvrement — elle fait tomber les
créances les plus vieilles, donc celles qui déclenchent les niveaux de relance et les
procédures. Répartir au prorata laisserait toutes les factures partiellement ouvertes :
aucune ne sortirait de la balance âgée, et l'on continuerait de relancer un client qui
vient de payer.

À date égale, l'identifiant départage — sans quoi la répartition changerait d'une lecture
à l'autre.

**Un versement partiel ne se refuse pas** : « la somme donnée ne veut pas dire que ça
couvrira toutes les créances ». La dernière facture servie peut ne l'être qu'en partie.
**Un trop-perçu, lui, est refusé** et dit pourquoi : c'est une décision — un avoir, une
avance sur une facture à venir — et non un reliquat qu'un écran impute tout seul.

**La marque du versement.** Au-delà d'une facture, les écritures partagent une référence
— `RG-2809-0001` — que l'état des impayés affiche en colonne « Règlement global ». Elle
permet de dire six mois plus tard : « ce chèque a soldé ces trois factures et laissé
300 000 sur la quatrième ». Un versement d'une seule facture n'en porte pas : le marquer
ferait apparaître des paiements groupés qui n'en sont pas, et la colonne cesserait de
vouloir dire quelque chose. Migration additive `2026_09_28_000001`.

**La déduction est instantanée.** Elle passait par un aller-retour serveur à chaque
touche : on tapait, et le chiffre suivait une demi-seconde plus tard. La répartition est
maintenant rejouée dans le navigateur, à l'identique, et le serveur la refait **sous
verrou** sur les restes à jour avant d'écrire. L'aperçu est immédiat, la vérité reste au
serveur.

### L'encaissement du recouvrement, refait sur le modèle des impayés

✅ **Le 28/09.** « On ne sait pas chez qui ça s'est déposé, les dates et bien d'autres — on
n'a pas tous les champs nécessaires par rapport aux impayés. »

Le formulaire ne visait qu'une facture et n'offrait que quatre champs. Les factures du
tiers sont désormais un **tableau à cocher** qui montre ce que chaque créance porte —
assureur, courtier, **dépositaire**, véhicule, dates, montant, déjà réglé, reste — et le
formulaire reçoit la **banque**. C'est la marche à suivre que le propriétaire a donnée :
« on choisit le nom, puis la ou les factures qui vont avec, et en même temps les champs
viennent se remplir ».

**La relance aussi cite les factures cochées**, avec « tout cocher » : une mise en demeure
nomme presque toujours plusieurs pièces, et rarement toutes. Le champ n'offrait que tout ou
une. Ne rien cocher reste un choix — on relance alors sur la situation globale.

### Un code par tiers, un code par fournisseur

✅ **Le 28/09.** Un nom ne peut pas à la fois **empêcher le doublon d'orthographe** et
**permettre l'homonyme volontaire**. « NSIA ASSURANCES » et « Nsia Assurance » doivent se
confondre — sinon l'encours se coupe en deux et l'on relance deux fois la moitié de la
dette. Deux sociétés réellement homonymes doivent se distinguer — sinon l'une est saisie
sous un nom faux, ce qui est le même doublon dans l'autre sens.

**D'où : on avertit, on ne bloque pas.** Le premier clic montre les noms voisins, le second
crée, et c'est le code qui distingue. L'écran refusait jusqu'ici tout nom déjà connu.

**Pourquoi une table, et pas une colonne sur `referentiels`.** Mesuré : cette table est
**vide** en production. Les tiers n'existent que comme chaînes dans les quatre colonnes des
factures. Le nom **reste** la clé de regroupement — onze mille factures portent des noms,
pas des identifiants — et le code sert à **nommer sans ambiguïté**, pas à relier.

**Les codes ne sont pas posés d'office.** Ce serait écrire des milliers de lignes que
personne n'a demandées, sur une base qui porte de vraies données. Ils s'attribuent par un
geste — ligne par ligne, ou en une fois — qui dit combien il écrit et se trace.

**Et la liste des fournisseurs existe enfin** (`/fournisseurs/liste`). L'écran des
fournisseurs liste des **pièces**, les conditions de règlement listent des **accords** ;
aucun ne répondait à « quels fournisseurs connaissons-nous ? », qui est pourtant la
première question avant de saisir. Elle réunit ceux qu'on facture et ceux qu'on a déclarés,
avec code, terme et reste dû, et un bouton pour en ajouter un — même contrôle de
ressemblance. Migration additive `2026_09_28_000002`.

### La prospection attend son devis, et le récupère seule

✅ **Le 28/09.** « Pour toute prospection en devis, après avoir marqué passage, on devra
mettre comme statut "en attente d'import" ; dès que l'import est fait et qu'il y a
correspondance, automatiquement cela est pris et rangé comme si on avait fait le
parcours. »

**Trois états, et le deuxième manquait** : « aucun », « **en attente d'import** », « devis
rattaché » — plus « devis sans numéro », qui dit qu'aucun import ne reliera rien. Sans
l'état d'attente, la ligne était indistinguable d'une visite sans suite : on la relançait,
on redemandait le numéro. La colonne « Rattachement » du tableau porte aussi **le numéro
auquel elle a été liée**.

**Pourquoi ce rattachement-ci est automatique alors que les autres ne le sont pas.** Les
trois autres pistes — n° de fiche, plaque, nom du client — sont des *rapprochements* :
elles concluent à partir d'indices, et un même client revient plusieurs fois par an. Le
numéro de devis n'est pas un indice : **le commercial l'a écrit lui-même**, en cochant
« devis après passage », en tenant le devis. C'est une lecture, et une lecture n'a pas à
être confirmée à la main. La documentation du service le disait déjà ; il restait à en
tirer la conséquence.

Trois gardes : une prospection qui a son devis n'en reçoit pas un second ; un devis
rattaché ne change pas de prospection ; le périmètre de l'atelier est respecté. Et le devis
déposé **avant** que la case ne soit cochée se relie au dépôt suivant — c'est le cas
ordinaire, le fichier arrive le soir et le commercial coche le lendemain.

### Trois sections de la saisie du responsable sont masquées

✅ **Le 28/09**, à la demande du propriétaire : « 2 — Devis », « Encaissements » et
« Chiffre d'affaires facturé », « car elles n'ont plus d'utilité du moment où les
informations éditées n'iront pas dans le logiciel ».

Un devis, une facture et un encaissement naissent dans le logiciel d'atelier et entrent
ici **par l'import**. Les saisir à la main ouvrait une seconde source pour les mêmes
tables, sans rien qui relie les deux, et sans que la saisie ne remonte jamais au logiciel :
deux vérités pour un même chiffre. **Masquées, non supprimées** — une constante les rouvre
le jour où le logiciel saura recevoir ce qu'on lui envoie.

Ce qui reste : la prospection, qui n'existe que chez nous, les charges et l'atelier.

### Ce qui reste en attente

⏳ **Les deux classeurs fournisseurs**, mis de côté à la demande du propriétaire, le temps
qu'il dispose des fichiers définitifs — « pour éviter de bâtir sur ce qui n'est pas
correct ». La correction de la clé (comparaison du n° par son noyau) reste en place : elle
ne déplace rien de ce qui existe, elle empêche ce qui serait arrivé.

### Un compteur de filtre dit ce que le tableau rendra

✅ **Corrigé le 28/09.** « Les éléments entre parenthèses ne reflètent pas la réalité dans
le tableau. » Exact, et l'écart était énorme : le filtre annonçait « Réglées (85) » au-dessus
d'un tableau qui affichait « Détail des factures (2) ».

**La cause.** Ces compteurs partaient de la requête de base, qui ne porte ni le filtre
d'état ni celui d'origine, alors que le tableau applique les deux. « Réglées (85) » voulait
donc dire « 85 réglées **toutes origines confondues** », pendant que le tableau ne montrait
que les réglées d'une seule origine. Deux questions différentes, deux nombres différents, et
rien pour dire lequel répondait à quoi.

**La règle.** Un compteur de filtre ne peut dire qu'une chose pour être utile : *si je
choisis celui-ci, combien de lignes vais-je voir ?* Il porte donc **tous les autres
filtres, et pas le sien**. « Toutes » en a un aussi, désormais.

### Le bouton « Autre filtre »

✅ **Fait le 28/09.** « Pour toutes ces pages, en plus des filtres disponibles […] un bouton
"autre filtre" ; dans ce bouton on doit avoir une liste déroulante de toutes les colonnes
manquantes de leur tableau […] un ou deux champs selon le type de données : pour les données
à valeur fixe une liste déroulante, pour les données à recherche un champ, mais pour les
données à date deux champs — cela servira d'intervalle. »

**Le manque.** Chaque écran offre trois ou quatre filtres, ceux dont on se sert tous les
jours ; les tableaux portent quinze à vingt-cinq colonnes. Les autres ne se filtraient pas :
on exportait, on ouvrait le classeur, et l'on filtrait ailleurs — pour une question que
l'application pouvait répondre.

**Quatre types, et c'est la forme du champ qui change**, comme demandé :

| Type | Champs | Pourquoi |
|---|---|---|
| `liste` | 1 déroulante | taper « Mécanique » avec une faute ne trouve rien, et l'on croit qu'il n'y a pas de lignes |
| `texte` | 1 | une recherche qui contient |
| `date` | **2** | on cherche une tranche, pas un jour exact |
| `nombre` | **2** | « entre 100 000 et 500 000 » est la question qu'on pose |

**Deux décisions qui comptent.** Les colonnes sont **déclarées par chaque écran**, jamais
devinées du schéma : deviner donnerait des filtres sur `id`, `created_at` et `lot_import_id`
— du bruit au milieu duquel on ne trouverait plus les trois qui servent. Et **une colonne
non déclarée ne filtre rien** : les noms viennent de l'état Livewire, donc du navigateur,
et les prendre tels quels laisserait composer une condition sur n'importe quelle colonne de
la table. C'est le premier test du fichier.

« — Non renseigné — » est un choix à part entière, et souvent celui qu'on cherche : les
lignes dont la colonne est vide sont celles qu'il faut compléter.

**Posé sur sept écrans** : état des impayés, chiffre d'affaires, devis, fournisseurs,
caisse, trésorerie, charges. Restent à poser : parc véhicules, entrées/sorties, clients,
commerciaux, prospects, rapprochements.

### Un versement a sa page, et sa référence porte l'année

✅ **Le 28/09.** « RG-2809-0001 doit être RG-280926-0001, et aussi cliquable pour aller
directement vers les détails ; au niveau des détails, on ne doit pas afficher uniquement le
détail de cette ligne : on doit avoir le montant total donné, les lignes touchées et combien
par ligne. »

Les deux tiennent ensemble. « RG-2809 » seul ne dit pas de quelle année il s'agit, et on
cite cette référence des mois après, sur un relevé bancaire — **seul ce type porte l'année**,
une facture se cherchant dans l'état de son exercice. Et la question qu'on pose alors est
celle du **versement** — « votre chèque, qu'a-t-il soldé ? » — et non celle d'une de ses
parts. `/impayes/reglement/{reference}` montre le montant donné, la ventilation facture par
facture, ce qui reste dû sur chacune et qui l'a enregistré.

### Cocher ne parle plus au serveur

✅ **Corrigé le 28/09**, et c'est une mesure. « Les boutons cocher et tout cocher sont lents,
et aussi les factures listées. » Chaque clic recalculait toute la page :

| Ce qui était refait à chaque case | Coût |
|---|---|
| la liste du tiers (163 factures pour CGRAE) | 119 ms |
| le bandeau (`lignesOuvertes`, 1 339 lignes) | 98 ms |
| la liste déroulante des débiteurs | 86 ms |
| l'annuaire complet (2 446 tiers) | 96 ms |

Près de **400 ms de serveur pour une case à cocher**, plus le rendu des 163 lignes et le
réseau. La sélection vit désormais dans le navigateur — `$wire.$set(..., false)` pose la
valeur sans requête — et n'atteint le serveur qu'à l'enregistrement, le seul moment où elle
compte et le seul où elle est vérifiée. Un clic coûte zéro.

### « Enregistrement en cours… »

✅ **Le 28/09.** Un bouton cliqué qui ne répond pas immédiatement se lit comme un bouton en
panne : on reclique. Recliquer sur « Enregistrer l'encaissement » n'est pas anodin — c'est un
second versement sur les mêmes factures, à retrouver et à annuler ; sur une relance N5, c'est
deux fois l'huissier.

**Un seul composant plutôt qu'un `wire:loading` par bouton** : il y en a des dizaines et il
en naîtra d'autres ; un indicateur posé bouton par bouton est un indicateur qu'on oubliera
quelque part, et l'oubli ne se verra pas.

**Ce qu'on distingue.** Livewire envoie deux sortes d'échanges : les `updates` — un filtre
qu'on tape, une case qu'on coche — et les `calls` — un geste. Annoncer « enregistrement en
cours » à chaque frappe dans une recherche serait pire que se taire : on apprendrait à ne
plus lire le bandeau. Il ne réagit donc qu'aux appels de méthode, et n'apparaît qu'au-delà
de 180 ms pour ne pas clignoter.

### Caisse et Trésorerie : ce que chacune lit, et ce qu'elle ne lit pas

✅ **Dit à l'écran le 28/09**, après la question « est-ce que ces deux pages
communiquent ? ». Non — et la compréhension qu'on pouvait en avoir était l'inverse de la
réalité :

| Écran | Ce qu'il lit | Lignes | Origine |
|---|---|---:|---|
| **Caisse** | le journal de caisse du logiciel | 1 155 | 100 % importées |
| **Trésorerie** | les règlements clients | 7 714 | 7 629 importées · 85 saisies |
| | les charges | 198 | 100 % saisies ici |

La Caisse **ne regroupe pas** la trésorerie ; la Trésorerie **ne voit pas** le journal.

**Pourquoi on ne les fond pas dans un seul tableau.** La colonne « solde annoncé » du
journal forme une chaîne : chaque ligne porte le solde imprimé après elle, et c'est cette
chaîne qui prouve qu'aucune ligne n'a été perdue à l'import. Y insérer des écritures
absentes du journal romprait la seule vérification qu'on ait sur ce fichier.

**Le pont, plutôt que la fusion.** L'écran Caisse montre **à côté**, nommément, ce que
l'application a encaissé ou décaissé **en espèces** et que le journal ne porte pas encore.
C'est exactement ce qu'un rapprochement de caisse cherche. Et une colonne **Origine**
(« Importé » / « Saisi ici ») paraît des deux côtés, là où il fallait déplier chaque ligne.

### Le détail d'un encaissement, en page

✅ **Le 28/09.** « Les encaissements de la page trésorerie viennent avec moins de détails
comparé à ceux des impayés, et les détails doivent ouvrir dans une page. » C'était exact :
six colonnes et quatre lignes dépliées, là où l'écran des impayés montre la créance entière.
Un règlement mérite autant — c'est de l'argent entré, et quand on le cherche six mois plus
tard, c'est qu'il y a un désaccord.

`/tresorerie/encaissement/{id}` : l'écriture, qui a payé et pour quoi, le reste dû après,
**les autres parts du même versement**, qui l'a enregistré et ce qui a changé.

### Le code d'une fiche fournisseur naît avec elle

✅ **Le 28/09.** « Le code doit être attribué en même temps, pas par l'utilisateur ; à
l'import ou à la création, le code doit être présent. » Trois chemins créent une fiche — le
dépôt du classeur, la saisie à l'écran, le bouton « coder » — et un code posé par l'appelant
est un code que l'un des trois oubliera, sans que l'oubli se voie. Il est posé par le
**modèle**, à la naissance : aucune fiche ne peut naître sans.

La colonne « Fiche » devient **« Échéance déductible »** — elle ne disait rien à qui n'a pas
écrit le code, et elle répond en réalité à une question précise. Et le champ « Terme de
règlement » explique à quoi il sert : 5 184 factures sur 7 350 n'ont pas d'échéance écrite.

### Le filtre libre marchait dans le vide

✅ **Corrigé le 29/09** — « le filtre ne marche pas, et il est sur les éléments en barrant ».
Deux défauts, et le premier était invisible à la lecture du code.

**Le point d'un nom de colonne est un chemin, pour Livewire.** Les colonnes sont nommées
`devis.client` — table et colonne, pour qu'une jointure ne rende pas la condition ambiguë.
Or `wire:model="filtresLibres.devis.client.valeur"` écrit dans
`filtresLibres['devis']['client']['valeur']` — une structure à trois étages — quand le
serveur allait chercher `filtresLibres['devis.client']`. **La valeur arrivait bien**, rangée
là où personne ne la lisait : aucune erreur, aucun message, et un filtre muet. Le point
devient un double blanc souligné dans l'état, et là seulement — la requête voit toujours le
vrai nom.

**Le panneau recouvrait le tableau** : on ne voyait plus ce qu'on filtrait pendant qu'on le
filtrait. Il pousse maintenant le contenu au lieu de le masquer — le conteneur est en
`display:contents` pour que le bouton et le panneau soient deux enfants directs de la barre
de filtres, et le panneau prend sa propre ligne.

**Posé sur treize écrans** : impayés, chiffre d'affaires, devis, fournisseurs, caisse,
trésorerie, charges, parc véhicules, entrées/sorties, et — demandé nommément — le **journal
des relances** et le **journal des encaissements** du recouvrement. Restent les clients, les
commerciaux et les deux écrans de rapprochement.

### La caisse se saisit, et ne fait plus qu'un tableau

✅ **Le 29/09.** « Mettre un bouton dans cette page caisse et permettre d'ouvrir le
formulaire et saisir […] où doit-on le mettre (caisse ou tréso ou les deux à la fois) ? »

**Le bouton est sur la caisse, l'écriture va ailleurs** — et ce n'est pas une contradiction,
c'est la réponse. Le geste appartient à la caisse : on compte des espèces, on les note. Mais
l'écriture doit aller là où **tout le reste de l'application lit** : `encaissements` pour une
entrée, `charges` pour une sortie. C'est de là que se lisent la trésorerie, la balance âgée,
l'extrait de compte et le résultat.

Écrire dans `mouvements_caisse` aurait fait deux dégâts : un mouvement d'argent que **seul
cet écran** connaîtrait, et la rupture de la chaîne des soldes annoncés — la seule preuve
qu'aucune ligne du journal n'a été perdue à l'import. Le mouvement paraît donc sur **les
deux écrans**, et c'est par lui qu'ils communiquent.

**Le moyen est imposé à « espèces » et n'est pas proposé** : un chèque n'entre pas dans un
tiroir, et se tromper ferait apparaître en caisse de l'argent qui n'y est jamais passé.

**Un seul tableau**, comme demandé : « les deux tableaux doivent rester en un, mais à
travers le filtre on pourra retirer ». Colonne **Origine**, filtre « Journal et saisies /
Journal du logiciel / Saisi ici », et les totaux suivent le filtre. Une seule chose n'est
pas mélangée : le **solde annoncé** reste au journal, et la case d'une saisie reste vide
plutôt que de porter un cumul qu'on prendrait pour une annonce.

La saisie relève du gérant, du responsable de ville et du comptable — mêmes rôles que pour
une pièce fournisseur. Le responsable d'atelier continue de lire sans écrire.

### L'écran de connexion, sur la maquette

✅ **Refait le 29/09.** L'ancien posait un panneau noir à gauche et une carte blanche à
droite : correct, et anonyme — c'était l'écran de n'importe quelle application. La maquette
met la **marque** en premier : fond clair quadrillé, lueur rouge, logo en grand, et les
objets de l'atelier autour.

**Le décor est dessiné, pas photographié** : la voiture, la bougie d'allumage, la clé plate
et le trousseau. Trois raisons, et elles tiennent toutes à ce qu'est cette page — la
première que l'on voit, souvent sur un réseau lent. Quatre images, c'est quatre
allers-retours avant qu'elle ne soit entière ; ce décor pèse quelques kilo-octets et arrive
avec le HTML, suit le thème de l'entreprise, et reste net du téléphone au grand écran.

**Ce qui n'a pas changé, et ne devait pas** : le formulaire poste vers Fortify, le jeton
CSRF est là, l'œil du mot de passe aussi, et la connexion Google comme l'entrée par code
entreprise restent offertes. Une page de connexion qui perd une de ses portes enferme
quelqu'un dehors.

⚠️ **Un écart assumé avec la maquette** : elle écrit « Email ou identifiant ». La
connexion ne reconnaît que l'adresse électronique — `FortifyServiceProvider` cherche sur
`email`. Écrire « ou identifiant » ferait essayer un code qui ne marcherait pas, et l'on
chercherait la panne du côté du mot de passe. Le libellé suivra le jour où la connexion par
code sera ouverte.

### Les pages d'erreur disent enfin à qui s'adresser

✅ **Refaites le 29/09** — « je n'aime pas cette présentation ». Elles étaient justes et
muettes : une feuille blanche, un titre, un paragraphe.

Une page d'erreur a **deux** choses à faire, et elle n'en faisait qu'une : dire ce qui se
passe, et **dire à qui s'adresser**. La seconde manquait, et c'est celle qu'on cherche
quand on est bloqué à neuf heures du matin.

Elle reprend donc le fond de l'écran de connexion, un ouvrier au casque jaune tenant une
clé, le message que l'équipe technique s'en charge, et un encart d'assistance.

**Les coordonnées viennent de la configuration**, jamais de la base — `config/assistance.php`,
alimenté par le `.env`. Les chercher en base reviendrait à rejouer la panne au moment précis
où l'on demande de l'aide. Non renseignées, la page renvoie au responsable de l'application
plutôt que d'afficher un numéro inventé : un numéro faux sur une page d'erreur fait perdre
un appel au moment où il compte le plus.

**À faire au déploiement** : renseigner `ASSISTANCE_COURRIEL`, `ASSISTANCE_TELEPHONES` et
`ASSISTANCE_HORAIRES` dans le `.env` du serveur.

### Pour le jour où les API répondront

Demandé par le propriétaire le 24/09, à garder pour ce moment-là et pas avant.

À ajouter à la liste le 24/09 : la colonne « informations sur la situation » devra se lire
**directement** depuis l'API, sans passer par l'export. La reconnaissance du commercial et la
table des correspondances ne changent pas — c'est la source qui change, pas la règle.

Quand les données arriveront par une API plutôt que par un fichier, les **codes** qu'elles
portent — code employé, code client — seront reconnus à la lecture. Il faudra alors
**afficher le nom du porteur du code juste en dessous**, lorsqu'il correspond à quelqu'un
qu'on a déjà en base.

Le pourquoi tient en une phrase : un code se vérifie du coin de l'œil quand le nom est à
côté, et ne se vérifie jamais quand il est seul. C'est déjà le parti pris de
`x-numero-ligne`, qui affiche le nom en clair sous le code de saisie — « aucun code ne se
retient ». La même règle vaudra pour les codes venus de l'API, avec une différence : le nom
ne doit s'afficher que si la correspondance existe **réellement en base**. Afficher un nom
deviné serait pire que d'afficher un code nu.

### Les correspondances : chaque commercial coche ses factures

✅ **Fait le 05/10**, branche `correspondances-factures`. La demande : « faire cocher les
factures par les commerciaux, pour permettre à chacun de choisir celles qui le concernent —
les prospections qu'il a faites, passées en devis puis en facture ». Avant le 22/09, une
prospection passée en devis ne disait pas quel devis elle avait produit : **on pensait saisir
les factures ici, elles arrivent par l'import**, et rien ne relie ces affaires-là à leur
commercial. **Mesuré en local le 05/10 : 11 229 factures sur 11 332 ne sont comptées à
personne**, de juillet 2021 à septembre 2026 ; 2 336 portent un code de saisie lisible dans
leur n° de fiche, et **aucun des 39 codes n'a encore de nom**.

**Trois écrans.**

- **`/correspondances`** — toutes les factures non affectées, **sans filtre posé d'avance**.
  Une case par ligne ; à la coche, le nom et le code de plateforme (`A-C-KY-0007`) de celui
  qui coche paraissent dans la colonne « Coché par », avant même la validation. On valide :
  la ligne **disparaît chez tous les commerciaux** et **reste chez les responsables**, avec
  le nom, le code et la date, et un bouton **Annuler** (boîte de l'application, pas celle du
  navigateur). Colonnes « Saisi par » (le code de deux lettres lu dans le n° de fiche, et le
  nom quand l'écran des codes l'a donné) et « Lieu du saisisseur » (l'atelier ou la ville du
  code). Filtres instantanés : recherche, du/au, ville (gérant), saisi par, lieu du
  saisisseur, et pour les responsables état (à affecter / cochées) et coché par ; « Autre
  filtre » pour le reste. Paginé en base, 25 lignes.
- **`/correspondances/miennes`** — bouton **« Mes correspondances »**, pour qui porte une
  fiche commerciale : uniquement ce qu'il a coché. Les affectations annulées restent
  lisibles, marquées « Annulée par X, le … » — sans quoi une facture disparaîtrait de son
  écran sans qu'il sache pourquoi, et il la cocherait de nouveau.
- **`/correspondances/suivi`** — bouton **« Les correspondances »**, pour les responsables :
  les filtres du tableau de bord (période, ville, atelier, commercial), un récapitulatif
  par commercial, l'état et l'annulation. **La période porte sur la date de la facture**,
  pas sur celle de la coche : c'est elle qui range un chiffre dans un mois, donc dans une
  commission.

**Ce que cocher écrit.** `factures.commercial_id` — la facture entre aussitôt dans le
chiffre du commercial et dans l'assiette de sa commission — et une ligne dans
`correspondances_factures` (migration additive `2026_10_05_000001`, table neuve) : qui a
coché, quand ; puis qui a annulé, quand, pourquoi. **L'annulation ne l'efface pas**, elle se
pose dessus. Le journal d'activité reçoit `correspondance_cochee` et
`correspondance_annulee`.

**Une règle qui change, et c'est le propriétaire qui l'a changée.** Le rapprochement
prospection/devis est fermé au commercial « pour qu'il ne gonfle pas sa performance ». Ici,
il coche lui-même ; la garde est **après** le geste — tout reste sous les yeux des
responsables, qui seuls annulent. Les responsables sont `CorrespondancesDeFactures::
ROLES_RESPONSABLES` : gérant, responsable de ville, de site et commercial.

**Les gardes, relues en base à chaque geste** (`CorrespondancesDeFactures`, rien dans
l'écran) : la facture doit être dans le périmètre du compte, encore sans commercial, d'un
montant positif ; un verrou sur la ligne tranche le cas de deux commerciaux qui valident la
même seconde, et le second reçoit un refus qui nomme le premier. Les **avoirs** ne sont pas
proposés : réclamer une correction seule ne voudrait rien dire. Le périmètre passe par
`EtatDesImpayes::dansLePerimetre()` — les factures sans atelier restent visibles dans leur
ville.

**Piège trouvé en chemin : `Site::visiblesPour()` ne rend aucun atelier au simple
commercial**, et `PerimetreSites` lui donnait donc un périmètre **vide** — il n'aurait vu que
les factures sans ville. Le périmètre de cet écran ajoute la ville de son compte et celle de
sa fiche. Les autres écrans du commercial lisent sa fiche directement et n'étaient pas
touchés.

**Repris le même jour sur la capture du propriétaire — trois manques.** (1) **Le gérant
n'avait aucune case** : je l'avais réservée à qui porte une fiche commerciale, et le gérant
n'en a pas. Tout responsable coche désormais, **pour le compte d'un commercial** choisi dans
« Affecter à » (sa propre fiche par défaut s'il en a une) ; c'est le nom et le code de ce
commercial qui paraissent à la coche, et sans choix la validation est refusée en le disant.
Un commercial, lui, ne peut compter une facture qu'à lui-même : l'identifiant envoyé est
ignoré. (2) **La ligne n'était pas cliquable** : un clic n'importe où sur la ligne coche,
sauf sur un lien ou un bouton, et la ligne cochée se colore. (3) **Cinq colonnes sur
douze** : la facture porte maintenant toutes celles du CATTC (date, n° facture, sticker,
fiche — lien vers le parc —, sinistre, immatriculation, marque, modèle, code client,
client, montant, site), plus assureur, courtier, activité et origine (CATTC, état des
impayés, saisie ici). « Autre filtre » et la recherche couvrent les nouvelles colonnes.

**Mesuré sur la base locale** : gérant 19 requêtes, 0,44 s, 25 cases sur 25 lignes ;
commercial 20 requêtes, 0,24 s. Le code de plateforme, recalculé à chaque ligne, coûtait
24 requêtes de plus — lu une fois. Treize tests :
`tests/Feature/LesCommerciauxCochentLeursFacturesTest.php`.

### Le plan du 07/10 — retours d'usage, et le constat fait avec la caissière

Demandé par le propriétaire le 07/10, à la suite des correspondances (✅ faites le 05/10,
voir la section précédente). **Chaque ligne se coche ici quand elle est poussée**, et chaque
section terminée est fusionnée dans `main` et poussée sur les deux dépôts.

| # | Demande | État |
|---|---|---|
| 0 | Le tableau par atelier du gérant en `group by` (repris du 02/10) | ✅ 07/10 |
| 1 | **Habilitations.** Le gérant voit tout, inchangé. Le module **recouvrement** s'ouvre au **superviseur de ville**. Le module **impayés** s'ouvre à la **comptabilité** et au **recouvrement** (superviseur et agent) | ✅ 07/10 — voir dessous |
| 2 | **Tableau de bord du gérant à zéro** après l'import de données de trésorerie (capture du 05/10 : CA, charges, encaissé, trésorerie à 0 F, « Toutes villes », exercice 2026). Est-ce normal ? | ✅ 07/10 — non, corrigé ; voir dessous |
| 3 | **Maintenance** (`/super-admin/maintenance`), carte « Dépôts de fichiers » : proposer les dépôts à supprimer, un par un ou tous, au lieu d'une case qui coche tout | ✅ 07/10 — voir dessous |
| 4 | **Extrait de compte** (`/recouvrement/extrait-de-compte?tiers=…`) : filtre *Tous / payé totalement / payé avec reste / rien payé / payé avec reste et rien payé*, et l'export suit le filtre | ✅ 07/10 — voir dessous |
| 5 | **Doublons** : l'import de l'état des impayés a rempli la page *Chiffre d'affaires* ; les factures importées ensuite ne doivent pas faire doublon | ✅ 07/10 — voir dessous ; **migration à passer** |
| 6 | **La caisse est centralisée** : sites 1 et 2 → Abidjan. Vérifier que c'est le cas | ✅ 07/10 — oui, sauf une faille, fermée ; voir dessous |
| 7 | **Erreur 503** sur `/super-admin` (capture du 05/10, 13:37 GMT : « Backend fetch failed », Apache ne répond pas). « Cela ne doit pas être à tout moment » | 🟡 07/10 — cause probable nommée, preuve à lire en ligne ; voir dessous |
| 8 | **Les banques.** Créer **AFG** et **BGFI** pour qu'elles soient disponibles. **Constat avec la caissière** : elle n'est à jour que sur la caisse, pas sur les banques du logiciel. Elle exporte les transactions de la banque dans un classeur où elle ajoute ses colonnes de suivi : **ce classeur est le modèle à importer**. On garde l'import des banques du logiciel au cas où. BGFI : 2023 à 2026, **la colonne en plus n'existe qu'à partir de 2025**. AFG : CSV exporté du logiciel de la banque (mai à aujourd'hui), qu'elle retraitera au même modèle — l'import AFG se bâtit sur celui de BGFI | ✅ 07/10 — voir dessous ; **migrations et commande à passer** |
| 9 | **Trésorerie.** Le CA et/ou les impayés nourrissent la trésorerie, mais `/caisse` ne montre rien, et des montants paraissent en banque sans banque créée — sans avoir importé caisse ni banque de certaines villes. Que se passera-t-il à l'import de la banque ? **Proposition retenue** : (a) une section de KPI qui montre la situation caisse / banque **selon ce qui la nourrit aujourd'hui** (CA, impayés) ; (b) les données de caisse et de banque **réellement importées gardées à part, sans y toucher** ; (c) un KPI de **comparaison** entre le solde de la banque et ce que montrent le CA / les impayés ; (d) un bouton « **Lignes rapprochement CA-Banque** », comme « Où part l'argent », filtre *identique / pas identique*, qui liste les lignes retrouvées ou non à la banque ; (e) **pareil pour la caisse**. La trésorerie montre le solde correct de chaque côté — caisse, banque, encaissements, décaissements — **sans rien mélanger, ni gonfler ni diminuer** | ✅ 07/10 — voir dessous |

#### 1. Les habilitations — fait le 07/10

- **Superviseur de ville → le recouvrement entier.** Il n'y faisait que consulter (7 écrans,
  ni saisie, ni synthèse, ni audit). Il a désormais les dix écrans du superviseur du
  recouvrement, et crée factures et tiers comme lui (`AccesRecouvrement`). **Choix fait sans
  confirmation** : « donner accès au module » lu comme « les mêmes droits que le superviseur
  du recouvrement ». Réversible en une ligne (`PAGES_PAR_ROLE`, `REDACTEURS`).
- **Comptabilité, superviseur et agent du recouvrement → l'état des impayés**
  (`/impayes`, état initial, versement, détail). Le rapprochement CA / impayés reste fermé :
  il lit le chiffre d'affaires. L'onglet « État des impayés » paraît à leur menu.
- **Piège évité** : l'équipe du recouvrement n'a **aucun atelier** dans `Site::visiblesPour()`.
  Ouvrir la seule route lui aurait donné un état presque vide — les lignes sans ville. Elle
  lit désormais toute l'entreprise (`User::voitToutesLesVilles()`, `PerimetreSites::
  sitesConsultables()`), comme elle le fait déjà dans son module. **Écrire reste borné** :
  sans atelier, elle ne crée ni ne porte de créance — les deux boutons ne lui sont pas
  montrés —, mais modifie et règle. C'est la règle du module : celui qui relance ne crée pas
  la facture qu'il encaisse. Le caissier, lui, a son atelier et crée.
- Tests : `RecouvrementTest` (deux nouveaux, un réécrit), `EtatDesImpayesTest` et
  `LeVehiculeEtLaComptabiliteTest` mis à la nouvelle règle.

#### 2. Le tableau de bord du gérant à zéro — fait le 07/10

**Ce n'était pas normal, et la cause est le piège n° 1, pour la cinquième fois.** Chaque
chiffre de l'accueil — tableau par atelier, indicateurs ventilés, courbe des flux — était
lu par `whereIn('site_id', …)`. Les lignes importées portent leur **ville** et presque
jamais d'atelier : elles étaient toutes écartées, et l'écran disait 0 F sur des données
bien présentes. Reproduit par un test avant correction : 0 là où il y a 1 250 000 F.

- **La règle de la maison s'applique** : l'atelier s'il est connu, sinon la ville, sinon la
  ligne paraît. Factures par `EtatDesImpayes::dansLePerimetre()`, règlements par
  `PerimetreDeTresorerie::encaissements()` (l'atelier, sinon celui ou la ville de **sa
  facture**), devis sans atelier toujours montrés — un devis ne porte pas de ville.
- **Le tableau par atelier gagne des lignes** « Abidjan — atelier non précisé », une par
  ville qui en a, et « Lieu non précisé » pour ce qui n'a ni l'un ni l'autre. Rien n'est
  attribué au jugé à un atelier, et le total reste la somme du tableau. Toujours **cinq
  requêtes** : les villes se lisent sur les ateliers déjà chargés.
- **Ce qui ne paraît toujours pas sur cet écran, et c'est voulu pour l'instant** : le
  journal de caisse et le relevé bancaire importés. L'accueil compte le chiffre d'affaires
  et les règlements clients, pas les supports. Ils se lisent sur la Trésorerie ; les relier
  aux indicateurs sans rien compter deux fois est la section 9 de ce plan.
- Tests : `LeTableauDeBordVoitLesLignesSansAtelierTest` (écran réel, filtre ville compris),
  deux de plus dans `LaSyntheseParAtelierCoutCinqRequetesTest` — sans les villes, rien ne
  change, et la comparaison chiffre par chiffre à la boucle d'origine tient toujours.

#### 3. La maintenance propose les dépôts un par un — fait le 07/10

La carte « Dépôts de fichiers » avait **une case, qui effaçait les seize dépôts d'un coup** :
on ne pouvait pas retirer le seul relevé mal déposé pour le redéposer. Elle garde sa case,
renommée « **Tous** les dépôts de fichiers… », et dessous, **chaque dépôt à cocher** — nom du
fichier, type, date, déposant, lignes créées, rejets —, du plus récent au plus ancien. Quand
« tous » est coché, le détail se grise : il est déjà emporté.

- **Lecture de la demande** : « les bases à supprimer » lu comme **les dépôts** (les fichiers
  déposés). Si c'étaient les trois tables de la carte (dépôts, rejets, corrections), le dire :
  le découpage se fait de la même façon.
- **Ce qui part avec un dépôt** : ses lignes rejetées, ses corrections, son fichier sur le
  disque. **Ce qui reste**, comme pour « tous » : les lignes déjà importées, qui perdent la
  trace de leur fichier (`lot_import_id` → nul, contrainte de la base), et le fichier
  redevient déposable.
- **Les identifiants reçus ne commandent rien** : `PurgeParModule::executerDepots()` les relit
  bornés à l'entreprise visée ; un dépôt d'une autre entreprise est ignoré (testé avec un
  identifiant trafiqué). La boîte de confirmation nomme chaque dépôt avant de l'effacer, et le
  nom de l'entreprise reste à retaper.
- **Constat en chemin** : `lignes_rejetees_import` ne porte pas `entreprise_id`. Le compteur
  de la carte ne compte donc que les dépôts et les corrections — les « 16 lignes » de la
  capture —, pas les rejets. La suppression les borne par leurs dépôts.
- Tests : deux de plus dans `LaPurgeSelectiveNeVideQueCeQuOnDesigneTest`, sur disque simulé.

#### 4. L'extrait de compte se filtre par état de règlement — fait le 07/10

Un champ « **Règlement** » à côté du tiers, instantané, et dans l'adresse
(`?tiers=ALLIANZ&reglement=impaye`) : *Tous · Payé totalement · Payé avec reste · Rien payé ·
Payé avec reste et rien payé*. Le tableau et ses totaux montrent ce que le filtre retient ;
le compteur « N facture(s) ouverte(s) » reste celui du compte entier.

- **Une seule définition**, `Recouvrement::selonLeReglement()`, pour l'écran **et** le
  téléchargement — un document qui ne dirait pas la même chose que l'écran d'où on l'a pris
  serait pire que pas de filtre. « Soldée » suit `SEUIL_SOLDE`, comme partout ; « rien payé »
  = aucun règlement enregistré ; un avoir n'a rien à encaisser et compte parmi les soldées.
- **Le document dit ce qu'il retient** : l'en-tête imprimé et le chapeau de l'export portent
  l'état choisi. Un extrait des seuls impayés remis comme un extrait complet laisserait
  croire le reste réglé.
- Une valeur forgée dans l'adresse ne filtre rien. Test :
  `RecouvrementTest::test_l_extrait_se_filtre_par_etat_de_reglement_et_l_export_suit`, les
  cinq valeurs, écran et export.

#### 5. Le CA et l'état des impayés ne se doublent plus — fait le 07/10

**L'inquiétude était fondée.** Les deux imports écrivent des factures, et aucun numéro n'est
commun aux deux fichiers (« FA -5713 » au CATTC, « 17 » à l'état, mesuré le 15/09). Chacun ne
reconnaissait une facture que par **son** numéro : déposer le CATTC après l'état aurait écrit
chaque facture une seconde fois, et le chiffre d'affaires les aurait comptées deux fois.

- **Le pont d'appariement est une clé forte** : même **date**, même **montant**, même
  **plaque** (normalisée), et **un seul candidat** de chaque côté (`PontDesFactures`). Pas le
  pont plaque + montant de l'écran de rapprochement : son propre commentaire dit qu'il n'est
  pas unique (un client de flotte, même véhicule, même tarif). Deux candidats, aucun, une
  plaque absente : **on ne choisit pas**, la ligne est créée comme avant — un doublon visible
  plutôt qu'une fusion fausse que rien ne montrerait.
- **Dans les deux ordres de dépôt.** CATTC après l'état : la créance est reconnue et
  **complétée** (sticker, code client, marque, modèle, fiche — seulement les cases vides) ;
  elle garde son client, son assureur, son activité. État après le CATTC : la facture du
  CATTC **devient** la créance, avec son règlement. Les redépôts de l'un ou l'autre restent
  stables : la colonne neuve `factures.n_facture_cattc` retient le numéro CATTC.
- **Migration additive** `2026_10_07_000001_une_facture_du_ca_retrouve_sa_creance` — une
  colonne nullable et son index. **À passer en ligne avant le prochain dépôt du CATTC.**
- **Ce qui reste à mesurer, et seul le serveur le peut** : la part que cette clé retrouve.
  L'état remplace la date d'édition par celle de réception sur 341 lignes ; celles-là ne se
  retrouveront pas. **`php artisan factures:doublons`** le compte **sans rien écrire** :
  paires reconnues, doublons probables déjà en base, montant compté deux fois, clés
  ambiguës. Elle n'a pas d'option qui fusionne : défaire un doublon déjà en base touche aux
  règlements et aux commerciaux de deux lignes, c'est une décision à prendre sur ce constat.
- Tests : `LeCaEtLEtatDesImpayesNeSeDoublentPasTest` (les deux ordres, les redépôts, deux
  candidats, une clé qui diffère d'un jour, d'un franc ou par sa plaque, et le constat).

#### 6. La caisse d'Abidjan est bien centralisée — vérifié le 07/10

**Oui pour l'essentiel.** Le journal de caisse importé ne porte que la ville, jamais
l'atelier, et l'écran `/caisse` lit par ville sans proposer de filtre d'atelier : les deux
ateliers d'Abidjan y forment une seule caisse, avec une seule chaîne de soldes par classeur.
Une écriture saisie sur `/caisse` ne demande que la ville.

**Une faille, fermée.** Le périmètre du **caissier** (`Site::visiblesPour`) s'arrêtait à
l'atelier de son compte quand il en portait un : une caissière rattachée à « Abidjan 1 » ne
voyait ni ne comptait les espèces rangées sous « Abidjan 2 » — sur son tableau de bord, ses
encaissements, la trésorerie. Son périmètre est désormais **la ville entière** ; l'atelier
du compte ne sert plus qu'à proposer un lieu par défaut au décaissement. Sans effet à Bouaké
et San-Pédro, qui n'ont qu'un atelier. Je n'ai pas pu voir comment le compte en ligne est
réglé ; la règle vaut dans les deux cas.

**Ce qui reste un compromis, et l'est depuis le 01/10** : une écriture d'espèces saisie
s'enregistre sous un atelier (les tables d'encaissements et de charges le demandent), choisi
par défaut. Le tableau par atelier du gérant la range donc sous cet atelier ; la caisse, elle,
la lit avec la ville. Test : `LaCaisseDAbidjanEstCentraliseeTest`.

#### 7. L'erreur 503 sur `/super-admin` — instrumentée le 07/10, pas encore prouvée

« Backend fetch failed » est la page du **cache placé devant le serveur** (Varnish) :
**Apache n'a pas répondu à temps**. Ce n'est pas une erreur de l'application, qui aurait
affiché sa propre page de panne.

**Ce n'est pas la page elle-même.** L'accueil du super-admin fait quatre comptages et une
requête par entreprise : avec deux entreprises, rien qui fasse tomber un serveur.

**La cause la plus probable, lue dans le code** : quand l'hébergeur interdit `exec`, la lecture
d'un fichier déposé ne part pas dans un processus à part mais **dans le processus PHP qui sert
les pages**, après la réponse (`LanceurDeTraitement`) — un état des impayés de neuf mille
lignes l'occupe des minutes. L'écran qui suit l'import se rafraîchit **chaque seconde**
(`wire:poll.1s`). Sur un hébergement mutualisé, dont le nombre de processus est plafonné,
ces deux choses ensemble suffisent à faire attendre toutes les autres pages. S'ajoutent les
deux suspects déjà nommés le 02/10 : OPcache éteint, cache et sessions en base.

**Rien n'a été « corrigé » à l'aveugle** (règle 2). Ce qui a été fait, c'est de quoi le prouver :

- le lanceur **note le mode réellement employé** à chaque dépôt — processus à part, ou
  processus web — et si `exec` est permis côté web ;
- **`php artisan app:diagnostic`**, rubrique *Vitesse*, l'affiche, avec le remède
  (`IMPORT_PHP_CLI` dans le `.env`, ou `exec` à autoriser), et **les huit dernières erreurs
  du journal de Laravel** — ce qui s'est passé au moment d'une 503, s'il s'est passé quelque
  chose côté application.

**À faire en ligne** : déposer un fichier, puis lancer `php artisan app:diagnostic` et
rapporter la rubrique *Vitesse*. Regarder aussi, dans cPanel, « Resource Usage » à la date
du 05/10 vers 13 h 37 GMT : un dépassement de processus (« entry processes ») y serait
inscrit. Test : `LeDiagnosticDitCommentLesImportsSontLancesTest`.

#### 8. Les banques, et le relevé tel que la caissière le tient — fait le 07/10

**La réponse à la question du propriétaire** — « ajoute "banque modèle" au type de fichier, ou
laisse-le au niveau des banques ? » : **les deux types coexistent au dépôt**. « Banque — pièces
du logiciel d'atelier » (l'ancien « Banque », renommé pour qu'on ne les confonde plus) reste
au cas où ; « **Relevé bancaire — suivi de la caissière (BGFI, AFG)** » est le nouveau, et
c'est lui qu'on dépose. Les deux demandent **le compte au dépôt**.

**Ce que portent les quatre classeurs BGFI reçus, mesuré :** douze lignes d'en-tête de banque
et le « Solde initial », puis Date · Libellé de l'opération · Débit · Crédit · Solde en
ligne 13 ; **F « Libellé »** — la contrepartie, SANLAM, NSIA, SALAIRES… — à partir de 2025 ;
**G**, sans titre, la nature de la dépense, en 2026 ; une seconde feuille « POINT DES
ENCAISSEMENTS » en 2026, tirée de la première, **non lue** (elle doublerait les entrées). Le
fichier « 2025 » annonce une période jusqu'au 14/08/2026 mais s'arrête au 31/12/2025.

**La règle de lecture** : une ligne avec un montant est une opération ; une ligne sans montant
(« MOTIF : … », « Échéance », « TVA ») précise l'opération d'avant ; une opération sans date
(11 sur 6 829) prend celle d'avant. **Vérifié en important les quatre vrais fichiers** sur une
base locale : **1 382, 1 513, 2 154 et 1 780 opérations, zéro rejet, zéro rupture de la chaîne
des soldes sur quatre ans**, dernier solde −3 001 551 F, celui du relevé. Le contrôle préalable
du dépôt reconnaît le fichier, et avertit si l'on choisit l'autre type « banque ».

- **Table neuve `mouvements_bancaires`** (migration `2026_10_07_000002`), distincte de
  `pieces_bancaires` : une opération de banque avec son solde n'est pas une écriture du
  logiciel, et les mêler compterait deux fois le même argent. Clé par compte : date,
  libellé, montants, **solde annoncé** — redéposer, ou deux classeurs qui se chevauchent,
  ne double rien.
- **AFG** : même format ; « Débit », « Crédit », « Solde » sans la devise sont aussi
  reconnus, pour que le CSV retraité ne soit pas refusé sur un titre.
- **Les deux banques** : `php artisan banques:declarer` — **BGFI** et **AFG** par défaut,
  **constat d'abord**, `--appliquer` pour écrire, `--entreprise=` s'il y en a plusieurs.
  Nommées comme les factures les écrivent (« BGFI » 5 472 fois) et non « BGFI BANK », que la
  reconnaissance n'aurait trouvé dans aucune. Code posé par le système, comme à l'écran.
- **En chemin** : la mécanique commune ne cherchait l'en-tête que dans les 12 premières
  lignes (celui-ci est en 13) — chaque format peut désormais sonder plus loin. Et les deux
  tables bancaires manquaient à « Annuler l'import » et à la purge complète : ajoutées ; la
  maintenance propose « Relevés bancaires (suivi de la caissière) ».
- **Pas encore à l'écran** : ces opérations alimentent la section 9 (trésorerie, comparaison,
  rapprochements). Tests : `LeReleveDeLaCaissiereSImporteTest`.

#### 9. La trésorerie ne mélange plus les règlements et les relevés — fait le 07/10

**Ce que le propriétaire a remarqué était juste, et c'était un défaut.** Importer le CA ou
les impayés nourrit la trésorerie — ce sont des **règlements**, rangés par leur moyen ; d'où
des montants « en banque » sans banque déclarée, et rien sur `/caisse`, qui ne lit que le
journal importé. Et depuis le 01/10 l'écran **additionnait** le journal de caisse aux
règlements : un règlement en espèces écrit à l'état **et** au journal comptait deux fois.

- **Les quatre cartes du haut** lisent les **règlements seuls** (CA, impayés, saisies), sous
  ce titre. Les quatre cases par support aussi : « Selon les règlements ».
- **Nouveau bloc « Selon la caisse et la banque — relevés importés, tels quels »** : le journal
  de caisse (entrées, sorties) et chaque compte bancaire (crédits, débits, **solde annoncé par
  la banque** à la dernière opération de la période — jamais recalculé). Les comptes sont ceux
  de l'entreprise : le filtre de ville ne s'y applique pas, et l'écran le dit.
- **Comparaison** : crédits des relevés face aux règlements par banque (ou sans moyen dit), et
  entrées du journal face aux règlements en espèces, avec l'écart.
- **« Lignes rapprochement CA-Banque » et « CA-Caisse »**, comme « Où part l'argent » : filtre
  *Tous / Identique / Pas identique*, l'opération retenue sous chaque ligne, et le compte des
  opérations de banque ou de caisse **sans règlement**. Identique = même montant, de 3 jours
  avant à 10 jours après à la banque, 3 jours de part et d'autre en caisse ; chaque opération
  ne sert qu'une fois ; à montants égaux, la date la plus proche. C'est un pointage, pas une
  preuve — l'écran dit « identique », pas « réglé par ». `RapprochementDeTresorerie`.
- **La liste des lignes ne change pas** : elle porte toujours les trois sources, avec leur
  origine. Ce qui a disparu, c'est l'addition entre familles, pas une ligne.
- **Mesuré** sur 7 000 règlements et 6 800 opérations : pointer à chaque clic portait l'écran de
  0,04 s à 0,67 s. Le pointage ne se fait donc **qu'à l'ouverture** d'un tableau (0,6 s, une
  fois) ; la comparaison toujours affichée se fait en sommes, et le clic revient à **0,06 s**.
- Tests : `LaTresorerieNeMelangePasLesReglementsEtLesRelevesTest` ; `LaTresorerieListeCeQuElle
  CompteTest` mis à la nouvelle règle (ce qui est listé est compté, chacun dans son bloc).

**Le plan du 07/10 est terminé**, sauf la section 7 (503) qui attend sa preuve en ligne.

### Le plan du 07/10, seconde partie — retours sur la version mise en ligne

Demandé le 07/10 après les captures de `/banques` et de la synthèse par site. Même règle :
chaque section terminée est fusionnée dans `main` et poussée sur les deux dépôts.

| # | Demande | État |
|---|---|---|
| 10 | **Priorité** — extrait de compte, export Excel : une colonne **CLIENT** (le nom de l'assuré) | ✅ 07/10 |
| 11 | `/recouvrement` (la saisie) : un bouton **Retour** vers le tableau de bord du recouvrement | ✅ 07/10 — « ← Tableau de bord » sur toutes les pages du module |
| 12 | **La comptabilité ne peut pas ouvrir le module recouvrement** (« Ouvrir le module » la refuse) : lever ce blocage ; lui donner aussi la **trésorerie** | ✅ 07/10 — « Ouvrir le module » menait toujours à la saisie, qu'elle n'a pas : il mène à sa première page ouverte. La trésorerie lui était déjà ouverte (route et menu) ; c'est désormais tenu par un test |
| 13 | **Banques** : au clic sur BGFI (ou une autre), des KPI qui disent **ce que disent les règlements** (CA, impayés importés) et **ce que dit réellement la banque** (le relevé), et les factures pas encore réglées — comme sur la trésorerie. **Ne plus afficher de montant sur les boutons des banques**, pour ne pas prêter à confusion | ✅ fait — les boutons n'ont plus de montant. Pour une banque (ou « Toutes les banques ») : *Selon les règlements importés et saisis*, *Selon la banque — crédits du relevé* (`RapprochementDeTresorerie::releves`, mêmes chiffres que la trésorerie), *Solde annoncé*, *Écart*, *Factures pas encore réglées* (factures de la période dont la **banque notée** se reconnaît comme ce compte, au seuil de solde habituel). Rien pour le mobile money ni le moyen non précisé : pas de relevé. Test `LesBanquesDisentReglementsEtReleveTest` |
| 14 | **Banques**, libellés non rangés : à côté de « Déclarer », un bouton **Affecter à** (choisir une banque déclarée : « c'est la même ») et un bouton **Modifier** (ouvrir le formulaire de création prérempli, compléter, valider) | ✅ fait — table neuve `libelles_de_banque` (migration additive `2026_10_07_000003`, modèle `LibelleDeBanque`) : une ligne par décision, **la créance n'est pas réécrite**. `ReconnaissanceDeBanque::pour` lit les affectations avant tout (verdict certain). « Affecter à » présélectionne la banque proposée ; « Modifier » ouvre la création préremplie et le libellé d'origine suit la banque créée ; une affectation se retire sous sa banque. Réservé au gérant, revérifié dans l'action |
| 15 | **Expliquer** le rapprochement « identique » et **le lettrage facture ↔ règlement** : sur quoi il se fait (numéro, date…), et avec quoi se rapproche le CA (impayés ? caisse ?) | ✅ 07/10 — voir « Lettrage et rapprochement » dessous |
| 16 | **Charges** : pouvoir récupérer certaines sorties de la **caisse** dans les charges, avec une colonne **Origine** qui dit « Caisse » | ✅ fait — page Charges : bouton « Reprendre des sorties de caisse » (gérant, responsable de ville, caissier ; revérifié dans l'action) qui liste les sorties du journal de la période et du périmètre **pas encore reprises** ; on coche, on choisit le libellé d'opération (et l'atelier quand la sortie n'en dit pas), on reprend. Colonne neuve `charges.mouvement_caisse_id` (migration additive `2026_10_07_000004`, index unique : une sortie ne se reprend qu'une fois). Colonne **Origine** du tableau : Caisse / Importé / Saisi. **Pas de double compte** : la caisse consolidée et la liste des décaissements de la trésorerie écartent la charge quand elles lisent déjà sa sortie. Test `UneChargeSeReprendDeLaCaisseTest` |
| 17 | **Synthèse par site** (accueil du gérant) : pourquoi « Lieu non précisé », alors que chaque facture a un code ? Vérifier que ce tableau est à jour, et les autres tableaux susceptibles d'être en retard. **L'activité (Sinistre / Mécanique)** : remonter au devis par le **n° de fiche de réception** de la facture, puisque le devis la dit | ✅ 07/10 — voir dessous ; **commande à passer en ligne** |
| 18 | **Module à venir — les factures fournisseurs FNE.** Récupérer les factures **FNE** par extraction automatique (« stripping »), avec **Origine = FNE**. Au suivi fournisseur, comme aux impayés : **porter** une facture (choisir le fournisseur, puis la facture) ; un champ **« Régler une facture fournisseur »** (choisir le fournisseur, la facture, champs préremplis) ; pour les factures que la FNE ne donne pas, le bouton du formulaire existant | ✅ **12/10 — fait.** Scraper `achats.js`/`fne.js` repris de Selflow dans `SCRAPER-PORTAIL-FNE/` (relève `listing=received` : factures **et avoirs** reçus) ; service `AchatsFne` (importer / rapprocher / porter / regler) ; écran `/fournisseurs/fne` ; commande `fne:releve-achats` ; « Régler » sur la page de la pièce. Aucun rattachement automatique caisse ↔ FNE (décision du 12/10). Accès FNE toujours attendus pour le premier relevé réel | **13/10** : relevé automatique (config/fne.php, `LanceurDeReleveFne`, `fne:actualiser`), bouton « Actualiser depuis la FNE » (lancement détaché + `wire:poll`, même verrou que le planificateur). **Rythme** : toutes les heures aux heures ouvrées plutôt que 24 h/24 — chaque passage est une connexion avec le mot de passe de l'entreprise sur le portail de l'État, et rien ne se certifie la nuit.

### Le plan du 08/10 — retours sur l'accueil du gérant et le recouvrement

| # | Demande | État |
|---|---|---|
| 19 | **Accueil du gérant : « Taux transfo devis 0,0 % »**, vérifier et corriger les KPI | ✅ 08/10 — **cause** : le taux ne comptait que le statut « Validé », et **tout devis importé entre « En attente »** (le fichier des proformas ne dit pas s'il a été accepté) : 0 % par construction. Nouveau service `TransformationDesDevis` : un devis est transformé s'il est validé, **ou** si une facture le désigne (`factures.devis_id`), **ou** si une facture porte **sa fiche de réception** (`factures.reference_devis`). Une fiche ne transforme qu'un devis (le plus récent : une révision n'en fait pas deux) ; un couple écarté à la main ne compte pas. Même règle sur `/devis` (KPI, par commercial, courbe). Index additif `2026_10_08_000001` sur `factures(entreprise_id, reference_devis)`. **Encaissé ventilé** : 1,37 Md étaient « Autres » parce qu'un règlement importé ne porte pas d'activité — il prend désormais celle de **sa facture** (`Encaissement::ACTIVITE_SQL`, accueil, trésorerie, synthèse par site, filtre d'activité compris). **Charges 0 F : réel, pas un défaut** — aucun import n'écrit dans `charges` ; elles viennent de la saisie des décaissements et, depuis le 07/10, de la reprise des sorties de caisse (section 16). Résultat net et trésorerie nette suivent. Test `LeTauxDeTransformationDuTableauDeBordTest` (8 cas) |
| 20 | **Recouvrement : « Cette vue relève d'une habilitation supérieure à la vôtre »** pour la comptabilité — retirer la restriction | ✅ 08/10 — le rôle `caissier` (Comptabilité) a les **dix pages** du module, saisie, synthèse et piste d'audit comprises. Reste réservée la **création** de la créance et du tiers (`REDACTEURS`). Test `RecouvrementTest::test_la_comptabilite_ouvre_tout_le_module` |

### Le plan du 09/10 — la panne de `/banques` et le tableau de bord de la comptabilité

| # | Demande | État |
|---|---|---|
| 21 | **URGENT — `/banques` en panne (ERR-XEYTWV)** ; retirer « Une opération n'a pas abouti et nous avons préféré interrompre l'affichage… » ; **où voir l'erreur** : une section de la page Maintenance avec un champ où l'on dépose la référence pour voir l'erreur, et la liste cliquable de tous les incidents | ✅ 09/10 — **cause** : `/banques` passe en local pour tous les rôles ; en ligne, le code du 07/10 lisait des tables que le serveur n'avait pas encore (`libelles_de_banque`, `mouvements_bancaires`, colonne `charges.mouvement_caisse_id`). **Non prouvé faute de journal** — la fiche de l'incident le dira désormais. **Correction** : `App\Support\SchemaDisponible` ; banques, trésorerie, caisse et charges s'ouvrent sans la nouveauté tant que la migration attend. **Incidents** : table neuve `incidents` (migration additive `2026_10_09_000001`), écrite par `bootstrap/app.php` sous la référence affichée ; `App\Support\JournalDesIncidents` relit aussi `storage/logs` (ERR-XEYTWV, antérieur à la table, s'y retrouve). Maintenance → « Incidents » : champ (avec ou sans « ERR- »), liste des 50 derniers, cliquables, et **migrations en attente**. Page `/super-admin/incidents/{référence}` : message, endroit du code, adresse, compte (et l'assistant en mode switch), pile d'appels, **cause probable**. La page de panne : phrase retirée, lien « Ouvrir la fiche de l'incident » pour le super administrateur, détail visible aussi en mode switch. Tests `LesIncidentsSeRetrouventParLeurReferenceTest`, `LesBanquesDisentReglementsEtReleveTest::test_l_ecran_s_ouvre_meme_si_…` |
| 22 | **Comptabilité — tableau de bord à 0 F** : revoir les KPI, vérifier qu'ils suivent le filtre | ✅ 09/10 — trois défauts : (1) encaissements et factures cherchés par `site_id` — un règlement importé n'a pas d'atelier (**piège n° 1**) → périmètre de la trésorerie ; (2) les cartes « aujourd'hui » ignoraient la période → **dernier jour de la période** ; (3) le reste à encaisser ne comptait que les factures saisies, sans date → toutes celles dont le reste se calcule (`avecHistoriqueDeReglement`), émises **jusqu'à la fin de la période**, triées par reste, paginées en base. Carte neuve « Caisse — journal importé », à part. « Mes opérations » suivent la période. Test `LeTableauDeBordDeLaComptabiliteSuitLeFiltreTest` |
| 23 | **Une panne réglée doit quitter la liste des incidents** ; ne garder que les erreurs encore ouvertes | ✅ 09/10 — la liste lue en ligne a donné les **vraies causes**, toutes corrigées : **ERR-XEYTWV** (`/banques`) = MySQL refuse la sous-requête du reste de facture dans un `sum()` groupé (« factures.id isn't in GROUP BY »), SQLite l'acceptait → reste calculé dans une sous-requête puis regroupé (banques, comptabilité, et par prudence `VentilationActivite` avec `Encaissement::ACTIVITE_SQL`) ; **ERR-21UZZP / UQMKET** = relance sur beaucoup de factures, `factures_visees` (255) dépassé → forme courte « 30 factures · reste … : N° … (+k autres) », liste complète au journal d'activité ; **ERR-H9PKK0 ×5** (tableau de bord du recouvrement, 08/10) = « dernier geste » d'un compte qui encaisse sans relancer rendu en chaîne → toujours une date ; **ERR-F3QP71** (connexion Google expirée) n'est plus une panne. **Effacement** : `JournalDesIncidents::CORRIGES` (pannes corrigées dans le code, masquées si survenues avant la mise en ligne de la correction — date de ce fichier) et bouton **« Corrigé »** (table neuve `incidents_regles`, migration additive `2026_10_09_000002` : la signature est retenue, les lignes effacées ; une panne qui revient reparaît). Une ligne par panne, colonne « Fois ». Tests `LesIncidentsSeRetrouventParLeurReferenceTest`, `RecouvrementTest` (2 cas) |

### Le plan du 12/10 — vérifier les KPI, le CA vrai, la vitesse

| # | Demande | État |
|---|---|---|
| 24 | **Lenteur** : plus de 5 s même pour une page vide — priorité | ✅ 12/10 côté code — mesuré : 10 à 40 ms par page côté application, ~2 000 fichiers PHP chargés. La configuration se met désormais **en cache** à chaque `app:deployer` (le seul `env()` qui l'empêchait — `PROXYS_DE_CONFIANCE` — passe par `config('app.proxys_de_confiance')`, lu à la requête par `FaireConfianceAuxProxys`). **Reste chez l'hébergement** : OPcache, `CACHE_STORE=file` (voir `MISE-A-JOUR-SERVEUR.md`, « La configuration en cache »). Test `LesProxysSeLisentDansLaConfigurationTest` |
| 25 | **E-mail refusé** : « t.tou@lartisanauto.com » — « la partie suivie du @ ne doit pas contenir le caractère "" » | ✅ 12/10 — un caractère **invisible** collé avec l'adresse (espace insécable ou de largeur nulle). Champs en `inputmode="email"` (plus de blocage du navigateur), `x-nettoyer-courriels` retire les invisibles avant Livewire, `User::email` les retire à l'enregistrement. Test `UneAdresseAvecUnCaractereInvisibleEstAccepteeTest` |
| 26 | **CA = CA importé ou saisi**, rien d'autre ; synthèse par site sans doublon ; « Lieu non précisé » par la fiche de réception et le devis | ✅ 12/10 — `Facture::scopeDuChiffreDAffaires` : ligne CATTC, créance retrouvée au CATTC (`n_facture_cattc`), saisie ; **exclus** : créance de l'état non retrouvée, « IMP- », reprise du classeur. Appliqué à l'accueil, la synthèse, la page CA, la trésorerie, les charges (dont le résultat net, qui lisait aussi par `site_id`). **Défaut trouvé** : l'import du CA ne lisait jamais l'atelier de la fiche (`dossierExistant()` non branché) → branché, avec repli sur le **devis** de la même fiche. `factures:situer` situe aussi les factures qui n'ont que leur ville (jamais dans une autre ville). **À passer en ligne** : `factures:situer` (constat) puis `--appliquer`. Tests `LeChiffreDAffairesNeCompteQueLesVentesTest`, `LesFacturesSansLieuSeSituentTest` |
| 27 | **Page Devis** (image) : Validés 0, En attente 3 171, Délai 0 h à côté d'un taux de 12 % | ✅ 12/10 — « Validés ou facturés » (382), attente sans les facturés, écart chiffré → facturé (montant de la facture), délai lu sur la **date de la fiche du parc**. Même règle pour la répartition par commercial, la courbe, et la colonne « Devis en attente » de la synthèse par site (lecture unique des devis). `TransformationDesDevis::facturesDesTransformes`. Test `LaPageDesDevisLitLesDevisImportesTest` |
| 28 | **Charges** : comme pour la banque — d'où viennent les charges (caisse, factures FNE, non normalisées), par exercice ; la caisse alimente les charges | ✅ 12/10 — bloc « D'où viennent les charges — exercice N » : venant de la caisse, FNE (zéro, module à venir), non normalisées, saisies, et **les sorties du journal à côté, jamais additionnées**. La page Caisse dit quelle part de ses sorties est reprise en charges. Question du doublon FNE : voir ligne 18 |
| 29 | **Trésorerie** : banques et caisse = l'importé seul ; les règlements entre eux, à titre informatif ; les encaissements et décaissements doivent paraître ; « c'est quoi Crédits des relevés ? » | ✅ 12/10 — vérifié : déjà séparé depuis le 07/10. En-têtes des listes : « N règlements · M lignes du journal — listées, jamais additionnées ». « Trésorerie nette » → **« Net des règlements »** ; « Crédits des relevés » → **« Argent entré sur les comptes »** (la somme de la colonne crédit des relevés importés : ce que la banque a reçu) |
| 30 | **Correspondances** : un bouton « mes prospections passées en devis » ; le commercial met le numéro de devis ; la facture qui suit disparaît de la liste ; le code commercial sur la fiche n'est plus une obligation ; le numéro « C0001 » pour la réception | ✅ 12/10 — `ProspectionsPasseesEnDevis` : numéro enregistré, devis relié (ou au dépôt), factures qui le suivent (devis ou fiche) comptées par `cocher()` avec trace. « C1 », « c 0001 » reconnus comme C0001 (`CommercialDeLaFiche`). Tests `LesCommerciauxCochentLeursFacturesTest` (2), `LaFicheNommeSonCommercialTest` |
| 31 | Deux mails : réunions par département (M. YAPI) ; demande des accès FNE | ✅ 12/10 — rédigés dans la réponse de la séance |
| 32 | **« CA selon les impayés »** : un KPI pour ce que l'état des impayés porte sans que le fichier du CA ne l'ait retrouvé | ✅ 12/10 — `Facture::scopeSelonLesImpayesSeulement` (complément exact du CA vrai : créances de l'état non retrouvées, « IMP- », reprise du classeur). Carte sur l'accueil du gérant et la page CA, **à côté, jamais additionnée**. Test `LeChiffreDAffairesNeCompteQueLesVentesTest` (les deux se complètent au franc près) |
| 33 | « Lieu non précisé » : dire que cela vient des impayés | ✅ 12/10 — sous le nom de chaque ligne sans atelier : « Vient de l'état des impayés … », et une note sous le tableau |
| 34 | **Plus tard — le plan fournisseurs** (précisé le 12/10) | ✅ **12/10 — fait** (voir ci-dessous). Le plan : 1) **Le fichier de suivi des fournisseurs est le fichier de base** : il porte tous les éléments, factures normalisées ou non. 2) Il s'importe **avant ou après** la récupération FNE (scraping) : la correspondance doit tenir **dans les deux sens** (fournisseur + n° de pièce, au noyau de `NumeroDePiece`) — ce qui est déjà là est complété, jamais doublé. 3) Les achats récupérés de la FNE sont **portés au suivi**, comme aux impayés — pas une simple case « réglé » : chaque facture a son règlement, saisi par le bouton **« Régler »** au suivi fournisseur, qui fait le **lettrage** facture ↔ règlement dans l'application. 4) Le scraping récupère **toutes** les pièces émises par un tiers sur la plateforme, **avoirs compris** (montant négatif). 5) Un **KPI des différences** : récupérées de la FNE et absentes du suivi, saisies au suivi et absentes de la FNE. |
|  | *Ce qui a été fait le 12/10 pour la ligne 34* | **Tables** `releves_fne` (un relevé, empreinte sha256 : jamais lu deux fois) et `factures_fne` (unique par n° FNE ; montants signés ; **`exercice` = année de la date** ; `est_avoir` par type/sous-type *refund/avoir/credit* ou TTC négatif, montants alors négatifs ; la clé d'API de l'émetteur que le portail joint est **retirée**). **Rapprochement** `AchatsFne::rapprocher` : même fournisseur (forme réduite du nom), même n° au noyau de `NumeroDePiece` (n° de pièce ou n° de facture d'achat), à défaut même date et même TTC (±1 F) ; **un candidat unique seulement**. Relancé après chaque relevé **et** après chaque dépôt du classeur de suivi (`Executeur`) : les deux sens. **Porter** crée la ligne du suivi (`source_rattachement = fne`, nature « Facture FNE » / « Avoir FNE », reste = TTC). **Régler** (page de la pièce, gérant / responsable de ville / caissier) : un `ReglementFournisseur` numéroté `RGF-…`, lié par `facture_fournisseur_id` — le lettrage —, réglé et reste mis à jour ; refuse de dépasser le reste ; un avoir se règle en négatif. **KPI** de l'écran : récupérées, dont avoirs, rapprochées, FNE absentes du suivi, suivi sans FNE. Tests : `LesFacturesFneDesFournisseursEntrentTest` (12). |
| 35 | Suivi fournisseurs : **plus aucune facture écartée** ; sans date de règlement ni d'échéance, compter les jours depuis la facture ; garder les avoirs | ✅ 12/10 — l'import n'écarte plus la ligne sans date de facture (la date de réception en tient lieu) ; l'« échu » et le filtre « Échues » comptent la pièce sans échéance ni règlement par sa date de facture ; les avoirs (négatifs) entraient déjà. Tests `LeSuiviFournisseurNEcarteAucuneFactureTest`, `LeReferentielFournisseurEntreTest` (règle inversée à la demande) |
| 36 | **Synthèse par site en deux sections** : le CA importé seul, puis l'état des impayés | ✅ 12/10 — `SyntheseParAtelier::impayes` : créances de la période, dont hors CA, encaissé, reste à encaisser, par atelier / ville / lieu non précisé. Le tableau du CA ne montre plus « Encaissé » ni « Trésorerie nette » (les cartes du haut les gardent) ; ses lignes « non précisé » disent « lignes du fichier du CA ». Test `LaSyntheseSepareLeCaEtLesImpayesTest` |
| 37 | `factures:situer` en ligne | ✅ **appliqué par le propriétaire (12/10)** — ne plus le demander |
| 38 | **Synthèse : le code de la fiche dit la ville** (propriétaire, 12/10 : « chaque code renvoie à un lieu précis ») ; **total** | ✅ 12/10 — `LieuDesFiches` relit à l'affichage, sans rien écrire : 1) l'écran des codes ; 2) à défaut, la ville où sont déjà situées ≥ 90 % des factures du même code (≥ 20). Ce qui reste est **nommé par code** à l'écran (« YB : 3 lignes, 900 000 F »). Ligne **Total** aux deux synthèses ; le total est celui du CA de l'entreprise : un lieu absent du tableau paraît dans « Autres lignes du CA ». Les lignes **refusées** par l'import (date absente — ex. FA -5725 —, montant illisible) ne sont dans aucun total : l'écran les dit avec leur montant d'après le fichier. Tests : `LaSyntheseLitLeLieuDansLeCodeDeLaFicheTest` |
| 39 | **Relevé FNE automatique + bouton Actualiser** (propriétaire, 13/10 : « chaque heure… est-ce recommandé ? sinon que proposes-tu » ; « un bouton actualiser ») | ✅ 13/10 — `config/fne.php`, `LanceurDeReleveFne` (verrou, lancement détaché `nohup`/`start /B`), `fne:actualiser` (`Process` synchrone puis `fne:releve-achats`), planifié dans `routes/console.php`. **Recommandation donnée** : horaire aux heures ouvrées, pas 24 h/24. Écran : `wire:poll.5s` jusqu'à l'arrivée du fichier, puis rangement. Le scraper (`achats.js`) relève `listing=received` : **ce que des tiers ont émis au NCC**, avoirs compris ; sans argument il prend le compte du `.env`. L'adresse d'essai de la DGI (`54.247.95.108`) n'est plus l'exemple. |
| 40 | **Fournisseurs : ville qui commande ≠ ville qui reçoit** (propriétaire, 13/10) | ✅ 13/10 — `ville_id` = ville de la colonne SITE (qui a commandé), `recue_par_ville_id` = ville du dépôt si différente ; jamais effacée par un dépôt suivant ; l'alerte « fichier non filtré » ne s'applique plus aux fournisseurs (dit à part : « N facture(s) reçue(s) pour le compte d'une autre ville »). Tests : `UneFactureFournisseurRecuePourUneAutreVilleTest` |
| 41 | **Ne jamais arrondir un montant** (propriétaire, 13/10, avec l'analyse de l'écart de 9 899 F : 101 F d'arrondi + 10 000 F du doublon FA -8730) | ✅ 13/10 — voir l'inventaire ci-dessous |
|  | *Inventaire de la ligne 41* | **Stockage** : 31 colonnes (`charges`, `devis`, `encaissements`, `factures`, `factures_fne`, `factures_fournisseurs`, `mouvements_bancaires`, `mouvements_caisse`, `ouvertures_caisse`, `pieces_bancaires`, `reglements_fournisseur`, `relances_recouvrement`, `soldes_fournisseur`) en `decimal(18,4)` ; quatre décimales parce que le classeur des fournisseurs porte des hors-taxes calculés (82 096,627118644). **Lecture** : `App\Support\Montant::de()` (int si entier, float sinon, chaînes MySQL comprises), `ouNul()`, `nombre()` ; helpers `montant_de()`, `montant_nombre()`, `ae()` ; cast `App\Casts\Montant` ; trait `CompareLesMontants` (« 300000.0000 » n'est pas un changement). **Imports** : tous les `(int) round(…)` retirés (CA, devis, impayés, fournisseurs, balance, règlements, caisse, journal de caisse, relevé bancaire, pièces bancaires, FNE). **Affichage et totaux** : ~500 `(int)` sur des montants/sommes et ~60 `number_format(…, 0)` remplacés. **Types** : `int` → `int|float` sur `Facture::resteAEncaisser`, `Recouvrement::reste/resteDe`, `NatureDeLaCreance`, `ReglementGlobal::repartir` (qui coupait les parts), `ChaineDeSolde`, `AchatsFne::regler`, `SyntheseParAtelier`. **Redépôt sans doublon** : les lignes d'avant sont arrondies au franc ; `Format::aPeuPres()` (±0,5 F) retrouve les pièces fournisseurs et mouvements de caisse sans numéro ; les clés (relevé bancaire, impayés, `PontDesFactures`, banque ↔ règlement) restent calculées au franc **exprès**. **Laissé tel quel** : commissions et objectifs (calculés, non importés), pourcentages, pagination. Tests : `LesMontantsGardentLeursCentimesTest` (8). |

### Le plan du 14/10 — doublons d'import, charges selon la caisse, prospections, objectifs

| # | Demande | État |
|---|---|---|
| 42 | **Doublons d'import** (propriétaire, 14/10) : « vérifie s'il y a un système de doublon et donne-moi la logique ; à l'import on importe tout ; dans la page, un KPI fait la différence (importé / montant correct) ; un tableau derrière un bouton montre les lignes considérées comme doublons, celle écartée ; un bouton les intègre si ce n'en sont pas ». Vérifier aussi les autres imports | ✅ 14/10 — **la logique d'avant** : chaque format retrouvait sa ligne en base par sa clé (CA : n° de facture, puis n° CATTC, puis date + montant + plaque vers l'état ; impayés : empreinte n° + date + plaque + montant ; devis : n° ; caisse : date + sens + montant ±0,5 F + libellé ; journal : la même chose + caisse, pièce, motif, tiers ; relevé : empreinte au franc ; pièces bancaires / règlements fournisseurs : code ; suivi fournisseurs : fournisseur + date + montant ±0,5 F + noyau du n° de pièce) **et la mettait à jour** : une ligne répétée dans le même fichier réécrivait la première et disparaissait (FA -8730, 10 000 F). **Aujourd'hui** : `Format::premiereLibre()` — une ligne de la base ne sert qu'une fois par dépôt ; la retrouver une seconde fois = doublon, gardé dans `doublons_import` (ligne sérialisée, ligne retenue, lot, montant), compteur `Resultat::doublons`. **Intégrer** (`DoublonsDImport::integrer`, gérant / responsable de ville) réécrit la ligne par le même `ecrire()`, clé unique suffixée `#2` (« FA -8730#2 ») ; un redépôt retrouve chaque ligne, l'intégrée comprise. `aPeuPres` : exact (4 décimales) ou arrondi au franc d'une ligne d'avant le 13/10 — plus de fusion de 1 000,20 et 1 000,60. Annuler un dépôt retire ses doublons en attente. **Hors champ, exprès** : balance fournisseurs (une ligne par fournisseur, unique), parc et entrées/sorties (sans montant). Tests `LesDoublonsDImportSontGardesEtSIntegrentTest` (6) |
| 43 | **Charges selon la caisse** : « aucun détail, la carte n'est pas cliquable, pas de tableau ; au tableau un bouton qui met les charges selon la caisse ; la carte cliquée, le détail par catégorie (libellé) » | ✅ 14/10 — `CategorieDeSortie` (mots reconnus, motif puis libellé puis bénéficiaire ; « Achats divers » cède à un libellé précis ; « Versements & transferts » dits non-charges) ; carte cliquable → tableau par catégorie (nombre, montant, part, déjà repris, libellés qui pèsent) ; clic sur une catégorie → ses lignes ; bouton « Charges selon la caisse » / « Charges enregistrées » au tableau. Origines lues sans `(int)`. Carte FNE : les factures relevées au portail (toute l'entreprise, à côté des charges). Tests `LesChargesSeLisentSelonLaCaisseTest` |
| 44 | **Affichage général des prospections** : « une page où tous les commerciaux voient les prospections de tous, pour motiver et éviter de refaire les mêmes » | ✅ 14/10 — `/affichage-general` (commerciaux, responsables, gérant) : classement du mois, prospections transmises ou validées de toute l'entreprise, colonne « Déjà prospecté ? » (client et plaque, tout l'historique), recherche sur tout l'historique. Ni brouillons, ni observations, ni commentaires. Tests `LAffichageGeneralMontreLesProspectionsDeTousTest` |
| 45 | **Objectifs mensuels de l'entreprise** : « plusieurs tranches d'objectif ; les configurer ; le système les applique selon leur période (début, fin) » | ✅ 14/10 — tables `objectifs_entreprise` / `tranches_objectif` ; page Général › « Objectifs mensuels de l'entreprise » (gérant) ; `ObjectifsDeLEntreprise` : l'objectif dont la période couvre le jour, chaque jour = 1/n du mois, portée entreprise / ville / activité (à défaut d'objectif d'ensemble, somme des villes ; à défaut d'objectif sans activité, Mécanique + Sinistre), pas de chevauchement de même portée, tranches croissantes. Carte « Objectif de l'entreprise » au tableau de bord du gérant. Tests `LesObjectifsMensuelsDeLEntrepriseTest` |

| 46 | **Doublons, règle précisée** (15/10) : « si on réimporte les mêmes éléments, on ne les importe pas ; mais lors d'un premier import, on n'écarte rien ; on dit dans un tableau que ces éléments sont supposés doublons à preuve du contraire à cause de tel élément (une colonne), et on demande de choisir par un bouton et de retirer l'autre » | ✅ 15/10 — `Format::traiterLeDoublon()` écrit la ligne répétée (mode intégration, clé `#2`) et la consigne `a_trancher` avec `raison` ; `DoublonsDImport::trancher()` : garder la première / la seconde (l'autre est supprimée, règlement d'import compris ; refus si un règlement saisi, une charge reprise ou un règlement fournisseur l'utilise) / les deux. Statut `retire` : au dépôt suivant la ligne est ignorée. Lignes d'avant (`ecarte`) : « garder les deux » les écrit. Tests `LesDoublonsDImportSontGardesEtSIntegrentTest` (9) |
| 47 | **Accès concernés par les objectifs** (15/10) : case à la création d'un accès, puis un ou tous ; rattrapage dans les accès du Super admin | ✅ 15/10 — table `objectifs_des_acces` (une ligne par accès ; absente = à rattraper), `AccesAuxObjectifs`, composant `x-objectifs-de-l-acces` sur les deux écrans de création, page `super-admin/acces/rattrapage`, carte sur Ma performance, nombre d'accès par objectif. Tests `LesAccesDisentSIlsSontConcernesParLesObjectifsTest` (6) |
| 48 | Page d'erreur : « config » affiché sous le message | ✅ 15/10 — la consigne `config/assistance.php` n'est plus montrée à l'utilisateur ; documentée dans `MISE-A-JOUR-SERVEUR.md` |
| 49 | `node -v` en ligne répète « nodevenv/SCRAPER-PORTAIL-FNE/18/bin/activate: No such file » | ✅ 15/10 — consignes : mettre de côté `~/bin/node`, utiliser `/opt/alt/alt-nodejsXX/root/usr/bin/node`, `FNE_NODE` en chemin complet ; à défaut, créer l'application dans cPanel ; Chromium peut refuser de démarrer en mutualisé → relevé depuis un PC |
| 50 | **Plan spécial en Excel, à part** | ✅ 15/10 — `PLANS-SPECIAUX/PLAN-SPECIAL-14-15-OCTOBRE-2026.xlsx` (statut à liste et couleurs, dates, une ligne vide entre modules, onglet Synthèse) |
| 51 | **Le relevé FNE doit se lancer seul** (18/10) : « le système doit lancer directement le scrapping, en arrière-plan si le bouton est cliqué, et les nouvelles factures se déverser — pas déposer un fichier ; comme Selflow » | ✅ 18/10 — `fne.actif` vrai d'office quand `SCRAPER-PORTAIL-FNE/.env` existe, `fne.node` cherché dans `/opt/alt/alt-nodejs*` ; bannière « relevé automatique en service » ; dépôt à la main replié en secours |
| 52 | **Bouton Voir sur chaque facture FNE** (18/10) : « connaître le détail de chaque facture, le but est de passer les écritures comptables » | ✅ 18/10 — `pilotage.fournisseur-fne-detail` (`/fournisseurs/fne/{facture}`) : KPI HT/TVA/timbre/TTC, en-tête, lignes (`items` ou le plus grand tableau), toutes les données en clair |
| 53 | **Porter ne veut pas dire réglé** (18/10) : l'information doit paraître dans le formulaire du suivi fournisseurs | ✅ 18/10 — `fournisseurs?porter=id` préremplit le formulaire (fournisseur, n°, nature, date, TTC, HT, TVA…), l'enregistrement lie la facture FNE ; montants décimaux (`step="any"`) |
| 54 | **Correspondance par le n° FNE** présent dans certaines lignes importées | ✅ 18/10 — `AchatsFne::rapprocherParLeNumeroFne` : n° FNE (≥ 8 caractères) cherché comme mot dans n° de pièce, n° de facture d'achat, code pièce, BC, FEB, observations… ; un seul porteur, sinon rien |
| 55 | **Les fournisseurs sont des charges** (18/10) : page Charges tableau de bord de toutes les charges, tableau du bas avec filtre de provenance (FNE, importée, saisie), bouton « Charge fournisseur » vers la page Fournisseurs, totaux dans tous les tableaux de bord | ✅ 18/10 — `ChargesFournisseurs` (suivi + FNE pas encore au suivi, une fois chacune ; périmètre atelier → ville → partout) ; page Charges, CA, accueil du gérant, `SyntheseParAtelier` (une requête de plus). ⚠️ pièce payée en espèces **et** reprise de la caisse : deux fois (REPRENDRE-ICI § 5). Comptabilité et trésorerie non touchées (décaissements). Tests `LesFournisseursSontDesChargesTest` (6) — **remplacé le 20/10**, voir ligne 56 |
| 56 | **Toutes les sorties de caisse sont des charges ; les fournisseurs ne font que retracer** (20/10) : « si la caisse fait un règlement fournisseur et qu'on veut savoir, le suivi fournisseur peut nous aider » | ✅ 20/10 — `ChargesDeLaPeriode` (sorties du journal, reprises ou non, + charges saisies non reprises ; nature d'une sortie : libellé de sa reprise, sinon `CategorieDeSortie`) lue par Charges, CA, accueil du gérant, `SyntheseParAtelier` (9 requêtes, test adapté) ; `reglements_fournisseur.mouvement_caisse_id` posé par « Régler ». Reprendre devient « Classer ». ⚠️ Les versements en banque sortis de la caisse comptent aussi — à confirmer. Tests `LesChargesSontLaCaisseEtLesSaisiesTest` (9) |
| 57 | Charges : KPI salaires et autres vides, graphes muets, alors que les données existent | ✅ 20/10 — les cartes et la courbe lisent la caisse ; quatre natures (Achats pièces, Salaires, Fonctionnement, Autres) |
| 58 | Fournisseurs : retirer « Conditions de règlement » ; « Voir » → « Détails » | ✅ 20/10 — page et route retirées, liens retirés ; les fiches restent (échéances), l'import aussi ; 8 tests d'écran retirés |
| 59 | Porter : champs préremplis en premier et non modifiables ; formulaire du suivi trop chargé | ✅ 20/10 — bloc « Repris de la facture FNE — non modifiable », relu dans la FNE à l'enregistrement (`prendreLaFactureFne`), pièce portée verrouillée (`champsVerrouilles`) ; saisie : fournisseur, n°, date, TTC, réglé, échéance, mode, ville, atelier, immatriculation, observations |
| 60 | Balance : l'importée **et** celle que le système produit, comme la balance âgée | ✅ 20/10 — `BalanceDesFournisseurs`, onglet « Balance produite par le système (âgée) » : non échu + tranches `Recouvrement::TRANCHES`, solde importé en regard (clé du nom), écart |
| 61 | Fournisseurs : KPI des totaux normalisés | ✅ 20/10 — FNE reçues de l'année, au suivi, à porter ; suivi normalisé / non normalisé ; « dont par la caisse » |
| 62 | Accueil du gérant : nombres qui débordent | ✅ 20/10 — `minmax(250px)` : les cartes de trop passent à la ligne |
| 63 | Objectifs : pour les employés concernés, vérifiés par mois | ✅ 20/10 — `AccesAuxObjectifs::suiviDesConcernes`, carte « Objectifs du mois — employés concernés » avec choix du mois ; réalisé propre à l'employé (commercial → ses factures, sinon atelier, sinon ville) |
| 64 | Trésorerie : graphique vide ; l'importé doit compter dans encaissements et décaissements | ✅ 20/10 — `TresorerieReelle` (journal + relevés + saisies ; règlements importés à côté), courbe, listes avec relevés bancaires. Tests `LaTresorerieLitLImporteTest` (2) |
| 65 | Mettre à jour les plans et les guides ; « fournisseurs » ne doit plus être dans la liste de ce qui reste | ✅ 20/10 — REPRENDRE-ICI §§ 3-5, GUIDE-COMPLET, `PLANS-SPECIAUX/PLAN-SPECIAL-16-20-OCTOBRE-2026.xlsx` |

### Le plan du 22/10 — fournisseurs, charges par source, rôles

Demandé le 22/10 (deux messages vocaux retranscrits, et le texte). Branche `claude/compassionate-galileo-tly6ai`.
Poussée puis **fusionnée dans `main`**, sur les deux dépôts ; le `main` du second dépôt portait le
commit de `PRESENTATION-360.md` (21/10), fusionné au passage. La suite de tests n'a pas pu tourner
dans le conteneur (Composer refusé par le réseau sur `api.github.com`) — la lancer sur le poste.

| # | Demande | État |
|---|---|---|
| 66 | Fournisseurs : « Factures reçues (2) » et « À qui nous devons le plus » sont **chacun un bouton**, un seul tableau qui change, pas deux tableaux | ✅ 22/10 — état `vueTableau`, action `montrer` |
| 67 | « C'est la page des fournisseurs : on doit y avoir **toutes** les factures fournisseurs — suivies ou pas, venant de la FNE ou pas » | ✅ 22/10 — `$detail` = union paginée (pièces du suivi + factures FNE de l'année sans ligne au suivi), relue dans ses modèles ; état « Toutes » par défaut ; filtre « Suivi et FNE / Suivi seul / FNE pas encore au suivi ». Une FNE hors suivi ne dit ni règlement ni ville : elle n'entre que sous « Toutes », paraît dans chaque périmètre, et « Porter » / « Détails » sur sa ligne |
| 68 | Formulaire de la pièce : retirer **Mois, Code pièce, Résultat indicatif** ; « tous les autres champs des autres sections peuvent rester » | ✅ 22/10 — les précisions du classeur reviennent, repliées, sans ces trois champs (ni à l'état ni à l'enregistrement ; les colonnes restent en base, reprises du classeur). Nature et Imputation reviennent aussi. Pour une FNE portée, HT, TVA et n° FA restent ceux de la pièce certifiée |
| 69 | Charges : la caisse (les décaissements sont les charges) **partagée par le libellé** en **charges administratives** (paiements, salaires, transport, tout ce qui n'est pas un fournisseur) et **charges fournisseurs** (mécanique, sinistre, achat de pièces, tout ce qui remonte aux travaux) ; garder le KPI de la caisse, les deux montants dessous | ✅ 22/10 — `CategorieDeSortie::volet` : fournisseurs = Achats pièces, Main-d'œuvre & sous-traitance (+ mots TRAVAUX, MECANIQUE, SINISTRE, CARROSSERIE), Règlements fournisseurs, Achats divers ; le reste (et « Autres ») est administratif. Carte « Charges selon la caisse » avec ses deux lignes |
| 70 | Suivi fournisseurs importé tel quel (années, sans arrondi) au tableau initial puis à l'année ; **KPI du suivi** selon la période et le filtre ; **KPI de la FNE** ; la banque aussi ; **sans lettrage pour l'instant** | ✅ 22/10 — l'import l'était déjà (centimes depuis le 13/10, tableau initial). `ChargesParSource` : cartes Suivi fournisseurs, Factures FNE (toutes, au suivi ou non), Banque (débits des relevés), **à côté, jamais additionnées** — le total des charges reste caisse + saisies. Le rapprochement FNE ↔ suivi par numéro reste tel quel : il ne relie que ce qui se ressemble, et le propriétaire a constaté que les numéros ne collent pas |
| 71 | Page FNE : filtres **tiers (fournisseur), n° FNE, date, montant de A à B** | ✅ 22/10 — six champs instantanés + « Effacer les filtres », nombre et total TTC de la liste filtrée |
| 72 | Accueil du gérant : **un gros KPI Charges** qui départage par source, comme la synthèse par site pour le CA | ✅ 22/10 — carte « Charges — synthèse par source » : charges retenues (caisse + saisies) en grand, tableau caisse (dont administratif / fournisseurs), saisies, banque, FNE, suivi — ces trois-là « à côté, non additionné » |
| 73 | **Rôle TRÉSORERIE** : accès à tout ce qui concerne la trésorerie, uniquement | ✅ 22/10 — rôle défini dans `CatalogueDesPages::ROLES_PREDEFINIS` : Trésorerie, Caisse (et par véhicule), Banques ; menu réduit à cela, atterrissage sur la trésorerie, périmètre = la ville du compte (ou toutes). Se choisit à la création d'un accès (gérant, Super admin) ; le rôle Spatie de l'entreprise se crée au premier accès |
| 74 | Super admin, **page Maintenance** : configurer un rôle — nom, sections et pages cochées — et **Modifier** | ✅ 22/10 — section « Rôles et pages » (composant `superadmin.roles-configures`), table `roles_configures` (migration additive `2026_10_22_000001`). Un rôle configuré **lit** ses pages, il n'écrit rien : les actions d'écriture vérifient toujours les rôles du métier. Le middleware `role:` passe par `RoleOuPagesOuvertes` (Spatie d'abord pour les rôles du métier, puis les pages cochées) |
| 75 | « Mettre tous les fichiers .md à jour » | ✅ 22/10 — REPRENDRE-ICI, ETAT-DES-LIEUX, PRESENTATION-360 (rôles, écrans, § 7.3 bis charges par source, fournisseurs, état du projet), ARCHITECTURE (rôles configurés), MISE-A-JOUR-SERVEUR (mise à jour du 22/10), ACCES_COMPTES, ENVIRONNEMENT-DE-DEV, SCRAPER-PORTAIL-FNE/GUIDE-COMPLET |

### Le plan du 23/10 — « Autres », charges revues, charges fournisseurs

Demandé le 23/10 (message vocal retranscrit). Même branche, fusionnée dans `main`, poussée sur les deux
dépôts. Aucune migration.

| # | Demande | État |
|---|---|---|
| 76 | Tableau de bord et tout KPI : « Autres » expliqué par une ligne, et « ⋯ » vers ses lignes | ✅ 23/10 — `x-kpi-card` (`autres`, `autres-lien`, `autres-action`) ; texte propre à chaque carte (accueil du gérant, Charges, CA, Trésorerie), sinon le texte général |
| 77 | Résultat net : un « + » devant mécanique et sinistre, qui s'additionnent | ✅ 23/10 — `signes` ; aussi sur les nets de trésorerie |
| 78 | Tableau des charges, provenances : *Venant de la FNE · Décaissement de caisse (journal de caisse) · Saisie dans l'application · Suivi fournisseur initial (importé) · Suivi fournisseur* (toutes les lignes du suivi, importées et saisies) | ✅ 23/10 — `ChargesFournisseurs::PROVENANCES`, les trois du suivi « à côté » ; le sélecteur de genre retiré de l'écran |
| 79 | « Les vraies charges devraient être le suivi fournisseurs ; pour l'instant, la caisse » | ⏸ noté — rien de changé |
| 80 | Banque : retenir un débit seulement si le libellé dit un fournisseur ou une charge | ✅ 23/10 — `ChargesParSource::debitEstUneCharge` ; les autres montrés « non retenus » |
| 81 | Versements et transferts : pas des charges ; ils restent, avec un mot | ✅ 23/10 — `ChargesDeLaPeriode::pasDesCharges()` les écarte de tout total (tableau et synthèse compris) ; carte et catégories disent « non comptés » |
| 82 | Retirer « Fournisseurs » du menu des indicateurs ; on y va par les Charges | ✅ 23/10 — aussi du menu de la comptabilité |
| 83 | Retirer la section « Classer des sorties de caisse », son tableau et son filtre | ✅ 23/10 — retirée de l'écran ; les actions restent pour la refonte annoncée |
| 84 | Sorties par catégorie : « 115 000 F à 0 % n'est pas possible » | ✅ 23/10 — deux décimales sous 0,1 %, « < 0,01 % » en dessous |
| 85 | « Fournisseurs » → **Charges fournisseurs** ; « + Ajouter une pièce » aussi sur la page Charges | ✅ 23/10 — `?ajouter=1` ouvre le formulaire |
| 86 | Ajouter une pièce : un champ pour **choisir la facture FNE** (recherche), qui reporte ses informations comme « Porter » ; un bouton **Saisir** qui ouvre les champs | ✅ 23/10 — `modeSaisie`, `fneChoisie`, `x-select-cherchable` |
| 87 | Retirer « Relancer le rapprochement » (aucun moyen de rapprocher) | ✅ 23/10 |
| 88 | Tableau initial : San-Pédro chez Abidjan et l'inverse — commandé pour l'un, reçu par l'autre ; « retrouver la logique » | ✅ 23/10 — encart, et « commandée pour … · reçue par … » sur la ligne (la règle est tenue depuis le 13/10 : `recue_par_ville_id`) |
| 89 | Liste des fournisseurs : tous les émetteurs FNE d'office ; les autres noms à vérifier, et à accepter | ✅ 23/10 — statut Connu — FNE / Accepté / À vérifier, émetteur proche proposé, bouton Accepter (pose la fiche et son code) |
| 90 | **Pas de logiciel comptable** : tout vient du logiciel d'atelier ; rectifier partout | ✅ 23/10 — écrans, code, commentaires, documents |
| 91 | **Grand livre fournisseur**, comme l'extrait de compte ; recherche d'un tiers par son nom (balance et grand livre) | ✅ 23/10 — `GrandLivreFournisseur`, page `fournisseurs/grand-livre` ; la balance cherchait déjà par nom, elle mène au grand livre |
| 92 | Page des **décaissements fournisseurs de la caisse**, bouton **Suivre**, **lettrage** caisse ↔ suivi cliquable des deux côtés | ✅ 23/10 — `fournisseurs/decaissements` ; « Suivre » crée la pièce réglée par la sortie (`AchatsFne::regler`, `mouvement_caisse_id`) |
| 93 | Notifications au gestionnaire des fournisseurs (décaissements, factures FNE) | ⏸ attend le rôle, que le propriétaire créera |
| 94 | État des impayés : saisir un **avoir** en négatif — « si c'est déjà le cas, dis-le » | ✅ 23/10 — **ce n'était pas possible** (entier ≥ 1) ; montant négatif accepté, centimes compris, `est_avoir`, pas de règlement sur un avoir |
| 95 | Mettre tous les `.md` à jour | ✅ 23/10 |
| 96 | Avoir : « dans quel champ on le met ? » | ✅ 23/10 — répondu : le champ **montantTTC** du formulaire de l'état des impayés, en négatif (« -150000 ») ; le champ porte l'indication « négatif = avoir » |
| 97 | Commerciaux : même sans objectif atteint, montrer ce qu'ils ont fait et le pourcentage réalisé | ✅ 23/10 — page Commerciaux : « hors tranche » dit le CA du mois et la part du seuil d'entrée du barème ; accueil du gérant, objectifs du mois : « x % réalisé » par tranche et en tête de l'avancement (la page en avait déjà le taux, Ma performance aussi) |
| 99 | Maintenance › Rôles et pages : « même les rôles déjà créés doivent figurer, avec ce qu'ils contiennent » | ✅ 23/10 — tableau « Rôles du métier — définis dans le code » : pages ouvertes par section et autres écrans, **lus dans les routes** (`CatalogueDesPages::rolesDuMetier`), nombre d'accès ; non modifiables ici |
| 100 | Incident « Class Modules\Noyau\Entreprises\Support\Site not found » (`ChoixDeVille.php:127`, 23/09) : vérifier | ✅ 23/10 — **déjà corrigé le 07/10** (l'import `Modeles\Site` manquait) ; la panne restait dans la liste des incidents : ajoutée aux pannes connues réglées (`JournalDesIncidents::CORRIGES`), elle la quitte |
| 101 | Super admin › Codes : un code déjà déclaré s'affichait encore en haut, « sans titulaire » | ✅ 23/10 — le bloc du haut ne montre plus que les codes que personne n'a nommés (il prenait tous les codes sans compte, déclarés compris) |
| 102 | Rôles du métier : « ajoute le bouton Modifier pour pouvoir modifier » | ✅ 23/10 — Modifier (sauf Super admin) : les pages cochées remplacent, pour les seules pages du catalogue, ce que disent les routes — cocher ouvre, décocher ferme, à l'adresse (`RoleOuPagesOuvertes`, `decisionDuMetier`) comme au menu (pages retirées, « Pages ajoutées ») ; ses autres écrans et ses droits d'écriture ne changent pas ; **Rétablir** revient au code. Stocké dans `roles_configures` sous le nom du rôle, sans migration |
| 103 | Créer un rôle : « toutes les sections et pages ne sont pas complètes ; tout doit être là » | ✅ 23/10 — catalogue complet : Tableau de bord, **Saisie**, **Commercial**, Indicateurs, **Recouvrement** (10 pages), **Import** (5), **Comptabilité** (3), Trésorerie, Charges, Fournisseurs, **Général** (accès, annuaire, paramètres, barème, objectifs). Hors catalogue : la plateforme et les écrans communs. `AccesRecouvrement` et `AccesImport` lisent les pages cochées (`CatalogueDesPages::pagesDuModule`) ; les modules déclarent leur règle au catalogue au démarrage (`declarerUnModuleAPages`), le Noyau ne dépend d'eux en rien. Un rôle configuré fait dans une page ce que la règle de l'écran permet ; les gestes réservés à un rôle du métier le restent |
| 98 | Fichier d'import des tâches de la semaine (modèle `modele-import-taches`) | ✅ 23/10 — produit hors du dépôt, livré dans la conversation : projet « SOLUTIONS DIGITAL », domaine « Informatique, Developpement Web », assigné AGNIMEL MELEDJE ABRAHAM |
| 104 | Mettre tous les `.md` à jour ; donner l'état des lieux de L'Artisan | ✅ 26/10 — `.md` à jour ; état des lieux donné dans la conversation |
| 105 | Rapprochement suivi ↔ FNE par le n° FNE porté au « numéro de pièce », automatique ; une colonne aux deux endroits (rapproché ou non, d'un signe, lien vers l'autre) ; filtre rapproché / non rapproché | ✅ 26/10 — le rapprochement existait (`AchatsFne::rapprocher`, au relevé et après l'import du suivi) ; colonnes ✔/✘ + liens (charges fournisseurs ↔ page FNE) et filtres des deux côtés |
| 106 | « Le fichier du suivi fournisseurs compte comme charge de l'application » ; les autres sources restent comme elles sont | ✅ 26/10 — choix « le suivi remplace la caisse fournisseurs » : charges = caisse administrative + saisies + suivi ; caisse fournisseurs, versements, FNE et banque affichés sans compter |
| 107 | Maintenance : habilitations de **suppression** et de **modification** à des rôles ou à des comptes précis ; les boutons n'apparaissent que chez eux | ✅ 26/10 — section « Habilitations » (`superadmin.habilitations`), table `habilitations_actions`, règle `HabilitationsDActions` (code par défaut, accord/retrait par rôle, compte précis prioritaire, gérant inamovible) ; branchée sur l'état des impayés (Modifier, Supprimer, page détail) et la pièce fournisseur (Modifier, **Supprimer** neuf) |
| 108 | « Troy cash » : ne pas montrer les erreurs 500 à l'utilisateur, seulement à l'admin | ✅ 26/10 — expliqué : c'est *try / catch* ; en place depuis septembre (`bootstrap/app.php` : page de panne + référence `ERR-…`, détail au Super admin / fondateur, journal et incidents de la Maintenance). Recommandé en plus : `APP_DEBUG=false` dans l'`.env` de production |
| 109 | Commerciaux : affecter à chaque commercial un ou plusieurs clients (dont ses prospectés) ; une page où il voit ses clients et fait ses relances, comme le recouvrement | ✅ 26/10 — Portefeuilles clients + Mes clients (voir § 4) |
| 110 | FNE : le relevé n'a pris que deux années, « il faut toutes les années » | ✅ 26/10 — le relevé interrogeait déjà depuis 2023 et le portail ne rend que 2025-2026 ; borne au 01/01/2020, la page dit la plus ancienne facture reçue. **Au propriétaire** : `ACHATS_DEPUIS=2020-01-01` dans l'`.env` du scraper |
| 111 | Accueil du gérant : le graphique « Flux de trésorerie » est toujours vide | ✅ 26/10 — lit `TresorerieReelle` (journal, relevés, saisies) |
| 112 | Maintenance › Habilitations : « le style n'y est pas » | ✅ 26/10 — champs `x-champ`, libellés au-dessus |
| 113 | « Actualiser depuis la FNE » : 503 sur tout le site pendant plus de 10 minutes, puis « relevé pas arrivé » (`laravel.log` joint, rien le 26/10) | ✅ 26/10 — cause : Chromium lancé par le processus web, sur le même compte d'hébergement. Le bouton dépose une demande, la tâche planifiée la sert chaque minute (`fne:actualiser --si-demande`), en `nice -n 19`, navigateur allégé (images, polices, médias bloqués, tas JS borné) |
| 114 | Portail FNE : « Personnaliser » n'a pas de bouton de confirmation ; toutes les années | ✅ 26/10 — plage en deux clics (début, fin). La page dit : interrogé depuis le 01/01/2023, plus ancienne facture **08/09/2025** — rien d'antérieur au portail |
| 115 | « AUJOURD&#039;HUI » sur les cartes | ✅ 27/10 — double échappement des attributs de composant ; `texte_d_attribut()` dans kpi-card, champ, carte-section, titre-ecran, table-vide, a-venir, select-cherchable |
| 116 | Import du relevé bancaire tenu à la main (AFG) : « il manque Libellé de l'opération », « Le champ banque est obligatoire » | ✅ 27/10 — « Description » acceptée ; la banque repart avec « Importer quand même » ; dates en lettres |
| 117 | **Urgent** — page Fusion / correction des clients de l'état des impayés, attribuable depuis le Super admin | ✅ 27/10 — voir § 4 ; attribution par Maintenance › Habilitations |
| 118 | Avoir : bouton dédié, client → factures → montant (≤ factures choisies), « − » visible non saisi, commentaire ; diminue la créance | ✅ 27/10 |
| 119 | Imports banque (BGFI 2023 / 2025 / 2026, AFG) et caisse : « on ne doit plus avoir de problème » | ✅ 27/10 — relevé tenu à la main seul proposé ; formats frères reconnus ; noms des caisses par leurs colonnes. À vérifier en ligne au prochain dépôt |
| 120 | Avoir : clients = ceux des impayés ; n° d'avoir non modifiable | ✅ 27/10 |
| 121 | Affectations : tous les clients, qui a prospecté, affecter à qui l'on veut | ✅ 27/10 — *Tous les clients* sur Portefeuilles clients |
| 122 | Module Écritures comptables : paramétrer les numéros de compte, la configuration | ✅ 27/10 pour le paramétrage ; ⏳ génération et export des écritures (format à confirmer) |
| 123 | Relevé FNE en production : marche à suivre point par point | ✅ 27/10 — en service (piège : `.env` du relevé doublé par le modèle) ; mot de passe à changer ; gestion-dev à éteindre ; `flock` sur les `queue:work` |
| 124 | Données 2023 importées visibles dans les KPI de 2026 (page Banques) ; « le système doit bien ranger » | ✅ 27/10 — année propre aux pages Banques et Caisse ; solde annoncé borné à la période |
| 125 | Page Banques : « le tableau est vide, on ne retrouve pas les lignes » du relevé | ✅ 27/10 — tableau *Opérations du relevé* (par défaut) à côté de *Règlements* |
| 126 | AFG août importé : montants non conformes | ✅ 27/10 — « SOLDE DE CLOTURE » n'est plus une opération ; fichier descendant reconnu (rang retourné). **Annuler et redéposer les extraits AFG déjà importés** |
| 127 | Banques : KPI sur l'importé — entré, sorti, ce qui reste, solde du mois et de l'année précédents | ✅ 27/10 — bloc « Le relevé importé » en tête de la page, avec contrôle de la chaîne |
| 128 | Maintenance : choisir quelle banque vider, comme pour les fichiers | ✅ 27/10 — une case par banque sous « Relevés bancaires » ; la banque reste déclarée |
| 129 | FSF 2023 à 2026 pris pour « Banque — pièces du logiciel d'atelier » ; nommer clairement le type | ✅ 27/10 — « FOURNISSEUR/ BENEFICIAIRE » et « HT » reconnus ; pièces bancaires exigent aussi « MONTANT PIECE » ; type renommé « Fichier suivi fournisseurs (FSF) » |
| 130 | Charges fournisseurs : les lignes du suivi rapprochées de la FNE en vert | ✅ 27/10 — fond vert clair et liseré vert à gauche, la colonne « Détail » collée comprise |

#### 15. Lettrage et rapprochement — comment ils se font, réellement (07/10)

**Trois liens différents, à ne pas confondre.**

1. **Facture ↔ règlement (le lettrage).** Il **n'est pas calculé** : il vient de la **même ligne
   de l'état des impayés**. Chaque ligne de ce classeur porte la facture (numéro, date d'édition,
   immatriculation, montant TTC) **et** ce qui a été réglé dessus (« Montant réglé », « Date de
   règlement », « Mode de règlement »). L'import écrit la facture, puis un règlement **rattaché à
   elle** (`encaissements.facture_id`), daté du règlement — ou de la facture si le fichier ne dit
   pas la date —, avec un moyen lu dans le mode (« CHQ… » → Chèque, « VIR » → Virement, « ESP » →
   Espèces, sinon « Non précisé »). Le reste à payer est donc toujours **montant − règlements de
   cette facture**. Le **CATTC** (fichier du CA) ne porte **aucun** règlement : une facture qui n'y
   figure que là paraît due en entier, jusqu'à ce que l'état des impayés — ou une saisie au
   recouvrement, à la caisse, aux impayés — lui rattache un règlement. Depuis le 07/10, une
   facture du CATTC et sa ligne de l'état ne font qu'une (même date, montant et plaque, voir § 5).
2. **CA ↔ impayés (l'écran « Rapprochement CA / impayés »)**. Il répond à « cette facture du CA
   est-elle suivie en créance ? », par **plaque + montant** (`EtatDesImpayes::clePont()`), année
   par année. C'est une vue, il ne lie rien.
3. **Règlements ↔ banque ou caisse (la trésorerie, depuis le 07/10)**. Il ne rapproche **pas** des
   factures : il rapproche des **règlements** (ceux du point 1, et ceux saisis à la main) avec les
   **opérations du relevé bancaire** (crédits) ou les **entrées du journal de caisse**. Règle :
   **même montant au franc près**, et une **date proche** — de 3 jours avant à 10 jours après le
   règlement pour la banque (un chèque remis le 2 n'est crédité que quelques jours plus tard),
   3 jours de part et d'autre pour la caisse ; chaque opération ne sert qu'une fois, la date la
   plus proche l'emporte. Côté banque : les règlements par chèque ou virement **et** ceux dont le
   moyen n'est pas dit ; côté caisse : les règlements en espèces. **Ni le numéro de facture ni le
   nom du client n'entrent dans la règle** : un relevé bancaire ne porte ni l'un ni l'autre de
   façon fiable (« VIR.RECU AXA COTE D IVOIRE » ne dit pas quelle facture AXA règle, et un
   virement règle souvent plusieurs factures). La colonne F du classeur de la caissière
   (contrepartie : AXA, NSIA…) pourra resserrer la règle — même montant **et** même assureur —
   quand ses noms seront alignés sur ceux des tiers.

#### 17. « Lieu non précisé » et l'activité — fait le 07/10

**Pourquoi la ligne existe.** L'import situe une facture **au moment du dépôt** : par la colonne
SITE, ou par le code à deux lettres de sa fiche (« FR-KZN° 010669 » → KZ). Deux cas restent sans
lieu : (1) une facture déposée **avant** que son code ait reçu une ville sur l'écran des codes —
rien ne la reprenait ensuite, c'est le « tableau en retard » ; (2) une facture venue de **l'état
des impayés**, qui n'a pas de fiche (42 % de ses lignes n'ont pas de SITE, aucune ne porte de
code) : elle ne se situe que lorsque le CATTC la reconnaît (§ 5) et lui apporte sa fiche.

- **`php artisan factures:situer`** (constat ; `--appliquer` pour écrire) reprend le cas (1) :
  par la fiche du parc au même numéro, puis par le devis de la même fiche, puis par le code. Elle
  dit combien restent sans lieu, et combien parce qu'elles n'ont pas de fiche du tout. Écrit en
  base sans passer par le modèle, comme `factures:poser-la-ville`.
- **L'activité vient du devis** de la même fiche, à l'import du CA comme dans la commande ; le
  motif de la fiche ne vient qu'après, « Mécanique » en dernier recours.
- **Les autres tableaux** lisent par les mêmes règles de périmètre depuis le § 2 (atelier, sinon
  ville, sinon la ligne paraît) : ils seront à jour en même temps que les factures. Sur la
  capture, « Abidjan — Site 2 » à 0 F et tout sous « Site 1 » vient du même retard : les factures
  du CA prennent l'atelier que dit leur code, et `factures:situer` corrigera ce qui l'attend.
- Tests : `LesFacturesSansLieuSeSituentTest`.

### Le plan du 28/10 — trois pannes, la correction au recouvrement, le recouvrement des commerciaux

| # | Demande du propriétaire | Fait |
|---|---|---|
| 108 | Panne `GET /devis/4010` (12/10) — `PisteDeLaFiche` introuvable | ✅ espace de noms corrigé dans `devis-detail` ; `LeDetailDuDevisSOuvreAvecSaFicheTest` ; aucune autre classe introuvable dans les modules (balayage des `use`) |
| 109 | Pannes de la page fusion / correction (28/10, 09:37 et 09:50) — `count()` sur `null` | ✅ `reset()` Volt remplacé par des affectations, cases relues par `lesCochees()` ; test qui rejoue la séquence |
| 110 | « La fusion reste dans l'état des impayés avec sa logique ; la correction part dans le recouvrement, sur ses données, avec sa logique initiale » (rectifié par le propriétaire le 28/10) | ✅ `impayes-fusion` (fusion seule) ; `recouvrement.correction` + `CorrectionDesTiers` ; habilitation `tiers_recouvrement.corriger` (gérant seul — confirmé) |
| 111 | « Les commerciaux affectés à un client doivent voir ses impayés : tableau de bord, saisie (relance seule), balance âgée, extrait, courtiers — uniquement leurs clients » | ✅ `AccesRecouvrement::PAGES_DU_COMMERCIAL`, `PerimetreCommercialDuRecouvrement` ; saisie sans encaissement ni tiers ; exports bornés |
| 112 | « Au tableau où un client a quelqu'un qui le suit, un bouton vers ses pages ; Relancer ouvre la saisie sur la relance » | ✅ Mes clients et Portefeuilles clients : Impayés, Recouvrement, Relancer (`/recouvrement?relance=…`) ; Relancer aussi au tableau de bord du recouvrement |

### Le plan du 29/10 — portefeuilles en trois boutons, pages des commerciaux

| # | Demande du propriétaire | Fait |
|---|---|---|
| 113 | « Au lieu de ces trois tableaux les uns à la suite des autres, trois boutons cliquables qui changent le tableau » (Portefeuilles clients) | ✅ boutons *Tous les clients* / *Relances récentes de l'équipe* / *Clients suivis*, `?vue=` |
| 114 | « Par défaut, commerciaux, responsables commerciaux, responsables de site : Portefeuilles clients, Correspondances (et mes correspondances), Suivi des correspondances » | ✅ routes ouvertes, cochées d'office au catalogue ; commercial en lecture sur les portefeuilles et le suivi |

### Le plan du 02/11 — fusion et correction des deux côtés

| # | Demande du propriétaire | Fait |
|---|---|---|
| 115 | « Vérifie si la fusion supprime le nom de départ : normalement, c'est la correction qui doit faire ça » | ✅ vérifié (c'était la fusion) ; inversé : la correction efface (`EffacerUnNomDeClient`), la fusion ne supprime rien |
| 116 | « Ajoute les deux des deux côtés : fusion et correction, au niveau des impayés et du recouvrement » | ✅ deux sections sur `impayes-fusion` et sur `recouvrement.fusion-correction` |

### Hors chantier, toujours en attente

- **Les avoirs : tranché le 02/10 par le propriétaire, l'environnement est prêt, le dépôt
  reste à refaire.** Les deux questions du 01/10 sont répondues par son dépouillement du
  classeur : on accepte les montants négatifs, on les garde en négatif, et le **signe décide,
  jamais le texte**. La règle vit dans `NatureDeLaCreance` et dans
  `tests/Unit/TroisNaturesDeNegatifNeSeConfondentPasTest.php`.

  **Ce qui reste à faire, et qui n'est pas de mon ressort : redéposer le fichier des impayés.**
  Les 43 lignes refusées sont toujours dans `lignes_rejetees_import`, avec toutes leurs valeurs
  — rien n'est perdu, mais rien n'entre tout seul. La structure les accepte désormais ; il faut
  un nouveau dépôt pour qu'elles deviennent des factures. C'est un geste du propriétaire, sur
  une base qui porte des écritures réelles.

  **Deux points restent ouverts, et aucun ne bloque le dépôt :**

  1. Quand le logiciel sort un avoir, **sort-il aussi la facture d'origine corrigée** ? Si oui,
     prendre les deux compterait la correction deux fois. *Mesuré : sur les 43 lignes négatives
     refusées, 4 seulement ont une facture positive de même numéro en base.* À vérifier sur le
     prochain dépôt plutôt qu'en théorie — les doublons se verront.
  2. Les **47 lignes « facture d'avoir à établir »** sont des avoirs *annoncés*, pas écrits.
     Leur reste est déjà à zéro. Si le logiciel les sort un jour en négatif, elles entreront
     comme les autres ; d'ici là, elles restent des créances ordinaires et c'est voulu.

- **L'écart de 652 917 F du serveur n'est pas expliqué, et la piste est comptée.** L'écran de
  caisse en ligne annonce **2 603 mouvements** là où `ETAT_Caisse-ABIDJAN DU 170326 AU
  250926.xlsx` en porte **2 070** : **533 de trop**. C'est la première chose à regarder, et elle
  n'a rien à voir avec l'arithmétique du solde. La base locale ne contient pas ce fichier — elle
  n'a que le classeur tenu à la main —, donc rien ne se mesure d'ici.

  Le bloc « Les classeurs de cette période » a été posé sur `/caisse` pour cela : il nomme chaque
  chaîne avec son **fichier déposé**, son nombre de lignes et son écart, et n'apparaît que s'il y
  en a plus d'une. Un coup d'œil en ligne dira si deux classeurs se mélangent.

- **Les dates mal lues à l'import du classeur de caisse.** Mesuré le 02/10 : une ligne du
  feuillet « DEC 25 » porte le **31/12/1899** (le zéro d'Excel), une du feuillet « JANV 26 » le
  **15/10/2026**. Le solde n'en dépend plus — il suit l'ordre du fichier —, mais ces lignes
  restent mal datées en base, donc mal classées dans un filtre de période. Défaut distinct, non
  corrigé.

- **Le tableau de bord du gérant interroge atelier par atelier, et c'est le dernier gros poste
  mesuré en local.** Après les corrections du 02/10, un changement de filtre coûte 22 requêtes
  sur `/tresorerie`, 16 sur `/caisse`, 12 sur `/banques`, 10 sur `/impayes` — et **30 sur
  l'accueil du gérant**, qui est pourtant l'écran le plus vu. La cause est nommée : son tableau
  par atelier fait six agrégats (`select … where site_id = ?`) **par atelier**, donc trente pour
  cinq ateliers, et le compte grandit avec l'entreprise.

  **Rien n'a été changé là**, et volontairement : ce sont des montants, un `group by site_id`
  les réécrirait tous d'un coup, et la journée a déjà réécrit six courbes. Le chemin est celui
  qui a marché aujourd'hui — un test qui compare chiffre par chiffre à la boucle d'avant, puis
  la réécriture. À prendre en tête de la prochaine séance.

  ✅ **Fait le 07/10**, par ce chemin-là. `SyntheseParAtelier::calculer()` porte le tableau :
  un `group by site_id` par table, et les charges (`type_operation = 'Charges'`) partagent
  la requête des sorties en `sum(case …)` — **cinq requêtes quel que soit le nombre
  d'ateliers**, aucune s'il n'y en a pas. Mesuré par un rendu Livewire, cinq ateliers, un
  changement du filtre activité : **48 requêtes avant, 23 après**. Le « 30 » du 02/10 venait
  de la base locale du propriétaire, le 48 de la base de test : les deux mesures ne sont pas
  faites dans les mêmes conditions et ne se comparent pas entre elles — seul l'écart avant /
  après, mesuré dans les mêmes, fait foi. **À remesurer sur la base locale.**

  `tests/Feature/LaSyntheseParAtelierCoutCinqRequetesTest.php` garde la boucle d'avant mot
  pour mot et la compare à la nouvelle sur quatre ateliers dont un vide : avoir négatif,
  lignes sans atelier, lignes hors plage d'un jour, charges et autres sorties, filtres
  activité et commercial seuls et ensemble, liste de commerciaux vide. Une mutation (les
  charges prenant toute la table) fait tomber trois des six tests : il sait échouer.

  `LeTauxDeTransformationDuTableauDeBordTest` reconnaissait la requête des taux à son
  `site_id in (…)`, en notant que le tableau par atelier interrogeait « atelier par atelier » :
  ce n'est plus vrai, son filtre écarte désormais `group by "site_id"`. L'assertion — une
  seule requête pour les trois taux — est inchangée.

  Suite complète dans le conteneur : 1 094 tests, 1 081 au vert, 13 échecs présents à
  l'identique sur `main` sans ce changement (`PLAN/` absent, pas de `.env`).

  **Le bloc suivant sur cet écran : `topCommerciaux`**, une somme de factures par commercial
  actif. Non mesuré, non touché.

  Deux constats faits en l'écrivant. **`charges.site_id` est NOT NULL** : une sortie a
  toujours un atelier, contrairement aux factures, encaissements et devis. Et **une borne
  passée en texte exclut son dernier jour** — `'2026-03-20'` est plus petit que
  `2026-03-20 00:00:00` stocké ; l'écran n'y est pas exposé, `PeriodeCalculateur::plage()`
  rend des `Carbon`, mais un test qui passe des chaînes se trompe sans le dire.

- **La lenteur en ligne n'est pas expliquée, et il manque une mesure que seul le serveur peut
  donner.** Le 01/10 j'ai attribué la lenteur du serveur à Telescope ; c'était faux —
  `php artisan telescope:clear` y répond « there are no commands defined in the telescope
  namespace », donc le paquet n'y est pas installé. Telescope n'expliquait que le local, où sa
  désactivation a fait passer les pages de trente secondes à une.

  Depuis, le code a été allégé là où la mesure le désignait (voir la séance du 02/10), et le
  local est rapide. **Le serveur, non.** Les trois suspects restants ne se lisent pas d'ici :
  OPcache éteint sur le PHP qui sert les pages, `CACHE_STORE=database` et
  `SESSION_DRIVER=database` — chaque page paie alors une lecture et une écriture en base avant
  d'afficher quoi que ce soit. **À faire sur place : `php artisan app:diagnostic`, rubrique
  *Vitesse*.** Tant que cette sortie n'est pas lue, toute correction supplémentaire serait une
  supposition.

- **Telescope : question du 01/10, réponse donnée, geste non fait.** « Quel est la meilleure
  méthode » — le garder en `require-dev` et ne l'enregistrer qu'en local, plutôt que le retirer :
  l'outil est utile le jour où il faut regarder, et ce qui a nui n'était pas sa présence mais son
  enregistrement inconditionnel. Cela demande un `composer update` et touche `composer.json`,
  `composer.lock` et `bootstrap/providers.php`, qui portent déjà des modifications non commitées
  du propriétaire : **attend son accord avant d'y toucher.**

- **Rotation des secrets** (le `.env` de production a circulé en clair) : mot de passe du
  courriel `infos@dc-knowing.com`, secret Google OAuth, mot de passe MySQL, puis `APP_KEY` et
  clés VAPID. **Priorité la plus haute, côté propriétaire.**
- **Hébergement** : activer OPcache sur le PHP qui sert les pages, et `CACHE_STORE=file` — c'est
  le premier poste de lenteur. Voir MISE-A-JOUR-SERVEUR.md.
- **Responsable commercial**, deux arbitrages pris sans confirmation : il ne gère pas les accès
  de ses commerciaux ; avec « Toutes les villes », sa fiche de vendeur se rattache à la première
  ville par ordre alphabétique. Il atterrit sur *Saisie du jour* (proposé : *Commerciaux*).
- *Mes prospections* et *Mes notes* restent fermées au responsable de ville et de site.
- Les branches `import` et `recouvrement` sont entièrement fusionnées dans `main` : supprimables.
- **Le barème de commission** : `Commission_Commerciaux_Artisan (1)_vf6.pdf` (déposé à la racine
  du dépôt, non versionné). **Les quatre points sont levés depuis le 21/09**, et ils ne sont plus
  bloquants : la grille est devenue une **donnée** que le gérant modifie à l'écran.

  - **L'assiette est tranchée par le document lui-même** : sa dernière ligne dit « Commission
    appliquée sur le chiffre d'affaires **global** mensuel HT », et l'arithmétique de sa propre
    colonne le confirme — 200 000 F annoncés à 1 % sur la tranche 20–25 M, soit 1 % de 20 M
    entiers. Un test le vérifie valeur par valeur sur les deux grilles.
  - **Le seuil d'entrée** : la phrase « aucune commission sous 25 M » contredit la grille et sa
    propre commission indicative. La proposition retient **20 M**, celui de la grille.
  - **Les trous entre tranches** : les tranches sont rendues **jointives**.
  - **Les bornes qui se chevauchent** : une convention unique, **plancher atteint, plafond
    exclu**.

  Ces trois derniers points sont des *propositions*, posées d'un clic et modifiables ligne par
  ligne : le gérant tranche lui-même, sans déploiement. **Reste à confirmer par le propriétaire**
  une fois la grille posée et relue à l'écran.
- **Deux règles ajoutées au barème**, absentes du document mais nécessaires : commission sur le
  **facturé** du mois (non l'encaissé), et seulement sur les factures rattachées à une prospection
  ou à un devis du commercial — ce qui fait dépendre le chantier 10 du chantier 4.
- **Ce que les API changeront au chantier 4 — remarque du propriétaire du 21/09.** Elles règlent
  la moitié du problème, et pas l'autre.

  - **Ce qu'elles règlent.** Le flux « Proformas et devis » demandé dans le courrier porte
    l'immatriculation, le n° de fiche et le code client. Aujourd'hui, le devis ne connaît pas sa
    plaque : il faut passer par sa fiche de réception, et **1 172 devis sur 2 673 seulement** s'y
    raccrochent. Avec l'API, chaque devis porte sa propre plaque — le rapprochement par
    immatriculation cesse d'être une piste pour devenir une lecture.
  - **Ce qu'elles ne régleront pas.** Aucune API ne dira **quel commercial a fait la visite** :
    la prospection n'existe que dans cette application, elle n'est dans aucun logiciel d'atelier.
    Le lien prospection → devis restera donc un rapprochement à confirmer, quoi qu'il arrive.
  - **Conséquence pratique** : le travail fait le 21/09 n'est pas à refaire. Le jour où l'API
    arrivera, `RapprochementProspectionDevis` lira la plaque directement sur le devis au lieu de
    la chercher sur sa fiche — un seul endroit à changer, `plaquesParFiche()`.

---

## 7. Reprendre le travail — le mode d'emploi

```bash
cd C:/laragon/www/GESTION-DE-SITES
git status && git branch --show-current && git log --oneline -5
php artisan migrate:status | grep Pending
php artisan test
```

### La séance du 29/09 — le filtre partout, et ce que le filtre a révélé

**Le défaut le plus grave de la séance n'était pas celui qu'on venait corriger.** Le
propriétaire signale un compteur à zéro : « pourquoi dans cette page la valeur portée à l'état
est 0 alors que j'ai des factures qui sont marquées portées à l'état ». Mesuré avant de toucher
au code :

| Constat | Mesure |
|---|---|
| Factures portées à l'état | 8 852 |
| … dont l'atelier est inconnu | **8 848** |
| Factures de l'exercice 2026 | 4 412 |
| … écartées de l'écran *Chiffre d'affaires* | **2 021** |

`requeteBase` s'écrivait `whereIn('site_id', $this->idsSites)`, et **un `site_id` nul n'entre
dans aucun `whereIn`**. Le compteur à zéro n'était que le symptôme visible ; le total affiché
n'était pas le chiffre d'affaires de l'entreprise, mais celui de ses factures rattachées à un
atelier. La colonne SITE des exports dit « ABIDJAN », Abidjan a deux ateliers, et l'import
s'arrête donc à la ville. La correction passe par `EtatDesImpayes::dansLePerimetre()`, où la
règle est écrite une seule fois : l'atelier s'il est connu, sinon la ville, sinon la ligne
paraît partout — on ne sait pas où elle est, et la cacher reviendrait à la perdre.

**C'est le troisième écran mordu par le même `whereIn`** (encaissements, trésorerie, chiffre
d'affaires). La parade est désormais nommée dans les pièges ci-dessous.

#### « Autre filtre » sur les neuf écrans restants, et un second chemin pour cinq d'entre eux

Demandé trois fois, la dernière nommément : *Tableau initial / Liste des fournisseurs /
Conditions de règlement / Balance fournisseurs / Règlements fournisseurs*, plus les quatre
écrans de consolidation. Quatre se posent sur une requête ; **cinq ne pouvaient pas**, et c'est
la découverte de la séance :

| Écran | Ce que son tableau est |
|---|---|
| Liste des fournisseurs | fiches déclarées **+** fournisseurs que seules les pièces connaissent |
| Clients de l'entreprise | factures **+** fiches d'atelier d'un même nom, véhicules distincts comptés |
| Commerciaux | chiffre d'affaires **×** objectif au prorata **×** barème du mois |
| Rapprochement prospections / devis | couples formés par comparaison dans une fenêtre de jours |
| Rapprochement CA / impayés | deux populations comparées plaque par plaque |

Leurs colonnes — « pièces », « taux de réalisation », « écart en jours » — **n'existent dans
aucune table**. Une condition SQL n'a rien sur quoi se poser. `FiltreLibre` a donc reçu
`filtrerCollection()` : mêmes déclarations, mêmes quatre types, même composant, même compteur
de bouton ; seule la mise en œuvre change. Le propriétaire a raison de ne pas voir la
différence — elle est dans notre code, pas dans ce qu'il regarde.

#### Deux défauts que les tests ont trouvés avant le propriétaire

1. **La commission était proposée en filtre à qui n'a pas le droit de la voir.** Les colonnes se
   cachaient déjà au non-gérant ; le panneau de filtres, lui, se rendait en entier. Deux fuites,
   et la seconde est la vraie : le filtre **aurait fonctionné**. « Commission d'au moins
   300 000 » ne montre aucun montant, mais il désigne exactement les personnes qui les touchent.
   Un droit qui ne porte que sur l'affichage n'est pas un droit.

2. **« — non renseigné — » sur une colonne booléenne ramenait aussi les lignes à faux**, MySQL
   comparant `''` à `0`. La liste des fiches fournisseur à compléter aurait contenu, pour
   l'essentiel, des fiches complètes. `FiltreLibre::colonne()` prend désormais `videEstNull`.

#### Trois défauts d'affichage, et une seule cause pour deux d'entre eux

- **La liste Ville de la saisie de caisse rendait du JSON.** `optionsVilles()` donne des
  *modèles* Ville. Le filtre de période sait les lire — il prend `$ville->nom` ; `x-champ`
  parcourt ses options en `valeur => libellé` et affichait donc **le modèle entier en libellé**.
- **Les filtres de `/fournisseurs` et de `/caisse` tenaient une ligne chacun.** La classe
  `.champ` porte `width: 100%` : faite pour un formulaire en colonnes, elle demande dans une
  rangée en flex la largeur entière de la rangée, et rejetait les boutons PDF/Word trois lignes
  plus bas. Le reste de la maison écrit `width:auto` sur ses filtres en rangée ; ces trois-là
  l'avaient oublié.
- **Le bouton Caisse manquait en tête de la Trésorerie** : le lien existait, noyé dans un
  paragraphe d'avertissement. Personne ne va chercher un bouton dans un paragraphe.

#### L'écran de connexion — refait deux fois, et la seconde a corrigé la méthode

**Le premier essai était faux sur deux points, et les deux venaient de la même erreur** :
j'avais pris le fichier de maquette pour la cible, alors qu'il n'en est que la mise en page.

1. **Le logo paraissait dans une boîte noire.** La maquette pose son rendu 3D en
   `mix-blend-mode: multiply`, et j'ai recopié la règle sans vérifier ce qu'elle donne.
   `multiply` multiplie la source par le fond : sur un papier clair, un fond **noir** reste
   noir. La maquette elle-même affiche ce rectangle. Ce qu'il fallait, c'était **détourer**.
2. **Les outils n'étaient pas les bons**, et ne pouvaient pas l'être : je les avais
   **redessinés en SVG**, faute de les trouver en fichier. Ils n'y sont pas — la maquette ne
   contient que deux images, le rendu du logo sur fond noir et un petit logo secondaire. La
   bougie, la clé plate, la voiture et le trousseau n'existent que dans le **rendu** que le
   propriétaire a montré.

**Les images sont donc découpées du rendu**, par `outils/detourer-les-images-du-rendu.py` :
un remplissage qui part des bords et n'avance que vers un voisin de couleur *proche*. Il
traverse le quadrillage et les halos, qui varient doucement, et s'arrête net au bord d'un
objet, qui est une rupture.

| Réglage | Pourquoi |
|---|---|
| pas de **6 niveaux** entre voisins | à quatorze, la clé plate et la bougie disparaissaient : leur chrome est presque aussi clair que le papier, et son bord adouci offrait au remplissage un escalier de marches assez basses pour y entrer |
| **256 couleurs** à l'enregistrement | 530 Ko contre 94 Ko sur le logo, comparés côte à côte : sur un rendu 3D l'écart ne se voit pas, et c'est la première image de la première page |
| la bougie, le logo et la clé **en un seul fichier** | le rendu les a composés ; les séparer obligerait à replacer à la main ce qui est déjà en place — et c'est ce placement à la main qui produisait les chevauchements |

**Plus rien n'est posé en absolu sur la colonne**, et c'est ce qui ferme le défaut : un élément
en absolu ne réserve aucune place, et dès que le titre changeait de hauteur il passait sous le
logo. Les trois outils du groupe sont maintenant *dans* l'image. Seuls la voiture et le
trousseau restent des objets de page, en `fixed`, dans les deux coins.

**Deux écarts assumés avec le rendu**, et tous deux dits au propriétaire : le libellé reste
« Email » et non « Email ou identifiant », parce que `config/fortify.php` déclare
`'username' => 'email'` et que promettre un identifiant ferait essayer un code d'atelier ; et
« Se souvenir de moi » comme l'entrée par Google sont gardés bien que le rendu ne les montre
pas, parce que les retirer fermerait la porte à qui s'est inscrit par Google.

**Enfin, `/login` a maintenant un test.** Elle n'en avait aucun — la seule page que tout le
monde traverse, et la seule qu'on ne peut pas contourner. Il vérifie les trois portes (Fortify,
Google, création de compte), le jeton CSRF et l'existence des images.

### La séance du 01/10 — le même `whereIn`, pour la troisième fois, et le plus cher

**Mesuré avant de toucher au code, et c'est le chiffre de la séance :**

| | |
|---|---|
| Encaissements en base | 7 714 — **5 518 858 674 F** |
| Sans atelier | **7 627** |
| Ce que `/tresorerie` affichait | **87 — 35 265 270 F** |

La page annonçait lire « les règlements clients » et en montrait **0,6 %**. Ce n'était pas un
filtre trop serré : c'était un total faux de **5,48 milliards** sur l'écran qui sert à savoir
ce qu'on a encaissé.

**Troisième écran mordu par le même `whereIn('site_id', …)`** — après les encaissements du
recouvrement et le chiffre d'affaires. La parade n'est plus seulement notée dans les pièges :
elle est écrite une fois par table, et seulement là.

#### Pourquoi un service de plus, et non `EtatDesImpayes::dansLePerimetre()`

Celui-là nomme ses colonnes en dur et ne vaut que pour les factures. Surtout, **les trois
tables ne savent pas la même chose d'elles-mêmes** :

| Table | Ce qu'elle porte | Comment on la place |
|---|---|---|
| `factures` | `site_id` **et** `ville_id` | atelier, sinon ville |
| `encaissements` | `site_id` seul | atelier, sinon **la ville de sa facture** |
| `charges` | `site_id` **non nul** | atelier, et c'est tout |

**Un encaissement se place par sa facture, et c'est la seule place juste.** Les 7 627
encaissements sans atelier sont **tous** rattachés à une facture ; aucune de ces factures n'a
d'atelier, mais **4 088 ont une ville**. L'argent est entré là où la facture a été émise — le
lire autrement rangerait un règlement d'Abidjan dans le total de San-Pédro. Les 3 539 restants
paraissent partout : on ne sait pas où ils sont, et les cacher reviendrait à les perdre.

**Pour les charges, le test a refusé ma symétrie, et il avait raison.** J'avais écrit un repli
`orWhereNull` par ressemblance avec les deux autres ; `charges.site_id` est déclaré `NOT NULL`
avec clé étrangère depuis `2025_01_02_000009`. Une charge sans atelier ne peut pas exister, et
la condition ne se serait jamais vérifiée : du code mort racontant une histoire fausse à qui le
lit ensuite. Le test vérifie désormais la contrainte plutôt que de la supposer.

#### La Caisse se lit en trois vues

Demandé le 30/09 : « tu feras trois sous-boutons — caisse consolidée, caisse saisie ici, caisse
importée — avec chacun ses KPI, ses filtres et son tableau ».

**Ce ne sont pas trois tableaux.** La décision du 29/09 tient — « les deux tableaux doivent
rester en un » — et la raison aussi : une entrée en espèces est une entrée en espèces, qu'un
fichier l'apporte ou qu'on la tape. Ce qui change d'une vue à l'autre, c'est **ce qu'on peut
dire** de ces lignes :

| Vue | Ce qu'elle sait dire en plus |
|---|---|
| Caisse consolidée | la part qui vient des saisies |
| Saisie dans l'application | ce que le prochain état de caisse devra porter |
| Caisse importée | le solde d'avant, celui de fin, et l'écart avec le fichier |

**Les trois derniers ne s'affichent pas dans la vue de la saisie**, et c'est la moitié qui
compte : ils se lisent sur la **chaîne des soldes annoncés** du journal, que le logiciel imprime
ligne à ligne. Une écriture saisie ici n'en a pas et ne peut pas en avoir. Les y afficher
rendrait des nombres qui ne parlent pas de ce qu'on regarde — le pire défaut d'un indicateur :
on ne le croit pas faux, on le croit vrai.

Le filtre existait déjà ; ce qui manquait, c'est qu'il se voie. Il était une liste déroulante
en troisième position d'une barre d'outils, derrière une recherche. On ne change pas de point de
vue dans un coin de barre d'outils.

#### « Ventiler » marchait, mais six écrans plus bas

Relevé le 30/09 : « le clic ne fait rien ». Il faisait quelque chose — il filtre le tableau ②
*État par assurance représentée* — mais la page se rechargeait à la même hauteur. **Une action
dont l'effet est hors de l'écran est indistinguable d'une action morte.** Le lien porte
maintenant l'ancre `#ventilation`, le tableau dit quel courtier il ventile et offre d'ôter le
filtre, et la colonne a enfin un intitulé : *Pour le compte de qui*.

#### Ce qui a été mesuré et attend une décision

**Les avoirs.** Le propriétaire a demandé si le chiffre d'affaires porte des factures d'avoir.
Mesuré :

| Constat | Mesure |
|---|---|
| Factures en base | 11 332 |
| À montant **négatif** | **0** — les 43 lignes refusées à l'import ne sont jamais entrées |
| Dont les observations disent « FACTURE D'AVOIR À ÉTABLIR » | **63**, pour **56 581 552 F** |
| … portées à l'état des impayés | **63 sur 63** |

Et sur les 43 lignes négatives refusées (**−46 808 080 F**), **4 seulement** ont une facture
positive de même numéro en base : les 39 autres sont des lignes isolées, pas des corrections
appariées. SOLIBRA pèse à elle seule −24,3 M.

La règle de refus (`FormatDesImpayes::refuser()`) dit « cette ligne ressemble à un avoir » :
**neuf sur dix ne se présentent pas comme des avoirs**. Conséquence, et elle va dans le mauvais
sens : l'état des impayés **surestime la dette**, et l'on relance des gens pour de l'argent
qu'on leur doit en partie. Rien n'a été changé — deux questions attendent une réponse, au § des
décisions en attente.

### La séance du 01/10, suite — où est l'argent

#### La Trésorerie répond enfin à la question qu'on lui pose

Demandé le 30/09 : « elle sera une page de KPI, montrant ce que la tréso regroupe ». Pour le
montrer, il fallait un axe — et **l'axe n'est pas « importé ou saisi »**, qui dit d'où vient la
*ligne*, mais **par où est passé l'argent**, qui dit où il est.

| Support | Encaissements | Charges |
|---|---|---|
| Caisse (espèces) | 121 — 51 709 421 F | 84 — 12 215 823 F |
| Banque (chèque, virement) | 7 102 — 4 966 606 665 F | 114 — 13 039 754 F |
| Mobile money | 19 — 7 127 560 F | — |
| Moyen non précisé | 472 — 493 415 028 F | — |

**Il n'existe aucune colonne « support », et il n'en fallait pas.** Le moyen la désigne sans
ambiguïté : un chèque passe par une banque, des espèces par un tiroir. En ajouter une serait
écrire dans une base réelle une donnée qu'on sait déjà lire.

**Trois décisions de lecture, toutes mesurées :**

- **Le mobile money n'est pas rangé en banque.** Un portefeuille Orange Money ou Wave ne paraît
  sur aucun relevé ; l'y mettre ferait chercher 19 écritures dans un fichier qui ne les portera
  jamais.
- **« Non précisé » reste « non précisé ».** 472 encaissements, tous repris d'un fichier muet
  sur le moyen. Les répartir au jugé fausserait le total de banque de six pour cent ; les taire
  fausserait le total général d'autant.
- **Le filtre se pose en `whereIn` sur des libellés relevés, pas en `LIKE`.** MySQL compare sans
  accents, SQLite non : une condition qui filtre en production et pas en test est pire qu'une
  condition fausse — **elle passe les tests**. Les libellés réellement présents sont une
  poignée ; on les classe en PHP et l'on filtre sur la liste obtenue.

#### L'écran Banques, et ce qu'il refuse de deviner

**Le nom de la banque est un champ libre depuis le début.** Relevé dans `factures.banque` :

| Propre | Sale |
|---|---|
| BGFI 5 472 · BNI 287 · BDA 106 · AFG 77 | `BGFIU`, `BGFI+BNI`, `BGFI/BGFI`, `BNI/BGFI`, `BNI+BGFI`, `BGFI/AFG`, `234665`, **`CAISSE`**, `wave` |

`CAISSE` et `wave` écrits dans la colonne *banque* disent tout : quelqu'un avait besoin d'une
colonne « support » et l'a mise là, faute de mieux.

**Trois verdicts et non deux**, parce que deux ne suffisent pas. Entre « c'est la BGFI » et « je
ne sais pas » il y a « cela ressemble à la BGFI », et c'est le cas de `BGFIU` :

| Cas | Verdict | Pourquoi |
|---|---|---|
| `BGFI`, `B.G.F.I`, `BGFI/BGFI` | **reconnu** | une seule banque citée |
| `BGFIU` | **proposé** | 88 % de ressemblance — à confirmer, jamais posé d'office |
| `BGFI+BNI`, `BNI/BGFI` | **refusé** | deux banques : choisir l'une fausserait les deux totaux |
| `234665` | **refusé** | aucune lettre — ce n'est pas un nom |
| `CAISSE`, `wave` | **refusé** | des supports, pas des banques |

**Le seuil est à 78 % et non à 55 % comme chez les fournisseurs** : un nom de fournisseur fait
vingt lettres, un nom de banque en fait quatre, et sur quatre lettres 55 % ferait ressembler
`BDA` à `BNI`.

**Et la part non reconnue est montrée, pas tue.** Un écran qui n'afficherait que ce qu'il a su
classer serait juste pour ce qu'il montre et faux pour ce qu'il prétend. La liste des libellés
non rangés **est** le travail à faire, et chaque ligne porte la raison du refus — une faute de
frappe ne se corrige pas comme deux banques notées dans la même case.

**Les banques se déclarent, elles ne se devinent pas.** Poser d'office une fiche par valeur
trouvée créerait `BGFIU` et `234665` comme banques de l'entreprise.

#### Caisse ou banque, jamais les deux — et sans verrou

Demandé le 30/09 : « si caisse est cliqué, banque doit être fermé et vice versa ; cette partie
doit être prise en compte même au niveau des impayées ».

**L'exclusion vient de la structure, pas d'un script.** Le moyen commande le support, et le
champ de l'autre **n'existe pas** : il n'y a rien à désactiver, donc rien à contourner. Cela
tient sans JavaScript, ce qui est la règle de la maison sur le chemin critique. La même règle
est revérifiée à la validation, parce qu'un champ caché à l'écran part quand même dans la
requête si quelqu'un le remet.

**Et changer de moyen efface la banque du précédent** : choisir « chèque », désigner la BGFI,
puis revenir à « espèces » laissait sinon la BGFI dans l'état — le champ avait disparu de
l'écran, la valeur partait quand même dans la créance.

#### Le relevé bancaire est annoncé avant d'être écrit

`Registre::ANNONCES` s'était vidée le 21/09 ; elle se remplit à nouveau, et c'est son usage. Les
huit colonnes sont relevées sur l'écran du logiciel : date, code et référence de la pièce,
banque émettrice, type de pièce, modèle de règlement, bénéficiaire ou remettant, montant.

**Il manque la colonne la plus importante : le compte.** Sur cet écran, le compte bancaire se
choisit **hors de la grille**, dans une liste au-dessus — AFG BANK, BGFI BANK, BNI. L'export ne
portera donc probablement pas le nom de *votre* banque : « BANQUE ÉMETTRICE » est celle du chèque
**reçu**, ce qui n'est pas du tout la même chose. Confondre les deux rangerait sous la BGFI tout
règlement reçu par chèque BGFI, quel que soit le compte où il a été déposé. C'est pourquoi la
banque se choisira **au dépôt**.

### La séance du 01/10, reprise — ce que j'avais mal compris

Le propriétaire a repris sept points le soir même. Trois étaient des **malentendus de ma
part**, et ils se ressemblent : j'avais décrit un défaut au lieu de le corriger, ou ajouté une
commande là où il en demandait une plus simple.

#### « Ne me dis pas que la tréso ne voit que les encaissements de l'application »

L'encart « cette page ne regroupe pas tout » **disait honnêtement un défaut au lieu de le
réparer**. Une trésorerie qui ignore la caisse n'est pas une trésorerie, c'est un extrait. Les
1 155 mouvements du journal y entrent, et l'encart disparaît — un écran qui explique ce qu'il
ne sait pas faire use la confiance qu'on lui porte sur ce qu'il sait faire.

**Ils ne font double emploi avec rien** : le journal vient du logiciel, les espèces saisies ici
sont celles qu'il ne connaît pas encore. Deux sources, aucune ligne commune.

#### Caisse et Banques quittent le menu

« On n'aura plus les liens directs caisse et banque dans les indicateurs, on va directement
passer par la tréso. » Ce ne sont pas deux écrans de plus : ce sont les **deux moitiés** de la
trésorerie, et les lister à côté d'elle laissait croire à trois totaux indépendants. Ils gardent
leur adresse et s'ouvrent des deux boutons en tête.

#### Les tableaux superposés deviennent des boutons

« Où part l'argent » se lisait **au-dessus** des mouvements, et repoussait de huit cents pixels
le tableau qu'on vient ouvrir. Deux questions — *qu'est-ce qui est passé* et *où cela part* — et
l'on en pose une à la fois.

**Et les filtres s'empilaient pour la même cause que trois fois déjà** : un `select` sans
`width:auto`, donc à `width:100%`, réclamant la largeur entière de sa barre.

#### « Ventiler » : troisième essai, et le bon

| Essai | Ce qui se passait |
|---|---|
| 1 | rien n'atteignait le serveur |
| 2 | lien `wire:navigate` + ancre — mais **`wire:navigate` remonte toujours en haut** et reprend la main sur l'ancre |
| 3 | plus de navigation : le filtre est un changement d'état, et `scrollIntoView` descend pendant que la requête part |

#### L'écran Banques, repris sur trois points

- **Une banque déclarée paraît même vide.** On la crée *avant* d'y encaisser ; un bouton qui
  n'apparaîtrait qu'à la première écriture laisserait croire que la déclaration n'a pas pris.
- **Les portefeuilles mobiles et le reliquat ont leur bouton**, lus dans les écritures : un
  quatrième opérateur paraîtra sans qu'on y touche, et celui qu'on cesse d'employer disparaîtra.
- **L'origine est un filtre, pas des boutons.** Les boutons disent *où* est l'argent ; l'origine
  dit *d'où vient la ligne*. Deux questions, deux formes.
- **La ville quitte le formulaire** : « la banque créée devra s'afficher en liste déroulante
  partout ». Un compte rattaché à une ville ne se proposerait pas aux autres, alors qu'il sert
  l'entreprise entière — et c'est ce que le logiciel d'atelier fait déjà.

#### L'import du relevé bancaire est écrit

Il était annoncé le matin, il est disponible le soir : table `pieces_bancaires`, format aux huit
colonnes de l'écran du logiciel, et le type « Relevé bancaire » dans la liste du dépôt.

**Le compte se déclare au dépôt**, et c'est toute la difficulté : sur l'écran du logiciel, il se
choisit **au-dessus de la grille**, et l'export ne le porte pas. Sa colonne « BANQUE EMETRICE »
est celle du chèque **reçu** — les confondre rangerait sous la BGFI tout règlement reçu par
chèque BGFI, quel que soit le compte crédité.

| Décision | Pourquoi |
|---|---|
| `lots_import.banque_id` | le compte appartient au dépôt, comme la ville — une fois pour tout le fichier |
| clé unique `(banque_id, code_piece)` | deux banques peuvent numéroter pareil ; confondre leurs pièces écraserait l'une par l'autre |
| `sens` **nul** quand le type ne se lit pas | les libellés réels ne seront connus qu'au premier fichier ; poser « entrée » par défaut ferait des sorties des entrées, et le total serait faux du **double** de leur montant |
| le champ du compte **rendu par le serveur**, masqué par le script | le dépôt est le chemin critique du module : il doit tenir sans JavaScript |

### La séance du 01/10, troisième reprise — le moyen de paiement, et la purge choisie

#### Trois saisies qui ne posaient pas la même question

Relevé sur deux captures mises côte à côte : le recouvrement offrait une liste figée —
« VIREMENT — BGFI », « MOBILE MONEY — WAVE » — où la banque était **fondue dans le mode** ;
les impayés offraient un champ de texte libre. **Deux écrans qui posent la même question
doivent la poser avec les mêmes mots**, sans quoi la même opération s'enregistre de deux
façons et aucun total ne tombe juste.

Le résultat de ces deux façons se mesure dans `factures.banque` : quatorze orthographes pour
quatre banques, dont `BGFIU`, `BGFI+BNI`, `234665`, et jusqu'à **`CAISSE`** et **`wave`**. Ces
deux derniers disent tout : quelqu'un avait besoin d'une colonne « support » et l'a écrite
dans celle de la banque, faute de mieux.

**Un composant, trois écrans** — `x-moyen-de-paiement` —, et une cascade qui vient de la
structure :

| Support | Compte | Mode précis | Référence |
|---|---|---|---|
| Caisse | — | — | — |
| Banque | les banques déclarées | virement · chèque · carte | facultative |
| Mobile money | les portefeuilles déclarés | — | — |

**Ce qui ne s'ouvre pas n'existe pas dans la page** : il n'y a rien à désactiver, donc rien à
contourner, et cela tient sans JavaScript. La même règle est revérifiée à la validation —
un champ absent de l'écran part quand même dans la requête si quelqu'un le remet.

#### Les portefeuilles mobiles sont des comptes, pas un moyen

*« Les deux sont des banques, mais on veut préciser. »* Un portefeuille Orange Money reçoit de
l'argent, le garde et le rend : c'est un compte. Le ranger dans le moyen obligeait à écrire
« MOBILE MONEY — ORANGE » dans une case prévue pour « chèque » — ce que l'ancien référentiel
faisait, et pourquoi deux encaissements portent encore « VIREMENT — BGFI ».

D'où `banques.type`, et **un seul bouton « Mobile money »** sur l'écran, avec un sous-filtre
pour l'opérateur : quatre opérateurs feraient quatre boutons de plus et noieraient les
banques. Le défaut reste « tous les portefeuilles », comme demandé.

**Les cinq portefeuilles sont proposés, jamais créés d'office.** Les poser en base à
l'installation écrirait cinq comptes que personne n'a demandés dans une base qui porte des
données réelles.

#### Ce que les colonnes existantes deviennent

**Aucune reprise rétroactive**, et c'est la décision à défendre. Les 7 714 encaissements
portent déjà un `moyen` qui désigne leur support ; les réinterpréter écrirait dans une base
réelle une donnée que personne n'a saisie. Les nouvelles écritures remplissent donc `moyen`
d'une valeur que `SupportDeReglement::pour()` sait relire — « Espèces », « Chèque »,
« Mobile Money » — et **ajoutent le compte à côté**, dans `banque_id`. Les deux lectures se
rejoignent, et l'écran des banques lit les deux chemins.

#### Trois barres se replient

Demandé le 01/10. Un **écouteur global** et non Alpine : c'est l'idiome déjà en place pour les
menus du bandeau, et il survit aux navigations — un `x-data` posé sur une barre serait
reconstruit à chaque page et perdrait l'état. Les barres sont **ouvertes par défaut dans le
HTML** : sans JavaScript, tout fonctionne.

Le bandeau du haut ne replie **que sa navigation** : la marque, l'exercice regardé et le compte
connecté restent. Tout cacher ferait gagner cinquante pixels au prix de la seule chose qu'on
ne doit jamais perdre de vue.

#### La maintenance vide ce qu'on désigne

*« Fais des cases à cocher des pages ayant des données […] classer par module […] un bouton
tout cocher au niveau de chaque module […] dire ce qui sera vraiment supprimé. »*

La purge qui existait vide **tout** : c'est le geste de la fin d'essai. On ne pouvait pas vider
les seules prospections pour rejouer un import. Les deux gestes restent et ne se confondent
pas : celui-là choisit, l'autre ne choisit pas.

**Trois garde-fous, et aucun n'est décoratif** — la base en ligne porte des données réelles :

| Garde-fou | Pourquoi |
|---|---|
| rien n'est supprimé qui n'ait été **compté d'abord** | on lit ce qu'on va perdre avant de le perdre, pas après |
| les **entraînements sont déclarés** | vider les devis met à `null` le `devis_id` des factures : ce n'est pas une perte de lignes, c'est une perte de **lien**, et elle s'annonce |
| une transaction, et les **fichiers du disque en dernier** | supprimer un fichier ne s'annule pas ; un `ROLLBACK` entre les deux laisserait des lots sans leur fichier |

Plus le nom de l'entreprise à retaper, comme pour les deux autres gestes : c'est le seul
moment où la personne écrit elle-même ce qu'elle vise, et c'est ce qui distingue un clic d'une
décision.

**Ce qui n'est jamais touché** : l'organisation — villes, lieux, accès, rôles, exercices — et
le journal d'activité, qui garde la trace de la purge elle-même.

### La séance du 01/10, quatrième reprise — la lenteur

*« L'application est très lente, les pages s'affichent hyper lentement […] environ 30 secondes,
et ça c'est quand il n'y a rien. »*

#### La cause n'était pas dans le code

**Laravel Telescope, installé le 29/09 hors séance.** Il était en dépendance de **production**,
`TELESCOPE_ENABLED` par défaut à `true`, et le serveur tourne en `APP_ENV=local` — ce qui lui
fait enregistrer **tout** : chaque requête HTTP, chaque requête SQL, chaque vue rendue, dans
des tables MySQL. **24 323 lignes** s'y trouvaient déjà, et sa porte d'accès était vide : il
écrivait pour personne.

`TELESCOPE_ENABLED=false` dans le `.env`, et les pages passent d'une trentaine de secondes à
moins d'une seconde. **C'est de loin le plus gros gain de la séance, et il ne touche pas une
ligne du code applicatif.**

#### Puis trois corrections, chacune mesurée avant et après

| Écran | Avant | Après |
|---|---|---|
| `/banques` | 1 914 ms · 1 235 ms de SQL | **337 ms** |
| `/import` | 630 ms | **132 ms** |
| `/impayes` | 845 ms | **520 ms** |
| `/tresorerie` | 1 651 ms · 914 ms de SQL | **788 ms** |

**1. L'index qui manquait.** `encaissements` portait `(entreprise_id, site_id, date)`. Or le
périmètre s'écrit `site_id IN (…) OR (site_id IS NULL AND …)` — et un `OR` sur la deuxième
colonne d'un index composite empêche de s'en servir. MySQL parcourait la table entière, puis
évaluait la sous-requête corrélée **ligne par ligne** : 7 714 fois, dix fois par page. Un
index `(entreprise_id, date)` rend la période utilisable, et c'est la condition la plus
sélective — toutes ces pages bornent leur période.

**2. La trésorerie chargeait l'exercice entier pour en montrer dix lignes.** Ses deux tableaux
faisaient `->get()` puis `forPage(…, 10)` **en mémoire** : plusieurs milliers d'objets hydratés
avec leurs relations, pour dix lignes à l'écran. La pagination se fait désormais en base.

**3. Les agrégats se lisent en une passe.** Trois clones d'une même requête pour trois nombres
— compter, sommer, compter les clients distincts — payaient trois fois le prix du périmètre.
Un `count(*)`, un `sum()` et un `count(distinct …)` tiennent dans la même requête.

#### Ce qui a été mesuré et laissé tel quel

Le socle commun à toutes les pages fait **51 requêtes pour 91 ms** : trente-sept formes
distinctes, aucune au-dessus de 17 ms. Il n'y a rien à y gagner, et le découper rendrait le
code moins lisible pour un gain invisible.

#### Un défaut de mise en page, et sa cause exacte

L'écran d'import s'affichait sur cent soixante pixels, **un mot par ligne**. La barre repliée
passait son `aside` en `display:none` : il quitte alors le flux de la grille, et le contenu se
replace tout seul dans la **première** cellule — celle qu'on venait de ramener à zéro. Une
seule colonne quand la barre est repliée, et le contenu la remplit.

### La séance du 02/10 — les boutons qui ne répondaient pas, et une erreur à corriger

#### Telescope n'était pas la cause **en ligne**, et je l'avais écrit à tort

Le propriétaire a lancé `php artisan telescope:clear` sur le serveur :

    ERROR  There are no commands defined in the "telescope" namespace.

**Le paquet n'y est pas installé.** Il ne l'est qu'en local, où il avait bien accumulé 24 323
lignes et où sa désactivation a fait passer les pages de trente secondes à une. En ligne, la
lenteur a une autre cause, et l'attribuer à Telescope était une erreur.

Ce qui reste valable pour le serveur : l'index manquant et la pagination en base, qui jouent
là-bas comme ici. Ce qui reste à vérifier tient à l'hébergement — **OPcache** sur le PHP qui
sert les pages, `CACHE_STORE=file` et `SESSION_DRIVER=file` (le `.env` local est à `database`
pour les deux : chaque requête y paie un `SELECT` et un `UPDATE`). `php artisan app:diagnostic`
le dit sur place, rubrique *Vitesse*.

#### Les trois boutons de repli : ce n'était pas de l'instabilité

« Celui du bandeau ne passe pas, celui du recouvrement ne passe pas, celui de l'import passe
mais parfois ne s'exécute pas. » Mesuré sur le HTML rendu, et la règle est nette :

| Page | Boutons | Scripts émis | Résultat |
|---|---|---|---|
| `/recouvrement` | 2 | **2** | rien ne bouge |
| `/import` | 2 | **2** | rien ne bouge |
| `/tresorerie` | 1 | 1 | marche |

**`@once` n'a pas dédupliqué.** Deux copies du script, donc **deux écouteurs sur `document`** :
chaque clic basculait puis rebasculait. « Parfois ça passe » n'était pas du hasard — c'était
le nombre de boutons de la page.

**Deux corrections, et la seconde n'était pas encore visible.** Le script se garde désormais
par un drapeau sur `window` : injecté dix fois, il ne s'installe qu'une. Et la classe est posée
sur `<html>` et non sur la barre — les deux coquilles sont des **racines de composants
Livewire**, et Livewire retire d'une racine les classes que le serveur n'a pas rendues : la
barre se serait redépliée toute seule à la première mise à jour.

#### Un piège de Blade, trouvé en le commettant

Écrire `@once` dans un commentaire **JavaScript** ne le protège pas : Blade compile la
directive quand même, ouvre un bloc qui ne se referme jamais, et les trois pages tombent en
maintenance sur « unexpected end of file ». Seul le commentaire Blade `{{-- --}}` met un `@`
à l'abri.

### Pièges d'outillage déjà rencontrés

| Piège | Parade |
|---|---|
| Un heredoc bash contenant « » et apostrophes casse (`unexpected EOF`) | écrire le script Python dans le dossier scratchpad avec l'outil d'écriture, puis `python fichier.py` |
| Python bute sur `\N` dans `Modules\Noyau` | chaînes brutes, ou `B = chr(92)` |
| `php artisan test` renvoie du JSON | le lire avec un petit `python -c "import json,sys…"` |
| Lire un `.xlsx` à la main : les cellules vides sont auto-fermantes `<c r="M49" s="43"/>` | les gérer explicitement, sinon les valeurs glissent d'une colonne (erreur commise le 15/09) |
| Volt garde une classe compilée périmée | `php artisan view:clear` |
| `git commit` avec heredoc refusé | message dans un fichier, `git commit -F fichier` |
| `git push` refusé par le classifieur | ne pas contourner ; demander au propriétaire de pousser |
| `x-champ` attend `[valeur => libellé]` ; `PerimetreSites::optionsVilles/Sites` rendent des modèles **ou null** | `?->pluck('nom', 'id')->all() ?? []` |
| `$this->reset([...])` dans un composant Volt remet à **null**, pas à la valeur de `state()` | vider par affectation (`$this->champ = ''`) — sinon `exclude_if:champ,` ne reconnaît plus le vide |
| Un script qui rejoue un lot d'import le fait passer « en cours » puis « échec » si le fichier stocké manque | appeler le format directement sur le fichier d'origine (empreinte vérifiée), sans passer par `Executeur` |
| Écrire l'avancée d'un import sur `lots_import` depuis une autre connexion | bloque : la transaction de l'import verrouille la ligne (clés étrangères) — passer par le cache fichier |
| Fusionner une branche de module dans `main` sans les autres | le menu « perd » les écrans restés sur l'autre branche — fusionner chaque branche, ou fusionner `main` dans la branche en cours avant |
| MySQL retire l'index d'une clé étrangère quand un nouvel index commence par la même colonne | le `down()` doit reposer l'ancien index avant de retirer le nouveau (erreur 1553 sinon) |
| Livewire n'exécute pas un `<script>` qu'il insère en redessinant (un `@once` dans un panneau ouvert par clic) | inclure les ressources dès le premier affichage de l'écran ; garder le script contre la double inclusion |
| `php artisan optimize:clear` vide aussi le cache applicatif | sur un serveur, préférer `app:deployer` |
| `$this->unCalcul()` défini par `$x = function` dans Volt est une action publique | `protect(...)` pour une aide interne |
| Un `@if` autour d'un formulaire rend son ouverture aussi lente qu'une requête | le rendre replié et le déplier par `x-show` sur `$wire` ; `$wire.$set(prop, valeur, false)` ne va pas au serveur |
| `x-cloak` suppose une règle CSS compilée par Vite | écrire le repli initial côté serveur (`style="display:none"`) plutôt que dépendre d'une reconstruction des fichiers |
| Un lot déposé avant que la lecture immédiate n'existe n'a plus aucun moyen de démarrer | `SuiviDuTraitement::reveiller()` depuis l'écran qui l'affiche ; la prise du lot reste atomique |
| `Handler::render()` passe les callbacks avant `AuthenticationException` | toute page de panne doit exclure explicitement authentification et validation |
| `mix-blend-mode: multiply` sur une image à **fond noir** : le fond reste noir sur un papier clair — recopier la règle d'une maquette ne dit pas qu'elle y rendait bien | détourer l'image, et vérifier le rendu avant de reprendre une règle |
| `whereIn('site_id', …)` **écarte silencieusement les lignes sans atelier** — trois écrans mordus (encaissements, trésorerie, chiffre d'affaires), le dernier pour **5,48 milliards** | `EtatDesImpayes::dansLePerimetre()` pour les factures, `PerimetreDeTresorerie` pour les encaissements et les charges. Ne jamais réécrire la règle dans un écran |
| Écrire un repli `orWhereNull` « par symétrie » sur une colonne `NOT NULL` | lire la migration avant : une condition qui ne se vérifie jamais raconte une histoire fausse à qui la lit ensuite |
| Un bouton dont l'effet est **hors de l'écran** (filtre d'un tableau situé plus bas) | une ancre `#...` dans le lien, et le tableau filtré dit quel filtre il porte |
| Filtrer en SQL sur un libellé **sans accents** : MySQL compare en `…_ci` et trouve, SQLite non — la condition marche en production et pas en test, donc **passe les tests** | relever les libellés réellement présents, les classer en PHP, filtrer en `whereIn` |
| `wire:navigate` **remonte toujours en haut de page** et reprend la main sur une ancre `#...` | ne pas naviguer : un `wire:click` qui change l'état, et `scrollIntoView` côté Alpine |
| Un écran qui **décrit un défaut** au lieu de le corriger (« cette page ne regroupe pas tout ») | le corriger ; un avertissement permanent use la confiance qu'on porte au reste de l'écran |
| Un `@props` déclaré en `kebab-case` (`'reference-offerte'`) ne crée **aucune variable** dans le composant | déclarer les props en `camelCase` : Blade ne convertit que dans ce sens |
| Deux écrans qui posent la même question avec deux formulaires distincts finissent par ne plus la poser pareil | un composant partagé, et un test qui éprouve les deux écrans |
| Un outil de débogage (**Telescope**) laissé actif en `APP_ENV=local` sur un serveur : il écrit chaque requête et chaque requête SQL en base, et multiplie par trente le temps de page | `TELESCOPE_ENABLED=false` dans le `.env` du serveur, et le paquet en `require-dev` |
| Un `OR` sur la deuxième colonne d'un index composite rend l'index inutilisable | indexer la colonne la plus sélective en tête — ici la date, que toutes les pages bornent |
| `->get()` puis `forPage()` **en mémoire** : on charge l'exercice pour montrer dix lignes | paginer dans la requête, et compter séparément |
| Un `aside` en `display:none` dans une grille : il quitte le flux, et le contenu se replace dans la **première** cellule | passer la grille à une seule colonne quand on replie |
| `@once` autour d'un `<script>` dans un composant anonyme **ne déduplique pas** : deux usages sur une page posent deux écouteurs, qui s'annulent | garder le script par un drapeau sur `window` : injecté dix fois, il ne s'installe qu'une |
| Une classe posée par JavaScript sur une **racine de composant Livewire** est retirée à la première mise à jour | la poser sur `document.documentElement`, que rien ne compare |
| Un `@directive` écrit dans un commentaire **JavaScript** est compilé par Blade quand même | seul `{{-- --}}` met un `@` à l'abri |
| `x-filtre-periode` attend des **modèles** Ville, `x-champ` un tableau `valeur => libellé` | les deux composants ne lisent pas la même forme ; c'est à l'écran de donner la bonne à chacun |
| La classe `.champ` porte `width:100%` : dans une rangée en flex, chaque champ réclame la largeur entière et rejette les boutons à la ligne suivante | `style="width:auto"` sur tout filtre posé dans une rangée, comme le fait `x-filtre-periode` |
| Un droit qui ne cache que les **colonnes** laisse le **panneau de filtres** les proposer — et le filtre, lui, fonctionne | filtrer la déclaration elle-même (`array_filter` sur `colonnesFiltrables`) |
| `whereNull($col)->orWhere($col, '')` sur une colonne **booléenne ou numérique** : MySQL compare `''` à `0` et ramène les lignes à faux | `FiltreLibre::colonne(..., videEstNull: true)` |
| Le panneau d'`x-autre-filtre` prend « toute la largeur de son conteneur » : enfermé dans un `div` ou une cellule de grille, il se replie sur un tiers d'écran | le poser **nu** dans une rangée en `flex-wrap` (le composant est en `display:contents`) |

### Où regarder

| Sujet | Fichier |
|---|---|
| Menu de chaque rôle | `Modules/Noyau/app/Commun/Services/MenuNavigation.php` |
| Atterrissage après connexion | `app/Http/Controllers/RedirectionController.php` |
| Périmètre visible | `Modules/Noyau/app/Entreprises/Support/PerimetreSites.php` |
| Règles du recouvrement | `Modules/Noyau/app/Exploitation/Services/Recouvrement.php` |
| Règles de l'état des impayés | `Modules/Noyau/app/Exploitation/Services/EtatDesImpayes.php` |
| Filtre libre « Autre filtre » (SQL **et** mémoire) | `Modules/Noyau/app/Commun/Services/FiltreLibre.php` |
| Périmètre des écritures de trésorerie | `Modules/Noyau/app/Exploitation/Services/PerimetreDeTresorerie.php` |
| Caisse, banque ou mobile : par où l'argent passe | `Modules/Noyau/app/Exploitation/Services/SupportDeReglement.php` |
| Reconnaître une banque dans un libellé libre | `Modules/Noyau/app/Exploitation/Services/ReconnaissanceDeBanque.php` |
| Import d'un relevé bancaire | `Modules/Noyau/app/Imports/Formats/FormatDesPiecesBancaires.php` |
| Moyen de paiement à la saisie (les trois écrans) | `resources/views/components/moyen-de-paiement.blade.php` |
| Vider des données, module par module | `Modules/Noyau/app/Entreprises/Actions/PurgeParModule.php` |
| Numérotation des pièces | `Modules/Noyau/app/Exploitation/Services/GenerateurNumero.php` |
| Code de saisie `A-C-KY-0007` | `Modules/Noyau/app/Commun/Services/CodeAuteur.php` |
| Formats d'import | `Modules/Noyau/app/Imports/Formats/` |
| Fichiers réels du client | `PLAN/MODULE-2/` |
| Maquette de l'écran de connexion | `VERSION-2-3/connexion-artisan-automobile (2).html` — **non versionnée** : 3 Mo, et elle ne porte que le logo sur fond noir. Les outils viennent du **rendu**, découpés par `outils/detourer-les-images-du-rendu.py` |


---

## 06/11 — Le module Rapport, et la FNE comptée directement

**Demandes du propriétaire.** (1) Un module « Rapport » qui reprend l'Excel du rapport financier : une page de
présentation, des boutons alignés en haut qui font office de feuilles (CA, recouvrement, charges, conclusion,
commerciaux, année précédente), un dépôt de fichiers sans doublon, et un assistant IA qui commente. (2) Les factures
FNE entrent directement dans les charges fournisseurs et sont comptées ; le bouton « Réglé » a le comportement de
l'ancien « Porter » ; une facture FNE ne se supprime pas. (3) Sur `/charges`, un KPI du montant des charges comptées.

**Ce qui a changé.**

| Quoi | Où |
|---|---|
| La FNE pas encore au suivi **compte** dans le total, les lignes, la ventilation par lieu et le tableau de `/charges` (`fneSeules()`) ; une FNE portée compte par sa ligne du suivi, jamais deux fois | `ChargesDeLaPeriode`, `ChargesFournisseurs::PROVENANCES_DU_SUIVI = []` |
| KPI « Charges comptées » (composition : caisse administrative, saisies, suivi, FNE directe) | `pilotage/charges.blade.php` |
| « Porter au suivi » devient « Réglé » : même formulaire prérempli (`?porter=<id>&regle=1`), montant réglé prérempli | `fournisseurs-fne`, `fournisseur-fne-detail`, `fournisseurs` |
| Une FNE ne se supprime pas : garde dans le modèle (`FactureFne::deleting`) et dans `SuppressionDUnePieceFournisseur` (pièce `source_rattachement = 'fne'`) | modèle + service |
| Module Rapport : services `RapportFinancier`, `DepotDeRapport`, `AssistantDuRapport` ; classes pures `EmpreinteDePiece`, `LectureDesPieces` ; page `pilotage/rapport` ; route `/rapport` ouverte **par habilitation seulement** (`rapport.voir`, `rapport.deposer`, défaut vide : personne, pas même le gérant ; le Super admin accorde) | `Modules/Noyau/app/Rapport/`, Superviseur, `HabilitationsDActions` |
| Migration additive : `depots_rapport`, `pieces_rapport` | `2026_11_06_000001_le_module_rapport_recoit_des_fichiers` |

**Règles du dépôt.** Même fichier (SHA-256) = refusé ; même pièce (nature, statut, référence ou date+tiers, montant)
= non recréée ; un paiement qui retrouve une sortie de caisse ou un débit de banque du même montant (±3 jours) est
gardé mais **ne compte pas** ; un récapitulatif (`recap`) ne compte jamais. L'IA ne part qu'au clic, avec des chiffres
agrégés, et seulement si `ANTHROPIC_API_KEY` est posée.

**Piège évité.** Compter la FNE dans le total sans la retirer quand le suivi la porte aurait doublé la dépense : la
requête `fneSeules()` exclut les FNE dont `facture_fournisseur_id` est renseigné.

**À vérifier au déploiement.** `php artisan migrate` ; tests `LeModuleRapportEtLaFneDirecteTest`,
`LesChargesSontLaCaisseEtLesSaisiesTest`, `LesChargesSeLisentParSourceTest` (leurs montants passent de 148 000 à 207 000 :
la FNE de 59 000 compte).


---

## 10/11 — L'assistant IA du rapport, les IA par usage, la FNE rangée par nature

**Demandes.** (1) La FNE ne figure pas comme une dépense : ses factures sont rangées par nature d'achat. (2) Un assistant IA
« comme Claude dans l'application » : chat, analyses, documents PDF, dépôt de fichiers, sur habilitation, avec un dernier
onglet du rapport et un bouton « Revenir à l'état du système ». (3) Côté Super admin, une section IA à côté de la maintenance,
avec une IA par usage (rapport, imputations). (4) Vérifier ce qui existe pour les imputations.

| Quoi | Où |
|---|---|
| La FNE pas encore au suivi est rangée dans pièces / consommables / autres (famille du fournisseur au suivi, sinon nom de l'émetteur) | `RapportFinancier::charges()` |
| Migration additive : `affectations_ia`, `conversations_ia`, `productions_ia` | `2026_11_10_000001_…` |
| `ClientIA` : OpenAI, Anthropic, Gemini, OpenRouter ; `texte()` et `discuter()` avec outils | `Modules/Noyau/app/IA/Services` |
| `AgentDuRapport` : outils de lecture (rapport, CA par client, factures impayées, lignes de charges, pièces), `enregistrer_analyse`, `generer_document`, `deposer_piece` — chacun revérifie `rapport.voir` + `rapport.ia` | `Modules/Noyau/app/Rapport/Services` |
| Onglet « Assistant IA » (dernier), analyse globale, chat avec dépôt de fichier, « Revenir à l'état du système » | `pilotage/rapport.blade.php` |
| Document imprimable en PDF (`/rapport/document/{id}`) | `pilotage/rapport-document.blade.php` |
| Habilitation `rapport.ia` (défaut vide) | `HabilitationsDActions` |
| Super admin › IA : affectation par usage, modèle, instructions, test réel | `ConfigurationIAController`, `configuration-ia.blade.php`, menu |

**Règles.** L'IA n'écrit dans aucune table de gestion : seulement `productions_ia` et les pièces du dépôt (sans doublon). Son style est
une liste blanche (accent, fond, mise en page) ; son Markdown est rendu avec le HTML neutralisé. Les données lues partent chez le
fournisseur affecté. Voir `docs/COMPTAFLOW/ETAT-DES-IMPUTATIONS-ET-DES-IA.md` pour l'audit des imputations.

## 24/11 — Le module Comptabilité : écritures générées, TVA lue, IA d'imputation, déversement

- Plan passé à 6 chiffres (`PlanComptable::six`, proposition 411000, 706100…), caisse et journal
  par ville, banque et journal par banque réelle ; `PlanComptable::pourLEntreprise()` lit le plan
  d'une entreprise hors session (tâches de fond).
- `GenerateurDEcritures` : achats (suivi + FNE certifiée, FNE seules), règlements fournisseurs,
  journal de caisse (charge / règlement / virement 585), charges saisies, ventes du CA, encaissements.
  Ce qui manque → « à vérifier » avec motif, jamais deviné. Contre-passation après envoi.
- `DeversementComptable` : référentiel (comptes, journaux, tiers utilisés) puis chaque opération,
  atomique, clés `L{ligne}` / `OP{opération}` ; statut et message par opération, 5 essais au plus.
- `PropositionsDImputation` : IA sur l'usage « imputations », lot de 25, clé du plan uniquement,
  validation humaine obligatoire.
- Décisions du propriétaire (24/11) : 6 chiffres ; 411000 + numéro de tiers, tiers divers ; aucun
  arrondi ; TVA lue sur la facture ; une caisse et un journal par ville ; charges sans doublon.
- Dépôt IT-dcknowing réaligné le 24/11 sur meledjeabrahamagnimel-lgtm (poussée forcée autorisée) :
  le commit du 05/11 qui portait un dump de la base de production n'est plus sur `main` — il reste
  dans l'historique GitHub tant qu'une purge n'est pas demandée ; mots de passe à changer.
- Rapport (24/11, suite) : onglets fixés, sommaire des sections, deux colonnes, montants sans arrondi.
- 24/11 (fin) : migration des écritures rejouable (index nommés court, erreur MySQL 1059) ;
  récapitulatif des commerciaux au rapport ; ville d'une facture par le numéro de sa fiche de réception
  (`VilleParLeNumeroDeFiche`, `factures:situer --details/--appliquer`) ; reste dû = montant + avoirs
  rattachés − encaissements, partagé par l'état des impayés et le recouvrement ; suppression des pièces
  fournisseurs importées (jamais une FNE normalisée) ; une source effacée voit son écriture retirée ou
  contre-passée. Plan de la suite du rapport dans REPRENDRE-ICI § 4.
- 25/11 : rapport sans « gone away » (avoirs en table dérivée), filtres période/lieu/activité et détail
  par semaine et mois ; écran IA refondu (4 colonnes, une IA pour tout, habilitations par entreprise,
  migration 2026_11_25_000010) ; Maintenance par thèmes ; écritures en 9 colonnes, module `comptabilite`
  par habilitation, justificatifs (migration 2026_11_25_000002), liaison COMPTAFLOW vérifiée. Détail et
  reste à faire : docs/PLAN-GENERAL.md.
- 26–30/11 : assistants IA façon chat (rapport, écritures, module Assistant), connecteur MCP
  (`/mcp/gestion`, jetons, OAuth ; paquets laravel/mcp et laravel/passport : `composer install` et
  `php artisan passport:keys` au déploiement), rapport par semaines/mois/plage, Commerciaux avant
  Conclusion. Voir docs/PLAN-GENERAL.md, docs/MCP.md, docs/ASSISTANT-IA-ACTIONS.md.
