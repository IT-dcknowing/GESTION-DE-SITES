<?php

namespace Modules\Noyau\Comptabilite\Services;

use App\Models\User;
use App\Support\SchemaDisponible;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Noyau\IA\Modeles\PropositionEcritureIA;
use Modules\Noyau\IA\Outils\OutilsComptables;
use Modules\Noyau\IA\Services\RefusDAction;

/**
 * Les écritures proposées par l'IA, confirmées groupe par groupe — 26/11.
 *
 * « Une section Propositions IA liste les propositions par groupe avec un bouton Confirmer par
 * groupe et Tout confirmer ; confirmer crée l'opération comptable. » Confirmer demande
 * `comptabilite.generer` — le geste qui écrit les opérations à l'écran Écritures — et rejoue les
 * contrôles du groupe (le plan a pu changer depuis la proposition) avant de passer par le moteur
 * (`GenerateurDEcritures::ecrireUneOperationProposee`). Un groupe ne se confirme qu'une fois.
 *
 * L'entreprise vient du compte ; une proposition d'une autre entreprise n'existe pas (404).
 */
final class PropositionsDEcrituresIA
{
    public static function disponible(): bool
    {
        return SchemaDisponible::table('propositions_ecritures_ia') && GenerateurDEcritures::disponible();
    }

    /** @return Collection<int, PropositionEcritureIA> */
    public static function enAttente(User $compte): Collection
    {
        return self::disponible() ? PropositionEcritureIA::query()->where('entreprise_id', (int) $compte->entreprise_id)
            ->where('statut', PropositionEcritureIA::PROPOSEE)->orderBy('date_operation')->orderBy('id')->limit(200)->get() : collect();
    }

    /** @return Collection<int, PropositionEcritureIA> les dernières décidées, pour mémoire */
    public static function decidees(User $compte, int $limite = 20): Collection
    {
        return self::disponible() ? PropositionEcritureIA::query()->where('entreprise_id', (int) $compte->entreprise_id)
            ->where('statut', '!=', PropositionEcritureIA::PROPOSEE)->latest('decide_le')->limit($limite)->get() : collect();
    }

    /** @throws RefusDAction */
    public static function confirmer(User $compte, int $id): PropositionEcritureIA
    {
        abort_unless(AccesALaComptabilite::peut($compte, 'generer'), 403, 'Confirmer une écriture demande l\'habilitation comptabilite.generer.');
        $proposition = self::sienne($compte, $id);

        if ($proposition->statut !== PropositionEcritureIA::PROPOSEE) {
            throw new RefusDAction('Ce groupe a déjà été traité.');
        }

        // Les contrôles rejoués : le plan, les journaux, les tiers ont pu changer depuis la proposition.
        $groupe = OutilsComptables::verifierLeGroupe((int) $compte->entreprise_id, [
            'date' => $proposition->date_operation->toDateString(), 'journal' => $proposition->code_journal,
            'reference' => $proposition->reference, 'libelle' => $proposition->libelle, 'lignes' => $proposition->lignes,
        ]);

        return DB::transaction(function () use ($compte, $proposition, $groupe) {
            // Un seul passage : deux clics, ou « Tout confirmer » pendant un clic, n'écrivent pas deux fois.
            if (PropositionEcritureIA::query()->whereKey($proposition->id)->where('statut', PropositionEcritureIA::PROPOSEE)
                ->update(['statut' => PropositionEcritureIA::CONFIRMEE, 'decide_par' => $compte->id, 'decide_le' => now()]) === 0) {
                throw new RefusDAction('Ce groupe a déjà été traité.');
            }

            $operation = (new GenerateurDEcritures((int) $compte->entreprise_id))->ecrireUneOperationProposee(
                $proposition->id, $groupe['date'], $groupe['journal'], $groupe['reference'], $groupe['libelle'], $groupe['lignes']);

            $proposition->forceFill(['statut' => PropositionEcritureIA::CONFIRMEE, 'operation_id' => $operation->id, 'decide_par' => $compte->id, 'decide_le' => now()])->save();

            activity()->causedBy($compte)->performedOn($operation)
                ->withProperties(['par' => 'assistant', 'proposition' => $proposition->id, 'lignes' => $groupe['lignes'], 'confirme_par' => $compte->name])
                ->log('Écriture proposée par l\'assistant, confirmée par '.$compte->name);

            return $proposition;
        });
    }

    /**
     * Tout confirmer : chaque groupe passe par `confirmer()`, un par un ; un groupe que les contrôles
     * refusent reste proposé, avec sa raison, et n'empêche pas les autres.
     *
     * @return array{confirmees: int, refus: list<string>}
     */
    public static function toutConfirmer(User $compte): array
    {
        abort_unless(AccesALaComptabilite::peut($compte, 'generer'), 403);
        $bilan = ['confirmees' => 0, 'refus' => []];

        foreach (self::enAttente($compte) as $p) {
            try {
                self::confirmer($compte, $p->id);
                $bilan['confirmees']++;
            } catch (RefusDAction $e) {
                $bilan['refus'][] = 'n°'.$p->id.' : '.$e->getMessage();
            }
        }

        return $bilan;
    }

    /** Rejeter : proposer suffit (`imputer_ia`) pour écarter ; confirmer (`generer`) aussi. */
    public static function rejeter(User $compte, int $id): void
    {
        abort_unless(AccesALaComptabilite::peut($compte, 'generer') || AccesALaComptabilite::peut($compte, 'imputer_ia'), 403);
        $proposition = self::sienne($compte, $id);

        PropositionEcritureIA::query()->whereKey($proposition->id)->where('statut', PropositionEcritureIA::PROPOSEE)
            ->update(['statut' => PropositionEcritureIA::REJETEE, 'decide_par' => $compte->id, 'decide_le' => now()]);
    }

    private static function sienne(User $compte, int $id): PropositionEcritureIA
    {
        abort_unless(self::disponible(), 404);

        return PropositionEcritureIA::query()->where('entreprise_id', (int) $compte->entreprise_id)->findOrFail($id);
    }
}
