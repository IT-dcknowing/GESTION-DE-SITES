<?php

namespace Modules\Noyau\IA\Actions;

use App\Models\User;
use Modules\Noyau\Comptabilite\Services\AccesALaComptabilite;
use Modules\Noyau\Comptabilite\Services\TvaLueSurLaFacture;
use Modules\Noyau\IA\Contrats\ActionConfirmable;
use Modules\Noyau\IA\Services\RefusDAction;

/**
 * Recopier le HT et la TVA lus sur une facture de vente — l'écran Écritures (24/11), par
 * l'Assistant : `comptabilite.lire_tva`, refus si HT + TVA ne font pas exactement le TTC, puis la
 * journée de la facture réécrite (`TvaLueSurLaFacture`). L'IA ne calcule pas la TVA : elle recopie
 * ce que l'utilisateur lui a lu sur la facture.
 */
final class EnregistrerLaTvaLue implements ActionConfirmable
{
    public function nom(): string
    {
        return 'enregistrer_tva_lue';
    }

    public function description(): string
    {
        return 'Recopie le hors-taxes et la TVA imprimés sur une facture de vente, tels que l\'utilisateur les a lus (jamais calculés). HT + TVA doivent faire exactement le TTC.';
    }

    public function parametres(): array
    {
        return ['type' => 'object', 'properties' => [
            'facture_id' => ['type' => 'integer'],
            'ht' => ['type' => 'string', 'description' => 'Texte décimal exact, ex. "847457.63"'],
            'tva' => ['type' => 'string', 'description' => 'Texte décimal exact, "0" si exonérée'],
        ], 'required' => ['facture_id', 'ht', 'tva']];
    }

    public function autorisee(User $compte): bool
    {
        return AccesALaComptabilite::peut($compte, 'lire_tva');
    }

    private function facture(User $compte, array $p): object
    {
        $facture = TvaLueSurLaFacture::facture((int) $compte->entreprise_id, (int) ($p['facture_id'] ?? 0));

        if ($facture === null) {
            throw new RefusDAction('cette facture n\'existe pas dans votre entreprise.');
        }

        if ($refus = TvaLueSurLaFacture::refus($facture, (string) ($p['ht'] ?? ''), (string) ($p['tva'] ?? ''))) {
            throw new RefusDAction($refus);
        }

        return $facture;
    }

    public function preparer(User $compte, array $p): array
    {
        $f = $this->facture($compte, $p);

        return ['titre' => 'Enregistrer la TVA lue sur la facture '.$f->numero, 'lignes' => [
            ['libelle' => 'Client, TTC', 'avant' => trim($f->client.', '.montant_nombre($f->montant).' F'), 'apres' => null],
            ['libelle' => 'Hors taxes', 'avant' => $f->montant_ht !== null ? montant_nombre($f->montant_ht).' F' : 'non lu', 'apres' => montant_nombre($p['ht']).' F'],
            ['libelle' => 'TVA', 'avant' => $f->montant_tva !== null ? montant_nombre($f->montant_tva).' F' : 'non lue', 'apres' => montant_nombre($p['tva']).' F'],
        ]];
    }

    public function executer(User $compte, array $p): string
    {
        try {
            TvaLueSurLaFacture::enregistrer($compte, $this->facture($compte, $p), (string) $p['ht'], (string) $p['tva']);
        } catch (RefusDAction $e) {
            throw $e;
        } catch (\RuntimeException $e) {
            throw new RefusDAction($e->getMessage());
        }

        return 'TVA enregistrée ; la vente est réécrite.';
    }
}
