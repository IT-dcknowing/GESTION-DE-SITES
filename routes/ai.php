<?php

use App\Http\Middleware\AuthentifierLeConnecteurMcp;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use Modules\Noyau\Mcp\ServeurGestion;
use Modules\Noyau\Mcp\Support\ConnecteurMcp;

/*
|--------------------------------------------------------------------------
| Le connecteur MCP — 30/11
|--------------------------------------------------------------------------
| Lu par `laravel/mcp` (McpServiceProvider) hors du groupe `web` : ni session, ni cookie, ni jeton
| CSRF. Chaque requête porte `Authorization: Bearer …` ; `AuthentifierLeConnecteurMcp` en tire le
| compte et revérifie l'entreprise ouverte, l'habilitation `mcp.utiliser` et le compte actif.
|
| 120 appels par minute et par adresse : une conversation de Claude enchaîne quelques appels, pas
| des centaines ; au-delà, c'est une boucle ou un essai de jetons.
*/

Mcp::web('/'.ConnecteurMcp::CHEMIN, ServeurGestion::class)
    ->middleware(['throttle:120,1', AuthentifierLeConnecteurMcp::class]);

/*
 * L'OAuth de claude.ai : les adresses de découverte (RFC 9728 et 8414) et l'enregistrement dynamique
 * des clients (RFC 7591). L'autorisation et le jeton sont servis par Passport (/oauth/authorize,
 * /oauth/token), l'écran « Autoriser » par `resources/views/mcp/autoriser.blade.php`.
 *
 * L'enregistrement est ouvert à tous, comme le veut le protocole : il ne donne accès à rien (il faut
 * encore se connecter et autoriser), mais il crée une ligne — d'où sa limite de dix par minute.
 */
if (class_exists(\Laravel\Passport\Passport::class)) {
    Route::middleware('throttle:10,1')->group(fn () => Mcp::oauthRoutes());
}
