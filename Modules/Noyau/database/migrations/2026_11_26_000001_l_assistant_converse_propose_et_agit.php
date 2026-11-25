<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les assistants IA conversent, proposent et agissent — 26/11.
 *
 * « Une interface comme celle de Claude : on chatte, on retrouve les anciennes conversations pour
 * les continuer. » `conversations_ia` (10/11) ne tient qu'**une** conversation par compte et par
 * usage (clé unique) : elle ne peut pas porter une liste de conversations qu'on reprend. Plutôt que
 * de relâcher sa clé sur une base en ligne, on ajoute des tables ; l'ancienne reste lue par
 * l'agent du rapport pour qui l'appelle encore.
 *
 * Additive seulement (règle 1) : cinq tables neuves, rien de modifié. Chaque table et chaque index
 * se pose s'il manque — la migration se rejoue sur une base à moitié passée (erreur 1059 du 24/11 :
 * les index sont nommés court, 64 caractères au plus). Tant qu'elle n'est pas jouée, les écrans le
 * disent (`SchemaDisponible`) au lieu de tomber.
 *
 * | Table | Ce qu'elle tient |
 * |---|---|
 * | `discussions_ia` | une conversation d'un compte dans un module (rapport, écritures, assistant), son titre |
 * | `messages_ia` | ses messages ; une réponse en cours garde le fil du fournisseur (`etat`) entre deux étapes |
 * | `appels_ia` | le journal des appels au fournisseur : jetons, durée, modèle — le coût se lit ici |
 * | `actions_ia` | ce que l'IA propose de faire (déposer une pièce, supprimer une pièce importée…) : rien ne s'exécute avant le clic « Confirmer » |
 * | `propositions_ecritures_ia` | les groupes d'écritures proposés par l'IA, en attente de confirmation |
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('discussions_ia')) {
            Schema::create('discussions_ia', function (Blueprint $t) {
                $t->id();
                $t->foreignId('entreprise_id')->constrained('entreprises')->cascadeOnDelete();
                $t->unsignedBigInteger('user_id');
                $t->string('module', 20);                 // rapport | ecritures | assistant
                $t->string('titre', 200)->nullable();
                $t->timestamp('dernier_message_le')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('messages_ia')) {
            Schema::create('messages_ia', function (Blueprint $t) {
                $t->id();
                $t->foreignId('discussion_id')->constrained('discussions_ia')->cascadeOnDelete();
                $t->string('role', 12);                   // user | assistant
                $t->longText('contenu')->nullable();      // Markdown pour l'assistant
                $t->string('statut', 12)->default('terminee'); // en_cours | terminee | echouee
                // Le fil du fournisseur entre deux étapes d'une réponse : une étape = un appel, une requête.
                $t->longText('etat')->nullable();
                $t->unsignedSmallInteger('etapes')->default(0);
                $t->string('progression', 255)->nullable(); // « Lecture : chiffre d'affaires… »
                $t->timestamp('verrou')->nullable();      // une étape à la fois, même avec deux onglets ouverts
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('appels_ia')) {
            Schema::create('appels_ia', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('entreprise_id')->nullable();
                $t->unsignedBigInteger('user_id')->nullable();
                $t->string('usage', 30);
                $t->string('module', 20)->nullable();
                $t->unsignedBigInteger('discussion_id')->nullable();
                $t->string('fournisseur', 40);
                $t->string('modele', 150)->nullable();
                $t->unsignedInteger('jetons_entree')->nullable();
                $t->unsignedInteger('jetons_sortie')->nullable();
                $t->unsignedInteger('duree_ms')->default(0);
                $t->string('fin', 40)->nullable();       // stop_reason / finish_reason
                $t->boolean('succes')->default(true);
                $t->string('erreur', 300)->nullable();
                $t->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('actions_ia')) {
            Schema::create('actions_ia', function (Blueprint $t) {
                $t->id();
                $t->foreignId('entreprise_id')->constrained('entreprises')->cascadeOnDelete();
                $t->unsignedBigInteger('user_id');
                $t->unsignedBigInteger('discussion_id')->nullable();
                $t->unsignedBigInteger('message_id')->nullable();
                $t->string('module', 20);
                $t->string('action', 60);
                $t->longText('parametres');               // JSON, tel que l'IA l'a demandé
                $t->longText('recapitulatif')->nullable(); // JSON : titre, lignes avant → après
                $t->string('statut', 12)->default('proposee'); // proposee | executee | rejetee | echouee
                $t->text('resultat')->nullable();
                $t->unsignedBigInteger('decide_par')->nullable();
                $t->timestamp('decide_le')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('propositions_ecritures_ia')) {
            Schema::create('propositions_ecritures_ia', function (Blueprint $t) {
                $t->id();
                $t->foreignId('entreprise_id')->constrained('entreprises')->cascadeOnDelete();
                $t->unsignedBigInteger('user_id');
                $t->unsignedBigInteger('discussion_id')->nullable();
                $t->string('lot', 36);                    // les groupes proposés d'un même geste de l'IA
                $t->string('module', 20)->default('ecritures');
                $t->date('date_operation');
                $t->string('code_journal', 20);
                $t->string('reference', 100)->nullable();
                $t->string('libelle', 255);
                $t->longText('lignes');                   // JSON : compte, compte_tiers, libelle, debit, credit (textes décimaux exacts)
                $t->decimal('total', 18, 4)->default(0);
                $t->text('justification')->nullable();
                $t->string('statut', 12)->default('proposee'); // proposee | confirmee | rejetee
                $t->unsignedBigInteger('operation_id')->nullable();
                $t->unsignedBigInteger('decide_par')->nullable();
                $t->timestamp('decide_le')->nullable();
                $t->timestamps();
            });
        }

        $this->index('discussions_ia', 'discussions_ia_compte', ['entreprise_id', 'user_id', 'module']);
        $this->index('messages_ia', 'messages_ia_fil', ['discussion_id', 'id']);
        $this->index('appels_ia', 'appels_ia_entreprise', ['entreprise_id', 'created_at']);
        $this->index('actions_ia', 'actions_ia_compte', ['entreprise_id', 'user_id', 'statut']);
        $this->index('propositions_ecritures_ia', 'prop_ecr_ia_statut', ['entreprise_id', 'statut']);
    }

    /** @param  list<string>  $colonnes */
    private function index(string $table, string $nom, array $colonnes): void
    {
        if (Schema::hasTable($table) && ! Schema::hasIndex($table, $nom)) {
            Schema::table($table, fn (Blueprint $t) => $t->index($colonnes, $nom));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('propositions_ecritures_ia');
        Schema::dropIfExists('actions_ia');
        Schema::dropIfExists('appels_ia');
        Schema::dropIfExists('messages_ia');
        Schema::dropIfExists('discussions_ia');
    }
};
