<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;
use Modules\Noyau\Commun\Controleurs\TelechargerAnnuaire;
use Modules\Noyau\Commun\Services\Exportateur;
use Modules\Noyau\Exploitation\Services\CorrespondancesDeFactures;
use Modules\Noyau\Exploitation\Services\PortefeuilleCommercial;
use Modules\Superviseur\Http\Controllers\AccesController;
use Modules\Superviseur\Http\Controllers\OuvrirLaFicheParSonNumero;
use Modules\Superviseur\Http\Controllers\TelechargerLesFournisseurs;

/*
|--------------------------------------------------------------------------
| Superviseur de ville — le pilotage
|--------------------------------------------------------------------------
| Le superviseur répond de tous les lieux de sa ville : son métier est de lire
| les indicateurs et de nommer les accès sous lui. Ces écrans lui appartiennent.
|
| Deux autres rôles les consultent : le gérant, qui suit sans saisir, et le
| responsable de site, à qui Site::visiblesPour() n'ouvre que son propre lieu.
| Une route ne pouvant être déclarée qu'une fois pour une URL donnée, elle est
| déclarée ici — chez celui dont c'est le métier — et son middleware nomme les
| trois rôles admis.
*/

/*
 * La chaîne commerciale — prospects, devis, chiffre d'affaires, commerciaux. Le
 * responsable commercial y entre : c'est exactement son métier, et c'est la seule façon
 * pour lui de voir le travail des vendeurs qu'il encadre.
 */
Route::middleware(['auth', 'role:gerant|responsable_ville|responsable_site|responsable_commercial'])->group(function () {
    Volt::route('/prospects', 'pilotage.prospects')->name('prospects');
    Volt::route('/devis', 'pilotage.devis')->name('devis');
    // Le détail d'un devis a sa page, comme la créance et la pièce fournisseur : toutes
    // ses colonnes au large, et une adresse qu'on transmet.
    Volt::route('/devis/{id}', 'pilotage.devis-detail')->name('devis.detail')->whereNumber('id');
    Volt::route('/commerciaux', 'pilotage.commerciaux')->name('commerciaux');
});

/*
 * Fusion / correction des clients de l'état des impayés — 27/10 : « une page que je pourrai attribuer
 * à partir du Super admin ». Aucun rôle à la route : elle s'ouvre à qui a le geste dans
 * Maintenance › Habilitations (`clients_impayes.fusionner`, le gérant par défaut) — un rôle ou un
 * compte précis. Le composant le vérifie à l'ouverture et à chaque action.
 *
 * Le 02/11, les deux gestes reviennent des deux côtés (impayés et recouvrement), la correction
 * étant celle qui supprime le nom faux. L'adresse du 28/10 y renvoie.
 */
Route::middleware(['auth'])->group(function () {
    /*
     * Le module Rapport — 06/11. L'Excel « Rapport financier », dans l'application. « Par défaut, personne
     * ne doit avoir l'habilitation ; seul le Super admin l'accorde » : aucun rôle à la route, et aucun rôle
     * du départ non plus (`rapport.voir`, `rapport.deposer`, `defaut` vide). Le composant le vérifie à
     * l'ouverture et à chaque action.
     */
    Volt::route('/rapport', 'pilotage.rapport')->name('rapport');
    // Un document produit par l'assistant (imprimable en PDF) — habilitation `rapport.ia`, vérifiée à l'ouverture.
    Volt::route('/rapport/document/{production}', 'pilotage.rapport-document')->whereNumber('production')->name('rapport.document');
    // Le module Assistant — 26/11 : l'IA qui lit et propose des gestes à confirmer. Par habilitation
    // (`assistant.utiliser`, le gérant au départ), vérifiée par le composant à l'ouverture et à chaque action.
    Volt::route('/assistant', 'pilotage.assistant')->name('assistant');

    /*
     * Liaison MCP — 30/11 : brancher Claude sur l'application (adresse du serveur, jeton personnel, mode
     * d'emploi). Habilitation `mcp.utiliser` (le gérant au départ), vérifiée par le composant à
     * l'ouverture et à chaque action ; aucun rôle à la route, comme le Rapport.
     */
    Volt::route('/liaison-mcp', 'pilotage.liaison-mcp')->name('liaison-mcp');

    Volt::route('/impayes/fusion-correction', 'pilotage.impayes-fusion')->name('impayes-fusion');
    Route::redirect('/impayes/fusion-des-clients', '/impayes/fusion-correction');
});

