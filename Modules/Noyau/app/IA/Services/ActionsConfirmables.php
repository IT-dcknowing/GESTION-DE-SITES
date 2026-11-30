<?php

namespace Modules\Noyau\IA\Services;

use App\Models\User;
use App\Support\SchemaDisponible;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Noyau\IA\Contrats\ActionConfirmable;
use Modules\Noyau\IA\Modeles\ActionIA;

/**
 * Les actions que l'IA propose et qu'une personne confirme — 26/11.
 *
 * « L'IA propose l'action avec ses paramètres ; l'interface affiche un récapitulatif avant → après ;
 * l'utilisateur clique Confirmer ; le serveur revérifie droits et données puis exécute ; trace
 * d'activité « par l'assistant, confirmé par X ». Aucune action sans confirmation humaine. »
 *
 * Chaque module a son catalogue fermé (`CATALOGUE`) : l'IA ne peut proposer que ce qui y figure, et
 * seulement ce que le compte aurait le droit de faire à l'écran. Une action se confirme par le compte
 * qui l'a demandée, et par lui seul ; elle ne s'exécute qu'une fois (passage atomique de
 * « proposée » à « en cours »).
 */
final class ActionsConfirmables
{
    /** @var array<string, list<class-string<ActionConfirmable>>> */
    public const CATALOGUE = [
        'rapport' => [
            \Modules\Noyau\IA\Actions\EnregistrerLAnalyse::class,
            \Modules\Noyau\IA\Actions\GenererUnDocument::class,
            \Modules\Noyau\IA\Actions\DeposerUnePiece::class,
        ],
        // Le module Assistant (26/11) : cinq gestes choisis parce qu'un service de l'écran les porte
        // déjà, avec ses verrous. Pour en ajouter un : docs/ASSISTANT-IA-ACTIONS.md.
        'assistant' => [
            \Modules\Noyau\IA\Actions\SupprimerUnePieceImportee::class,
            \Modules\Noyau\IA\Actions\RelierUneProspectionASonDevis::class,
            \Modules\Noyau\IA\Actions\ModifierUnObjectif::class,
            \Modules\Noyau\IA\Actions\CorrigerUnClient::class,
            \Modules\Noyau\IA\Actions\EnregistrerLaTvaLue::class,
        ],
    ];

    public static function disponible(): bool
    {
        return SchemaDisponible::table('actions_ia');
    }

    /** Le droit d'agir par l'assistant de ce module, en plus de l'habilitation propre à chaque geste. */
    public static function droitDuModule(string $module, User $compte): bool
    {
        return match ($module) {
            'rapport' => HabilitationsDActions::accorde($compte, 'rapport', 'voir') && HabilitationsDActions::accorde($compte, 'rapport', 'ia'),
            'assistant' => HabilitationsDActions::accorde($compte, 'assistant', 'utiliser') && HabilitationsDActions::accorde($compte, 'assistant', 'agir'),
            default => false,
        };
    }

    /** @return array<string, ActionConfirmable> */
    public static function catalogue(string $module): array
    {
        $actions = [];

        foreach (self::CATALOGUE[$module] ?? [] as $classe) {
            $action = new $classe;
            $actions[$action->nom()] = $action;
        }

        return $actions;
    }

    /**
     * Les outils que l'IA voit : seulement les gestes que ce compte pourrait faire lui-même. Les
     * autres ne lui sont pas même décrits.
     *
     * @return list<array<string, mixed>>
     */
    public static function outils(string $module, User $compte): array
    {
        if (! self::disponible() || ! self::droitDuModule($module, $compte)) {
            return [];
        }

        return array_values(array_map(fn (ActionConfirmable $a) => [
            'name' => $a->nom(),
            'description' => $a->description().' Ne s\'exécute pas : affiche une proposition que l\'utilisateur confirme ou rejette dans l\'écran.',
            'parameters' => $a->parametres(),
        ], array_filter(self::catalogue($module), fn (ActionConfirmable $a) => $a->autorisee($compte))));
    }

    public static function estUneAction(string $module, string $nom): bool
    {
        return isset(self::catalogue($module)[$nom]);
    }

