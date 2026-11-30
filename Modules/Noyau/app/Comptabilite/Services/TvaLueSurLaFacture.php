<?php

namespace Modules\Noyau\Comptabilite\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Noyau\Comptabilite\Modeles\OperationComptable;
use RuntimeException;

/**
 * La TVA d'une vente, lue sur la facture — 24/11, sortie de l'écran Écritures le 26/11 pour que
 * l'Assistant écrive par le même chemin.
 *
 * « On ne regarde pas à l'aveugle, on vérifie la facture d'abord. » Rien n'est calculé : la personne
 * recopie le HT et la TVA imprimés ; le serveur refuse s'ils ne font pas **exactement** le TTC
 * (`Montants`, au dix-millième). Puis la journée de la facture est réécrite : la vente passe prête.
 */
final class TvaLueSurLaFacture
{
    public const FORMAT = '/^\d+(\.\d{1,4})?$/';

    /** La facture de l'entreprise, et son opération de vente ; null si elle n'en a pas. */
    public static function facture(int $entrepriseId, int $factureId): ?object
    {
        return DB::table('factures')->where('entreprise_id', $entrepriseId)->where('id', $factureId)->first();
    }

    /**
     * Ce qui empêche d'enregistrer — ou null.
     */
    public static function refus(object $facture, string $ht, string $tva): ?string
    {
        if (! preg_match(self::FORMAT, $ht) || ! preg_match(self::FORMAT, $tva)) {
            return 'Le hors-taxes et la TVA s\'écrivent en chiffres, point décimal, quatre décimales au plus (0 si exonérée).';
        }

        $somme = Montants::unites($ht) + Montants::unites($tva);
        $ttc = abs(Montants::unites($facture->montant));

        return $somme !== $ttc
            ? 'HT + TVA ('.Montants::texte($somme).') ne font pas le TTC de la facture ('.Montants::texte($ttc).').'
            : null;
    }

    /** @throws RuntimeException avec la phrase à montrer */
    public static function enregistrer(User $auteur, object $facture, string $ht, string $tva, ?OperationComptable $operation = null): void
    {
        if ($refus = self::refus($facture, $ht, $tva)) {
            throw new RuntimeException($refus);
        }

        $signe = Montants::unites($facture->montant) < 0 ? -1 : 1;
        DB::table('factures')->where('id', $facture->id)->update([
            'montant_ht' => Montants::texte($signe * Montants::unites($ht)),
            'montant_tva' => Montants::texte($signe * Montants::unites($tva)),
            'tva_lue_par' => $auteur->id,
            'tva_lue_le' => now(),
        ]);

        $operation ??= OperationComptable::withoutGlobalScopes()->where('entreprise_id', $facture->entreprise_id)
            ->where('source', 'facture')->where('source_id', $facture->id)->latest('id')->first();
        $journal = activity()->causedBy($auteur);
        if ($operation) {
            $journal->performedOn($operation);
        }
        $journal->withProperties(['facture_id' => $facture->id, 'ht' => $ht, 'tva' => $tva])->log('TVA lue sur la facture');

        // Seule cette journée est relue : la vente passe « prête » aussitôt.
        (new GenerateurDEcritures((int) $facture->entreprise_id))->generer((string) $facture->date, (string) $facture->date);
    }
}
