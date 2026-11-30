<?php

namespace Modules\Noyau\IA\Agents;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Noyau\Comptabilite\Services\AccesALaComptabilite;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Noyau\Entreprises\Support\PerimetreSites;
use Modules\Noyau\Exploitation\Modeles\ObjectifEntreprise;
use Modules\Noyau\Exploitation\Services\EtatDesFournisseurs;
use Modules\Noyau\Exploitation\Services\FusionCorrectionDesTiers;
use Modules\Noyau\Exploitation\Services\ObjectifsDeLEntreprise;
use Modules\Noyau\Exploitation\Services\ProspectionsPasseesEnDevis;
use Modules\Noyau\IA\Contrats\AgentIA;
use Modules\Noyau\IA\Outils\OutilsDeLecture;
use Modules\Noyau\IA\Services\ActionsConfirmables;
use Modules\Noyau\Imports\Modeles\FactureFournisseur;

/**
 * L'assistant de l'application (module Assistant) — 26/11.
 *
 * Il lit comme celui du rapport (`OutilsDeLecture`, dans le périmètre du compte), lit en plus ce
 * dont ses gestes ont besoin pour désigner une ligne (pièces fournisseurs, prospections sans devis,
 * objectifs, clients du recouvrement, factures dont la TVA attend), et **propose des gestes**
 * (`ActionsConfirmables`, catalogue `assistant`) que l'utilisateur confirme un à un.
 *
 * Discuter : `assistant.utiliser`. Proposer un geste : `assistant.agir` **et** l'habilitation que
 * l'écran du geste demanderait — l'IA ne voit même pas les gestes que le compte ne pourrait pas faire.
 */
final class AgentDeLApplication implements AgentIA
{
    private const LECTURES_PROPRES = ['pieces_fournisseurs', 'prospections_sans_devis', 'objectifs', 'clients_recouvrement', 'factures_tva_a_lire'];

    public function __construct(private readonly User $compte) {}

    public function compte(): User
    {
        return $this->compte;
    }

    public function module(): string
    {
        return 'assistant';
    }

    public function usage(): string
    {
        return 'assistant';
    }

    public function libelle(): string
    {
        return 'Assistant de l\'application';
    }

    public function peutDiscuter(): bool
    {
        return HabilitationsDActions::accorde($this->compte, 'assistant', 'utiliser');
    }

    private function peutAgir(): bool
    {
        return ActionsConfirmables::droitDuModule('assistant', $this->compte);
    }

    public function systeme(): string
    {
        $gestes = array_column(ActionsConfirmables::outils('assistant', $this->compte), 'name');

        return 'Tu es l\'assistant de l\'application de gestion de '.($this->compte->entreprise?->nom ?? 'l\'entreprise').', un groupe de garages automobiles en Côte d\'Ivoire. '
            .'Nous sommes le '.now()->format('d/m/Y').'. Tu parles à '.$this->compte->name.', en français, montants en FCFA.'."\n\n"
            .'Tu LIS les données de l\'application dans le périmètre de ce compte (chiffre d\'affaires, devis, commerciaux, impayés, charges, fournisseurs, trésorerie…) et tu réponds en t\'appuyant sur elles. '
            .($gestes !== []
                ? 'Tu peux PROPOSER des gestes dans l\'application, au nom de l\'utilisateur et avec ses seuls droits : '.implode(', ', $gestes).'. '
                    .'Lis d\'abord la ligne concernée pour en avoir l\'identifiant. Une proposition affiche un récapitulatif avant → après ; '
                    .'elle ne s\'exécute que si l\'utilisateur clique Confirmer. Ne prétends jamais qu\'un geste est fait avant sa confirmation. '
                : 'Ce compte ne peut pas faire agir l\'assistant (habilitation assistant.agir ou habilitation du geste manquante) : si on te demande d\'agir, dis-le simplement et indique l\'écran où le faire. ')
            .'Réponds de façon claire et courte ; utilise le Markdown quand cela aide.';
    }

    public function outils(): array
    {
        $o = fn (string $nom, string $description, array $props = []) => ['name' => $nom, 'description' => $description, 'parameters' => ['type' => 'object', 'properties' => $props ?: new \stdClass]];
        $outils = (new OutilsDeLecture($this->compte, (int) now()->year))->definitions();
        $outils[] = $o('pieces_fournisseurs', 'Les pièces fournisseurs du périmètre (identifiant, n°, fournisseur, date, montant, réglé, importée ou saisie, FNE) ; filtres facultatifs.',
            ['fournisseur' => ['type' => 'string'], 'numero' => ['type' => 'string'], 'limite' => ['type' => 'integer']]);
        $outils[] = $o('prospections_sans_devis', 'Les prospections passées en devis et encore sans devis relié (identifiant, n°, client, commercial, date).');
        $outils[] = $o('clients_recouvrement', 'Les clients du recouvrement dont le nom contient le texte donné, avec leur nombre de factures et leur reste.', ['nom' => ['type' => 'string']]);

        if ($this->compte->hasRole('gerant')) {
            $outils[] = $o('objectifs', 'Les objectifs mensuels de l\'entreprise (identifiant, libellé, période, portée, tranches).');
        }

        if (AccesALaComptabilite::peut($this->compte, 'lire_tva')) {
            $outils[] = $o('factures_tva_a_lire', 'Les factures de vente dont la TVA attend d\'être recopiée depuis la facture (identifiant, n°, client, date, TTC).', ['numero' => ['type' => 'string']]);
        }

        return $this->peutAgir() ? [...$outils, ...ActionsConfirmables::outils('assistant', $this->compte)] : $outils;
    }

