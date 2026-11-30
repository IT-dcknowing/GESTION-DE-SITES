<?php

namespace Modules\Noyau\IA\Actions;

use App\Models\User;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Noyau\IA\Contrats\ActionConfirmable;
use Modules\Noyau\IA\Modeles\ProductionIA;
use Modules\Noyau\IA\Services\RefusDAction;
use Modules\Noyau\Rapport\Services\AgentDuRapport;

/** Un document imprimable en PDF, produit par l'IA du rapport et créé à la confirmation — 26/11. */
final class GenererUnDocument implements ActionConfirmable
{
    public function nom(): string
    {
        return 'generer_document';
    }

    public function description(): string
    {
        return 'Produit un document (état, statistiques, note) imprimable en PDF, à partir d\'un titre et d\'un contenu Markdown ; le lien s\'affiche après confirmation.';
    }

    public function parametres(): array
    {
        return ['type' => 'object', 'properties' => [
            'titre' => ['type' => 'string'], 'contenu_markdown' => ['type' => 'string'], 'style' => self::schemaDuStyle(),
        ], 'required' => ['titre', 'contenu_markdown']];
    }

    public function autorisee(User $compte): bool
    {
        return HabilitationsDActions::accorde($compte, 'rapport', 'ia');
    }

    public function preparer(User $compte, array $p): array
    {
        [$titre, $contenu] = self::titreEtContenu($p);

        return ['titre' => 'Créer le document « '.$titre.' »', 'lignes' => [
            ['libelle' => 'Document', 'avant' => null, 'apres' => $titre],
            ['libelle' => 'Début', 'avant' => null, 'apres' => mb_substr(trim((string) preg_replace('/\s+/', ' ', $contenu)), 0, 160).'…'],
        ]];
    }

    public function executer(User $compte, array $p): string
    {
        [$titre, $contenu] = self::titreEtContenu($p);
        $production = AgentDuRapport::enregistrerProduction($compte, (int) ($p['_exercice'] ?? now()->year), 'document', $titre, $contenu, is_array($p['style'] ?? null) ? $p['style'] : []);

        return 'Document créé : '.route('rapport.document', $production->id);
    }

    /** @return array{0: string, 1: string} */
    public static function titreEtContenu(array $p): array
    {
        $titre = trim((string) ($p['titre'] ?? ''));
        $contenu = trim((string) ($p['contenu_markdown'] ?? ''));

        if ($titre === '' || $contenu === '') {
            throw new RefusDAction('un titre et un contenu sont nécessaires.');
        }

        return [mb_substr($titre, 0, 200), $contenu];
    }

    /** @return array<string, mixed> */
    public static function schemaDuStyle(): array
    {
        return ['type' => 'object', 'description' => 'Style facultatif.', 'properties' => [
            'accent' => ['type' => 'string', 'description' => 'Couleur d\'accent, hexadécimale, ex. #C8102E'],
            'fond' => ['type' => 'string', 'description' => 'Couleur de fond, hexadécimale, ex. #F4F3EF'],
            'mise_en_page' => ['type' => 'string', 'enum' => ProductionIA::MISES_EN_PAGE],
        ]];
    }
}
