<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les tables OAuth de Laravel Passport, pour le connecteur de claude.ai — 30/11.
 *
 * claude.ai ne sait pas envoyer d'en-tête choisi par l'utilisateur : son « connecteur personnalisé »
 * passe par OAuth (enregistrement dynamique du client, écran « Autoriser », jeton d'accès). C'est
 * Passport qui le sert, et `laravel/mcp` qui publie les adresses de découverte.
 *
 * Ce sont les cinq tables de Passport 13, recopiées telles quelles plutôt que publiées : publiées,
 * elles porteraient une date de 2016 et passeraient avant les tables qu'elles côtoient. Chacune
 * n'est créée que si elle manque. Aucune clé étrangère, aucune table existante touchée.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('oauth_auth_codes')) {
            Schema::create('oauth_auth_codes', function (Blueprint $table) {
                $table->char('id', 80)->primary();
                $table->foreignId('user_id')->index();
                $table->foreignUuid('client_id');
                $table->text('scopes')->nullable();
                $table->boolean('revoked');
                $table->dateTime('expires_at')->nullable();
            });
        }

        if (! Schema::hasTable('oauth_access_tokens')) {
            Schema::create('oauth_access_tokens', function (Blueprint $table) {
                $table->char('id', 80)->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->foreignUuid('client_id');
                $table->string('name')->nullable();
                $table->text('scopes')->nullable();
                $table->boolean('revoked');
                $table->timestamps();
                $table->dateTime('expires_at')->nullable();
            });
        }

        if (! Schema::hasTable('oauth_refresh_tokens')) {
            Schema::create('oauth_refresh_tokens', function (Blueprint $table) {
                $table->char('id', 80)->primary();
                $table->char('access_token_id', 80)->index();
                $table->boolean('revoked');
                $table->dateTime('expires_at')->nullable();
            });
        }

        if (! Schema::hasTable('oauth_clients')) {
            Schema::create('oauth_clients', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->nullableMorphs('owner');
                $table->string('name');
                $table->string('secret')->nullable();
                $table->string('provider')->nullable();
                $table->text('redirect_uris');
                $table->text('grant_types');
                $table->boolean('revoked');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('oauth_device_codes')) {
            Schema::create('oauth_device_codes', function (Blueprint $table) {
                $table->char('id', 80)->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->foreignUuid('client_id')->index();
                $table->char('user_code', 8)->unique();
                $table->text('scopes');
                $table->boolean('revoked');
                $table->dateTime('user_approved_at')->nullable();
                $table->dateTime('last_polled_at')->nullable();
                $table->dateTime('expires_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['oauth_device_codes', 'oauth_clients', 'oauth_refresh_tokens', 'oauth_access_tokens', 'oauth_auth_codes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
