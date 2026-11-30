<?php

namespace Modules\Noyau\Commun\Services;

use App\Models\User;
use Modules\Noyau\Comptabilite\Services\AccesALaComptabilite;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Import\Support\AccesImport;
use Modules\Noyau\Entreprises\Support\CatalogueDesPages;
use Modules\Noyau\Entreprises\Support\RolesCommerciaux;
use Modules\Recouvrement\Support\AccesRecouvrement;

/**
 * Construit le menu du bandeau supérieur selon le rôle de l'utilisateur connecté.
 */
class MenuNavigation
{
    public static function pour(User $utilisateur): array
    {
        self::$pour = $utilisateur;

        if ($utilisateur->hasRole('super_admin')) {
            // Un Super Admin secondaire ne voit que les sections qui lui ont été ouvertes :
            // afficher un onglet menant à un 403 n'aurait aucun intérêt.
            $sections = [
                ['label' => 'Tableau de bord', 'route' => 'super-admin.dashboard', 'section' => 'dashboard'],
                ['label' => 'Entreprises', 'route' => 'super-admin.entreprises.index', 'section' => 'entreprises'],
                ['label' => 'Accès', 'route' => 'super-admin.acces.index', 'actifPattern' => 'super-admin.acces.*', 'section' => 'acces'],
                ['label' => 'Administrateurs', 'route' => 'super-admin.administrateurs', 'section' => 'acces'],
                // Les deux lettres du logiciel d'atelier, données personne par personne :
                // c'est ce qui décide de quel atelier reçoit quel travail.
                ['label' => 'Codes', 'route' => 'super-admin.codes', 'section' => 'acces'],
                ['label' => 'Traçabilité', 'route' => 'super-admin.tracabilite', 'section' => 'journal'],
                ['label' => 'Journal', 'route' => 'super-admin.journal.index', 'section' => 'journal'],
                ['label' => 'Messages', 'route' => 'messages', 'section' => null],
                ['label' => 'Notifications', 'route' => 'mes-notifications', 'section' => null],
                ['label' => 'Maintenance', 'route' => 'super-admin.maintenance', 'section' => 'maintenance'],
                // Les IA de l'application (clés, fournisseurs, affectation par usage) — à côté de la maintenance,
                // où se trouvent les habilitations. 10/11.
                ['label' => 'IA', 'route' => 'super-admin.ia.configuration', 'section' => 'maintenance'],
            ];

            return self::construire(array_filter(
                $sections,
                fn ($onglet) => $onglet['section'] === null || $utilisateur->peutAccederA($onglet['section']),
            ));
        }

        /*
         * Un rôle configuré dans la Maintenance (22/10) : ses sections et ses pages cochées, rien
         * d'autre — un onglet qui mène à un refus vaut moins qu'un onglet absent. Les écrans
         * communs, ouverts à tout compte, se replient sous « Paramètres ».
         */
        if (CatalogueDesPages::roleDe($utilisateur) !== null) {
            return self::construire([
                ...CatalogueDesPages::onglets($utilisateur),
                ['label' => 'Paramètres', 'groupe' => [
                    ['label' => 'Messages', 'route' => 'messages'],
                    ['label' => 'Notifications', 'route' => 'mes-notifications'],
                    ['label' => 'Mon espace', 'route' => 'mon-espace'],
                ]],
            ]);
        }

        /*
         * Le commercial. Son bandeau portait six onglets de même poids, dont quatre qui ne
         * relèvent pas de son métier : ses notes, sa messagerie, ses notifications, ses
         * réglages. Un bandeau où tout se vaut ne dit plus où aller — les deux écrans qu'il
         * ouvre vingt fois par jour y avaient le même relief que celui qu'il ouvre une fois
         * par mois. Les quatre passent donc sous « Paramètres », comme chez le gérant, et
         * ne restent en tête que sa performance et ses prospections.
         */
        if ($utilisateur->hasRole('commercial')) {
            return self::construire([
                ['label' => 'Ma performance individuelle', 'route' => 'ma-performance'],
                ['label' => 'Mes prospections', 'route' => 'mes-prospections'],
                // Les clients qu'il suit, et ses relances — 26/10.
                ['label' => 'Mes clients', 'route' => 'mes-clients'],
                // Qui suit quoi dans l'équipe (29/10), en lecture.
                ['label' => 'Portefeuilles clients', 'route' => 'portefeuilles-clients'],
                // Leurs impayés (28/10) : le recouvrement borné aux clients qu'il suit.
                ['label' => 'Recouvrement', 'route' => 'recouvrement.tableau-de-bord', 'actifPattern' => 'recouvrement.'],
                // Les prospections de toute l'équipe (14/10) : pour ne pas refaire celles d'un collègue.
                ['label' => 'Affichage général', 'route' => 'affichage-general'],
                // En tête et non sous « Paramètres » : c'est là qu'il réclame ses factures,
                // donc son chiffre et sa commission.
                ['label' => 'Correspondances', 'route' => 'correspondances'],
                ['label' => 'Paramètres', 'groupe' => [
                    ['label' => 'Mes notes', 'route' => 'mes-notes'],
                    ['label' => 'Messages', 'route' => 'messages'],
                    ['label' => 'Notifications', 'route' => 'mes-notifications'],
                    ['label' => 'Mon espace', 'route' => 'mon-espace'],
                ]],
            ]);
        }

        /*
         * Le responsable commercial. Il anime les vendeurs d'une ville — et vend lui-même,
         * d'où « Mes prospections » à côté de l'équipe.
         *
         * Son bandeau s'arrête à la chaîne de vente. Ni Charges, ni Trésorerie, ni Caisse,
         * ni Fournisseurs : ces écrans lui répondraient par un refus, et un onglet qui mène
         * à un 403 vaut moins qu'un onglet absent. Ni Import non plus. Le Recouvrement, lui,
         * y entre le 28/10, borné aux clients qu'il suit : « le but d'affecter un client est de
         * voir ses impayés » (`PerimetreCommercialDuRecouvrement`).
         */
        if ($utilisateur->hasRole('responsable_commercial')) {
            return self::construire([
                ['label' => 'Saisie du jour', 'route' => 'saisie-du-jour'],
                ['label' => 'Mes prospections', 'route' => 'mes-prospections'],
                ['label' => 'Mes clients', 'route' => 'mes-clients'],
                // Les impayés des clients qu'il suit (28/10) — les siens, pas ceux de l'équipe.
                ['label' => 'Recouvrement', 'route' => 'recouvrement.tableau-de-bord', 'actifPattern' => 'recouvrement.'],
                ['label' => 'Affichage général', 'route' => 'affichage-general'],
                ['label' => 'Correspondances', 'route' => 'correspondances'],
                ['label' => 'Mon équipe', 'groupe' => [
                    ['label' => 'Commerciaux', 'route' => 'commerciaux'],
                    ['label' => 'Portefeuilles clients', 'route' => 'portefeuilles-clients'],
                    ['label' => 'Prospects', 'route' => 'prospects'],
                    ['label' => 'Devis', 'route' => 'devis'],
                    // Plus de « Chiffre d'affaires » depuis le 12/10 : réservé à la direction.
                ]],
                ['label' => 'Paramètres', 'groupe' => [
                    ['label' => 'Ma performance individuelle', 'route' => 'ma-performance'],
                    ['label' => 'Mes notes', 'route' => 'mes-notes'],
                    ['label' => 'Messages', 'route' => 'messages'],
                    ['label' => 'Notifications', 'route' => 'mes-notifications'],
                    ['label' => 'Mon espace', 'route' => 'mon-espace'],
                ]],
            ]);
        }

        if ($utilisateur->hasRole('caissier')) {
            return self::construire([
                ['label' => 'Tableau de bord', 'route' => 'caissier.tableau-de-bord'],
                ['label' => 'Encaissements', 'route' => 'caissier.encaissements'],
                ['label' => 'Décaissements', 'route' => 'caissier.decaissements'],
                // Les écritures comptables ne sont plus au rôle depuis le 25/11 : voir `construire()`.
                // La comptabilité encaisse ce que le recouvrement poursuit : elle
                // décrochait le téléphone sans pouvoir lire ce qu'un client devait.
                // Consultation seulement — voir AccesRecouvrement.
                ['label' => 'Recouvrement', 'route' => 'recouvrement.tableau-de-bord', 'actifPattern' => 'recouvrement.'],
                // L'état d'où viennent les créances qu'il encaisse — ouvert le 07/10.
                ['label' => 'État des impayés', 'route' => 'impayes', 'actifPattern' => 'impayes'],
                /*
                 * Les indicateurs faits de ses propres écritures, qui lui étaient fermés :
                 * il tenait la caisse sans pouvoir lire l'état de cette caisse, ni la
                 * trésorerie qu'il alimente, ni ce que l'entreprise doit. Lecture seule —
                 * aucune de ces pages n'écrit — et dans son périmètre, comme pour tous.
                 */
                // « Caisse par véhicule » n'est pas listée ici, et c'est voulu : elle ne
                // répond pas à une question qu'on se pose en arrivant, mais à une question
                // qu'on se pose **devant une plaque**. Elle s'ouvre donc depuis l'écran de
                // caisse, là où la plaque est sous les yeux. Un menu qui énumère tout finit
                // par ne plus rien mettre en avant.
                /*
                 * **Caisse et Banques ne sont plus au menu, et c'est voulu — 01/10.**
                 *
                 * « On n'aura plus les liens directs caisse et banque dans les indicateurs,
                 * on va directement passer par la tréso. » La raison tient en une phrase :
                 * ce ne sont pas deux écrans de plus, ce sont les **deux moitiés** de la
                 * trésorerie. Les lister à côté d'elle laisse croire à trois totaux
                 * indépendants, et c'est exactement la confusion qu'on vient de défaire.
                 *
                 * Ils gardent leur adresse et s'ouvrent des deux boutons en tête de la
                 * trésorerie — `/caisse` et `/banques` restent donc partageables.
                 */
                ['label' => 'Trésorerie', 'route' => 'tresorerie'],
                // « Fournisseurs » quitte le menu le 23/10 : la page s'ouvre depuis les Charges.
                ['label' => 'Charges', 'route' => 'charges', 'actifPattern' => 'charges'],
                ['label' => 'Messages', 'route' => 'messages'],
                ['label' => 'Notifications', 'route' => 'mes-notifications'],
                ['label' => 'Paramètres', 'route' => 'mon-espace'],
            ]);
        }

        /*
         * Recouvrement. Les deux rôles du module n'ont que lui : leur bandeau se réduit
         * donc à cette section et aux écrans communs. Les neuf pages sont derrière, dans
         * la barre latérale de la section — un rôle n'y voit que celles qui lui sont
         * ouvertes, et le premier onglet auquel il a droit est sa page d'arrivée.
         */
        if ($utilisateur->hasRole('superviseur_recouvrement') || $utilisateur->hasRole('agent_recouvrement')) {
            $pages = AccesRecouvrement::pagesDe($utilisateur);

            /*
             * Le tableau de bord se détache du reste : c'est la page d'arrivée, celle qui
             * dit d'un coup d'œil ce qui est dû, par qui, depuis quand et à qui c'est
             * confié. Les écrans de travail restent derrière l'onglet « Recouvrement ».
             */
            $onglets = [
                ['label' => 'Tableau de bord', 'route' => 'recouvrement.tableau-de-bord'],
                [
                    'label' => 'Recouvrement',
                    'route' => 'recouvrement.'.(collect($pages)->first(fn ($page) => $page !== 'tableau-de-bord') ?? 'saisie'),
                    'actifPattern' => 'recouvrement.',
                ],
                // L'état d'où viennent les créances qu'on poursuit — ouvert le 07/10.
                ['label' => 'État des impayés', 'route' => 'impayes', 'actifPattern' => 'impayes'],
            ];

            /*
             * Le reste se replie sous « Paramètres », comme chez le commercial et le gérant.
             *
             * « Ajouter un accès » n'y figure que pour le superviseur : c'est lui qui nomme
             * ses agents. L'onglet était offert aux deux, et l'agent tombait sur un refus —
             * la route ne lui est pas ouverte, et elle n'a pas à l'être.
             */
            $general = [];

            if ($utilisateur->hasRole('superviseur_recouvrement')) {
                $general[] = ['label' => 'Ajouter un accès', 'route' => 'acces.creer'];
            }

            $general[] = ['label' => 'Messages', 'route' => 'messages'];
            $general[] = ['label' => 'Notifications', 'route' => 'mes-notifications'];
            $general[] = ['label' => 'Mon espace', 'route' => 'mon-espace'];

            $onglets[] = ['label' => 'Paramètres', 'groupe' => $general];

            return self::construire($onglets);
        }

        $onglets = [];

        $parametres = 'mon-espace';

        if ($utilisateur->hasRole('gerant')) {
            $onglets[] = ['label' => 'Tableau de bord', 'route' => 'tableau-de-bord'];
            $parametres = 'parametres';
        }

        if ($utilisateur->hasRole('responsable_ville') || $utilisateur->hasRole('responsable_site')) {
            $onglets[] = ['label' => 'Saisie du jour', 'route' => 'saisie-du-jour'];
        }

        /*
         * Recouvrement. Le gérant a les dix écrans, contentieux et piste d'audit compris.
         *
         * Le superviseur de ville et la comptabilité y entrent en consultation : elle
         * encaisse ce que le recouvrement poursuit, il répond d'un chiffre d'affaires dont
         * l'encours est la moitié qu'on ne lui montrait pas. AccesRecouvrement décide de ce
         * que chacun y trouve ; ici on se contente d'ouvrir la porte à qui en a une.
         */
        if (AccesRecouvrement::ouvertA($utilisateur)) {
            $onglets[] = ['label' => 'Recouvrement', 'route' => 'recouvrement.tableau-de-bord', 'actifPattern' => 'recouvrement.'];
        }

        /*
         * Import. L'onglet mène à la première page ouverte au rôle : le gérant et le
         * superviseur de ville arrivent sur le dépôt, la comptabilité sur le journal —
         * elle consulte les imports sans en faire.
         */
        $pagesImport = AccesImport::pagesDe($utilisateur);

        if ($pagesImport !== []) {
            $onglets[] = [
                'label' => 'Import',
                'route' => 'import.'.$pagesImport[0],
                'actifPattern' => 'import.',
            ];
        }

        $onglets[] = [
            'label' => 'Indicateurs',
            'groupe' => [
                ['label' => 'Prospects', 'route' => 'prospects'],
                ['label' => 'Affichage général des prospections', 'route' => 'affichage-general'],
                ['label' => 'Devis', 'route' => 'devis'],
                // Entre les deux, l'écran qui les relie : une prospection sans devis et un
                // devis sans commercial sont le même trou, vu de ses deux bords.
                ['label' => 'Rapprochement prospections / devis', 'route' => 'rapprochement.prospections-devis'],
                // L'autre moitié du même trou : ce que le rapprochement ne retrouve pas, le
                // commercial le reconnaît lui-même.
                ['label' => 'Correspondances', 'route' => 'correspondances'],
                ['label' => 'Parc véhicules', 'route' => 'parc-vehicules'],
                ['label' => 'Entrées / sorties', 'route' => 'mouvements-vehicules'],
                ['label' => 'Clients', 'route' => 'clients'],
                ['label' => "Chiffre d'affaires", 'route' => 'chiffre-affaires'],
                /*
                 * L'état des impayés suit immédiatement le chiffre d'affaires, et c'est
                 * voulu : c'est le même chiffre vu par l'autre bout — ce qui a été facturé,
                 * puis ce qui en a été réglé. Les lire l'un sous l'autre est la façon dont
                 * on s'en sert. Le rapprochement, qui les confronte, vient juste après.
                 */
                ['label' => 'État des impayés', 'route' => 'impayes', 'actifPattern' => 'impayes'],
                ['label' => 'Rapprochement CA / impayés', 'route' => 'rapprochement-ca-impayes'],
                ['label' => 'Charges', 'route' => 'charges'],
                ['label' => 'Trésorerie', 'route' => 'tresorerie'],
                // La caisse et les fournisseurs suivent la trésorerie : ce sont les deux
                // faces de la même question — ce qui sort en espèces, et ce qu'on doit
                // encore. Toutes deux viennent d'un fichier du logiciel d'atelier.
                // « Caisse par véhicule » répond à « cette plaque, on a payé quoi dessus » :
                // une question qu'on se pose devant une plaque, pas en ouvrant un menu. Elle
                // garde sa page et son adresse, et s'ouvre depuis l'écran de caisse — d'un
                // bouton en tête, ou en cliquant l'immatriculation d'une ligne.
                /*
                 * **Caisse et Banques ne sont plus au menu, et c'est voulu — 01/10.**
                 *
                 * « On n'aura plus les liens directs caisse et banque dans les indicateurs,
                 * on va directement passer par la tréso. » La raison tient en une phrase :
                 * ce ne sont pas deux écrans de plus, ce sont les **deux moitiés** de la
                 * trésorerie. Les lister à côté d'elle laisse croire à trois totaux
                 * indépendants, et c'est exactement la confusion qu'on vient de défaire.
                 *
                 * Ils gardent leur adresse et s'ouvrent des deux boutons en tête de la
                 * trésorerie — `/caisse` et `/banques` restent donc partageables.
                 */
                /*
                 * **« Fournisseurs » n'est plus au menu — 23/10** : « j'ai demandé de retirer le lien
                 * fournisseur des indicateurs : c'est dans les Charges qu'on le retrouve maintenant ».
                 * La page garde son adresse, et s'ouvre des boutons de la page Charges.
                 */
                ['label' => 'Commerciaux', 'route' => 'commerciaux'],
                // Les clients que suit chaque commercial, et leurs relances — 26/10 ; le responsable de
                // site aussi depuis le 29/10.
                ...(\Modules\Noyau\Exploitation\Services\PortefeuilleCommercial::peutAffecter($utilisateur)
                    ? [['label' => 'Portefeuilles clients', 'route' => 'portefeuilles-clients']] : []),
            ],
        ];

        $general = [
            ['label' => 'Ajouter un accès', 'route' => 'acces.creer'],
        ];

        // Le barème décide de ce qu'un commercial touche à la fin du mois : il n'est
        // proposé qu'au gérant, comme l'écran lui-même.
        if ($utilisateur->hasRole('gerant')) {
            $general[] = ['label' => 'Barème de commission', 'route' => 'bareme-commission'];
            $general[] = ['label' => "Objectifs mensuels de l'entreprise", 'route' => 'objectifs-mensuels'];
        }

        /*
         * Sa performance individuelle, pour qui vend. Un responsable de ville et un
         * responsable de site portent une fiche commercial et des objectifs depuis
         * toujours — mais l'onglet n'avait été donné qu'au commercial, et personne ne
         * voyait donc ses propres chiffres. Le gérant en est exclu : il répond de
         * l'entreprise entière et ne porte pas d'objectif individuel.
         */
        if (RolesCommerciaux::enFaitPartie($utilisateur)) {
            $general[] = ['label' => 'Ma performance individuelle', 'route' => 'ma-performance'];
            // Ses clients et ses relances — 26/10.
            $general[] = ['label' => 'Mes clients', 'route' => 'mes-clients'];
        }

        $onglets[] = [
            'label' => 'Général',
            'groupe' => [
                ...$general,
                ['label' => 'Messages', 'route' => 'messages'],
                ['label' => 'Notifications', 'route' => 'mes-notifications'],
                ['label' => 'Paramètres', 'route' => $parametres],
            ],
        ];

        return self::construire($onglets);
    }

