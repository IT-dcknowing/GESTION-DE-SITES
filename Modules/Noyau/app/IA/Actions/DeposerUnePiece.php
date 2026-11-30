<?php

namespace Modules\Noyau\IA\Actions;

use App\Models\User;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Noyau\IA\Contrats\ActionConfirmable;
use Modules\Noyau\IA\Services\RefusDAction;
use Modules\Noyau\Rapport\Services\DepotDeRapport;
use Modules\Noyau\Rapport\Support\LectureDesPieces;

/**
 * Déposer une pièce (impôt, CNPS, salaire) dans le rapport — par la même porte que la saisie de
 * l'onglet Dépôt (`DepotDeRapport::saisir`), donc sans doublon, et après confirmation (plan
 * général § 4.8 : « écriture (`deposer_piece`) confirmée dans l'interface »).
 *
 * **Pas d'arrondi** (règle du 13/10) : la pièce du rapport se compte en francs entiers ; un montant
 * à centimes est refusé plutôt qu'arrondi en silence — à saisir tel quel quand le dépôt saura le
 * garder.
 */
final class DeposerUnePiece implements ActionConfirmable
{
    private const NATURES = ['impot' => 'Impôt', 'cnps' => 'CNPS', 'salaire' => 'Salaire', 'autre' => 'Autre'];

    public function nom(): string
    {
        return 'deposer_piece';
    }

    public function description(): string
    {
        return 'Dépose une pièce (avis d\'impôt, cotisation CNPS, salaire…) dans le rapport, sans doublon. Montant en francs, tel qu\'écrit sur la pièce.';
    }

    public function parametres(): array
    {
        return ['type' => 'object', 'properties' => [
            'nature' => ['type' => 'string', 'enum' => array_keys(self::NATURES)],
            'statut' => ['type' => 'string', 'enum' => ['du', 'paye']],
            'date' => ['type' => 'string', 'description' => 'AAAA-MM-JJ'],
            'libelle' => ['type' => 'string'], 'reference' => ['type' => 'string'], 'tiers' => ['type' => 'string'],
            'montant' => ['type' => 'string', 'description' => 'Le montant exact, en francs, ex. "174861255"'],
        ], 'required' => ['nature', 'statut', 'libelle', 'montant']];
    }

    public function autorisee(User $compte): bool
    {
        return HabilitationsDActions::accorde($compte, 'rapport', 'deposer');
    }

    public function preparer(User $compte, array $p): array
    {
        $piece = $this->piece($p);

        return ['titre' => 'Déposer la pièce « '.$piece['libelle'].' »', 'lignes' => [
            ['libelle' => 'Nature', 'avant' => null, 'apres' => self::NATURES[$piece['nature']].', '.($piece['statut'] === 'paye' ? 'payé' : 'dû')],
            ['libelle' => 'Montant', 'avant' => null, 'apres' => montant_nombre($piece['montant']).' F'],
            ['libelle' => 'Date', 'avant' => null, 'apres' => $piece['date'] ?? 'non datée'],
            ['libelle' => 'Tiers, référence', 'avant' => null, 'apres' => trim(($piece['tiers'] ?? '').' '.($piece['reference'] ?? '')) ?: 'aucun'],
        ]];
    }

    public function executer(User $compte, array $p): string
    {
        $bilan = DepotDeRapport::saisir($this->piece($p), $compte, (int) ($p['_exercice'] ?? now()->year));

        return $bilan['doublons'] > 0
            ? 'Cette pièce existait déjà : rien n\'a été recréé.'
            : 'Pièce déposée'.($bilan['dejaDansLApplication'] > 0 ? ' (déjà comptée par la caisse ou la banque : gardée, non recomptée).' : '.');
    }

    /** @return array<string, mixed> */
    private function piece(array $p): array
    {
        $brut = trim(str_replace(["\u{00A0}", "\u{202F}", ' '], '', (string) ($p['montant'] ?? '')));

        if (! preg_match('/^\d+$/', $brut)) {
            throw new RefusDAction('montant invalide : un nombre entier de francs, sans centimes ni séparateur (un montant ne s\'arrondit pas).');
        }

        $montant = LectureDesPieces::nombre($brut);

        if ($montant === null || $montant <= 0) {
            throw new RefusDAction('montant invalide.');
        }

        return [
            'nature' => array_key_exists($p['nature'] ?? '', self::NATURES) ? $p['nature'] : 'autre',
            'statut' => ($p['statut'] ?? 'du') === 'paye' ? 'paye' : 'du',
            'date' => LectureDesPieces::date($p['date'] ?? null),
            'libelle' => mb_substr(trim((string) ($p['libelle'] ?? '')) ?: 'Pièce', 0, 200),
            'tiers' => isset($p['tiers']) && trim((string) $p['tiers']) !== '' ? mb_substr((string) $p['tiers'], 0, 200) : null,
            'reference' => isset($p['reference']) && trim((string) $p['reference']) !== '' ? mb_substr((string) $p['reference'], 0, 80) : null,
            'montant' => $montant,
        ];
    }
}
