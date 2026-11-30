<?php

namespace Modules\Noyau\Mcp\Outils;

use App\Models\User;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;

/**
 * Les outils qui lisent le module Rapport : même habilitation que la page, `rapport.voir` —
 * personne au départ, pas même le gérant, tant que le Super admin ne l'a pas accordée (06/11).
 * `rapport.ia` n'est pas demandé : c'est l'assistant intégré qu'il ouvre, pas la lecture.
 */
abstract class LectureDuRapport extends OutilDeLecture
{
    protected string $refus = 'la lecture du rapport demande l\'habilitation « Ouvrir le module Rapport » (rapport.voir), que le Super admin accorde.';

    protected function autorise(User $compte): bool
    {
        return HabilitationsDActions::accorde($compte, 'rapport', 'voir');
    }
}
