<?php

namespace Modules\Noyau\IA\Outils;

use App\Models\User;
use App\Support\SchemaDisponible;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Noyau\Comptabilite\Services\AccesALaComptabilite;
use Modules\Noyau\Comptabilite\Services\Montants;
use Modules\Noyau\Comptabilite\Services\PropositionsDImputation;
use Modules\Noyau\Exploitation\Services\PlanComptable;
use Modules\Noyau\IA\Modeles\PropositionEcritureIA;
use Modules\Noyau\IA\Services\RefusDAction;

/**
 * Les outils comptables des assistants — 26/11.
 *
 * Lire le plan, les journaux, les tiers, les opérations à vérifier, les charges restées « Autres »,
 * les pièces ; et **proposer des écritures** : des groupes équilibrés sur les comptes du plan de
 * l'entreprise et ses tiers existants. « L'IA propose, le code vérifie, une personne décide » (règle
 * de l'IA d'imputation, 24/11) : `verifierLeGroupe()` refuse tout groupe déséquilibré au
 * dix-millième, tout compte hors du plan ou pas à 6 chiffres, tout journal inconnu, tout tiers
 * inexistant ; un groupe accepté n'est qu'une **proposition** (`propositions_ecritures_ia`), qui ne
 * devient une écriture que confirmée par `comptabilite.generer`.
 *
 * **On n'arrondit rien** : les montants sont lus en texte décimal et comptés en dix-millièmes
 * (`Montants`) ; un montant à plus de quatre décimales est refusé, pas arrondi.
 *
 * La comptabilité est celle de l'entreprise entière (le module se donne par habilitation, pas par
 * ville) : l'entreprise vient du compte, jamais d'un argument.
 */
final class OutilsComptables
{
    public const LECTURES = ['lire_plan_comptable', 'lire_tiers', 'operations_a_verifier', 'charges_autres', 'lire_pieces'];

    public function __construct(private readonly User $compte, private readonly string $module = 'ecritures') {}

    public static function peutLire(User $compte): bool
    {
        return AccesALaComptabilite::peut($compte, 'voir') && SchemaDisponible::table('operations_comptables');
    }

    /** Discuter et proposer des écritures : `comptabilite.imputer_ia`. */
    public static function peutProposer(User $compte): bool
    {
        return AccesALaComptabilite::peut($compte, 'imputer_ia') && SchemaDisponible::table('propositions_ecritures_ia');
    }

    private function entreprise(): int
    {
        return (int) $this->compte->entreprise_id;
    }

    public static function libelle(string $nom): ?string
    {
        return [
            'lire_plan_comptable' => 'Lecture du plan comptable', 'lire_tiers' => 'Lecture des tiers', 'operations_a_verifier' => 'Lecture des opérations à vérifier',
            'charges_autres' => 'Lecture des charges « Autres »', 'lire_pieces' => 'Lecture des pièces', 'proposer_ecritures' => 'Vérification des écritures proposées',
        ][$nom] ?? null;
    }

