<?php

namespace Modules\Noyau\IA\Actions;

use App\Models\User;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Noyau\Entreprises\Support\PerimetreSites;
use Modules\Noyau\Exploitation\Services\EtatDesFournisseurs;
use Modules\Noyau\Exploitation\Services\SuppressionDUnePieceFournisseur;
use Modules\Noyau\IA\Contrats\ActionConfirmable;
use Modules\Noyau\IA\Services\RefusDAction;
use Modules\Noyau\Imports\Modeles\FactureFournisseur;

/**
 * Supprimer une pièce fournisseur **importée** — le bouton « Supprimer » du tableau des fournisseurs
 * (24/11), par l'Assistant.
 *
 * Même habilitation (`pieces_fournisseurs.supprimer`), même relecture dans l'entreprise et le
 * périmètre du compte (`EtatDesFournisseurs::dansLePerimetre`), mêmes verrous
 * (`SuppressionDUnePieceFournisseur::refus` : jamais une FNE normalisée, une pièce réglée ou avoirée),
 * même service d'effacement, qui écrit la ligne entière au journal.
 */
final class SupprimerUnePieceImportee implements ActionConfirmable
{
    public function nom(): string
    {
        return 'supprimer_piece_importee';
    }

    public function description(): string
    {
        return 'Supprime une pièce fournisseur venue du fichier de suivi (jamais une FNE normalisée, une pièce saisie, réglée ou avoirée). Désigner la pièce par piece_id (outil pieces_fournisseurs).';
    }

    public function parametres(): array
    {
        return ['type' => 'object', 'properties' => ['piece_id' => ['type' => 'integer']], 'required' => ['piece_id']];
    }

    public function autorisee(User $compte): bool
    {
        return HabilitationsDActions::accorde($compte, 'pieces_fournisseurs', 'supprimer');
    }

    private function piece(User $compte, array $p): FactureFournisseur
    {
        $piece = EtatDesFournisseurs::dansLePerimetre(
            FactureFournisseur::query()->where('factures_fournisseurs.entreprise_id', (int) $compte->entreprise_id),
            PerimetreSites::idsVillesRetenus($compte, ''),
        )->find((int) ($p['piece_id'] ?? 0));

        if ($piece === null) {
            throw new RefusDAction('cette pièce n\'existe pas dans votre périmètre.');
        }

        if ($piece->lot_import_id === null) {
            throw new RefusDAction('seules les pièces venues du fichier de suivi se suppriment ici ; une pièce saisie se corrige sur sa page.');
        }

        if ($refus = SuppressionDUnePieceFournisseur::refus($compte, $piece)) {
            throw new RefusDAction($refus);
        }

        return $piece;
    }

    public function preparer(User $compte, array $p): array
    {
        $piece = $this->piece($compte, $p);

        return [
            'titre' => 'Supprimer la pièce importée '.($piece->numero_piece ?: 'n°'.$piece->id),
            'lignes' => [
                ['libelle' => 'Fournisseur', 'avant' => (string) $piece->fournisseur, 'apres' => null],
                ['libelle' => 'Date, montant', 'avant' => ($piece->date_facture?->format('d/m/Y') ?? 'sans date').', '.montant_nombre($piece->montant).' F', 'apres' => null],
                ['libelle' => 'Pièce', 'avant' => 'au suivi fournisseurs', 'apres' => 'supprimée (le journal garde la ligne)'],
            ],
            'avertissement' => 'Si la ligne est encore dans le fichier de suivi, elle reviendra au prochain dépôt.',
        ];
    }

    public function executer(User $compte, array $p): string
    {
        try {
            $numero = SuppressionDUnePieceFournisseur::effacerUnePieceImportee($compte, $this->piece($compte, $p));
        } catch (RefusDAction $e) {
            throw $e;
        } catch (\RuntimeException $e) {
            throw new RefusDAction($e->getMessage());
        }

        return 'Pièce '.($numero !== '' ? $numero.' ' : '').'supprimée. Le journal en garde le contenu.';
    }
}
