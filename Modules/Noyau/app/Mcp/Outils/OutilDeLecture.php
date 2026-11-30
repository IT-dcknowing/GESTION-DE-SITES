<?php

namespace Modules\Noyau\Mcp\Outils;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Modules\Noyau\Entreprises\Support\PerimetreSites;
use Modules\Noyau\Mcp\Support\ConnecteurMcp;
use Modules\Noyau\Mcp\Support\ReponseCompacte;
use Modules\Noyau\Rapport\Services\RapportFinancier;
use Modules\Noyau\Rapport\Support\PeriodeDuRapport;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Un outil MCP qui **lit**, pour le compte authentifié, ce que ce compte lit à l'écran — 30/11.
 *
 * **Deux contrôles, au serveur.** `shouldRegister()` retire l'outil de la liste quand l'habilitation
 * manque : Claude ne propose pas ce qu'il ne pourrait pas ouvrir. Et `handle()` le revérifie à
 * l'appel, comme chaque action d'écran revérifie son bouton : une liste cachée n'a jamais autorisé
 * personne.
 *
 * **Le périmètre vient de l'identité, jamais des arguments.** La ville ou l'atelier demandés passent
 * par `RapportFinancier::lieuAutorise()` — hors périmètre, c'est un refus, pas un élargissement — et
 * les ateliers lus sortent de `PerimetreSites`, comme sur les écrans.
 *
 * **Rien n'écrit.** Aucun outil de cette famille ne crée, ne modifie ni ne supprime une ligne de
 * gestion ; leurs annotations le disent au client (`readOnlyHint`).
 */
abstract class OutilDeLecture extends Tool
{
    /** Le compte a-t-il l'habilitation de ce que lit l'outil ? (`mcp.utiliser` est vérifié à part.) */
    abstract protected function autorise(User $compte): bool;

    /** Ce que l'outil rend, avant compactage. */
    abstract protected function lire(Request $request, User $compte): mixed;

    /** Le motif dit au client quand `autorise()` refuse. */
    protected string $refus = 'Ce compte n\'a pas l\'habilitation de cette lecture.';

    public function shouldRegister(): bool
    {
        $compte = auth()->user();

        return $compte instanceof User && ConnecteurMcp::peutUtiliser($compte) && $this->autorise($compte);
    }

    public function handle(Request $request): Response
    {
        $compte = auth()->user();

        if (! $compte instanceof User || ($motif = ConnecteurMcp::refus($compte)) !== null) {
            return Response::error('Refusé : '.($motif ?? 'aucun compte authentifié.'));
        }

        if (! $this->autorise($compte)) {
            return Response::error('Refusé : '.$this->refus);
        }

        try {
            return Response::json(ReponseCompacte::de($this->lire($request, $compte)));
        } catch (HttpExceptionInterface $e) {
            return Response::error('Refusé : '.($e->getMessage() !== '' ? $e->getMessage() : 'hors de votre périmètre.'));
        } catch (ArgumentRefuse $e) {
            return Response::error($e->getMessage());
        } catch (Throwable $e) {
            // Le détail reste au journal du serveur : il porte des chemins et des requêtes.
            report($e);

            return Response::error('La lecture a échoué côté serveur ; réessayez ou signalez-le à l\'administrateur.');
        }
    }

