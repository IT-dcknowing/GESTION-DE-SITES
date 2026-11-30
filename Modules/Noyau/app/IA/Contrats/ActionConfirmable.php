<?php

namespace Modules\Noyau\IA\Contrats;

use App\Models\User;

/**
 * Un geste que l'IA peut proposer et qu'une personne confirme — 26/11.
 *
 * Le chemin est toujours le même, et aucune action n'en sort :
 *
 * 1. l'IA appelle l'outil (même nom que l'action) avec ses paramètres ;
 * 2. `preparer()` relit les données **dans le périmètre du compte** et rend le récapitulatif
 *    « avant → après » que l'écran affiche — rien n'est écrit ;
 * 3. la personne clique « Confirmer » ;
 * 4. `autorisee()` et `preparer()` sont rejoués (les droits ou les données ont pu changer entre
 *    deux), puis `executer()` appelle **le même service, avec la même validation, que l'écran**
 *    où ce geste se fait à la main ;
 * 5. `ActionsConfirmables` trace l'action : « par l'assistant, confirmé par X ».
 *
 * Un refus (droit, périmètre, verrou de l'écran) se lève par `RefusDAction` : il est dit à l'IA à
 * la proposition, et à la personne à la confirmation.
 *
 * Voir `docs/ASSISTANT-IA-ACTIONS.md` pour ajouter une action.
 */
interface ActionConfirmable
{
    /** Le nom de l'outil, en minuscules : `supprimer_piece_importee`. */
    public function nom(): string;

    /** Ce que l'IA lit pour choisir l'outil : quand l'employer, ce qu'il fait, ce qu'il refuse. */
    public function description(): string;

    /** @return array<string, mixed> le schéma JSON des paramètres */
    public function parametres(): array;

    /** L'habilitation que l'écran demanderait au compte pour ce geste. */
    public function autorisee(User $compte): bool;

    /**
     * Relit les données et rend le récapitulatif ; lève `RefusDAction` si le geste est impossible.
     *
     * @param  array<string, mixed>  $p
     * @return array{titre: string, lignes: list<array{libelle: string, avant: ?string, apres: ?string}>, avertissement?: ?string}
     */
    public function preparer(User $compte, array $p): array;

    /**
     * Exécute par le service de l'écran ; rend le compte rendu à afficher.
     *
     * @param  array<string, mixed>  $p
     */
    public function executer(User $compte, array $p): string;
}
