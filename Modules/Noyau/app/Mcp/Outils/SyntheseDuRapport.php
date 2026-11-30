<?php

namespace Modules\Noyau\Mcp\Outils;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;

/** La synthèse du rapport financier sur une période : CA, encaissé, charges, résultat, impayés, trésorerie. */
class SyntheseDuRapport extends LectureDuRapport
{
    protected string $name = 'synthese_du_rapport';

    protected string $title = 'Synthèse du rapport financier';

    protected string $description = 'Les grands chiffres du rapport financier sur une période et un lieu : chiffre d\'affaires (total, par ville, par activité), encaissé, charges comptées, résultat, impayés et leur ancienneté, fournisseurs, impôts et CNPS à régler, trésorerie nette. Montants en FCFA, exacts, jamais arrondis.';

    public function schema(JsonSchema $schema): array
    {
        return $this->champsDePeriode($schema);
    }

    protected function lire(Request $request, User $compte): mixed
    {
        $rapport = $this->rapport($request, $compte);
        $lignes = $rapport->grandesLignes();

        return $this->entete($rapport, $compte, $request) + [
            'encaisse' => $lignes['encaisse'],
            'resultat' => $lignes['resultat'],
            'nombre_factures' => $lignes['nombreFactures'],
        ] + $rapport->resumePourIA();
    }
}