    /** Le compte dont on construit le menu : ses rôles du métier peuvent avoir été modifiés (23/10). */
    private static ?User $pour = null;

    /**
     * Les pages modifiées d'un rôle du métier, appliquées au menu écrit plus haut — 23/10.
     *
     * Une page du catalogue que le Super admin a retirée au rôle disparaît du menu ; une page qu'il
     * lui a ajoutée paraît sous « Pages ajoutées », avant le dernier onglet. Sans modification, le
     * menu reste exactement celui du code.
     */
    private static function selonLesPagesModifiees(array $onglets): array
    {
        $compte = self::$pour;

        if ($compte === null || CatalogueDesPages::modifications() === []) {
            return $onglets;
        }

        $garde = fn (array $item) => ! isset($item['route']) || CatalogueDesPages::decisionDuMetier($compte, $item['route']) !== false;
        $onglets = array_values(array_filter(array_map(function ($onglet) use ($garde) {
            if (isset($onglet['groupe'])) {
                $onglet['groupe'] = array_values(array_filter($onglet['groupe'], $garde));

                return $onglet['groupe'] === [] ? null : $onglet;
            }

            return $garde($onglet) ? $onglet : null;
        }, $onglets)));

        $ajoutees = array_map(fn ($page) => ['label' => CatalogueDesPages::page($page)['libelle'], 'route' => $page],
            CatalogueDesPages::pagesAjoutees($compte));

        if ($ajoutees !== []) {
            array_splice($onglets, max(0, count($onglets) - 1), 0, [['label' => 'Pages ajoutées', 'groupe' => $ajoutees]]);
        }

        return $onglets;
    }

