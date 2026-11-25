<?php

namespace Modules\Noyau\IA\Modeles;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Modules\Noyau\Commun\Concerns\AppartientAUneEntreprise;

/**
 * Ce que l'IA propose de faire dans l'application — 26/11.
 *
 * « Aucune action sans confirmation humaine. » L'IA ne fait qu'inscrire ici l'action et ses
 * paramètres ; l'écran montre le récapitulatif « avant → après » ; seul le clic « Confirmer » du
 * compte qui a parlé l'exécute, après que le serveur a revérifié droits et données
 * (`ActionsConfirmables`).
 */
#[Fillable(['entreprise_id', 'user_id', 'discussion_id', 'message_id', 'module', 'action', 'parametres', 'recapitulatif', 'statut', 'resultat', 'decide_par', 'decide_le'])]
class ActionIA extends Model
{
    use AppartientAUneEntreprise;

    public const PROPOSEE = 'proposee';

    public const EXECUTEE = 'executee';

    public const REJETEE = 'rejetee';

    public const ECHOUEE = 'echouee';

    protected $table = 'actions_ia';

    protected function casts(): array
    {
        return ['parametres' => 'array', 'recapitulatif' => 'array', 'decide_le' => 'datetime'];
    }
}
