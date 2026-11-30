<?php

namespace Modules\Noyau\IA\Actions;

use App\Models\User;
use Illuminate\Support\Carbon;
use Modules\Noyau\Exploitation\Modeles\ObjectifEntreprise;
use Modules\Noyau\Exploitation\Services\ObjectifsDeLEntreprise;
use Modules\Noyau\IA\Contrats\ActionConfirmable;
use Modules\Noyau\IA\Services\RefusDAction;
use Modules\Noyau\Imports\Formats\Format;

/**
 * Mettre à jour les tranches d'un objectif mensuel — l'écran Objectifs du gérant (14/10), par
 * l'Assistant. Le gérant seul, comme à l'écran ; montants lus par le même lecteur
 * (`Format::montant`), contrôlés par `ObjectifsDeLEntreprise::verifier` (tranches croissantes, pas de
 * chevauchement), écrits par `ObjectifsDeLEntreprise::ecrire`. La période et la portée ne changent
 * pas ici : l'IA ne retouche que les montants et les noms des tranches.
 */
final class ModifierUnObjectif implements ActionConfirmable
{
    public function nom(): string
    {
        return 'modifier_objectif';
    }

    public function description(): string
    {
        return 'Met à jour les tranches (nom, montant mensuel) d\'un objectif de l\'entreprise (outil objectifs pour les identifiants). La période et la portée ne changent pas.';
    }

    public function parametres(): array
    {
        return ['type' => 'object', 'properties' => [
            'objectif_id' => ['type' => 'integer'],
            'tranches' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                'libelle' => ['type' => 'string'], 'montant' => ['type' => 'string', 'description' => 'Montant mensuel exact, en francs'],
            ], 'required' => ['libelle', 'montant']]],
        ], 'required' => ['objectif_id', 'tranches']];
    }

    public function autorisee(User $compte): bool
    {
        return $compte->hasRole('gerant');
    }

    /** @return array{0: ObjectifEntreprise, 1: list<array{libelle: string, montant: int|float}>} */
    private function lire(User $compte, array $p): array
    {
        $objectif = ObjectifsDeLEntreprise::disponible()
            ? ObjectifEntreprise::withoutGlobalScopes()->where('entreprise_id', (int) $compte->entreprise_id)->with('tranches')->find((int) ($p['objectif_id'] ?? 0))
            : null;

        if ($objectif === null) {
            throw new RefusDAction('cet objectif n\'existe pas dans votre entreprise.');
        }

        $tranches = [];

        foreach (is_array($p['tranches'] ?? null) ? $p['tranches'] : [] as $t) {
            $libelle = trim((string) ($t['libelle'] ?? ''));
            $montant = Format::montant((string) ($t['montant'] ?? ''));

            if ($libelle === '' || $montant === null || $montant <= 0) {
                throw new RefusDAction('« '.$libelle.' » : un nom et un montant positif sont nécessaires.');
            }

            $tranches[] = ['libelle' => mb_substr($libelle, 0, 80), 'montant' => montant_de($montant)];
        }

        try {
            (new ObjectifsDeLEntreprise((int) $compte->entreprise_id))->verifier(
                Carbon::parse($objectif->date_debut), Carbon::parse($objectif->date_fin), $objectif->ville_id, $objectif->activite, $tranches, $objectif->id);
        } catch (\RuntimeException $e) {
            throw new RefusDAction($e->getMessage());
        }

        return [$objectif, $tranches];
    }

    public function preparer(User $compte, array $p): array
    {
        [$objectif, $tranches] = $this->lire($compte, $p);
        $avant = $objectif->tranches->values();
        $lignes = [];

        foreach (range(0, max(count($tranches), $avant->count()) - 1) as $i) {
            $a = $avant[$i] ?? null;
            $n = $tranches[$i] ?? null;
            $lignes[] = ['libelle' => 'Tranche '.($i + 1),
                'avant' => $a ? $a->libelle.' : '.montant_nombre($a->montant).' F' : null,
                'apres' => $n ? $n['libelle'].' : '.montant_nombre($n['montant']).' F' : 'retirée'];
        }

        return ['titre' => 'Mettre à jour l\'objectif « '.$objectif->libelle.' » ('.$objectif->portee().')', 'lignes' => $lignes];
    }

    public function executer(User $compte, array $p): string
    {
        [$objectif, $tranches] = $this->lire($compte, $p);
        (new ObjectifsDeLEntreprise((int) $compte->entreprise_id))->ecrire($objectif, [
            'libelle' => $objectif->libelle, 'date_debut' => $objectif->date_debut->toDateString(), 'date_fin' => $objectif->date_fin->toDateString(),
            'ville_id' => $objectif->ville_id, 'activite' => $objectif->activite,
        ], $tranches, $compte->id);

        return 'Objectif « '.$objectif->libelle.' » mis à jour.';
    }
}
