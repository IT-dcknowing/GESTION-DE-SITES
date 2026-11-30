<?php

namespace Modules\Noyau\Mcp\Outils;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;

/** Les charges du rapport, sans doublon : la règle de `ChargesDeLaPeriode` (caisse, saisies, suivi, FNE). */
class Charges extends LectureDuRapport
{
    protected string $name = 'charges';

    protected string $title = 'Charges';

    protected string $description = 'Les charges comptées d\'une période, sans doublon (caisse administrative, saisies, suivi fournisseurs, FNE) : total, classement par poste, par nature et catégorie, fournisseurs (facturé, réglé, reste, ancienneté), impôts, CNPS, salaires, par semaine et par mois ; puis les plus grosses lignes, filtrables par source et par nature.';

    public function schema(JsonSchema $schema): array
    {
        return $this->champsDePeriode($schema) + [
            'source' => $schema->string()->enum(['caisse', 'saisie', 'suivi', 'fne'])->description('Facultatif : ne lister que les lignes de cette source.'),
            'nature' => $schema->string()->description('Facultatif : une partie de la nature ou de la catégorie (ex. carburant, loyer).'),
            'limite' => $schema->integer()->description('Nombre de lignes listées, les plus grosses d\'abord (1 à 100, défaut 25).'),
        ];
    }

    protected function lire(Request $request, User $compte): mixed
    {
        $rapport = $this->rapport($request, $compte);
        $source = in_array($request->get('source'), ['caisse', 'saisie', 'suivi', 'fne'], true) ? $request->get('source') : null;

        return $this->entete($rapport, $compte, $request) + $rapport->charges() + [
            'lignes' => $rapport->lignesDeCharges($source, $this->texte($request, 'nature'), $this->limite($request, 25, 100)),
        ];
    }
}
