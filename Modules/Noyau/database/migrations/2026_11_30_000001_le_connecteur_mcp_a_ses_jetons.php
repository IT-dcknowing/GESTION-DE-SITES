<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le connecteur MCP : les jetons personnels, et l'interrupteur par entreprise — 30/11.
 *
 * « Brancher Claude (Claude Code, Claude Desktop, puis claude.ai) sur GESTION-DE-SITES. » Un jeton
 * personnel suffit aux deux premiers : il part dans l'en-tête `Authorization: Bearer …`.
 *
 * - `jetons_mcp` : **jamais le jeton lui-même**, seulement son empreinte SHA-256 et ses premiers
 *   caractères pour qu'on le reconnaisse dans une liste. Montré une fois à sa création, il ne peut
 *   plus être relu par personne, pas même par le Super admin ; perdu, il se révoque et se refait.
 * - `entreprises.connecteur_mcp_actif` : le Super admin ouvre le connecteur entreprise par
 *   entreprise. Vide vaut fermé : la base en ligne porte des données réelles, rien ne sort tant
 *   que personne ne l'a décidé.
 *
 * Additive : une table neuve et une colonne nullable. Les index sont nommés court (erreur 1059 du
 * 24/11, nom de plus de 64 caractères) et la migration se rejoue sur une base à moitié passée.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('jetons_mcp')) {
            Schema::create('jetons_mcp', function (Blueprint $t) {
                $t->id();
                // Pas de clé étrangère : un compte ou une entreprise ne se suppriment pas en ligne, et le
                // jeton d'un compte désactivé est refusé à chaque appel (`ConnecteurMcp::authentifier`).
                $t->unsignedBigInteger('user_id');
                $t->unsignedBigInteger('entreprise_id');
                $t->string('nom', 100);
                $t->char('empreinte', 64);
                $t->string('prefixe', 20);
                $t->timestamp('derniere_utilisation_le')->nullable();
                $t->string('derniere_ip', 45)->nullable();
                $t->timestamp('expire_le')->nullable();
                $t->timestamp('revoque_le')->nullable();
                $t->unsignedBigInteger('revoque_par')->nullable();
                $t->timestamps();

                $t->unique('empreinte', 'jetons_mcp_empreinte');
                $t->index('user_id', 'jetons_mcp_compte');
                $t->index('entreprise_id', 'jetons_mcp_entreprise');
            });
        }

        if (Schema::hasTable('entreprises') && ! Schema::hasColumn('entreprises', 'connecteur_mcp_actif')) {
            Schema::table('entreprises', function (Blueprint $t) {
                $t->boolean('connecteur_mcp_actif')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('entreprises', 'connecteur_mcp_actif')) {
            Schema::table('entreprises', fn (Blueprint $t) => $t->dropColumn('connecteur_mcp_actif'));
        }

        Schema::dropIfExists('jetons_mcp');
    }
};
