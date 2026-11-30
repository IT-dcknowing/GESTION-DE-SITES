<?php

namespace Modules\Noyau\Mcp;

use Laravel\Mcp\Server;
use Modules\Noyau\Mcp\Outils\Charges;
use Modules\Noyau\Mcp\Outils\ChiffreDAffaires;
use Modules\Noyau\Mcp\Outils\DevisEtProspections;
use Modules\Noyau\Mcp\Outils\EcrituresComptables;
use Modules\Noyau\Mcp\Outils\ImpayesEtRecouvrement;
use Modules\Noyau\Mcp\Outils\Perimetre;
use Modules\Noyau\Mcp\Outils\SyntheseDuRapport;

/**
 * Le serveur MCP de GESTION-DE-SITES — 30/11.
 *
 * « Que le propriétaire puisse brancher Claude (Claude Code, Claude Desktop, puis claude.ai) sur
 * GESTION-DE-SITES. » Il sert à `/mcp/gestion` (`routes/ai.php`), derrière
 * `AuthentifierLeConnecteurMcp`.
 *
 * **Lecture seule, d'abord.** Chaque outil lit ce que l'écran correspondant lit, par le même service
 * (le rapport, les devis, le journal comptable), pour le compte authentifié, dans son périmètre et
 * selon ses habilitations. Aucun n'écrit. Des gestes « sûrs et confirmés » viendront plus tard, s'ils
 * sont décidés (point 17 du plan général).
 */
class ServeurGestion extends Server
{
    protected string $name = 'GESTION-DE-SITES';

    protected string $version = '1.0.0';

    protected string $instructions = <<<'MARKDOWN'
        Serveur de GESTION-DE-SITES, application de gestion d'un groupe de garages automobiles en Côte d'Ivoire.
        Les outils LISENT les données réelles de l'entreprise du compte connecté, dans son périmètre (villes,
        ateliers) et selon ses habilitations ; aucun n'écrit. Appelez d'abord `perimetre` : il donne les villes et
        ateliers (avec leurs identifiants) et les lectures ouvertes à ce compte.

        Périodes : `exercice` (1er janvier à aujourd'hui), `semaine` (du jeudi au mercredi, désignée par
        n'importe lequel de ses jours), `mois` (AAAA-MM) ou `dates` (du … au …). Activités : Mécanique, Sinistre.

        Les montants sont en FCFA, exacts : ne les arrondissez pas et ne les abrégez pas en millions ; écrivez-les
        en entier. Ne citez que ce que les outils ont rendu ; dites quand une donnée manque.
    MARKDOWN;

    protected array $tools = [
        Perimetre::class,
        SyntheseDuRapport::class,
        ChiffreDAffaires::class,
        ImpayesEtRecouvrement::class,
        Charges::class,
        DevisEtProspections::class,
        EcrituresComptables::class,
    ];

    // Ni ressource ni invite pour l'instant : les annoncer vides ferait chercher le client pour rien.
    protected array $capabilities = [
        self::CAPABILITY_TOOLS => ['listChanged' => false],
    ];
}
