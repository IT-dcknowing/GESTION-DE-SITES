<?php

namespace Modules\Noyau\Mcp\Outils;

use App\Models\User;
use Laravel\Mcp\Request;
use Modules\Noyau\Comptabilite\Services\AccesALaComptabilite;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Noyau\Entreprises\Support\PerimetreSites;

/**
 * Qui parle, et ce qu'il peut lire : l'entreprise, les villes et ateliers du périmètre (avec leurs
 * identifiants, que les autres outils acceptent), et les lectures ouvertes. Aucune habilitation de
 * plus que `mcp.utiliser` : c'est ce qui permet à Claude de comprendre un refus.
 */
class Perimetre extends OutilDeLecture
{
    protected string $name = 'perimetre';

    protected string $title = 'Mon périmètre';

    protected string $description = 'Le compte connecté : son entreprise, ses rôles, les villes et ateliers qu\'il peut lire (noms et identifiants à passer aux autres outils), et les lectures qui lui sont ouvertes. À appeler en premier.';

    protected function autorise(User $compte): bool
    {
        return true;
    }

    protected function lire(Request $request, User $compte): mixed
    {
        return [
            'compte' => $compte->name,
            'entreprise' => $compte->entreprise?->nom,
            'roles' => $compte->getRoleNames()->values()->all(),
            'toutes_les_villes' => $compte->voitToutesLesVilles(),
            'villes' => PerimetreSites::villesVisibles($compte)->map(fn ($v) => ['id' => $v->id, 'nom' => $v->nom])->values()->all(),
            'ateliers' => PerimetreSites::sitesConsultables($compte)->map(fn ($s) => ['id' => $s->id, 'nom' => $s->nom, 'ville_id' => $s->ville_id])->values()->all(),
            'lectures_ouvertes' => [
                'rapport' => HabilitationsDActions::accorde($compte, 'rapport', 'voir'),
                'devis_et_prospections' => DevisEtProspections::ouvertA($compte),
                'ecritures_comptables' => AccesALaComptabilite::peut($compte, 'voir'),
            ],
            'aujourd_hui' => now()->format('Y-m-d'),
            'devise' => 'FCFA',
        ];
    }
}