    private static function construire(array $onglets): array
    {
        $onglets = self::selonLesPagesModifiees($onglets);

        /*
         * Les écritures comptables (25/11) : un module donné par habilitation (`comptabilite.*`, le
         * gérant au départ), plus par rôle. Il paraît chez qui l'a reçu, quel que soit son menu ; les
         * propositions de l'IA seulement avec `imputer_ia`. Même règle que les écrans eux-mêmes.
         */
        if (AccesALaComptabilite::peut(auth()->user(), 'voir')) {
            $onglets[] = ['label' => 'Écritures comptables', 'groupe' => [
                ['label' => 'Journal des écritures', 'route' => 'ecritures.index', 'actifPattern' => 'ecritures.index'],
                ['label' => 'Paramétrage des comptes', 'route' => 'ecritures.parametrage'],
                // L'Assistant IA (26/11) : discuter avec `imputer_ia`, confirmer les écritures avec `generer`.
                ...(AccesALaComptabilite::peut(auth()->user(), 'imputer_ia') || AccesALaComptabilite::peut(auth()->user(), 'generer')
                    ? [['label' => 'Assistant IA', 'route' => 'ecritures.assistant', 'actifPattern' => 'ecritures.assistant']] : []),
            ]];
        }

        // Le module Rapport (06/11) : un onglet de plus, pour qui a reçu l'habilitation — personne au départ.
        if (HabilitationsDActions::accorde(auth()->user(), 'rapport', 'voir')) {
            $onglets[] = ['label' => 'Rapport', 'route' => 'rapport', 'actifPattern' => 'rapport'];
        }

        // La liaison MCP (30/11), à côté du Rapport : pour qui a `mcp.utiliser` — le gérant au départ.
        if (HabilitationsDActions::accorde(auth()->user(), 'mcp', 'utiliser')) {
            $onglets[] = ['label' => 'Liaison MCP', 'route' => 'liaison-mcp', 'actifPattern' => 'liaison-mcp'];
        }

        // Le module Assistant (26/11), à côté du Rapport : pour qui a `assistant.utiliser` (le gérant au départ).
        if (HabilitationsDActions::accorde(auth()->user(), 'assistant', 'utiliser')) {
            $onglets[] = ['label' => 'Assistant', 'route' => 'assistant', 'actifPattern' => 'assistant'];
        }

        return array_map(function ($onglet) {
            if (isset($onglet['groupe'])) {
                $items = array_map(fn ($item) => [
                    'label' => $item['label'],
                    'route' => route($item['route']),
                    'actif' => request()->routeIs(($item['actifPattern'] ?? $item['route']).'*'),
                ], $onglet['groupe']);

                return [
                    'label' => $onglet['label'],
                    'groupe' => $items,
                    'actif' => collect($items)->contains('actif', true),
                ];
            }

            return [
                'label' => $onglet['label'],
                'route' => route($onglet['route']),
                'actif' => request()->routeIs(($onglet['actifPattern'] ?? $onglet['route']).'*'),
            ];
        }, $onglets);
    }
}
