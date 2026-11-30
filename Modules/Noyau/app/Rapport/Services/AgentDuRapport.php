<?php

namespace Modules\Noyau\Rapport\Services;

use App\Models\User;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Noyau\IA\Contrats\AgentIA;
use Modules\Noyau\IA\Modeles\ConversationIA;
use Modules\Noyau\IA\Modeles\ProductionIA;
use Modules\Noyau\IA\Outils\OutilsComptables;
use Modules\Noyau\IA\Outils\OutilsDeLecture;
use Modules\Noyau\IA\Services\ActionsConfirmables;
use Modules\Noyau\IA\Services\ClientIA;
use Modules\Noyau\IA\Services\IAIndisponible;

/**
 * L'agent du rapport — « comme Claude dans notre application » — 10/11, chat le 26/11.
 *
 * Un assistant qui **lit** toute l'application dans le périmètre du compte (CA, devis,
 * prospections, impayés, charges, fournisseurs, trésorerie, écritures — `OutilsDeLecture`),
 * **analyse**, **répond**, et **propose** : l'analyse globale du rapport, un document imprimable,
 * une pièce à déposer (`ActionsConfirmables`, catalogue `rapport`) et, pour qui a
 * `comptabilite.imputer_ia`, des écritures comptables (elles vont aux propositions du module
 * Écritures, jamais directement dans les écritures).
 *
 * **Ce qu'il ne fait pas.** Il n'écrit dans aucune table de gestion. Depuis le chat, rien de ce
 * qu'il propose ne s'écrit sans un clic « Confirmer » ; seul le bouton « Analyser avec l'IA » de
 * l'onglet, qui est déjà la demande explicite, enregistre l'analyse directement. Chaque outil se
 * vérifie contre les habilitations du compte qui parle : l'IA n'a pas plus de droits que lui.
 */
final class AgentDuRapport implements AgentIA
{
    /** Le bouton « Analyser avec l'IA » : l'analyse s'enregistre sans seconde confirmation. */
    private bool $analyseDirecte = false;

    public function __construct(private readonly User $compte, private readonly int $exercice) {}

    public static function disponible(): bool
    {
        return ClientIA::pour('rapport') !== null;
    }

    // ─────────────────────────────────────────────────────────────── AgentIA

    public function compte(): User
    {
        return $this->compte;
    }

    public function module(): string
    {
        return 'rapport';
    }

    public function usage(): string
    {
        return 'rapport';
    }

    public function libelle(): string
    {
        return 'Assistant du rapport, exercice '.$this->exercice;
    }

    public function peutDiscuter(): bool
    {
        return HabilitationsDActions::accorde($this->compte, 'rapport', 'voir') && HabilitationsDActions::accorde($this->compte, 'rapport', 'ia');
    }

    public function suggestions(): array
    {
        $suggestions = [
            'Fais-moi la synthèse de l\'exercice : CA, encaissements, charges, et ce qui doit m\'alerter.',
            'Quels clients nous doivent le plus, et depuis quand ? Classe-les par ancienneté.',
            'Compare ce mois-ci au même mois de l\'an dernier, ville par ville.',
            'Où part l\'argent ? Les dix premiers postes de charges et les fournisseurs à régler.',
            'Quel est le taux de transformation des devis, par activité et par commercial ?',
        ];

        if (OutilsComptables::peutProposer($this->compte)) {
            $suggestions[] = 'Regarde les opérations à vérifier et propose les écritures qui manquent.';
        }

        return $suggestions;
    }

    public function libelleOutil(string $nom): string
    {
        return OutilsDeLecture::libelle($nom) ?? OutilsComptables::libelle($nom) ?? match ($nom) {
            'enregistrer_analyse' => 'Préparation de l\'analyse',
            'generer_document' => 'Préparation du document',
            'deposer_piece' => 'Préparation de la pièce',
            default => 'Lecture',
        };
    }