    /**
     * L'IA propose : rien n'est exécuté, la proposition est inscrite avec son récapitulatif.
     * Rend ce qui est dit à l'IA.
     *
     * @param  array<string, mixed>  $p
     * @param  array<string, mixed>  $contexte  `discussion_id`, `message_id`, et ce que le module impose (l'exercice)
     * @param  array<string, mixed>  $imposes  paramètres posés par le serveur, qui écrasent ceux de l'IA
     */
    public static function proposer(string $module, User $compte, string $nom, array $p, array $contexte = [], array $imposes = []): string
    {
        $action = self::catalogue($module)[$nom] ?? null;

        if ($action === null || ! self::disponible()) {
            return 'Outil inconnu : '.$nom;
        }

        if (! self::droitDuModule($module, $compte) || ! $action->autorisee($compte)) {
            return 'Refusé : ce compte n\'a pas l\'habilitation pour ce geste.';
        }

        // Les clés réservées (`_…`) ne viennent jamais de l'IA.
        $p = array_filter($p, fn ($cle) => ! str_starts_with((string) $cle, '_'), ARRAY_FILTER_USE_KEY) + $imposes;

        try {
            $recap = $action->preparer($compte, $p);
        } catch (RefusDAction $e) {
            return 'Refusé : '.$e->getMessage();
        }

        $proposition = ActionIA::query()->create([
            'entreprise_id' => $compte->entreprise_id, 'user_id' => $compte->id,
            'discussion_id' => $contexte['discussion_id'] ?? null, 'message_id' => $contexte['message_id'] ?? null,
            'module' => $module, 'action' => $nom, 'parametres' => $p, 'recapitulatif' => $recap, 'statut' => ActionIA::PROPOSEE,
        ]);

        return 'Proposition n°'.$proposition->id.' affichée à l\'utilisateur : « '.$recap['titre'].' ». '
            .'Elle n\'est PAS exécutée : elle attend qu\'il clique Confirmer ou Rejeter dans l\'écran. Dis-le-lui.';
    }

    /** Les propositions d'une conversation, pour l'écran. @return Collection<int, ActionIA> */
    public static function deLaDiscussion(User $compte, ?int $discussionId): Collection
    {
        if (! self::disponible() || ! $discussionId) {
            return collect();
        }

        return ActionIA::query()->where('entreprise_id', $compte->entreprise_id)->where('user_id', $compte->id)
            ->where('discussion_id', $discussionId)->orderBy('id')->get();
    }

    /**
     * La personne confirme : droits et données revérifiés, puis le service de l'écran, puis la trace.
     *
     * @throws RefusDAction
     */
    public static function confirmer(User $compte, int $id): ActionIA
    {
        $proposition = self::sienne($compte, $id);
        $action = self::catalogue($proposition->module)[$proposition->action] ?? null;

        if ($proposition->statut !== ActionIA::PROPOSEE) {
            throw new RefusDAction('Cette proposition a déjà été traitée.');
        }

        if ($action === null || ! self::droitDuModule($proposition->module, $compte) || ! $action->autorisee($compte)) {
            abort(403, 'Ce geste ne vous est pas ouvert.');
        }

        // Un seul passage : deux clics, deux onglets, ne font pas deux exécutions.
        if (ActionIA::query()->whereKey($proposition->id)->where('statut', ActionIA::PROPOSEE)->update(['statut' => 'en_cours']) === 0) {
            throw new RefusDAction('Cette proposition a déjà été traitée.');
        }

        try {
            $action->preparer($compte, $proposition->parametres);
            $resultat = DB::transaction(fn () => $action->executer($compte, $proposition->parametres));
        } catch (RefusDAction $e) {
            $proposition->forceFill(['statut' => ActionIA::ECHOUEE, 'resultat' => $e->getMessage(), 'decide_par' => $compte->id, 'decide_le' => now()])->save();

            throw $e;
        }

        $proposition->forceFill(['statut' => ActionIA::EXECUTEE, 'resultat' => mb_substr($resultat, 0, 2000), 'decide_par' => $compte->id, 'decide_le' => now()])->save();

        activity()->causedBy($compte)->performedOn($proposition)
            ->withProperties(['par' => 'assistant', 'module' => $proposition->module, 'action' => $proposition->action,
                'parametres' => $proposition->parametres, 'recapitulatif' => $proposition->recapitulatif, 'confirme_par' => $compte->name])
            ->log('Assistant IA — '.($proposition->recapitulatif['titre'] ?? $proposition->action).' : par l\'assistant, confirmé par '.$compte->name);

        return $proposition;
    }

    public static function rejeter(User $compte, int $id): ActionIA
    {
        $proposition = self::sienne($compte, $id);
        ActionIA::query()->whereKey($proposition->id)->where('statut', ActionIA::PROPOSEE)
            ->update(['statut' => ActionIA::REJETEE, 'decide_par' => $compte->id, 'decide_le' => now()]);

        return $proposition->fresh();
    }

    /** La proposition de ce compte, ou 404 : celle d'un autre n'existe pas pour lui. */
    private static function sienne(User $compte, int $id): ActionIA
    {
        abort_unless(self::disponible(), 404);

        return ActionIA::query()->where('entreprise_id', $compte->entreprise_id)->where('user_id', $compte->id)->findOrFail($id);
    }
}