/*
 * Les portefeuilles clients des commerciaux — 26/10. Depuis le 29/10 (« par défaut, les commerciaux et
 * tous ceux qui sont à la base des commerciaux doivent l'avoir »), tous ceux qui vendent l'ouvrent :
 * l'encadrement — responsable de site compris — y affecte, le commercial y lit. Voir
 * `PortefeuilleCommercial::ROLES_DE_LA_PAGE` et `peutAffecter`.
 */
Route::middleware(['auth', 'role:'.implode('|', PortefeuilleCommercial::ROLES_DE_LA_PAGE)])->group(function () {
    Volt::route('/portefeuilles-clients', 'pilotage.portefeuilles-clients')->name('portefeuilles-clients');
});

/*
 * **Le chiffre d'affaires, sans le responsable commercial — décidé le 12/10** : « les
 * commerciaux ne doivent pas voir la page chiffre d'affaires ». Elle porte le CA de toute
 * l'entreprise, ses charges et son résultat net : ce n'est pas l'écran d'une équipe de vente,
 * qui garde sa propre performance et celle de ses commerciaux.
 */
Route::middleware(['auth', 'role:gerant|responsable_ville|responsable_site'])->group(function () {
    Volt::route('/chiffre-affaires', 'pilotage.chiffre-affaires')->name('chiffre-affaires');
});

/*
 * Les correspondances — chaque commercial coche les factures nées de ses prospections.
 *
 * Ouvertes à tous ceux qui vendent, et au gérant. Elles sont ici, avec le rapprochement,
 * parce qu'elles portent une facture au compte d'un commercial. Ce que chacun peut y faire
 * — cocher, voir les lignes cochées, annuler — n'est pas décidé par la route mais par
 * `CorrespondancesDeFactures`, qui le relit dans chaque action : une route ne protège que
 * l'entrée.
 */
Route::middleware(['auth', 'role:'.CorrespondancesDeFactures::rolesPourMiddleware()])->group(function () {
    Volt::route('/correspondances', 'pilotage.correspondances')->name('correspondances');
    Volt::route('/correspondances/miennes', 'pilotage.mes-correspondances')->name('correspondances.miennes');
});

// Le suivi d'ensemble : les responsables, et le commercial depuis le 29/10. L'annulation reste aux
// responsables (`CorrespondancesDeFactures::annuler`).
Route::middleware(['auth', 'role:'.implode('|', CorrespondancesDeFactures::ROLES_DU_SUIVI)])->group(function () {
    Volt::route('/correspondances/suivi', 'pilotage.correspondances-suivi')->name('correspondances.suivi');
});

/*
 * Les indicateurs d'argent : ce qui entre, ce qui sort, ce qu'on doit.
 *
 * **Le comptable y entre, et c'est le sens du chantier 11.** Il tenait la caisse sans
 * pouvoir lire l'état de cette caisse, ni la trésorerie qu'il alimente, ni ce que
 * l'entreprise doit à ses fournisseurs : trois écrans faits de ses propres écritures, et
 * fermés à lui. Son périmètre s'y applique comme à tout le monde : il ne voit que sa ville.
 *
 * **Depuis le 24/09, l'une d'elles écrit.** Le suivi fournisseur reçoit une saisie — une
 * facture arrivée entre deux dépôts n'avait nulle part où aller. Tout le monde n'a pas à
 * engager l'entreprise auprès d'un fournisseur : le responsable d'atelier continue de lire
 * la page, il n'y écrit pas. La règle est dans `EtatDesFournisseurs::peutEcrire()`, et elle
 * est vérifiée dans l'action autant qu'ici — une route ne protège que l'entrée.
 *
 * **Ils restent fermés au responsable commercial.** Animer une équipe de vente ne donne
 * aucun titre à lire ce que l'entreprise dépense — et l'ouvrir « parce qu'il est
 * responsable » confondrait le rang avec la branche.
 */
