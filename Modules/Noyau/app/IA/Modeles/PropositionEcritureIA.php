<?php

namespace Modules\Noyau\IA\Modeles;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Modules\Noyau\Commun\Concerns\AppartientAUneEntreprise;

/**
 * Un groupe d'écritures proposé par l'IA — 26/11 : une opération équilibrée, en attente.
 *
 * Il n'est pas une écriture : il le devient quand une personne habilitée (`comptabilite.generer`)
 * le confirme, et passe alors par le moteur des écritures
 * (`GenerateurDEcritures::ecrireUneOperationProposee`), qui refait ses contrôles.
 */
#[Fillable(['entreprise_id', 'user_id', 'discussion_id', 'lot', 'module', 'date_operation', 'code_journal', 'reference', 'libelle', 'lignes', 'total', 'justification', 'statut', 'operation_id', 'decide_par', 'decide_le'])]
class PropositionEcritureIA extends Model
{
    use AppartientAUneEntreprise;

    public const PROPOSEE = 'proposee';

    public const CONFIRMEE = 'confirmee';

    public const REJETEE = 'rejetee';

    protected $table = 'propositions_ecritures_ia';

    protected function casts(): array
    {
        return ['lignes' => 'array', 'date_operation' => 'date', 'decide_le' => 'datetime'];
    }
}
