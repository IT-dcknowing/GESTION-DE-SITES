<?php

namespace Modules\Noyau\IA\Outils;

use App\Models\User;
use App\Support\SchemaDisponible;
use Illuminate\Support\Facades\DB;
use Modules\Noyau\Comptabilite\Services\AccesALaComptabilite;
use Modules\Noyau\Entreprises\Support\PerimetreSites;
use Modules\Noyau\Exploitation\Modeles\Devis;
use Modules\Noyau\Exploitation\Services\TransformationDesDevis;
use Modules\Noyau\Rapport\Modeles\PieceRapport;
use Modules\Noyau\Rapport\Services\AssistantDuRapport;
use Modules\Noyau\Rapport\Services\RapportFinancier;
use Modules\Noyau\Rapport\Support\PeriodeDuRapport;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Les outils de lecture des assistants, sur toute l'application — 26/11.
 *
 * CA, devis, prospections, impayés, charges, fournisseurs, trésorerie, écritures : tout passe par
 * les services qui tiennent déjà ces chiffres à l'écran (`RapportFinancier` et ses règles,
 * `TransformationDesDevis`, `ChargesDeLaPeriode`…), pour que l'assistant ne contredise aucune page.
 *
 * **Le périmètre vient du compte.** La période, la ville, l'atelier et l'activité sont des
 * arguments de l'IA ; ils passent par `RapportFinancier::pour()`, qui **refuse** un lieu hors du
 * périmètre du compte (jamais il ne l'élargit) et prend les ateliers dans `PerimetreSites`. Les
 * soldes bancaires, que rien ne situe dans une ville, ne sont lus que par qui voit toutes les villes
 * (plan général § 4.8, point 9). Les écritures comptables demandent `comptabilite.voir`.
 *
 * Les listes sont bornées : ce qui part vers le fournisseur d'IA est ce dont la question a besoin.
 */
final class OutilsDeLecture
{
    public function __construct(private readonly User $compte, private readonly int $exercice) {}

    /** Les critères communs : période et lieu. @return array<string, mixed> */
    private static function criteres(): array
    {
        return [
            'periode' => ['type' => 'string', 'enum' => array_keys(PeriodeDuRapport::MODES), 'description' => 'exercice (défaut), semaine (du jeudi au mercredi, donner jour), mois (donner mois), dates (donner du et au)'],
            'exercice' => ['type' => 'integer', 'description' => 'Année ; par défaut celle de l\'écran.'],
            'jour' => ['type' => 'string', 'description' => 'AAAA-MM-JJ, pour une semaine'],
            'mois' => ['type' => 'string', 'description' => 'AAAA-MM'],
            'du' => ['type' => 'string', 'description' => 'AAAA-MM-JJ'],
            'au' => ['type' => 'string', 'description' => 'AAAA-MM-JJ'],
            'ville' => ['type' => 'integer', 'description' => 'Identifiant de ville (outil lieux)'],
            'atelier' => ['type' => 'integer', 'description' => 'Identifiant d\'atelier (outil lieux)'],
            'activite' => ['type' => 'string', 'enum' => RapportFinancier::ACTIVITES],
        ];
    }

    /** @return list<array<string, mixed>> */
    public function definitions(): array
    {
        $c = self::criteres();
        $o = fn (string $nom, string $description, array $props = [], array $requis = []) => ['name' => $nom, 'description' => $description,
            'parameters' => ['type' => 'object', 'properties' => $props ?: new \stdClass] + ($requis ? ['required' => $requis] : [])];

        $outils = [
            $o('lieux', 'Les villes et ateliers que ce compte peut lire, avec leurs identifiants (à passer aux autres outils).'),
            $o('chiffre_affaires', 'Le chiffre d\'affaires de la période et du lieu : total, nombre de factures, par ville, par activité, par mois, par semaine, factures sans ville.', $c),
            $o('ca_par_client', 'Le chiffre d\'affaires par client, les plus gros d\'abord.', $c + ['limite' => ['type' => 'integer']]),
            $o('devis', 'Les devis émis dans la période : nombre et montant par statut, transformés (validés ou facturés), en attente, taux de transformation, par activité.', $c),
            $o('commerciaux', 'Par commercial : prospections saisies, transmises, passées en devis, en attente du devis ; devis émis, transformés, facturés ; factures, CA, objectif, encours ; et le total.', $c),
            $o('impayes', 'L\'état des impayés : reste à recouvrer, factures ouvertes, débiteurs, ancienneté, dix premiers débiteurs, par exercice.', $c),
            $o('factures_impayees', 'Les factures impayées une à une (reste dû, dernier règlement), les plus grosses d\'abord ; filtre facultatif sur le client.', $c + ['client' => ['type' => 'string'], 'limite' => ['type' => 'integer']]),
            $o('charges', 'Les charges comptées (caisse administrative, saisies, suivi fournisseurs, FNE) : total, natures, catégories, classement, impôts, CNPS, salaires, par mois.', $c),
            $o('lignes_de_charges', 'Les lignes de charges, les plus grosses d\'abord ; filtres facultatifs sur la source et la nature.', $c + ['source' => ['type' => 'string', 'enum' => ['caisse', 'saisie', 'suivi', 'fne']], 'nature' => ['type' => 'string'], 'limite' => ['type' => 'integer']]),
            $o('fournisseurs', 'Les fournisseurs : facturé, réglé, reste à payer, par famille (pièces, consommables, autres), ancienneté de la dette, dix fournisseurs à qui l\'on doit le plus.', $c),
            $o('tresorerie', 'Caisse et banques : encaissements, décaissements, solde net de la période, détail ; soldes des banques (comptes voyant toutes les villes).', $c),
            $o('conclusion', 'Les engagements à couvrir (impôts, CNPS, salaires, fournisseurs), le rythme d\'encaissement, les semaines nécessaires.', $c),
            $o('annee_precedente', 'La même période un an plus tôt, comparée : CA, charges, résultat, encaissé, encours.', $c),
            $o('commentaires_systeme', 'L\'analyse du système (ses règles de lecture) sur la période.', $c),
            $o('pieces_deposees', 'Les pièces déposées dans le rapport (impôts, CNPS, salaires, récapitulatifs).', ['exercice' => $c['exercice']]),
        ];

        if (AccesALaComptabilite::peut($this->compte, 'voir')) {
            $outils[] = $o('ecritures_comptables', 'Les écritures comptables générées (lecture) : nombre par statut, par journal, balance des comptes mouvementés, motifs des opérations à vérifier.',
                ['du' => $c['du'], 'au' => $c['au'], 'compte' => ['type' => 'string', 'description' => 'Facultatif : un compte à 6 chiffres pour en lister les lignes']]);
        }

        return $outils;
    }

    public function connait(string $nom): bool
    {
        return in_array($nom, array_column($this->definitions(), 'name'), true);
    }

    public static function libelle(string $nom): ?string
    {
        return [
            'lieux' => 'Lecture des lieux', 'chiffre_affaires' => 'Lecture du chiffre d\'affaires', 'ca_par_client' => 'Lecture du CA par client',
            'devis' => 'Lecture des devis', 'commerciaux' => 'Lecture des commerciaux', 'impayes' => 'Lecture des impayés',
            'factures_impayees' => 'Lecture des factures impayées', 'charges' => 'Lecture des charges', 'lignes_de_charges' => 'Lecture des lignes de charges',
            'fournisseurs' => 'Lecture des fournisseurs', 'tresorerie' => 'Lecture de la trésorerie', 'conclusion' => 'Lecture des engagements',
            'annee_precedente' => 'Comparaison avec l\'année précédente', 'commentaires_systeme' => 'Lecture de l\'analyse du système',
            'pieces_deposees' => 'Lecture des pièces déposées', 'ecritures_comptables' => 'Lecture des écritures comptables',
        ][$nom] ?? null;
    }

    /** @param  array<string, mixed>  $a */
    public function executer(string $nom, array $a): string
    {
        if (! $this->connait($nom)) {
            return 'Outil inconnu : '.$nom;
        }

        try {
            return self::json($this->lire($nom, $a));
        } catch (HttpExceptionInterface) {
            return 'Refusé : ce lieu est hors de votre périmètre.';
        }
    }

    private function rapport(array $a): RapportFinancier
    {
        $exercice = (int) ($a['exercice'] ?? 0) ?: $this->exercice;

        return RapportFinancier::pour($this->compte, $exercice, [
            'periode' => is_string($a['periode'] ?? null) ? $a['periode'] : 'exercice',
            'jour' => $a['jour'] ?? null, 'mois' => $a['mois'] ?? null, 'du' => $a['du'] ?? null, 'au' => $a['au'] ?? null,
            'ville' => (int) ($a['ville'] ?? 0) ?: null, 'atelier' => (int) ($a['atelier'] ?? 0) ?: null,
            'activite' => is_string($a['activite'] ?? null) ? $a['activite'] : '',
        ]);
    }

    private static function borne(mixed $v, int $defaut, int $max): int
    {
        return min(max((int) ($v ?? $defaut) ?: $defaut, 1), $max);
    }

    private function lire(string $nom, array $a): mixed
    {
        if ($nom === 'lieux') {
            return [
                'villes' => PerimetreSites::villesVisibles($this->compte)->map(fn ($v) => ['id' => $v->id, 'nom' => $v->nom])->values(),
                'ateliers' => PerimetreSites::sitesConsultables($this->compte)->map(fn ($s) => ['id' => $s->id, 'nom' => $s->nom, 'ville_id' => $s->ville_id])->values(),
            ];
        }

        if ($nom === 'pieces_deposees') {
            return PieceRapport::query()->where('exercice', (int) ($a['exercice'] ?? 0) ?: $this->exercice)->latest('id')->limit(80)
                ->get(['nature', 'statut', 'date_piece', 'libelle', 'reference', 'montant', 'compte']);
        }

        if ($nom === 'ecritures_comptables') {
            return $this->ecritures($a);
        }

        $r = $this->rapport($a);
        $periode = ['periode' => $r->periode()->libelle(), 'du' => $r->debut()->toDateString(), 'au' => $r->fin()->toDateString()];

        return $periode + match ($nom) {
            'chiffre_affaires' => array_diff_key($r->chiffreDAffaires(), ['nonRattacheLignes' => true, 'matrice' => true]),
            'ca_par_client' => ['clients' => $r->caParClient(self::borne($a['limite'] ?? null, 15, 50))],
            'devis' => $this->devis($r, $a),
            'commerciaux' => ['commerciaux' => $r->commerciaux(), 'total' => $r->totalDesCommerciaux()],
            'impayes' => $r->recouvrement(),
            'factures_impayees' => ['factures' => $r->impayesParFacture($a['client'] ?? null, self::borne($a['limite'] ?? null, 25, 60))],
            'charges' => array_diff_key($r->charges(), ['parSemaine' => true]),
            'lignes_de_charges' => ['lignes' => $r->lignesDeCharges($a['source'] ?? null, $a['nature'] ?? null, self::borne($a['limite'] ?? null, 25, 60))],
            'fournisseurs' => $r->charges()['fournisseurs'],
            'tresorerie' => $this->tresorerie($r),
            'conclusion' => $r->conclusion(),
            'annee_precedente' => $r->anneePrecedente(),
            'commentaires_systeme' => AssistantDuRapport::commentaires($r->tout()),
        };
    }

    /** Les devis de la période, comptés comme la page Devis : transformés = validés **ou facturés**. */
    private function devis(RapportFinancier $r, array $a): array
    {
        $ids = PerimetreSites::idsRetenus($this->compte, ((int) ($a['ville'] ?? 0)) ? (string) (int) $a['ville'] : null, ((int) ($a['atelier'] ?? 0)) ? (string) (int) $a['atelier'] : null);
        $activite = in_array($a['activite'] ?? '', RapportFinancier::ACTIVITES, true) ? $a['activite'] : '';

        // `orWhereNull` : un devis sans atelier reste au périmètre (piège 1).
        $devis = Devis::query()
            ->where(fn ($q) => $q->whereIn('devis.site_id', $ids)->orWhereNull('devis.site_id'))
            ->when($activite !== '', fn ($q) => $q->where('devis.activite', $activite))
            ->whereBetween('date_emission', [$r->debut(), $r->fin()])
            ->toBase()->get(['id', 'statut', 'activite', 'montant_devis', 'n_fiche_reception', 'date_emission', 'commercial_id']);

        $suites = TransformationDesDevis::facturesDesTransformes($devis);
        $transformes = array_map(fn () => true, $suites);
        $estTransforme = fn ($d) => array_key_exists((int) $d->id, $suites);

        return [
            'nombre' => $devis->count(),
            'montant' => montant_de($devis->sum('montant_devis')),
            'parStatut' => $devis->groupBy('statut')->map(fn ($g, $s) => ['statut' => (string) $s, 'nombre' => $g->count(), 'montant' => montant_de($g->sum('montant_devis'))])->values(),
            'transformes' => $devis->filter($estTransforme)->count(),
            'factures' => $devis->filter(fn ($d) => ($suites[(int) $d->id] ?? null) !== null)->count(),
            'enAttente' => $devis->where('statut', 'En attente')->reject($estTransforme)->count(),
            'tauxTransformation' => TransformationDesDevis::taux($devis, $transformes),
            'parActivite' => collect(RapportFinancier::ACTIVITES)->mapWithKeys(fn ($act) => [$act => [
                'nombre' => $devis->where('activite', $act)->count(),
                'taux' => TransformationDesDevis::taux($devis, $transformes, $act),
            ]]),
        ];
    }

    private function tresorerie(RapportFinancier $r): array
    {
        $t = $r->tresorerie();

        if (! $this->compte->voitToutesLesVilles()) {
            $t['banques'] = [];
            $t['note'] = 'Les soldes bancaires ne sont rattachés à aucune ville : ils ne sont lus que par un compte qui voit toutes les villes.';
        }

        return $t;
    }

    /** Les écritures générées, en lecture, pour qui a `comptabilite.voir`. */
    private function ecritures(array $a): array
    {
        if (! AccesALaComptabilite::peut($this->compte, 'voir') || ! SchemaDisponible::table('operations_comptables')) {
            return ['erreur' => 'Refusé : les écritures comptables ne sont pas ouvertes à ce compte.'];
        }

        $entreprise = (int) $this->compte->entreprise_id;
        $du = self::date($a['du'] ?? null) ?? $this->exercice.'-01-01';
        $au = self::date($a['au'] ?? null) ?? $this->exercice.'-12-31';
        $operations = DB::table('operations_comptables')->where('entreprise_id', $entreprise)->whereBetween('date_operation', [$du, $au]);
        $lignes = DB::table('lignes_comptables as l')->join('operations_comptables as o', 'o.id', '=', 'l.operation_id')
            ->where('o.entreprise_id', $entreprise)->where('o.statut', '!=', 'contrepassee')->whereBetween('o.date_operation', [$du, $au]);

        $resultat = [
            'du' => $du, 'au' => $au,
            'parStatut' => (clone $operations)->selectRaw('statut, count(*) as nombre')->groupBy('statut')->pluck('nombre', 'statut'),
            'parJournal' => (clone $operations)->where('statut', '!=', 'contrepassee')->selectRaw('code_journal, count(*) as nombre, sum(total_debit) as total')
                ->groupBy('code_journal')->get()->map(fn ($j) => ['journal' => $j->code_journal, 'nombre' => (int) $j->nombre, 'total' => montant_de($j->total)]),
            'balance' => (clone $lignes)->selectRaw('l.compte, sum(l.debit) as debit, sum(l.credit) as credit')->groupBy('l.compte')->orderBy('l.compte')->limit(80)->get()
                ->map(fn ($l) => ['compte' => $l->compte, 'debit' => montant_de($l->debit), 'credit' => montant_de($l->credit)]),
            'aVerifier' => (clone $operations)->where('statut', 'a_verifier')->selectRaw('motif, count(*) as nombre')->groupBy('motif')->orderByDesc('nombre')->limit(15)->get(),
        ];

        if (preg_match('/^\d{6}$/', (string) ($a['compte'] ?? ''))) {
            $resultat['lignesDuCompte'] = (clone $lignes)->where('l.compte', $a['compte'])->orderBy('o.date_operation')->limit(60)
                ->get(['o.date_operation', 'o.code_journal', 'o.reference_document', 'l.libelle', 'l.compte_tiers', 'l.debit', 'l.credit']);
        }

        return $resultat;
    }

    private static function date(mixed $v): ?string
    {
        return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }

    public static function json(mixed $donnees): string
    {
        return (string) json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }
}
