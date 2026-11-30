<?php

/*
 * Le connecteur MCP — 30/11. Réglages de `laravel/mcp`, réduits à ce que GESTION-DE-SITES sert : un
 * serveur, et l'OAuth de claude.ai. Le fichier du paquet ouvrait l'enregistrement de clients OAuth à
 * n'importe quelle adresse de retour (`*`) : ici, seules celles de Claude et du poste local.
 */
return [

    /*
     * Les adresses de retour qu'un client OAuth peut déclarer en s'enregistrant (RFC 7591).
     * claude.ai revient sur https://claude.ai/api/mcp/auth_callback (ou claude.com) ; Claude Code et
     * Claude Desktop, quand ils passent par OAuth, sur http://localhost:<port>/… — d'où les deux
     * dernières lignes, qui admettent tout port local. Une liste à part dans le .env la remplace.
     */
    'redirect_domains' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'MCP_REDIRECT_DOMAINS',
        'https://claude.ai,https://claude.com,http://localhost,http://127.0.0.1',
    ))))),

    'custom_schemes' => [],

    // L'émetteur OAuth : APP_URL quand rien n'est dit.
    'authorization_server' => env('MCP_AUTHORIZATION_SERVER'),

    'tool_search' => [
        'max_tool_calls' => 10,
        'max_output_bytes' => 65_536,
    ],

    // GESTION-DE-SITES ne se branche sur aucun serveur MCP extérieur.
    'clients' => [],

];
