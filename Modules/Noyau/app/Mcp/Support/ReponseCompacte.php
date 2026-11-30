<?php

namespace Modules\Noyau\Mcp\Support;

use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

/**
 * Ce que renvoient les outils MCP, ramené à des tableaux et des scalaires — 30/11.
 *
 * Les services du rapport rendent des `Carbon` (bornes de semaines, de mois), des collections et des
 * lignes de base : encodés tels quels, un `Carbon` devient « 2026-11-19T00:00:00.000000Z », soit
 * vingt-sept caractères par date pour en dire dix. Ici une date devient `Y-m-d` (avec l'heure
 * seulement si elle n'est pas minuit), une collection une liste, un objet ses propriétés.
 *
 * **Les montants ne sont pas touchés** : ils arrivent déjà par `montant_de()` (entier si entier,
 * décimal sinon) et partent tels quels — règle du 13/10, jamais d'arrondi.
 */
final class ReponseCompacte
{
    public static function de(mixed $valeur): mixed
    {
        if ($valeur instanceof DateTimeInterface) {
            return $valeur->format('H:i:s') === '00:00:00' || $valeur->format('H:i:s') === '23:59:59'
                ? $valeur->format('Y-m-d')
                : $valeur->format('Y-m-d H:i');
        }

        if ($valeur instanceof Arrayable) {
            $valeur = $valeur->toArray();
        } elseif ($valeur instanceof JsonSerializable) {
            $valeur = $valeur->jsonSerialize();
        } elseif (is_object($valeur) && ! $valeur instanceof \UnitEnum) {
            $valeur = get_object_vars($valeur);
        }

        if (is_array($valeur)) {
            return array_map(self::de(...), $valeur);
        }

        return $valeur;
    }
}