Route::middleware(['auth', 'role:gerant|responsable_ville|responsable_site|caissier'])->group(function () {
    Volt::route('/charges', 'pilotage.charges')->name('charges');
    Volt::route('/tresorerie', 'pilotage.tresorerie')->name('tresorerie');
    // Un règlement a sa page, comme la créance qu'il solde : un panneau déplié pousse le
    // tableau vers le bas, se perd au changement de page et ne se transmet pas.
    Volt::route('/tresorerie/encaissement/{id}', 'pilotage.encaissement-detail')
        ->name('tresorerie.encaissement')->whereNumber('id');
    // Les deux écrans qui manquaient à ce qui était déjà importé : mille cent cinquante-cinq
    // mouvements de caisse et mille huit cent quarante-huit factures fournisseurs dormaient
    // en base sans qu'aucune page ne les affiche. Une donnée qu'on ne peut pas voir n'a pas
    // été importée, elle a été rangée.
    Volt::route('/caisse', 'pilotage.caisse')->name('caisse');
    // La question du comptoir — « cette plaque, on a payé quoi dessus, et reste-t-il
    // quelque chose ? » — a sa page : elle ne se pose pas sur une période, et la mêler à
    // l'écran de caisse aurait donné un écran qui répond mal aux deux questions.
    Volt::route('/caisse/vehicule', 'pilotage.caisse-vehicule')->name('caisse.vehicule');
    // Les banques, pendant de la caisse : l'argent passe par un tiroir ou par un compte, et
    // les deux écrans répondent à la même question sur deux supports. Demandé le 30/09.
    //
    // Le nom de la banque vient aujourd'hui de `factures.banque`, écrit à la main ; l'import
    // des relevés n'existe pas encore, et l'écran le dit plutôt que de laisser croire que ses
    // totaux viennent d'un relevé.
    Volt::route('/banques', 'pilotage.banques')->name('banques');
    Volt::route('/fournisseurs', 'pilotage.fournisseurs')->name('fournisseurs');
    // La reprise des deux classeurs a son adresse propre, comme celle du classeur des
    // impayés : toutes années mêlées, en lecture seule. L'état par année ne peut pas la
    // montrer — une pièce soldée d'une année passée n'entre dans aucun exercice.
    Volt::route('/fournisseurs/tableau-initial', 'pilotage.fournisseurs-tableau-initial')
        ->name('fournisseurs.tableau-initial');
    // L'annuaire des fournisseurs et leur code. Ni les pièces ni les conditions ne
    // répondaient à « quels fournisseurs connaissons-nous ? », qui est pourtant la
    // première question qu'on pose avant de saisir.
    Volt::route('/fournisseurs/liste', 'pilotage.fournisseurs-liste')->name('fournisseurs.liste');
    // Les achats relevés au portail FNE (12/10) : chaque pièce émise par un tiers, avoirs
    // compris, dans son exercice ; rapprochée du suivi dans les deux sens, ou portée au suivi.
    Volt::route('/fournisseurs/fne', 'pilotage.fournisseurs-fne')->name('fournisseurs.fne');
    // Le détail d'une facture FNE — ses lignes, ses taxes, tout ce que le portail en dit : de quoi
    // passer l'écriture comptable (18/10).
    Volt::route('/fournisseurs/fne/{facture}', 'pilotage.fournisseur-fne-detail')->name('fournisseurs.fne.detail')->whereNumber('facture');
    /*
     * Les deux exports du logiciel d'atelier ont leur page, à côté du suivi tenu à la main.
     *
     * Trois écrans donc, et c'est voulu : le suivi dit ce que l'atelier croit devoir, la
     * balance ce que la comptabilité a enregistré, les règlements ce qu'elle a payé. Les
     * réunir dans un seul tableau reviendrait à mélanger deux sources et à perdre la seule
     * chose qu'on cherche — leur écart.
     */
    // La pièce, en entier : une quarantaine de colonnes que le tableau d'ensemble ne peut
    // pas montrer, et qu'il fallait pouvoir lire — et corriger — quelque part.
    Volt::route('/fournisseurs/piece/{piece}', 'pilotage.fournisseur-piece')
        ->name('fournisseurs.piece')->whereNumber('piece');
    // « Conditions de règlement » retirée le 20/10 à la demande du propriétaire : la page n'est
    // plus nécessaire. Les fiches (`referentiel_fournisseurs`) restent, importées avec le suivi,
    // et donnent toujours l'échéance attendue d'une pièce que le fichier n'a pas datée.
    Volt::route('/fournisseurs/balance', 'pilotage.balance-fournisseurs')->name('balance-fournisseurs');
    // Le grand livre d'un fournisseur — son extrait de compte, comme au recouvrement (23/10).
    Volt::route('/fournisseurs/grand-livre', 'pilotage.grand-livre-fournisseurs')->name('fournisseurs.grand-livre');
    // Les décaissements de caisse faits pour des fournisseurs, à suivre et à lettrer (23/10).
    Volt::route('/fournisseurs/decaissements', 'pilotage.decaissements-fournisseurs')->name('fournisseurs.decaissements');
    Volt::route('/fournisseurs/reglements', 'pilotage.reglements-fournisseurs')->name('reglements-fournisseurs');
    // Emporter le même tableau, avec les mêmes filtres : l'habilitation est celle de
    // l'écran d'où il vient, puisqu'un export n'est rien d'autre qu'une lecture.
    Route::get('/fournisseurs/telecharger/{format}', TelechargerLesFournisseurs::class)
        ->name('fournisseurs.telecharger')
        ->whereIn('format', array_keys(Exportateur::FORMATS));
});