    public function systeme(): string
    {
        return 'Tu es l\'assistant de gestion de l\'application de '.($this->compte->entreprise?->nom ?? 'l\'entreprise').', un groupe de garages automobiles en Côte d\'Ivoire. '
            .'Tu parles français, avec des montants en FCFA. Nous sommes le '.now()->format('d/m/Y').' ; l\'exercice regardé est '.$this->exercice.'. '
            .'Tu parles à '.$this->compte->name.'.'."\n\n"
            .'Tu disposes d\'outils pour LIRE les données réelles de l\'application, dans le périmètre de ce compte : chiffre d\'affaires (par période, ville, atelier, activité, client), '
            .'devis et transformation, commerciaux et prospections, impayés, charges, fournisseurs, caisse et banques, engagements, année précédente, pièces déposées'
            .(\Modules\Noyau\Comptabilite\Services\AccesALaComptabilite::peut($this->compte, 'voir') ? ', écritures comptables' : '').'. '
            .'Les outils prennent une période (exercice, semaine du jeudi au mercredi, mois, dates) et un lieu (outil lieux pour les identifiants). '
            .'Utilise-les pour répondre : ne devine jamais un chiffre. Propose de toi-même les analyses qui découlent des données lues (un écart, une concentration, une dérive).'."\n"
            .'Tu peux PROPOSER d\'enregistrer l\'analyse globale du rapport (enregistrer_analyse), de produire un document imprimable en PDF (generer_document) '
            .'et de déposer une pièce d\'impôt, de CNPS ou de salaire (deposer_piece)'
            .(OutilsComptables::peutProposer($this->compte) ? ', et proposer des écritures comptables équilibrées (proposer_ecritures, après lecture du plan avec lire_plan_comptable)' : '')
            .'. Ces propositions s\'affichent à l\'utilisateur, qui les confirme ou les rejette.'."\n"
            .'Tu ne modifies jamais les factures, encaissements ou charges de l\'application. '
            .'Réponds de façon claire et courte ; utilise le Markdown (titres, listes, tableaux) quand cela aide.';
    }

    public function outils(): array
    {
        $outils = (new OutilsDeLecture($this->compte, $this->exercice))->definitions();

        if ($this->analyseDirecte) {
            // Le bouton d'analyse ne demande qu'une chose : lire, puis enregistrer l'analyse.
            $analyse = new \Modules\Noyau\IA\Actions\EnregistrerLAnalyse;

            return [...$outils, ['name' => $analyse->nom(), 'description' => $analyse->description(), 'parameters' => $analyse->parametres()]];
        }

        $outils = [...$outils, ...ActionsConfirmables::outils('rapport', $this->compte)];

        if (OutilsComptables::peutProposer($this->compte)) {
            $comptables = new OutilsComptables($this->compte, 'rapport');
            $outils = [...$outils, ...$comptables->definitions(['lire_plan_comptable', 'lire_tiers', 'proposer_ecritures'])];
        }

        return $outils;
    }

    public function executer(string $nom, array $a, array $contexte = []): string
    {
        // Lire le rapport, c'est avoir `rapport.voir` ; parler à l'assistant, `rapport.ia`.
        abort_unless($this->peutDiscuter(), 403);

        $lecture = new OutilsDeLecture($this->compte, $this->exercice);

        if ($lecture->connait($nom)) {
            return $lecture->executer($nom, $a);
        }

        if ($this->analyseDirecte && $nom === 'enregistrer_analyse') {
            $action = new \Modules\Noyau\IA\Actions\EnregistrerLAnalyse;

            try {
                return $action->executer($this->compte, $a + ['_exercice' => $this->exercice]);
            } catch (\Modules\Noyau\IA\Services\RefusDAction $e) {
                return 'Erreur : '.$e->getMessage();
            }
        }

        if (ActionsConfirmables::estUneAction('rapport', $nom)) {
            return ActionsConfirmables::proposer('rapport', $this->compte, $nom, $a, $contexte, ['_exercice' => $this->exercice]);
        }

        if (OutilsComptables::peutProposer($this->compte) && in_array($nom, ['lire_plan_comptable', 'lire_tiers', 'proposer_ecritures'], true)) {
            return (new OutilsComptables($this->compte, 'rapport'))->executer($nom, $a, $contexte);
        }

        return 'Outil inconnu : '.$nom;
    }

    // ──────────────────────────────────────────────────── l'onglet, comme avant

