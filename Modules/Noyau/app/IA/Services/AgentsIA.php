<?php

namespace Modules\Noyau\IA\Services;

use App\Models\User;
use Closure;
use Modules\Noyau\IA\Contrats\AgentIA;

/**
 * Les assistants de l'application, par module — 26/11.
 *
 * L'écran du chat ne reçoit qu'un nom de module ; c'est ici qu'il devient un agent, construit pour
 * le compte connecté. Un nom inconnu est refusé (404) : le navigateur ne choisit pas un agent qui
 * n'existe pas. Pour ajouter un module, enregistrer sa fabrique dans `fabriques()`.
 */
final class AgentsIA
{
    /** @var array<string, Closure(User, array<string, mixed>): AgentIA> */
    private static array $ajoutees = [];

    /** @return array<string, Closure(User, array<string, mixed>): AgentIA> */
    private static function fabriques(): array
    {
        return [
            'rapport' => fn (User $c, array $x) => new \Modules\Noyau\Rapport\Services\AgentDuRapport($c, (int) ($x['exercice'] ?? 0) ?: (int) now()->year),
            'ecritures' => fn (User $c, array $x) => new \Modules\Noyau\IA\Agents\AgentComptable($c),
            'assistant' => fn (User $c, array $x) => new \Modules\Noyau\IA\Agents\AgentDeLApplication($c),
        ] + self::$ajoutees;
    }

    /** @param  array<string, mixed>  $contexte  ce que le module sait de l'écran (l'exercice du rapport) */
    public static function pour(string $module, User $compte, array $contexte = []): AgentIA
    {
        $fabrique = self::fabriques()[$module] ?? null;
        abort_if($fabrique === null, 404);

        return $fabrique($compte, $contexte);
    }

    public static function existe(string $module): bool
    {
        return isset(self::fabriques()[$module]);
    }

    /** Pour les épreuves : un agent d'essai, sans toucher aux modules réels. */
    public static function enregistrer(string $module, Closure $fabrique): void
    {
        self::$ajoutees[$module] = $fabrique;
    }

    public static function oublier(): void
    {
        self::$ajoutees = [];
    }
}
