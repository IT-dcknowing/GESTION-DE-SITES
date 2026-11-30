<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Noyau\Mcp\Support\ConnecteurMcp;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Qui parle au serveur MCP — 30/11.
 *
 * Le serveur n'a ni session ni cookie : chaque requête porte `Authorization: Bearer …`. Deux sortes
 * de jetons y entrent :
 *
 * - le **jeton personnel** (`gds_mcp_…`), créé sur la page Liaison MCP — Claude Code, Claude Desktop ;
 * - le **jeton OAuth** de Passport, obtenu par claude.ai après l'écran « Autoriser » — reconnu
 *   seulement si OAuth est servi et si le jeton porte la portée `mcp:use`.
 *
 * Le compte trouvé est ensuite posé comme compte connecté, avec son équipe de permissions (son
 * entreprise) : la portée automatique des modèles (`AppartientAUneEntreprise`) et les rôles de
 * Spatie lisent alors exactement ce qu'ils liraient pour lui à l'écran. Puis les trois verrous de
 * `ConnecteurMcp::refus()` — entreprise ouverte, habilitation, compte actif — se relisent à chaque
 * appel. Sans jeton valable : 401, que `laravel/mcp` complète de l'en-tête `WWW-Authenticate` qui
 * mène claude.ai vers l'OAuth.
 */
class AuthentifierLeConnecteurMcp
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) $request->bearerToken();

        if ($secret === '') {
            return $this->refuser(401, 'Jeton absent : envoyez l\'en-tête Authorization: Bearer <jeton>.');
        }

        $compte = null;
        $jeton = ConnecteurMcp::authentifier($secret);

        if ($jeton !== null) {
            $compte = User::query()->withoutGlobalScopes()->find($jeton->user_id);

            // Un jeton reste attaché à l'entreprise où il a été créé : un compte changé d'entreprise
            // ne l'emporte pas avec lui.
            if ($compte !== null && (int) $compte->entreprise_id !== (int) $jeton->entreprise_id) {
                $compte = null;
            }
        } elseif (! str_starts_with($secret, ConnecteurMcp::PREFIXE)) {
            $compte = $this->parOAuth();
        }

        if ($compte === null) {
            return $this->refuser(401, 'Jeton inconnu, révoqué ou expiré.');
        }

        Auth::guard('web')->setUser($compte);
        Auth::shouldUse('web');
        $request->setUserResolver(fn () => $compte);
        app(PermissionRegistrar::class)->setPermissionsTeamId($compte->entreprise_id ?? 0);

        if (($motif = ConnecteurMcp::refus($compte)) !== null) {
            return $this->refuser(403, $motif);
        }

        if ($jeton !== null) {
            ConnecteurMcp::noterLUtilisation($jeton, $request->ip());
        }

        return $next($request);
    }

    /** Le compte d'un jeton d'accès Passport portant `mcp:use`, ou rien. */
    private function parOAuth(): ?User
    {
        if (! ConnecteurMcp::oauthDisponible()) {
            return null;
        }

        try {
            $compte = Auth::guard('mcp-oauth')->user();
        } catch (Throwable) {
            // Clé illisible, jeton mal formé : ce n'est qu'un jeton refusé, pas une panne.
            return null;
        }

        return $compte instanceof User && $compte->tokenCan('mcp:use') ? $compte : null;
    }

    private function refuser(int $statut, string $message): JsonResponse
    {
        return response()->json(['error' => $statut === 401 ? 'invalid_token' : 'forbidden', 'error_description' => $message], $statut);
    }
}
