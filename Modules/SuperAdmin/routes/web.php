<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;
use Modules\Noyau\Commun\Controleurs\TelechargerAnnuaire;
use Modules\SuperAdmin\Http\Controllers\CodesAtelierController;
use Modules\SuperAdmin\Http\Controllers\ConfigurationIAController;
use Modules\SuperAdmin\Http\Controllers\SwitchController;

/*
|--------------------------------------------------------------------------
| Super Admin — la plateforme, hors périmètre d'une entreprise
|--------------------------------------------------------------------------
| Chaque écran porte en plus une habilitation : un Super Admin secondaire ne
| voit que les sections qui lui ont été ouvertes.
*/

Route::middleware(['auth', 'role:super_admin'])
    ->prefix('super-admin')->name('super-admin.')
    ->group(function () {
        Volt::route('/', 'superadmin.tableau-de-bord')->name('dashboard')->middleware('habilitation:dashboard');
        Volt::route('/entreprises', 'superadmin.entreprises-liste')->name('entreprises.index')->middleware('habilitation:entreprises');
        Volt::route('/entreprises/{entreprise}', 'superadmin.entreprises-detail')->name('entreprises.show')->middleware('habilitation:entreprises');
        Volt::route('/acces', 'superadmin.acces-liste')->name('acces.index')->middleware('habilitation:acces');
        Volt::route('/acces/creer', 'superadmin.acces-creer')->name('acces.creer')->middleware('habilitation:acces');
        // Rattrapage (15/10) : ce que les accès créés avant une nouveauté n'ont jamais renseigné —
        // pour l'instant, s'ils sont concernés par les objectifs de l'entreprise.
        Volt::route('/acces/rattrapage', 'superadmin.acces-rattrapage')->name('acces.rattrapage')->middleware('habilitation:acces');
        // Même écran que la création : les champs sont les mêmes, et corriger un accès
        // dans une ligne de tableau donnait un formulaire à l'étroit, illisible dès que
        // l'adresse dépassait la largeur de la colonne.
        Volt::route('/acces/{utilisateur}/modifier', 'superadmin.acces-creer')->name('acces.modifier')->middleware('habilitation:acces');
        // Un téléchargement n'est pas une page Livewire : il lui faut une vraie réponse
        // HTTP. Le paramètre ?entreprise= restreint le document à une seule entreprise.
        Route::get('/annuaire.pdf', TelechargerAnnuaire::class)->name('annuaire')->middleware('habilitation:acces');
        Volt::route('/administrateurs', 'superadmin.administrateurs')->name('administrateurs')->middleware('habilitation:acces');

        /*
         * Les codes d'atelier, personne par personne. Même habilitation que les accès :
         * donner son code à quelqu'un, c'est décider de quel atelier recevra son travail —
         * cela relève de qui ouvre les comptes, pas d'une section de plus.
         */
        Volt::route('/codes', 'superadmin.codes')->name('codes')->middleware('habilitation:acces');
        Route::post('/codes', [CodesAtelierController::class, 'update'])
            ->name('codes.enregistrer')->middleware('habilitation:acces');
        /*
         * Les codes vus dans les imports et qui n'appartiennent à aucun compte : on y note
         * qui les porte, sans rien leur ouvrir. Même habilitation, puisque c'est la même
         * donnée regardée par l'autre bout.
         */
        Route::post('/codes/import', [CodesAtelierController::class, 'declarer'])
            ->name('codes.import')->middleware('habilitation:acces');
        Volt::route('/journal', 'superadmin.journal')->name('journal.index')->middleware('habilitation:journal');
        // Même habilitation que le journal : les deux écrans répondent à la même
        // question — que s'est-il passé, et par qui. Ouvrir une section de plus aurait
        // laissé les administrateurs secondaires déjà habilités devant un onglet mort.
        Volt::route('/tracabilite', 'superadmin.tracabilite')->name('tracabilite')->middleware('habilitation:journal');
        Volt::route('/maintenance', 'superadmin.maintenance')->name('maintenance')->middleware('habilitation:maintenance');
        Volt::route('/comptaflow/liaison', 'superadmin.comptaflow-liaison')
            ->name('comptaflow.liaison')->middleware('habilitation:maintenance');
        Volt::route('/intelligence-artificielle', 'superadmin.configuration-ia')
            ->name('ia.configuration')->middleware('habilitation:maintenance');
        Route::post('/intelligence-artificielle', [ConfigurationIAController::class, 'store'])
            ->name('ia.enregistrer')->middleware('habilitation:maintenance');
        Route::post('/intelligence-artificielle/affectation', [ConfigurationIAController::class, 'affecter'])
            ->name('ia.affecter')->middleware('habilitation:maintenance');
        Route::post('/intelligence-artificielle/tester', [ConfigurationIAController::class, 'tester'])
            ->name('ia.tester')->middleware('habilitation:maintenance');
        // 25/11 : une IA pour tous les usages en un geste, et l'usage de l'IA accordé par entreprise.
        Route::post('/intelligence-artificielle/partout', [ConfigurationIAController::class, 'affecterPartout'])
            ->name('ia.affecter-partout')->middleware('habilitation:maintenance');
        Route::post('/intelligence-artificielle/habilitations', [ConfigurationIAController::class, 'habiliter'])
            ->name('ia.habiliter')->middleware('habilitation:maintenance');
        Route::post('/intelligence-artificielle/habilitations/effacer', [ConfigurationIAController::class, 'effacerHabilitation'])
            ->name('ia.habilitations.effacer')->middleware('habilitation:maintenance');
        // 30/11 : le connecteur MCP (section 5 de la même page) — ouvert par entreprise, jetons révocables.
        Route::post('/intelligence-artificielle/mcp/activer', [\Modules\SuperAdmin\Http\Controllers\ConnecteurMcpController::class, 'activer'])
            ->name('mcp.activer')->middleware('habilitation:maintenance');
        Route::post('/intelligence-artificielle/mcp/jetons/revoquer', [\Modules\SuperAdmin\Http\Controllers\ConnecteurMcpController::class, 'revoquerJeton'])
            ->name('mcp.jetons.revoquer')->middleware('habilitation:maintenance');
        Route::post('/intelligence-artificielle/mcp/oauth/revoquer', [\Modules\SuperAdmin\Http\Controllers\ConnecteurMcpController::class, 'revoquerOAuth'])
            ->name('mcp.oauth.revoquer')->middleware('habilitation:maintenance');
        Route::post('/comptaflow/liaison', [\Modules\SuperAdmin\Http\Controllers\LiaisonComptaflowController::class, 'store'])
            ->name('comptaflow.liaison.store')->middleware('habilitation:maintenance');
        Route::post('/comptaflow/liaison/{liaison}/verifier', [\Modules\SuperAdmin\Http\Controllers\LiaisonComptaflowController::class, 'verifier'])
            ->name('comptaflow.liaison.verifier')->middleware('habilitation:maintenance');
        Route::post('/comptaflow/liaison/tiers/associer', [\Modules\SuperAdmin\Http\Controllers\LiaisonComptaflowController::class, 'associerTiers'])
            ->name('comptaflow.liaison.tiers.associer')->middleware('habilitation:maintenance');
        Route::post('/comptaflow/liaison/fournisseurs/associer', [\Modules\SuperAdmin\Http\Controllers\LiaisonComptaflowController::class, 'associerFournisseur'])
            ->name('comptaflow.liaison.fournisseurs.associer')->middleware('habilitation:maintenance');
        // Un incident par la référence lue sur la page de panne — demandé le 09/10. Même
        // habilitation que la maintenance, où la liste des incidents se trouve.
        Volt::route('/incidents/{reference}', 'superadmin.incident')->name('incident')
            ->where('reference', 'ERR-[A-Za-z0-9]{4,12}')->middleware('habilitation:maintenance');

        /*
         * Entrer dans le compte de quelqu'un pour l'assister. Même habilitation que la
         * gestion des accès : c'est le même pouvoir, exercé autrement.
         */
        // Borné aux nombres : sans cela, « /switch/sortir » se lirait comme un
        // identifiant d'utilisateur et la sortie du mode switch tomberait en 404.
        Route::post('/switch/{utilisateur}', [SwitchController::class, 'entrer'])
            ->whereNumber('utilisateur')
            ->name('switch.entrer')->middleware('habilitation:acces');
    });

/*
 * La sortie du mode switch vit hors du groupe, et ce n'est pas un oubli.
 *
 * Pendant le détour, l'utilisateur authentifié est la personne assistée : elle n'a ni le
 * rôle de super administrateur ni l'habilitation « accès ». Garder la sortie derrière le
 * même filtre enfermerait l'administrateur dans le compte qu'il vient d'ouvrir, sans autre
 * issue que la déconnexion. Elle se garde autrement, et suffisamment : elle ne fait rien si
 * aucune identité d'origine n'est en session, et cette identité n'a pu y être posée que par
 * une entrée légitime.
 */
Route::middleware('auth')->post('/super-admin/switch/sortir', [SwitchController::class, 'sortir'])
    ->name('super-admin.switch.sortir');
