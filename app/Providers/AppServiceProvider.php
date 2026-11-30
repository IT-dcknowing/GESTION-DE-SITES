<?php

namespace App\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use Modules\Noyau\Tracabilite\Ecouteurs\FermeLaSession;
use Modules\Noyau\Tracabilite\Ecouteurs\OuvreLaSession;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Passport (30/11) ne sert que l'OAuth du connecteur MCP, par code d'autorisation. Le « device
        // flow » ouvrirait des écrans /oauth/device sans vue ni usage : on ne les déclare pas.
        if (class_exists(Passport::class)) {
            Passport::$deviceCodeGrantEnabled = false;
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Hors production : une clé absente de #[Fillable] lève une exception au lieu
        // d'être silencieusement ignorée (a déjà causé un bug réel de sécurité).
        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());

        /*
         * Supprime les balises <link rel="preload"> ajoutées devant les feuilles de
         * style et les scripts. Elles n'apportent rien ici : la balise qui charge
         * réellement la ressource suit immédiatement, le navigateur la télécharge donc
         * au même instant. En revanche, lors d'une navigation wire:navigate, la balise
         * de préchargement est réinjectée alors que la feuille est déjà en cache, et
         * la console affiche « was preloaded using link preload but not used ».
         */
        Vite::usePreloadTagAttributes(false);

        /*
         * Traçabilité des connexions. Déclarée ici plutôt que découverte
         * automatiquement : les écouteurs vivent dans un module, hors du dossier que
         * Laravel inspecte, et une traçabilité qui ne s'enregistre pas ne se remarque
         * qu'au moment où l'on a besoin du journal — c'est-à-dire trop tard.
         */
        Event::listen(Login::class, OuvreLaSession::class);
        Event::listen(Logout::class, FermeLaSession::class);

        /*
         * L'OAuth du connecteur MCP (claude.ai) — 30/11. L'écran « Autoriser » est le nôtre, en
         * français, et dit si le compte pourra s'en servir. Un jeton d'accès vaut un jour, son jeton
         * de rafraîchissement trente : claude.ai se rafraîchit seul, et une connexion oubliée
         * s'éteint d'elle-même au bout d'un mois sans usage. La connexion à l'application reste
         * celle de Fortify : Passport ne sert que /oauth/* et le garde `mcp-oauth`.
         */
        if (class_exists(Passport::class)) {
            Passport::authorizationView('mcp.autoriser');
            Passport::tokensExpireIn(now()->addDay());
            Passport::refreshTokensExpireIn(now()->addDays(30));
        }
    }
}
