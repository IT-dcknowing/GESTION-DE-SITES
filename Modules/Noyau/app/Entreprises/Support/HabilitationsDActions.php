<?php

namespace Modules\Noyau\Entreprises\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Modules\Noyau\Entreprises\Modeles\HabilitationAction;

/**
 * Qui peut saisir, modifier, qui peut supprimer — 26/10.
 *
 * « Une section me permettant de donner des habilitations de suppression et de modification à
 * certains rôles déjà créés ou à certains utilisateurs précisément ; les boutons apparaissent chez
 * ceux qui ont ces habilitations. »
 *
 * **Le code dit qui a le geste au départ** (`defaut`) : ce que chaque écran permettait avant le
 * 26/10, pour qu'une table vide ne change rien. La Maintenance y ajoute un rôle ou un compte, ou
 * retire le geste à un rôle du départ — sauf au gérant, qui répond de l'entreprise.
 *
 * L'ordre de lecture : ce qui est dit du compte lui-même l'emporte ; sinon, un de ses rôles qui a
 * reçu le geste le lui donne ; sinon, un rôle du départ qui ne l'a pas perdu. Le bouton se lit ici
 * **et** l'action se revérifie ici : un bouton caché n'a jamais autorisé personne.
 *
 * Ce qui ne se décide pas ici : les verrous de chaque écran (une créance réglée ou importée ne
 * s'efface pas, une ligne venue d'un fichier garde ses colonnes). L'habilitation ouvre le geste,
 * elle ne lève pas ces verrous.
 */
