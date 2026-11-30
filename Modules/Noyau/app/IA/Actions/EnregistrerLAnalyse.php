<?php

namespace Modules\Noyau\IA\Actions;

use App\Models\User;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Noyau\IA\Contrats\ActionConfirmable;
use Modules\Noyau\IA\Modeles\ProductionIA;
use Modules\Noyau\Rapport\Services\AgentDuRapport;

/**
 * L'analyse globale du rapport, écrite par l'IA depuis le chat — 26/11 : elle remplace celle qui
 * s'affiche, donc elle se confirme. (Le bouton « Analyser avec l'IA » de l'onglet, lui, est déjà la
 * demande explicite : il enregistre directement, comme avant.)
 */
final class EnregistrerLAnalyse implements ActionConfirmable
{
    public function nom(): string
    {
        return 'enregistrer_analyse';
    }

    public function description(): string
    {
        return 'Enregistre l\'analyse globale du rapport (titre, Markdown, style facultatif) : elle s\'affiche dans l\'onglet Assistant IA et remplace la précédente.';
    }

    public function parametres(): array
    {
        return ['type' => 'object', 'properties' => [
            'titre' => ['type' => 'string'], 'contenu_markdown' => ['type' => 'string'], 'style' => GenererUnDocument::schemaDuStyle(),
        ], 'required' => ['titre', 'contenu_markdown']];
    }

    public function autorisee(User $compte): bool
    {
        return HabilitationsDActions::accorde($compte, 'rapport', 'ia');
    }

    public function preparer(User $compte, array $p): array
    {
        [$titre, $contenu] = GenererUnDocument::titreEtContenu($p);
        $exercice = (int) ($p['_exercice'] ?? now()->year);
        $actuelle = ProductionIA::query()->where('usage', 'rapport')->where('type', 'analyse')->where('exercice', $exercice)->latest('id')->value('titre');

        return ['titre' => 'Remplacer l\'analyse globale du rapport '.$exercice, 'lignes' => [
            ['libelle' => 'Analyse affichée', 'avant' => $actuelle ?? 'Analyse du système (règles de calcul)', 'apres' => $titre],
            ['libelle' => 'Longueur', 'avant' => null, 'apres' => mb_strlen($contenu).' caractères'],
        ]];
    }

    public function executer(User $compte, array $p): string
    {
        [$titre, $contenu] = GenererUnDocument::titreEtContenu($p);
        AgentDuRapport::enregistrerProduction($compte, (int) ($p['_exercice'] ?? now()->year), 'analyse', $titre, $contenu, is_array($p['style'] ?? null) ? $p['style'] : []);

        return 'Analyse enregistrée : elle s\'affiche en tête de l\'onglet Assistant IA.';
    }
}