    /**
     * @param  list<string>|null  $seulement
     * @return list<array<string, mixed>>
     */
    public function definitions(?array $seulement = null): array
    {
        $ligne = ['type' => 'object', 'properties' => [
            'compte' => ['type' => 'string', 'description' => 'Compte à 6 chiffres du plan de l\'entreprise'],
            'compte_tiers' => ['type' => 'string', 'description' => 'Facultatif : numéro de tiers existant (410001…, 400001…), sur son compte collectif'],
            'libelle' => ['type' => 'string'],
            'debit' => ['type' => 'string', 'description' => 'Montant exact en texte décimal (ex. "125000" ou "1250.5"), ou "0"'],
            'credit' => ['type' => 'string', 'description' => 'Montant exact en texte décimal, ou "0"'],
        ], 'required' => ['compte', 'debit', 'credit']];

        $tous = [
            ['name' => 'lire_plan_comptable', 'description' => 'Le plan comptable de l\'entreprise : comptes (numéro à 6 chiffres, intitulé, rôle) et journaux (code, intitulé). Seuls ces comptes et journaux sont acceptés.',
                'parameters' => ['type' => 'object', 'properties' => new \stdClass]],
            ['name' => 'lire_tiers', 'description' => 'Les tiers comptables (clients et fournisseurs, avec leur numéro et leur compte collectif) ; filtre facultatif sur le nom.',
                'parameters' => ['type' => 'object', 'properties' => ['nom' => ['type' => 'string'], 'nature' => ['type' => 'string', 'enum' => ['client', 'fournisseur']]]]],
            ['name' => 'operations_a_verifier', 'description' => 'Les opérations générées restées « à vérifier », avec leur motif et leurs lignes.',
                'parameters' => ['type' => 'object', 'properties' => ['limite' => ['type' => 'integer']]]],
            ['name' => 'charges_autres', 'description' => 'Les charges tombées en « Autres » (658000) sans imputation décidée, et les natures permises.',
                'parameters' => ['type' => 'object', 'properties' => new \stdClass]],
            ['name' => 'lire_pieces', 'description' => 'Les pièces fournisseurs du suivi (numéro, fournisseur, date, montant, imputation, reste à payer) ; filtres facultatifs.',
                'parameters' => ['type' => 'object', 'properties' => ['fournisseur' => ['type' => 'string'], 'du' => ['type' => 'string'], 'au' => ['type' => 'string'], 'limite' => ['type' => 'integer']]]],
            ['name' => 'proposer_ecritures', 'description' => 'Propose des groupes d\'écritures : chaque groupe est UNE opération équilibrée (total débit = total crédit exactement), sur des comptes du plan et des tiers existants, dans un journal existant. '
                .'Aucun arrondi. Le serveur vérifie et refuse tout groupe invalide ; les groupes acceptés attendent la confirmation d\'une personne dans « Propositions IA » du module Écritures.',
                'parameters' => ['type' => 'object', 'properties' => ['groupes' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                    'date' => ['type' => 'string', 'description' => 'AAAA-MM-JJ'],
                    'journal' => ['type' => 'string', 'description' => 'Code d\'un journal du plan'],
                    'reference' => ['type' => 'string'],
                    'libelle' => ['type' => 'string'],
                    'justification' => ['type' => 'string', 'description' => 'Pourquoi cette écriture, d\'après quelle donnée lue'],
                    'lignes' => ['type' => 'array', 'items' => $ligne],
                ], 'required' => ['date', 'journal', 'libelle', 'lignes']]]], 'required' => ['groupes']]],
        ];

        return array_values(array_filter($tous, fn ($o) => $seulement === null || in_array($o['name'], $seulement, true)));
    }

    /** @param  array<string, mixed>  $a */
    public function executer(string $nom, array $a, array $contexte = []): string
    {
        if (! self::peutLire($this->compte)) {
            return 'Refusé : les écritures comptables ne sont pas ouvertes à ce compte.';
        }

        $borne = fn ($v, int $d, int $m) => min(max((int) ($v ?? $d) ?: $d, 1), $m);

        return match ($nom) {
            'lire_plan_comptable' => OutilsDeLecture::json($this->plan()),
            'lire_tiers' => OutilsDeLecture::json(DB::table('tiers_comptables')->where('entreprise_id', $this->entreprise())
                ->when(in_array($a['nature'] ?? null, ['client', 'fournisseur'], true), fn ($q) => $q->where('nature', $a['nature']))
                ->when(trim((string) ($a['nom'] ?? '')) !== '', fn ($q) => $q->where('nom_normalise', 'like', '%'.\Modules\Noyau\Exploitation\Modeles\Tiers::normaliser((string) $a['nom']).'%'))
                ->orderBy('numero')->limit(60)->get(['nature', 'numero', 'compte_general', 'nom', 'ncc', 'est_divers'])),
            'operations_a_verifier' => OutilsDeLecture::json(\Modules\Noyau\Comptabilite\Modeles\OperationComptable::withoutGlobalScopes()->with('lignes:id,operation_id,compte,compte_tiers,libelle,debit,credit')
                ->where('entreprise_id', $this->entreprise())->where('statut', 'a_verifier')->orderBy('date_operation')->limit($borne($a['limite'] ?? null, 25, 50))
                ->get(['id', 'nature', 'source', 'date_operation', 'code_journal', 'reference_document', 'libelle', 'total_debit', 'motif'])),
            'charges_autres' => OutilsDeLecture::json(PropositionsDImputation::disponible() ? [
                'charges' => (new PropositionsDImputation($this->entreprise()))->aClasser(30),
                'natures' => (new PropositionsDImputation($this->entreprise()))->natures(),
            ] : []),
            'lire_pieces' => OutilsDeLecture::json(DB::table('factures_fournisseurs')->where('entreprise_id', $this->entreprise())
                ->when(trim((string) ($a['fournisseur'] ?? '')) !== '', fn ($q) => $q->where('fournisseur', 'like', '%'.trim((string) $a['fournisseur']).'%'))
                ->when(self::date($a['du'] ?? null), fn ($q, $d) => $q->where('date_facture', '>=', $d))
                ->when(self::date($a['au'] ?? null), fn ($q, $d) => $q->where('date_facture', '<=', $d))
                ->orderByDesc('date_facture')->limit($borne($a['limite'] ?? null, 30, 80))
                ->get(['id', 'numero_piece', 'fournisseur', 'date_facture', 'montant', 'montant_regle', 'reste_a_payer', 'imputation'])),
            'proposer_ecritures' => $this->proposer($a, $contexte),
            default => 'Outil inconnu : '.$nom,
        };
    }

    /** @return array{comptes: list<array<string, string>>, journaux: list<array<string, string>>} */
    private function plan(): array
    {
        $roles = PlanComptable::definitions($this->entreprise());
        $comptes = $journaux = [];

        foreach (PlanComptable::pourLEntreprise($this->entreprise()) as $cle => $p) {
            $ligne = ['numero' => $p['numero'], 'intitule' => $p['libelle'], 'role' => $roles[$cle]['role'] ?? $cle];
            PlanComptable::type($cle) === 'journal' ? $journaux[] = $ligne : $comptes[] = $ligne;
        }

        return ['comptes' => $comptes, 'journaux' => $journaux];
    }

    /** @param  array<string, mixed>  $a */
    private function proposer(array $a, array $contexte): string
    {
        if (! self::peutProposer($this->compte)) {
            return 'Refusé : proposer des écritures demande l\'habilitation comptabilite.imputer_ia.';
        }

        $groupes = is_array($a['groupes'] ?? null) ? array_values($a['groupes']) : [];

        if ($groupes === [] || count($groupes) > 30) {
            return 'Erreur : donnez de 1 à 30 groupes.';
        }

        $lot = (string) Str::uuid();
        $acceptes = $refus = [];

        foreach ($groupes as $i => $g) {
            try {
                $v = self::verifierLeGroupe($this->entreprise(), is_array($g) ? $g : []);
            } catch (RefusDAction $e) {
                $refus[] = 'groupe '.($i + 1).' refusé : '.$e->getMessage();

                continue;
            }

            $p = PropositionEcritureIA::query()->create([
                'entreprise_id' => $this->entreprise(), 'user_id' => $this->compte->id, 'discussion_id' => $contexte['discussion_id'] ?? null,
                'lot' => $lot, 'module' => $this->module, 'date_operation' => $v['date'], 'code_journal' => $v['journal'],
                'reference' => $v['reference'], 'libelle' => $v['libelle'], 'lignes' => $v['lignes'], 'total' => $v['total'],
                'justification' => $v['justification'], 'statut' => PropositionEcritureIA::PROPOSEE,
            ]);
            $acceptes[] = 'groupe '.($i + 1).' → proposition n°'.$p->id;
        }

        return ($acceptes ? count($acceptes).' groupe(s) inscrit(s) aux « Propositions IA » du module Écritures, en attente de confirmation (rien n\'est encore écrit) : '.implode(', ', $acceptes).'. ' : 'Aucun groupe inscrit. ')
            .($refus ? 'Refusés par le serveur : '.implode(' ; ', $refus).'. Corrige-les avant de les reproposer.' : '');
    }

    /**
     * Le contrôle d'un groupe, au serveur — rejoué à la confirmation, le plan ayant pu changer.
     *
     * @param  array<string, mixed>  $g
     * @return array{date: string, journal: string, reference: ?string, libelle: string, justification: ?string, lignes: list<array<string, string|null>>, total: string}
     *
     * @throws RefusDAction
     */
    public static function verifierLeGroupe(int $entrepriseId, array $g): array
    {
        $plan = PlanComptable::pourLEntreprise($entrepriseId);
        $comptes = $journaux = [];

        foreach ($plan as $cle => $p) {
            PlanComptable::type($cle) === 'journal' ? $journaux[$p['numero']] = true : $comptes[$p['numero']] = true;
        }

        $date = self::date($g['date'] ?? null);
        if ($date === null || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            throw new RefusDAction('date absente ou invalide (AAAA-MM-JJ).');
        }

        $journal = strtoupper(trim((string) ($g['journal'] ?? '')));
        if (! isset($journaux[$journal])) {
            throw new RefusDAction('le journal « '.$journal.' » n\'existe pas au plan de l\'entreprise.');
        }

        $libelle = trim((string) ($g['libelle'] ?? ''));
        if ($libelle === '') {
            throw new RefusDAction('un libellé est nécessaire.');
        }

        $lignes = is_array($g['lignes'] ?? null) ? array_values($g['lignes']) : [];
        if (count($lignes) < 2 || count($lignes) > 40) {
            throw new RefusDAction('une opération a de 2 à 40 lignes.');
        }

        $tiers = DB::table('tiers_comptables')->where('entreprise_id', $entrepriseId)->pluck('compte_general', 'numero');
        $debit = $credit = 0;
        $propres = [];

        foreach ($lignes as $n => $l) {
            $rang = 'ligne '.($n + 1);
            $compte = trim((string) ($l['compte'] ?? ''));

            if (! preg_match('/^\d{6}$/', $compte)) {
                throw new RefusDAction($rang.' : le compte « '.$compte.' » n\'est pas sur 6 chiffres.');
            }
            if (! isset($comptes[$compte])) {
                throw new RefusDAction($rang.' : le compte '.$compte.' n\'est pas au plan de l\'entreprise.');
            }

            $numeroTiers = trim((string) ($l['compte_tiers'] ?? ''));
            if ($numeroTiers !== '') {
                if (! isset($tiers[$numeroTiers])) {
                    throw new RefusDAction($rang.' : le tiers '.$numeroTiers.' n\'existe pas.');
                }
                if (PlanComptable::six((string) $tiers[$numeroTiers]) !== $compte) {
                    throw new RefusDAction($rang.' : le tiers '.$numeroTiers.' se porte sur son compte collectif '.PlanComptable::six((string) $tiers[$numeroTiers]).', pas sur '.$compte.'.');
                }
            }

            try {
                $d = self::montant($l['debit'] ?? '0');
                $c = self::montant($l['credit'] ?? '0');
            } catch (\InvalidArgumentException $e) {
                throw new RefusDAction($rang.' : '.$e->getMessage());
            }

            if ($d < 0 || $c < 0 || ($d > 0) === ($c > 0)) {
                throw new RefusDAction($rang.' : une ligne porte un montant positif au débit OU au crédit, pas les deux, pas aucun.');
            }

            $debit += $d;
            $credit += $c;
            $propres[] = ['compte' => $compte, 'compte_tiers' => $numeroTiers !== '' ? $numeroTiers : null,
                'libelle' => mb_substr(trim((string) ($l['libelle'] ?? '')) ?: $libelle, 0, 255), 'debit' => Montants::texte($d), 'credit' => Montants::texte($c)];
        }

        // L'équilibre au dix-millième, sans tolérance (règle du 24/11).
        if ($debit !== $credit) {
            throw new RefusDAction('opération déséquilibrée : débit '.Montants::texte($debit).', crédit '.Montants::texte($credit).'.');
        }

        return [
            'date' => $date, 'journal' => $journal,
            'reference' => trim((string) ($g['reference'] ?? '')) !== '' ? mb_substr(trim((string) $g['reference']), 0, 100) : null,
            'libelle' => mb_substr($libelle, 0, 255),
            'justification' => trim((string) ($g['justification'] ?? '')) !== '' ? mb_substr(trim((string) $g['justification']), 0, 2000) : null,
            'lignes' => $propres, 'total' => Montants::texte($debit),
        ];
    }

    /** Un montant écrit par l'IA, compté exactement ; un format douteux est refusé, jamais deviné. */
    private static function montant(mixed $v): int
    {
        if (is_int($v) || is_float($v)) {
            return Montants::unites($v);
        }

        $t = str_replace(["\u{00A0}", "\u{202F}", ' '], '', trim((string) $v));

        if ($t === '') {
            return 0;
        }

        if (! preg_match('/^-?\d+(\.\d+)?$/', $t)) {
            throw new \InvalidArgumentException('montant « '.$v.' » illisible : chiffres et point décimal seulement.');
        }

        return Montants::unites($t);
    }

    private static function date(mixed $v): ?string
    {
        return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }
}