    /** La conversation unique d'avant le 26/11 — gardée pour qui l'appelle encore. */
    public function conversation(): ConversationIA
    {
        return ConversationIA::query()->firstOrCreate(
            ['entreprise_id' => $this->compte->entreprise_id, 'user_id' => $this->compte->id, 'usage' => 'rapport'],
            ['messages' => []],
        );
    }

    public function nouvelleConversation(): void
    {
        $this->conversation()->update(['messages' => []]);
    }

    /** Répond au message dans la conversation unique d'avant le 26/11 ; les écritures y sont proposées, jamais faites. */
    public function repondre(string $message): string
    {
        $conversation = $this->conversation();
        $conversation->ajouter('user', $message);

        try {
            $reponse = $this->ia()->discuter(
                $this->systeme(),
                array_map(fn ($t) => ['role' => $t['role'], 'content' => $t['content']], array_slice($conversation->tours(), -20)),
                $this->outils(),
                fn (string $nom, array $a) => $this->executer($nom, $a),
            );
        } catch (IAIndisponible $e) {
            $reponse = 'Je n\'ai pas pu répondre : '.$e->getMessage();
        }

        $conversation->ajouter('assistant', $reponse);

        return $reponse;
    }

    /**
     * L'analyse globale du rapport, écrite par l'IA dans son style ou dans celui que `$consigne` demande.
     * Elle remplace la précédente ; `revenirALEtat()` la retire. Le bouton est la demande : pas de
     * seconde confirmation.
     */
    public function analyserLeRapport(string $consigne = ''): ProductionIA
    {
        $demande = "Fais l'analyse globale du rapport financier de l'exercice {$this->exercice}. "
            .'Commence par lire les données avec les outils (chiffre_affaires, impayes, charges, fournisseurs, tresorerie, conclusion, commerciaux, annee_precedente), '
            .'puis enregistre ton analyse avec l\'outil enregistrer_analyse : un titre, puis un texte en Markdown : constat, points d\'alerte chiffrés, causes probables, actions à mener classées par priorité. '
            .'N\'invente aucun chiffre.'.($consigne !== '' ? "\n\nConsigne de présentation et de style : {$consigne}" : '');

        $avant = (int) ProductionIA::query()->where('usage', 'rapport')->where('type', 'analyse')->max('id');
        $this->analyseDirecte = true;

        try {
            $this->ia()->discuter($this->systeme(), [['role' => 'user', 'content' => $demande]], $this->outils(), fn (string $nom, array $a) => $this->executer($nom, $a), 10, 3000);
        } finally {
            $this->analyseDirecte = false;
        }

        $analyse = ProductionIA::query()->where('usage', 'rapport')->where('type', 'analyse')->where('exercice', $this->exercice)->where('id', '>', $avant)->latest('id')->first();

        return $analyse ?? throw new IAIndisponible('L\'assistant n\'a pas enregistré d\'analyse : relancez la demande.');
    }

    /**
     * « Revenir à l'état » : on retire les analyses de l'IA pour cet exercice ; le rapport reprend
     * l'analyse du système, celle de ses règles de calcul. Les documents demandés, eux, restent.
     */
    public static function revenirALEtat(int $exercice): int
    {
        return ProductionIA::query()->where('usage', 'rapport')->where('type', 'analyse')->where('exercice', $exercice)->delete();
    }

    /** Une analyse (qui remplace la précédente) ou un document, au nom du compte. */
    public static function enregistrerProduction(User $compte, int $exercice, string $type, string $titre, string $contenu, array $style = []): ProductionIA
    {
        if ($type === 'analyse') {
            self::revenirALEtat($exercice);
        }

        return ProductionIA::query()->create([
            'entreprise_id' => $compte->entreprise_id, 'user_id' => $compte->id, 'usage' => 'rapport', 'type' => $type,
            'exercice' => $exercice, 'titre' => mb_substr($titre, 0, 200), 'contenu' => $contenu,
            'style' => json_encode(ProductionIA::styleValide($style)),
        ]);
    }

    private function ia(): ClientIA
    {
        return ClientIA::pour('rapport') ?? throw new IAIndisponible('L\'IA du rapport n\'est pas configurée : le Super admin doit renseigner une clé et affecter un fournisseur à l\'usage « rapport » (Super admin › IA).');
    }
}