final class HabilitationsDActions
{
    public const DOMAINES = [
        'creances' => [
            'libelle' => 'Créances — état des impayés',
            'actions' => [
                'modifier' => [
                    'libelle' => 'Modifier une créance',
                    'defaut' => ['gerant', 'responsable_ville', 'responsable_site', 'caissier', 'superviseur_recouvrement', 'agent_recouvrement'],
                ],
                'supprimer' => [
                    'libelle' => 'Supprimer une créance',
                    'defaut' => ['gerant'],
                ],
            ],
        ],
        // La page « Fusion / correction » de l'état des impayés — 27/10 : « une page que je pourrai
        // attribuer à partir du Super admin ». La clé reste `fusionner` (02/11 : les deux gestes), et
        // avec elle les habilitations déjà accordées en ligne.
        'clients_impayes' => [
            'libelle' => "Clients de l'état des impayés",
            'actions' => [
                'fusionner' => [
                    'libelle' => 'Fusion / correction des clients (état des impayés)',
                    'defaut' => ['gerant'],
                ],
            ],
        ],
        // La fusion / correction des clients, sur les données du recouvrement — 28/10, la fusion ajoutée
        // le 02/11. La clé reste `corriger`. Le gérant seul par défaut (le propriétaire, 28/10 : pas le
        // superviseur du recouvrement d'office).
        'tiers_recouvrement' => [
            'libelle' => 'Clients du recouvrement',
            'actions' => [
                'creer' => [
                    'libelle' => 'Créer un client / tiers (recouvrement)',
                    'defaut' => ['gerant', 'superviseur_recouvrement', 'responsable_ville'],
                ],
                'corriger' => [
                    'libelle' => 'Fusion / correction des clients (recouvrement)',
                    'defaut' => ['gerant'],
                ],
            ],
        ],
        // Le module Rapport — 06/11 : « par défaut, personne ne doit avoir l'habilitation ; seul le Super
        // admin l'accorde ». `defaut` est donc vide : aucun rôle, pas même le gérant, ne l'ouvre tant que
        // Maintenance › Habilitations ne l'a pas accordé à un rôle ou à un compte précis.
        'rapport' => [
            'libelle' => 'Rapport financier',
            'actions' => [
                'voir' => [
                    'libelle' => 'Ouvrir le module Rapport (présentation, CA, recouvrement, charges, conclusion, commerciaux, année précédente)',
                    'defaut' => [],
                ],
                'deposer' => [
                    'libelle' => 'Déposer des fichiers et saisir des pièces dans le Rapport (impôts, CNPS, récapitulatifs)',
                    'defaut' => [],
                ],
                'ia' => [
                    'libelle' => 'Utiliser l\'assistant IA du Rapport (analyse globale, conversation, documents, dépôt par le chat)',
                    'defaut' => [],
                ],
            ],
        ],
        /*
         * L'imputation comptable — 25/11 : « un module donné par habilitation ». Le gérant l'a au départ,
         * et lui seul ; la Maintenance l'ouvre à un rôle ou à un compte précis (la comptabilité, un
         * cabinet). Chaque geste suppose `voir`. Les noms sont lus ailleurs tels quels (l'écran IA du
         * Super admin cite `comptabilite.imputer_ia`) : ne pas les renommer.
         */
        'comptabilite' => [
            'libelle' => 'Comptabilité — écritures et imputation',
            'actions' => [
                'voir' => [
                    'libelle' => 'Ouvrir les écritures comptables (journal, paramétrage, propositions de l\'IA) et leurs pièces justificatives',
                    'defaut' => ['gerant'],
                ],
                'generer' => [
                    'libelle' => 'Générer les écritures d\'un exercice et enregistrer le paramétrage des comptes',
                    'defaut' => ['gerant'],
                ],
                'lire_tva' => [
                    'libelle' => 'Recopier la TVA lue sur une facture de vente et joindre le PDF d\'une pièce',
                    'defaut' => ['gerant'],
                ],
                'deverser' => [
                    'libelle' => 'Déverser les écritures prêtes et leurs justificatifs vers COMPTAFLOW',
                    'defaut' => ['gerant'],
                ],
                'imputer_ia' => [
                    'libelle' => 'Demander à l\'IA des propositions d\'imputation, les valider ou les rejeter',
                    'defaut' => ['gerant'],
                ],
            ],
        ],
        /*
         * Le connecteur MCP — 30/11 : « brancher Claude sur GESTION-DE-SITES ». Le gérant l'a au départ,
         * et lui seul : un jeton ouvre à un outil extérieur tout ce que le compte lit. Le Super admin
         * l'accorde à un rôle ou à un compte, entreprise par entreprise (page Intelligence artificielle,
         * section MCP), et doit en plus avoir activé le connecteur pour l'entreprise. Les outils
         * revérifient ensuite chacun l'habilitation de ce qu'ils lisent (`rapport.voir`,
         * `comptabilite.voir`…) : `utiliser` ouvre la porte, pas les pièces.
         */
        'mcp' => [
            'libelle' => 'Connecteur MCP — Claude branché sur l\'application',
            'actions' => [
                'utiliser' => [
                    'libelle' => 'Créer son jeton et interroger l\'application depuis Claude (lecture seule, dans son périmètre)',
                    'defaut' => ['gerant'],
                ],
            ],
        ],
        /*
         * Le module Assistant — 26/11 : « une IA qui agit dans l'application comme l'utilisateur ».
         *
         * `utiliser` (discuter, lire) : le gérant au départ. L'assistant ne lit que ce que le périmètre
         * du compte lui ouvre, et le gérant voit déjà toute l'entreprise ; mais chaque question envoie
         * des chiffres au fournisseur d'IA, et c'est au gérant, qui répond de l'entreprise, d'en
         * décider pour les autres (Maintenance › Habilitations, ou Super admin › IA).
         *
         * `agir` (proposer des gestes à confirmer) : personne au départ, pas même le gérant. Même
         * confirmé un à un, un geste écrit dans les données réelles ; le propriétaire l'ouvre
         * explicitement, comme le module Rapport du 06/11. Chaque geste exige en plus l'habilitation
         * que l'écran concerné demanderait (`ActionConfirmable::autorisee`).
         */
        'assistant' => [
            'libelle' => 'Assistant IA de l\'application',
            'actions' => [
                'utiliser' => [
                    'libelle' => 'Ouvrir le module Assistant : discuter avec l\'IA, qui lit les données dans le périmètre du compte',
                    'defaut' => ['gerant'],
                ],
                'agir' => [
                    'libelle' => 'Laisser l\'Assistant proposer des gestes (supprimer une pièce importée, corriger un client, mettre à jour un objectif…), exécutés seulement après confirmation',
                    'defaut' => [],
                ],
            ],
        ],
        'pieces_fournisseurs' => [
            'libelle' => 'Pièces fournisseurs — charges fournisseurs',
            'actions' => [
                // La saisie manuelle, le portage d'une facture FNE, l'actualisation du portail,
                // le dépôt de secours et l'enregistrement des règlements. Une page cochée dans
                // un rôle configuré ne suffit pas : ce geste engage réellement l'entreprise.
                'ecrire' => [
                    'libelle' => 'Créer, porter, actualiser et régler les factures fournisseurs',
                    'defaut' => ['gerant', 'responsable_ville', 'caissier'],
                ],
                'modifier' => [
                    'libelle' => 'Modifier une pièce',
                    'defaut' => ['gerant', 'responsable_ville', 'caissier'],
                ],
                // Aucun écran n'effaçait une pièce avant le 26/10 : le gérant le peut désormais.
                'supprimer' => [
                    'libelle' => 'Supprimer une pièce',
                    'defaut' => ['gerant'],
                ],
            ],
        ],
    ];

    /** Le rôle à qui le geste ne se retire pas. */
    public const INAMOVIBLE = 'gerant';