    public function executer(string $nom, array $a, array $contexte = []): string
    {
        abort_unless($this->peutDiscuter(), 403);

        if (in_array($nom, self::LECTURES_PROPRES, true)) {
            return OutilsDeLecture::json($this->lire($nom, $a));
        }

        $lecture = new OutilsDeLecture($this->compte, (int) now()->year);
        if ($lecture->connait($nom)) {
            return $lecture->executer($nom, $a);
        }

        if (ActionsConfirmables::estUneAction('assistant', $nom)) {
            return ActionsConfirmables::proposer('assistant', $this->compte, $nom, $a, $contexte);
        }

        return 'Outil inconnu : '.$nom;
    }

    private function lire(string $nom, array $a): mixed
    {
        $limite = min(max((int) ($a['limite'] ?? 30) ?: 30, 1), 80);

        return match ($nom) {
            // Le même périmètre que le tableau des fournisseurs : l'entreprise et les villes du compte.
            'pieces_fournisseurs' => EtatDesFournisseurs::dansLePerimetre(
                FactureFournisseur::query()->where('factures_fournisseurs.entreprise_id', (int) $this->compte->entreprise_id),
                PerimetreSites::idsVillesRetenus($this->compte, ''))
                ->when(trim((string) ($a['fournisseur'] ?? '')) !== '', fn ($q) => $q->where('fournisseur', 'like', '%'.trim((string) $a['fournisseur']).'%'))
                ->when(trim((string) ($a['numero'] ?? '')) !== '', fn ($q) => $q->where('numero_piece', 'like', '%'.trim((string) $a['numero']).'%'))
                ->orderByDesc('date_facture')->limit($limite)->get()
                ->map(fn ($p) => ['id' => $p->id, 'numero' => $p->numero_piece, 'fournisseur' => $p->fournisseur, 'date' => $p->date_facture?->toDateString(),
                    'montant' => montant_de($p->montant), 'regle' => montant_de($p->montant_regle), 'importee' => $p->lot_import_id !== null, 'fne' => $p->source_rattachement === 'fne']),
            'prospections_sans_devis' => ProspectionsPasseesEnDevis::liste($this->compte)->take(60)
                ->map(fn ($p) => ['id' => $p->id, 'numero' => $p->numero, 'client' => $p->client, 'commercial' => $p->commercial?->nom, 'date' => $p->date?->toDateString(), 'n_devis' => $p->n_devis])->values(),
            'clients_recouvrement' => trim((string) ($a['nom'] ?? '')) === '' ? ['erreur' => 'Donnez une partie du nom.'] : FusionCorrectionDesTiers::tiers()
                ->filter(fn ($t) => mb_stripos($t->nom, trim((string) $a['nom'])) !== false)->take(30)
                ->map(fn ($t) => ['nom' => $t->nom, 'factures' => $t->factures, 'reste' => $t->reste, 'roles' => $t->roles])->values(),
            'objectifs' => ! $this->compte->hasRole('gerant') || ! ObjectifsDeLEntreprise::disponible() ? [] : ObjectifEntreprise::withoutGlobalScopes()
                ->where('entreprise_id', (int) $this->compte->entreprise_id)->with(['tranches', 'ville'])->orderByDesc('date_debut')->limit(30)->get()
                ->map(fn ($o) => ['id' => $o->id, 'libelle' => $o->libelle, 'du' => $o->date_debut->toDateString(), 'au' => $o->date_fin->toDateString(), 'portee' => $o->portee(),
                    'tranches' => $o->tranches->map(fn ($t) => ['libelle' => $t->libelle, 'montant' => montant_de($t->montant)])->values()]),
            'factures_tva_a_lire' => ! AccesALaComptabilite::peut($this->compte, 'lire_tva') ? [] : DB::table('factures')
                ->where('entreprise_id', (int) $this->compte->entreprise_id)->whereNull('montant_tva')
                ->when(trim((string) ($a['numero'] ?? '')) !== '', fn ($q) => $q->where('numero', 'like', '%'.trim((string) $a['numero']).'%'))
                ->orderByDesc('date')->limit(40)->get(['id', 'numero', 'client', 'date', 'montant']),
        };
    }

    public function suggestions(): array
    {
        $suggestions = [
            'Où en sommes-nous ce mois-ci : CA, encaissements, impayés et charges ?',
            'Quels commerciaux ont des prospections passées en devis sans devis relié ?',
            'Quels fournisseurs devons-nous payer en priorité ?',
        ];

        if ($this->peutAgir()) {
            $suggestions[] = 'Relie les prospections en attente à leur devis quand le numéro est connu.';
            $suggestions[] = 'Repère les clients du recouvrement écrits de deux façons et propose la correction.';
        }

        return $suggestions;
    }

    public function libelleOutil(string $nom): string
    {
        return OutilsDeLecture::libelle($nom) ?? match ($nom) {
            'pieces_fournisseurs' => 'Lecture des pièces fournisseurs',
            'prospections_sans_devis' => 'Lecture des prospections sans devis',
            'objectifs' => 'Lecture des objectifs',
            'clients_recouvrement' => 'Lecture des clients du recouvrement',
            'factures_tva_a_lire' => 'Lecture des factures à TVA non lue',
            default => 'Préparation de la proposition',
        };
    }
}