/*
 * Le reste du pilotage : le parc, les clients, les mouvements de véhicules et l'état des
 * impayés. Le comptable n'y entre pas — ce ne sont plus ses chiffres mais ceux de
 * l'exploitation, et l'état des impayés est un écran de saisie.
 */
Route::middleware(['auth', 'role:gerant|responsable_ville|responsable_site'])->group(function () {
    // Le parc vit ici, avec les autres indicateurs, et non dans le module Import :
    // l'import le remplit, l'exploitation le consulte. On le lit tous les jours,
    // on n'importe qu'une fois par semaine.
    Volt::route('/parc-vehicules', 'pilotage.parc-vehicules')->name('parc-vehicules');
    // Les clients de l'entreprise — à ne pas confondre avec « Clients & tiers » du
    // recouvrement, qui regarde les payeurs et leur dette. Ici, c'est qui vient à
    // l'atelier : la question de l'exploitation, pas celle du recouvrement.
    Volt::route('/clients', 'pilotage.clients')->name('clients');
    // Les entrées et sorties s'importaient depuis un moment et ne s'affichaient nulle
    // part : cent quarante-sept lignes en base, aucun écran pour les lire.
    Volt::route('/entrees-sorties', 'pilotage.mouvements-vehicules')->name('mouvements-vehicules');
    // La fiche a son adresse propre : elle se met en favori et se transmet, ce qu'un volet
    // replié sous un tableau ne permet pas.
    Volt::route('/parc-vehicules/{dossier}', 'pilotage.parc-fiche')->name('parc-fiche')->whereNumber('dossier');
    /*
     * La même fiche, atteinte par son numéro.
     *
     * Le n° de fiche est la seule clé commune aux états du logiciel d'atelier : il figure
     * sur le devis, sur la facture et sur les entrées et sorties. Le rendre cliquable
     * depuis ces écrans sans cette route coûterait une requête par ligne affichée — ici
     * elle n'a lieu qu'au clic. Le périmètre y est relu, et un numéro introuvable dit
     * pourquoi plutôt que de laisser croire à une panne.
     */
    Route::get('/parc-vehicules/fiche/{numero}', OuvrirLaFicheParSonNumero::class)
        ->name('parc-fiche.numero')
        ->where('numero', '[A-Za-z0-9\s\-\x{00B0}]{1,40}');

    // L'état des impayés a son groupe, plus bas : il s'ouvre à plus de rôles que le reste.
    // Le rapprochement CA / impayés reste ici, parce qu'il lit le chiffre d'affaires.
    Volt::route('/rapprochement-ca-impayes', 'pilotage.rapprochement-ca-impayes')->name('rapprochement-ca-impayes');

    /*
     * Le rapprochement prospection / devis.
     *
     * Il est ici, avec l'exploitation, et non dans le module Commercial : confirmer un
     * rapprochement porte un devis au compte d'un commercial, c'est-à-dire un chiffre à
     * quelqu'un. Ce geste appartient à celui qui arbitre, pas à celui qui est compté — un
     * commercial qui se rattacherait lui-même les devis de l'atelier n'aurait aucun mal à
     * gonfler sa performance.
     */
    Volt::route('/rapprochement-prospections-devis', 'pilotage.rapprochement-prospections-devis')
        ->name('rapprochement.prospections-devis');
});

/*
 * L'état des impayés — ouvert le 07/10 à la comptabilité et à l'équipe du recouvrement.
 *
 * « Donne accès du module impayés à la comptabilité, au recouvrement (superviseur et
 * agent). » La comptabilité encaisse ce que cet état réclame, le recouvrement le poursuit :
 * les deux lisaient la créance dans le module Recouvrement sans voir l'état d'où elle vient.
 * Écrire reste borné par `Site::visiblesPour()` : le caissier crée dans son atelier,
 * l'équipe du recouvrement — rattachée à aucun lieu — lit, modifie et règle, mais ne crée
 * pas la facture qu'elle encaisse.
 */