    public static function accorde(?User $compte, string $domaine, string $action): bool
    {
        $definition = self::DOMAINES[$domaine]['actions'][$action] ?? null;

        if ($compte === null || $definition === null) {
            return false;
        }

        $lignes = self::lignes()->where('domaine', $domaine)->where('action', $action);

        $duCompte = $lignes->firstWhere('user_id', $compte->id);

        if ($duCompte !== null) {
            return (bool) $duCompte->accorde;
        }

        $roles = $compte->getRoleNames()->all();

        // Pour chaque rôle, la ligne de son entreprise l'emporte sur la ligne commune (25/11) : on peut
        // retirer chez Bêta ce qui est accordé partout, ou accorder chez Alpha seulement.
        $parRole = self::lignesDeRolePour($lignes, $compte->entreprise_id !== null ? (int) $compte->entreprise_id : null);

        if ($parRole->where('accorde', true)->whereIn('role', $roles)->isNotEmpty()) {
            return true;
        }

        $retires = $parRole->where('accorde', false)->pluck('role')
            ->reject(fn ($role) => $role === self::INAMOVIBLE)->all();

        // Un rôle créé dans la Maintenance reçoit les gestes de base du module qu'il a choisi.
        // Cocher « Fournisseurs » signifie pouvoir créer et traiter les pièces ; aucun détour
        // par Maintenance → Habilitations n'est nécessaire. Un retrait explicite reste possible.
        $rolesDeBase = $definition['defaut'];

        if ($domaine === 'pieces_fournisseurs' && in_array($action, ['ecrire', 'modifier'], true)) {
            foreach ($roles as $role) {
                if (CatalogueDesPages::estConfigure($role)
                    && in_array('fournisseurs', CatalogueDesPages::pagesDe($compte), true)) {
                    $rolesDeBase[] = $role;
                }
            }
        }

        return array_intersect($roles, array_diff(array_unique($rolesDeBase), $retires)) !== [];
    }

    /**
     * Les lignes de rôle qui valent pour un compte de cette entreprise, une par rôle : celle de
     * l'entreprise si elle existe, sinon la ligne commune.
     *
     * @param  Collection<int, HabilitationAction>  $lignes  les lignes d'un seul geste
     * @return Collection<string, HabilitationAction>
     */
    public static function lignesDeRolePour(Collection $lignes, ?int $entrepriseId): Collection
    {
        // `toBase()` : le `merge()` d'une collection Eloquent fusionne par identifiant de ligne, pas par
        // rôle — les deux lignes du gérant y restaient côte à côte et l'accord commun l'emportait.
        $deRole = $lignes->toBase()->whereNull('user_id');
        $communes = $deRole->whereNull('entreprise_id')->keyBy('role');

        if ($entrepriseId === null) {
            return $communes;
        }

        return $communes->merge($deRole->where('entreprise_id', $entrepriseId)->keyBy('role'));
    }

    /**
     * Les rôles qui ont le geste, tel que la Maintenance le lit : ceux du départ moins les retirés,
     * plus les accordés — pour toutes les entreprises. Ce qui ne vaut que pour une entreprise est
     * rendu à part (`parEntreprise`).
     *
     * @return array{defaut: list<string>, retires: list<string>, accordes: list<string>, comptes: Collection<int, HabilitationAction>, parEntreprise: Collection<int, HabilitationAction>}
     */
    public static function etat(string $domaine, string $action): array
    {
        $lignes = self::lignes()->where('domaine', $domaine)->where('action', $action);
        $parRole = $lignes->whereNull('user_id')->whereNull('entreprise_id');

        return [
            'defaut' => self::DOMAINES[$domaine]['actions'][$action]['defaut'] ?? [],
            'retires' => $parRole->where('accorde', false)->pluck('role')->values()->all(),
            'accordes' => $parRole->where('accorde', true)->pluck('role')->values()->all(),
            'comptes' => $lignes->whereNotNull('user_id')->values(),
            'parEntreprise' => $lignes->whereNull('user_id')->whereNotNull('entreprise_id')->values(),
        ];
    }

    public static function existe(string $domaine, string $action): bool
    {
        return isset(self::DOMAINES[$domaine]['actions'][$action]);
    }

    /**
     * Toutes les lignes, lues une fois par requête : un tableau de cent créances demande cent fois
     * son bouton.
     *
     * @return Collection<int, HabilitationAction>
     */
    public static function lignes(): Collection
    {
        if (app()->bound('habilitations-actions')) {
            return app('habilitations-actions');
        }

        // Avant la migration du 26/10, le code seul décide.
        $lignes = Schema::hasTable('habilitations_actions')
            ? HabilitationAction::query()->with('utilisateur:id,name,email,entreprise_id')->get()
            : collect();

        app()->instance('habilitations-actions', $lignes);

        return $lignes;
    }

    /** À appeler après une écriture : la requête en cours relira les habilitations. */
    public static function oublier(): void
    {
        app()->forgetInstance('habilitations-actions');
    }
}
