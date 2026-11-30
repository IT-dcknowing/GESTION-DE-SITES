<?php

namespace Modules\Noyau\Mcp\Outils;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Modules\Noyau\Comptabilite\Modeles\OperationComptable;
use Modules\Noyau\Comptabilite\Services\AccesALaComptabilite;
use Modules\Noyau\Commun\Services\PeriodeCalculateur;

/**
 * Les écritures comptables générées (journal à 9 colonnes) — habilitation `comptabilite.voir`,
 * comme l'écran Écritures comptables (`AccesALaComptabilite`). Elles sont celles de l'entreprise :
 * le journal n'a pas de périmètre de ville, et la portée automatique du modèle le borne à
 * l'entreprise du compte. Lecture seule : ni génération, ni déversement vers COMPTAFLOW.
 */
class EcrituresComptables extends OutilDeLecture
{
    protected string $name = 'ecritures_comptables';

    protected string $title = 'Écritures comptables';

    protected string $description = 'Les écritures comptables générées entre deux dates : totaux débit / crédit, nombre par statut (à vérifier, prête, contre-passée) et par journal, puis les opérations avec leurs lignes (compte, compte de tiers, libellé, débit, crédit). Filtres : journal, statut, compte.';

    protected string $refus = 'les écritures comptables demandent l\'habilitation « Ouvrir les écritures comptables » (comptabilite.voir).';

    protected function autorise(User $compte): bool
    {
        return AccesALaComptabilite::peut($compte, 'voir');
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'du' => $schema->string()->description('Premier jour, AAAA-MM-JJ ; défaut : le 1er du mois en cours.'),
            'au' => $schema->string()->description('Dernier jour, AAAA-MM-JJ ; défaut : aujourd\'hui.'),
            'journal' => $schema->string()->description('Facultatif : code journal (ex. VT, AC, CA01).'),
            'statut' => $schema->string()->enum([OperationComptable::A_VERIFIER, OperationComptable::PRETE, OperationComptable::CONTREPASSEE])->description('Facultatif.'),
            'compte' => $schema->string()->description('Facultatif : un numéro de compte, ou son début (ex. 411, 706100).'),
            'limite' => $schema->integer()->description('Nombre d\'opérations listées, les plus récentes d\'abord (1 à 100, défaut 30).'),
        ];
    }

    protected function lire(Request $request, User $compte): mixed
    {
        $du = PeriodeCalculateur::borne($this->texte($request, 'du'), false) ?? now()->startOfMonth();
        $au = PeriodeCalculateur::borne($this->texte($request, 'au'), true) ?? now()->endOfDay();

        if ($au->lt($du)) {
            $au = $du->copy()->endOfDay();
        }

        $journal = $this->texte($request, 'journal');
        $statut = in_array($request->get('statut'), [OperationComptable::A_VERIFIER, OperationComptable::PRETE, OperationComptable::CONTREPASSEE], true) ? $request->get('statut') : null;
        $numero = preg_replace('/\D/', '', (string) $this->texte($request, 'compte'));

        $requete = OperationComptable::query()
            ->where('operations_comptables.entreprise_id', $compte->entreprise_id)
            ->whereBetween('date_operation', [$du->toDateString(), $au->toDateString()])
            ->when($journal, fn ($q) => $q->where('code_journal', $journal))
            ->when($statut, fn ($q) => $q->where('statut', $statut))
            // Un préfixe de compte : comparaison sur des chiffres seuls, aucun texte accentué en jeu.
            ->when($numero !== '', fn ($q) => $q->whereHas('lignes', fn ($l) => $l->where('compte', 'like', $numero.'%')->orWhere('compte_tiers', 'like', $numero.'%')));

        $toutes = (clone $requete)->get(['id', 'statut', 'code_journal', 'total_debit', 'total_credit']);

        $operations = $requete->with('lignes:id,operation_id,rang,compte,compte_tiers,libelle,debit,credit')
            ->orderByDesc('date_operation')->orderByDesc('id')
            ->limit($this->limite($request, 30, 100))
            ->get(['id', 'numero_saisie', 'nature', 'date_operation', 'code_journal', 'reference_document', 'libelle', 'total_debit', 'total_credit', 'statut', 'motif', 'est_contrepassation', 'statut_deversement']);

        return [
            'du' => $du->format('Y-m-d'),
            'au' => $au->format('Y-m-d'),
            'devise' => 'FCFA',
            'nombre' => $toutes->count(),
            'total_debit' => montant_de($toutes->sum(fn ($o) => montant_de($o->total_debit))),
            'total_credit' => montant_de($toutes->sum(fn ($o) => montant_de($o->total_credit))),
            'par_statut' => $toutes->countBy('statut')->all(),
            'par_journal' => $toutes->countBy('code_journal')->all(),
            'operations' => $operations->map(fn (OperationComptable $o) => [
                'numero_saisie' => $o->numero_saisie, 'date' => $o->date_operation, 'journal' => $o->code_journal,
                'nature' => $o->nature, 'reference' => $o->reference_document, 'libelle' => $o->libelle,
                'statut' => $o->statut, 'motif' => $o->motif, 'contrepassation' => (bool) $o->est_contrepassation,
                'deversement' => $o->statut_deversement,
                'debit' => montant_de($o->total_debit), 'credit' => montant_de($o->total_credit),
                'lignes' => $o->lignes->map(fn ($l) => [
                    'compte' => $l->compte, 'tiers' => $l->compte_tiers, 'libelle' => $l->libelle,
                    'debit' => montant_de($l->debit), 'credit' => montant_de($l->credit),
                ])->values()->all(),
            ])->values()->all(),
        ];
    }
}