Route::middleware(['auth', 'role:gerant|responsable_ville|responsable_site|caissier|superviseur_recouvrement|agent_recouvrement'])->group(function () {
    /*
     * Pourquoi l'état est rangé ici.
     *
     * Il est ici et non dans le module Recouvrement, et le choix se défend : ce que le
     * superviseur de veille tient dans son classeur, c'est l'état du chiffre d'affaires et de
     * ses règlements — un indicateur de l'exploitation. Le recouvrement, lui, poursuit les
     * créances que cet état fait apparaître ; il les lit, il ne les relève pas.
     *
     * Fermé au responsable commercial, comme les charges et la trésorerie : animer une équipe
     * de vente ne donne aucun titre à lire ce que les clients de l'entreprise doivent.
     */
    Volt::route('/impayes', 'pilotage.impayes')->name('impayes');
    // La reprise du classeur a son adresse propre : c'est une page qu'on ouvre à côté de
    // l'autre pour comparer, pas un volet qu'on replie sous elle.
    Volt::route('/impayes/etat-initial', 'pilotage.impayes-etat-initial')->name('impayes.etat-initial');
    // Un versement unique qui a soldé plusieurs factures. La référence n'était qu'une
    // étiquette : on voyait la part d'une créance sans jamais voir le chèque, alors que
    // la question qu'on pose au client est celle du versement entier.
    Volt::route('/impayes/reglement/{reference}', 'pilotage.reglement-global')
        ->name('impayes.reglement')->where('reference', '[A-Za-z0-9\-]+');
    // Le détail d'une créance a sa page, comme la fiche d'un véhicule : il se lit au large,
    // se rouvre dans un autre onglet et se transmet. Déplié sous sa ligne, il poussait le
    // tableau vers le bas et se perdait au premier changement de page.
    Volt::route('/impayes/creance/{creance}', 'pilotage.impayes-detail')
        ->name('impayes.detail')->whereNumber('creance');
});

/*
 * La création d'accès est ouverte à un rôle de plus : le superviseur recouvrement, qui
 * nomme ses agents. L'écran est le même, mais il n'y voit que ce que HierarchieAcces lui
 * laisse voir — les agents de recouvrement, et personne d'autre. Route séparée pour que
 * les six écrans de pilotage, eux, ne s'ouvrent pas à lui : il n'a pas à lire le chiffre
 * d'affaires des villes.
 */
Route::middleware(['auth', 'role:gerant|responsable_ville|responsable_site|superviseur_recouvrement'])->group(function () {
    Volt::route('/acces/creer', 'pilotage.acces-creer')->name('acces.creer');

    /*
     * Reprendre un accès existant. Il manquait purement et simplement : on créait,
     * on révoquait, on supprimait — corriger une adresse mal tapée obligeait à
     * supprimer puis recréer, donc à perdre le lien entre la personne et ce qu'elle
     * avait déjà écrit.
     *
     * La fiche a sa page : les champs y sont au large, et l'adresse se partage.
     */
    Volt::route('/acces/{utilisateur}/modifier', 'pilotage.acces-modifier')->name('acces.modifier');
    Route::post('/acces/{utilisateur}/modifier', [AccesController::class, 'update'])
        ->name('acces.modifier.enregistrer');

    /*
     * Révoquer, renvoyer, supprimer : trois gestes qui ferment ou rouvrent l'accès de
     * quelqu'un. Ils reposaient sur la couche interactive et ne partaient donc jamais
     * dans un navigateur où celle-ci ne démarre pas — sans erreur, sans trace. Ce sont
     * exactement les gestes qui ne doivent jamais échouer en silence.
     */
    Route::post('/acces/{utilisateur}/agir', [AccesController::class, 'agir'])->name('acces.agir');
});

/*
 * L'annuaire s'arrête au superviseur. Le gérant y voit toute son entreprise, le
 * superviseur sa seule ville — c'est le service qui le détermine, d'après l'identité
 * du lecteur, jamais d'après un paramètre reçu. Le responsable de site en est écarté :
 * il n'encadre qu'un lieu, dont il connaît déjà les quelques noms.
 */
Route::middleware(['auth', 'role:gerant|responsable_ville'])->group(function () {
    Route::get('/annuaire.pdf', TelechargerAnnuaire::class)->name('annuaire');
});
