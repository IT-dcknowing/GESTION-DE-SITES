<?php

namespace Modules\Noyau\Mcp\Outils;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Modules\Noyau\Entreprises\Support\CatalogueDesPages;
use Modules\Noyau\Entreprises\Support\PerimetreSites;
use Modules\Noyau\Exploitation\Modeles\Devis;
use Modules\Noyau\Exploitation\Modeles\Prospection;
use Modules\Noyau\Exploitation\Services\TransformationDesDevis;

/**
 * Les devis et les prospections d'une période — la lecture des pages Devis et Prospects.
 *
 * Même porte que ces pages : les rôles de leur route (gérant, responsables de ville, de site et
 * commercial) ou un rôle configuré à qui la Maintenance les a ouvertes (`RoleOuPagesOuvertes`).
 * Mêmes requêtes aussi : devis par date d'émission et ateliers retenus, prospections « visibles »
 * (transmises ou validées). Un devis transformé est un devis validé **ou** suivi d'une facture
 * (`TransformationDesDevis`) — un devis importé reste « En attente » à vie (piège du 25/11).
 */
class DevisEtProspections extends OutilDeLecture
{
    /** Les rôles de la route des pages Devis et Prospects (Modules/Superviseur/routes/web.php). */
    public const ROLES = ['gerant', 'responsable_ville', 'responsable_site', 'responsable_commercial'];

    protected string $name = 'devis_et_prospections';

    protected string $title = 'Devis et prospections';

    protected string $description = 'Les devis émis sur une période (nombre, montants chiffrés et validés, transformés, taux de transformation, par activité et par statut, les derniers devis) et les prospections (nombre, par activité, par statut). Filtres : période, ville, atelier, activité.';

    protected string $refus = 'les devis et prospections sont ouverts aux rôles des pages Devis et Prospects (gérant, responsables de ville, de site, commercial).';

    public static function ouvertA(User $compte): bool
    {
        foreach (['devis', 'prospects'] as $page) {
            if (CatalogueDesPages::ouvre($compte, $page) || CatalogueDesPages::decisionDuMetier($compte, $page) === true) {
                return true;
            }
        }

        return CatalogueDesPages::decisionDuMetier($compte, 'devis') !== false && $compte->hasAnyRole(self::ROLES);
    }

    protected function autorise(User $compte): bool
    {
        return self::ouvertA($compte);
    }

    public function schema(JsonSchema $schema): array
    {
        return $this->champsDePeriode($schema) + [
            'limite' => $schema->integer()->description('Nombre de devis listés, les plus récents d\'abord (0 à 100, défaut 20).'),
        ];
    }

    protected function lire(Request $request, User $compte): mixed
    {
        // Le rapport ne sert qu'à lire et vérifier la période et le lieu, par la même règle que partout.
        $rapport = $this->rapport($request, $compte);
        $criteres = $this->criteres($request, $compte);
        $ids = PerimetreSites::idsRetenus($compte, $criteres['ville'] ? (string) $criteres['ville'] : null, $criteres['atelier'] ? (string) $criteres['atelier'] : null);
        $activite = in_array($criteres['activite'], ['Mécanique', 'Sinistre'], true) ? $criteres['activite'] : null;
        $bornes = [$rapport->debut(), $rapport->fin()];

        $devis = Devis::query()->whereIn('site_id', $ids)
            ->when($activite, fn ($q) => $q->where('activite', $activite))
            ->whereBetween('date_emission', $bornes)
            ->get(['id', 'numero', 'statut', 'n_fiche_reception', 'date_emission', 'client', 'activite', 'montant_devis', 'montant_valide', 'site_id']);

        $transformes = TransformationDesDevis::transformes($devis);
        $parActivite = $devis->groupBy(fn ($d) => $d->activite ?: 'Autres')->map(fn ($g, $a) => [
            'activite' => (string) $a,
            'nombre' => $g->count(),
            'montant_devis' => montant_de($g->sum(fn ($d) => montant_de($d->montant_devis))),
            'transformes' => $g->filter(fn ($d) => isset($transformes[(int) $d->id]))->count(),
            'taux' => TransformationDesDevis::taux($g, $transformes),
        ])->values()->all();

        $prospections = Prospection::query()->visibles()->whereIn('site_id', $ids)
            ->when($activite, fn ($q) => $q->where('activite', $activite))
            ->whereBetween('date', $bornes)
            ->get(['id', 'activite', 'statut_validation']);

        $limite = min(max((int) $request->get('limite', 20), 0), 100);

        return $this->entete($rapport, $compte, $request) + [
            'devis' => [
                'nombre' => $devis->count(),
                'montant_devis' => montant_de($devis->sum(fn ($d) => montant_de($d->montant_devis))),
                'montant_valide' => montant_de($devis->sum(fn ($d) => montant_de($d->montant_valide))),
                'transformes' => count($transformes),
                'taux_transformation' => TransformationDesDevis::taux($devis, $transformes),
                'par_activite' => $parActivite,
                'par_statut' => $devis->countBy(fn ($d) => $d->statut ?: 'Sans statut')->all(),
                'derniers' => $devis->sortByDesc(fn ($d) => (string) $d->date_emission.'#'.str_pad((string) $d->id, 10, '0', STR_PAD_LEFT))
                    ->take($limite)->map(fn ($d) => [
                        'numero' => (string) $d->numero, 'date' => $d->date_emission, 'client' => (string) $d->client,
                        'activite' => (string) $d->activite, 'statut' => (string) $d->statut, 'transforme' => isset($transformes[(int) $d->id]),
                        'montant_devis' => montant_de($d->montant_devis), 'montant_valide' => montant_de($d->montant_valide),
                    ])->values()->all(),
            ],
            'prospections' => [
                'nombre' => $prospections->count(),
                'par_activite' => $prospections->countBy(fn ($p) => $p->activite ?: 'Autres')->all(),
                'par_statut' => $prospections->countBy(fn ($p) => (string) $p->statut_validation)->all(),
            ],
        ];
    }
}
