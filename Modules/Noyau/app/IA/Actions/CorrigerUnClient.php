<?php

namespace Modules\Noyau\IA\Actions;

use App\Models\User;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Noyau\Exploitation\Services\FusionCorrectionDesTiers;
use Modules\Noyau\Exploitation\Services\Recouvrement;
use Modules\Noyau\IA\Contrats\ActionConfirmable;
use Modules\Noyau\IA\Services\RefusDAction;

/**
 * Corriger (ou fusionner) un client du recouvrement — l'écran Fusion / correction (28/10, 02/11),
 * par l'Assistant. Même habilitation (`tiers_recouvrement.corriger`, le gérant au départ), même
 * service (`FusionCorrectionDesTiers::deplacer`) qui relit les factures du départ dans les données
 * du recouvrement et laisse au journal les noms d'avant et d'après. Toutes les factures du départ
 * passent : l'IA ne choisit pas facture par facture.
 */
final class CorrigerUnClient implements ActionConfirmable
{
    public function nom(): string
    {
        return 'corriger_client';
    }

    public function description(): string
    {
        return 'Passe toutes les factures d\'un client du recouvrement à un autre nom. mode=correction : le nom de départ est une erreur et disparaît ensuite ; mode=fusion : les deux noms restent.';
    }

    public function parametres(): array
    {
        return ['type' => 'object', 'properties' => [
            'depart' => ['type' => 'string', 'description' => 'Le nom exact du client de départ'],
            'arrivee' => ['type' => 'string', 'description' => 'Le bon nom'],
            'mode' => ['type' => 'string', 'enum' => ['correction', 'fusion']],
        ], 'required' => ['depart', 'arrivee', 'mode']];
    }

    public function autorisee(User $compte): bool
    {
        return HabilitationsDActions::accorde($compte, 'tiers_recouvrement', 'corriger');
    }

    public function preparer(User $compte, array $p): array
    {
        $depart = trim((string) ($p['depart'] ?? ''));
        $arrivee = trim((string) preg_replace('/\s+/', ' ', (string) ($p['arrivee'] ?? '')));
        $factures = FusionCorrectionDesTiers::facturesDe($depart);

        if ($depart === '' || $arrivee === '' || $depart === $arrivee) {
            throw new RefusDAction('donnez un client de départ et un client d\'arrivée différents.');
        }

        if ($factures->isEmpty() && ($p['mode'] ?? '') !== 'correction') {
            throw new RefusDAction('aucune facture du recouvrement ne porte le nom « '.$depart.' ».');
        }

        $reste = montant_de($factures->sum(fn ($f) => Recouvrement::reste($f)));

        return ['titre' => (($p['mode'] ?? '') === 'correction' ? 'Corriger' : 'Fusionner').' le client « '.$depart.' »', 'lignes' => [
            ['libelle' => 'Client', 'avant' => $depart, 'apres' => $arrivee],
            ['libelle' => 'Factures déplacées', 'avant' => $factures->count().' facture(s), reste '.montant_nombre($reste).' F', 'apres' => 'au nom de « '.$arrivee.' »'],
            ['libelle' => 'Nom de départ', 'avant' => $depart, 'apres' => ($p['mode'] ?? '') === 'correction' ? 'effacé s\'il ne porte plus aucune facture' : 'gardé'],
        ]];
    }

    public function executer(User $compte, array $p): string
    {
        $depart = trim((string) ($p['depart'] ?? ''));

        try {
            $bilan = FusionCorrectionDesTiers::deplacer($compte, $depart, (string) ($p['arrivee'] ?? ''),
                FusionCorrectionDesTiers::facturesDe($depart)->pluck('id')->all(), ($p['mode'] ?? '') === 'correction');
        } catch (\RuntimeException $e) {
            throw new RefusDAction($e->getMessage());
        }

        return $bilan['deplacees'].' facture(s) déplacée(s)'.($bilan['supprime'] ? ', le nom de départ est effacé.' : '.');
    }
}