    /** @return array<string, mixed> */
    public function annotations(): array
    {
        return ['title' => $this->title(), 'readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false];
    }

    // ─────────────────────────────────────────────── la période et le lieu, communs

    /**
     * Les champs de période et de lieu du rapport, les mêmes que le sélecteur de la page Rapport.
     *
     * @return array<string, \Illuminate\JsonSchema\Types\Type>
     */
    protected function champsDePeriode(JsonSchema $schema): array
    {
        return [
            'periode' => $schema->string()->enum(array_keys(PeriodeDuRapport::MODES))
                ->description('exercice (1er janvier à aujourd\'hui, défaut), semaine (du jeudi au mercredi, choisie par n\'importe quel jour), mois, dates (du … au …).'),
            'exercice' => $schema->integer()->description('Année de l\'exercice ; défaut : l\'année en cours.'),
            'jour' => $schema->string()->description('Pour periode=semaine : un jour de la semaine voulue, AAAA-MM-JJ.'),
            'mois' => $schema->string()->description('Pour periode=mois : AAAA-MM.'),
            'du' => $schema->string()->description('Pour periode=dates : premier jour, AAAA-MM-JJ.'),
            'au' => $schema->string()->description('Pour periode=dates : dernier jour, AAAA-MM-JJ.'),
            'ville' => $schema->string()->description('Facultatif : une ville du périmètre, par son nom ou son identifiant (voir l\'outil perimetre).'),
            'atelier' => $schema->string()->description('Facultatif : un atelier (site) du périmètre, par son nom ou son identifiant.'),
            'activite' => $schema->string()->enum(RapportFinancier::ACTIVITES)->description('Facultatif : Mécanique ou Sinistre.'),
        ];
    }

    /** Le rapport du compte sur la période et le lieu demandés — refus 403 hors périmètre (`RapportFinancier::pour`). */
    protected function rapport(Request $request, User $compte): RapportFinancier
    {
        return RapportFinancier::pour($compte, $this->exercice($request), $this->criteres($request, $compte));
    }

    protected function exercice(Request $request): int
    {
        $annee = (int) $request->get('exercice', 0);

        return $annee >= 2000 && $annee <= 2100 ? $annee : (int) now()->year;
    }

    /** @return array<string, mixed> */
    protected function criteres(Request $request, User $compte): array
    {
        return [
            'periode' => (string) $request->get('periode', 'exercice'),
            'jour' => $this->texte($request, 'jour'),
            'mois' => $this->texte($request, 'mois'),
            'du' => $this->texte($request, 'du'),
            'au' => $this->texte($request, 'au'),
            'ville' => $this->ville($request, $compte),
            'atelier' => $this->atelier($request, $compte),
            'activite' => (string) $request->get('activite', ''),
        ];
    }

    protected function texte(Request $request, string $cle): ?string
    {
        $valeur = $request->get($cle);

        return is_scalar($valeur) && trim((string) $valeur) !== '' ? mb_substr(trim((string) $valeur), 0, 40) : null;
    }

    /**
     * La ville demandée, par identifiant ou par nom. Un nom se cherche **dans le périmètre du compte
     * seulement** : une ville d'une autre entreprise n'a pas de nom ici. Un identifiant passe tel quel
     * à `RapportFinancier::pour`, qui le refuse s'il est hors périmètre.
     */
    protected function ville(Request $request, User $compte): ?int
    {
        $demande = $this->texte($request, 'ville');

        if ($demande === null) {
            return null;
        }

        if (ctype_digit($demande)) {
            return (int) $demande;
        }

        $ville = PerimetreSites::villesVisibles($compte)->first(fn ($v) => self::memeNom($v->nom, $demande));

        return $ville?->id ?? throw new ArgumentRefuse('Ville inconnue ou hors de votre périmètre : « '.$demande.' ». L\'outil perimetre liste les vôtres.');
    }

    protected function atelier(Request $request, User $compte): ?int
    {
        $demande = $this->texte($request, 'atelier');

        if ($demande === null) {
            return null;
        }

        if (ctype_digit($demande)) {
            return (int) $demande;
        }

        $site = PerimetreSites::sitesConsultables($compte)->first(fn ($s) => self::memeNom($s->nom, $demande));

        return $site?->id ?? throw new ArgumentRefuse('Atelier inconnu ou hors de votre périmètre : « '.$demande.' ». L\'outil perimetre liste les vôtres.');
    }

    /** Comparé sans casse ni accents, en PHP : jamais de `LIKE` sur du texte accentué (piège SQLite / MySQL). */
    protected static function memeNom(?string $a, string $b): bool
    {
        return Str::lower(Str::ascii(trim((string) $a))) === Str::lower(Str::ascii(trim($b)));
    }

    protected function limite(Request $request, int $defaut, int $plafond): int
    {
        return min(max((int) $request->get('limite', $defaut), 1), $plafond);
    }

    /** L'en-tête commun : la période et le lieu réellement lus, pour que Claude cite ce qu'il a vu. */
    protected function entete(RapportFinancier $rapport, User $compte, Request $request): array
    {
        $criteres = $this->criteres($request, $compte);

        return [
            'periode' => $rapport->periode()->libelle(),
            'du' => $rapport->debut()->format('Y-m-d'),
            'au' => $rapport->fin()->format('Y-m-d'),
            'perimetre' => PerimetreSites::libellePerimetre($compte, $criteres['ville'] ? (string) $criteres['ville'] : null,
                $criteres['atelier'] ? (string) $criteres['atelier'] : null, in_array($criteres['activite'], RapportFinancier::ACTIVITES, true) ? $criteres['activite'] : null),
            'devise' => 'FCFA',
        ];
    }
}
