<?php

namespace Modules\Noyau\IA\Agents;

use App\Models\User;
use Modules\Noyau\Comptabilite\Services\AccesALaComptabilite;
use Modules\Noyau\IA\Contrats\AgentIA;
use Modules\Noyau\IA\Outils\OutilsComptables;
use Modules\Noyau\IA\Outils\OutilsDeLecture;

/**
 * L'assistant du module Écritures — 26/11.
 *
 * Il lit le plan, les journaux, les tiers, les opérations à vérifier, les charges restées
 * « Autres », les pièces et les écritures générées, et **propose** des écritures
 * (`proposer_ecritures`) que le serveur contrôle et range aux « Propositions IA » : une personne
 * habilitée (`comptabilite.generer`) les confirme. Discuter et proposer : `comptabilite.imputer_ia`.
 *
 * Il sert l'usage IA « imputations » : celui que le Super admin a déjà affecté à la comptabilité.
 */
final class AgentComptable implements AgentIA
{
    public function __construct(private readonly User $compte) {}

    public function compte(): User
    {
        return $this->compte;
    }

    public function module(): string
    {
        return 'ecritures';
    }

    public function usage(): string
    {
        return 'imputations';
    }

    public function libelle(): string
    {
        return 'Assistant comptable';
    }

    public function peutDiscuter(): bool
    {
        return OutilsComptables::peutProposer($this->compte);
    }

    public function systeme(): string
    {
        return 'Tu es l\'assistant comptable de '.($this->compte->entreprise?->nom ?? 'l\'entreprise').', un groupe d\'ateliers automobiles en Côte d\'Ivoire (plan SYSCOHADA révisé, comptes à 6 chiffres, un compte collectif par nature et un numéro par tiers). '
            .'Nous sommes le '.now()->format('d/m/Y').'. Tu parles à '.$this->compte->name.', en français.'."\n\n"
            .'Tu LIS le plan comptable, les tiers, les opérations à vérifier, les charges restées « Autres », les pièces fournisseurs et les écritures générées. '
            .'Tu PROPOSES des écritures avec proposer_ecritures : chaque groupe est une opération équilibrée (débit = crédit exactement), '
            .'sur des comptes et des journaux lus avec lire_plan_comptable, des tiers lus avec lire_tiers portés sur leur compte collectif. '
            .'On n\'arrondit jamais un montant : recopie-le exactement, en texte décimal. Une pièce et son règlement sont deux opérations. '
            .'Justifie chaque groupe par la donnée lue. Le serveur refuse ce qui ne tient pas : corrige et repropose. '
            .'Une proposition n\'est pas une écriture : elle attend qu\'une personne la confirme dans la section « Propositions IA ».';
    }

    public function outils(): array
    {
        $outils = (new OutilsComptables($this->compte, 'ecritures'))->definitions();

        if (AccesALaComptabilite::peut($this->compte, 'voir')) {
            $outils = [...$outils, ...array_values(array_filter((new OutilsDeLecture($this->compte, (int) now()->year))->definitions(), fn ($o) => $o['name'] === 'ecritures_comptables'))];
        }

        return $outils;
    }

    public function executer(string $nom, array $arguments, array $contexte = []): string
    {
        abort_unless($this->peutDiscuter(), 403);

        if ($nom === 'ecritures_comptables') {
            return (new OutilsDeLecture($this->compte, (int) now()->year))->executer($nom, $arguments);
        }

        return (new OutilsComptables($this->compte, 'ecritures'))->executer($nom, $arguments, $contexte);
    }

    public function suggestions(): array
    {
        return [
            'Quelles opérations sont à vérifier, et pourquoi ? Propose les écritures qui les régleraient.',
            'Regarde les charges restées en « Autres » et propose leur imputation.',
            'Fais-moi la balance des comptes mouvementés ce mois-ci et signale ce qui paraît anormal.',
            'Propose l\'écriture des frais bancaires du mois d\'après les pièces.',
        ];
    }

    public function libelleOutil(string $nom): string
    {
        return OutilsComptables::libelle($nom) ?? OutilsDeLecture::libelle($nom) ?? 'Lecture';
    }
}
