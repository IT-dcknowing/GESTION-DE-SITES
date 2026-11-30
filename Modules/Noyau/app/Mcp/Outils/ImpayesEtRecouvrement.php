<?php

namespace Modules\Noyau\Mcp\Outils;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;

/**
 * Les impayés et le recouvrement, tels que l'onglet Recouvrement du rapport les lit : l'état des
 * impayés de l'exercice, ou, sous une semaine, un mois ou des dates, ce qui reste dû des factures
 * émises dans la période. Le reste dû compte les avoirs (`Recouvrement::reste`).
 */
class ImpayesEtRecouvrement extends LectureDuRapport
{
    protected string $name = 'impayes_et_recouvrement';

    protected string $title = 'Impayés et recouvrement';

    protected string $description = 'Les impayés : reste dû total, nombre de factures ouvertes et de clients débiteurs, les dix plus gros débiteurs, l\'ancienneté (0-30 j … plus d\'un an), le reste par exercice ; puis les factures impayées une à une (reste dû, dernier règlement), filtrables par nom de client.';

    public function schema(JsonSchema $schema): array
    {
        return $this->champsDePeriode($schema) + [
            'client' => $schema->string()->description('Facultatif : une partie du nom du client, pour ne lister que ses factures.'),
            'limite' => $schema->integer()->description('Nombre de factures listées, les plus gros restes d\'abord (1 à 100, défaut 25).'),
        ];
    }

    protected function lire(Request $request, User $compte): mixed
    {
        $rapport = $this->rapport($request, $compte);

        return $this->entete($rapport, $compte, $request) + $rapport->recouvrement() + [
            'factures' => $rapport->impayesParFacture($this->texte($request, 'client'), $this->limite($request, 25, 100)),
        ];
    }
}
