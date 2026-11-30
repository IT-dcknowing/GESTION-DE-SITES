<?php

namespace Modules\Noyau\IA\Actions;

use App\Models\User;
use Modules\Noyau\Exploitation\Services\ProspectionsPasseesEnDevis;
use Modules\Noyau\IA\Contrats\ActionConfirmable;
use Modules\Noyau\IA\Services\RefusDAction;

/**
 * Donner son numéro de devis à une prospection « passée en devis » — l'écran Correspondances
 * (12/10), par l'Assistant : `ProspectionsPasseesEnDevis::relier`, qui relit la prospection dans le
 * périmètre du compte (les siennes pour un commercial, celles de ses ateliers pour un responsable),
 * relie le devis importé et compte ses factures au commercial.
 */
final class RelierUneProspectionASonDevis implements ActionConfirmable
{
    public function nom(): string
    {
        return 'relier_prospection_devis';
    }

    public function description(): string
    {
        return 'Enregistre le numéro de devis d\'une prospection passée en devis et encore sans devis (outil prospections_sans_devis), relie le devis importé et compte ses factures au commercial.';
    }

    public function parametres(): array
    {
        return ['type' => 'object', 'properties' => [
            'prospection_id' => ['type' => 'integer'],
            'numero_devis' => ['type' => 'string', 'description' => 'Tel qu\'il figure sur la proforma, ex. PR-SK-16091'],
        ], 'required' => ['prospection_id', 'numero_devis']];
    }

    public function autorisee(User $compte): bool
    {
        return ProspectionsPasseesEnDevis::peutRelier($compte);
    }

    public function preparer(User $compte, array $p): array
    {
        $prospection = ProspectionsPasseesEnDevis::liste($compte)->firstWhere('id', (int) ($p['prospection_id'] ?? 0));
        $numero = trim((string) ($p['numero_devis'] ?? ''));

        if ($prospection === null) {
            throw new RefusDAction('cette prospection n\'est pas dans votre périmètre, ou elle a déjà son devis.');
        }

        if ($numero === '' || ! preg_match('/\d/', $numero)) {
            throw new RefusDAction('le numéro du devis doit être celui de la proforma (ex. PR-SK-16091).');
        }

        return ['titre' => 'Relier la prospection '.($prospection->numero ?: 'n°'.$prospection->id).' à son devis', 'lignes' => [
            ['libelle' => 'Client', 'avant' => (string) $prospection->client, 'apres' => null],
            ['libelle' => 'Commercial', 'avant' => (string) $prospection->commercial?->nom, 'apres' => null],
            ['libelle' => 'N° de devis', 'avant' => $prospection->n_devis ?: 'aucun', 'apres' => mb_substr($numero, 0, 60)],
        ]];
    }

    public function executer(User $compte, array $p): string
    {
        $bilan = ProspectionsPasseesEnDevis::relier($compte, (int) ($p['prospection_id'] ?? 0), (string) ($p['numero_devis'] ?? ''));

        if ($bilan['refus'] !== null) {
            throw new RefusDAction($bilan['refus']);
        }

        return $bilan['devis'] === null
            ? 'Numéro enregistré ; le devis se reliera seul à son import.'
            : 'Devis '.$bilan['devis'].' relié'.($bilan['factures'] > 0 ? ', '.$bilan['factures'].' facture(s) comptée(s) au commercial.' : '.');
    }
}
