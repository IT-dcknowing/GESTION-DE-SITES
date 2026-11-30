<?php

namespace Modules\Noyau\Mcp\Outils;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;

/** Le chiffre d'affaires du rapport — la même lecture que l'onglet CA (`Facture::duChiffreDAffaires`). */
class ChiffreDAffaires extends LectureDuRapport
{
    protected string $name = 'chiffre_d_affaires';

    protected string $title = 'Chiffre d\'affaires';

    protected string $description = 'Le chiffre d\'affaires d\'une période : total, nombre de factures, par ville, par activité, matrice ville × activité, par mois et par semaine (jeudi au mercredi), factures sans ville, et les plus gros clients. Filtres : période, ville, atelier, activité.';

    public function schema(JsonSchema $schema): array
    {
        return $this->champsDePeriode($schema) + [
            'clients' => $schema->integer()->description('Nombre de clients à lister, les plus gros d\'abord (0 à 50, défaut 15).'),
            'detail_sans_ville' => $schema->boolean()->description('Lister une à une les factures sans ville (200 au plus). Défaut : non.'),
        ];
    }

    protected function lire(Request $request, User $compte): mixed
    {
        $rapport = $this->rapport($request, $compte);
        $ca = $rapport->chiffreDAffaires();

        if (! $request->get('detail_sans_ville', false)) {
            unset($ca['nonRattacheLignes']);
        }

        $clients = min(max((int) $request->get('clients', 15), 0), 50);

        return $this->entete($rapport, $compte, $request) + $ca + [
            'parClient' => $clients > 0 ? $rapport->caParClient($clients) : [],
        ];
    }
}
