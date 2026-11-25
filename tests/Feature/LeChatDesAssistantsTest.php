<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Volt\Volt;
use Modules\Noyau\IA\Contrats\AgentIA;
use Modules\Noyau\IA\Modeles\DiscussionIA;
use Modules\Noyau\IA\Modeles\MessageIA;
use Modules\Noyau\IA\Services\AgentsIA;
use Tests\PrepareLesAssistants;
use Tests\TestCase;

/**
 * Le moteur commun des assistants et son chat — 26/11.
 *
 * « On chatte ; on retrouve ses anciennes conversations pour les continuer ; j'envoie, je reçois. »
 * Un agent d'essai (module `essai`) sert ici : le moteur ne dépend d'aucun module réel.
 */
class LeChatDesAssistantsTest extends TestCase
{
    use PrepareLesAssistants;
    use RefreshDatabase;

    private User $gerant;

    private User $autre;

    protected function setUp(): void
    {
        parent::setUp();

        [$e, $ville, $site] = $this->entreprise('Alpha');
        $this->gerant = $this->compte($e, 'gerant', 'gerant@alpha.test', $ville, $site);
        $this->autre = $this->compte($e, 'caissier', 'caisse@alpha.test', $ville, $site);

        AgentsIA::enregistrer('essai', fn (User $c, array $x) => new class($c) implements AgentIA
        {
            public function __construct(private User $c) {}

            public function compte(): User { return $this->c; }

            public function module(): string { return 'essai'; }

            public function usage(): string { return 'rapport'; }

            public function libelle(): string { return 'Assistant d\'essai'; }

            public function peutDiscuter(): bool { return $this->c->hasRole('gerant'); }

            public function systeme(): string { return 'Tu es un assistant d\'essai.'; }

            public function outils(): array
            {
                return [['name' => 'qui_suis_je', 'description' => 'Le compte qui parle.', 'parameters' => ['type' => 'object', 'properties' => ['compte' => ['type' => 'integer']]]]];
            }

            // L'argument `compte` est ignoré : le compte vient de l'agent, jamais de l'IA.
            public function executer(string $nom, array $a, array $contexte = []): string { return 'Compte : '.$this->c->email; }

            public function suggestions(): array { return ['Qui suis-je ?']; }

            public function libelleOutil(string $nom): string { return 'Lecture du compte'; }
        });

        $this->affecter('rapport');
    }

    protected function tearDown(): void
    {
        AgentsIA::oublier();
        parent::tearDown();
    }

    public function test_le_message_s_ecrit_tout_de_suite_et_la_reponse_avance_par_etapes(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::sequence()
            ->push($this->appelDOutil('qui_suis_je', ['compte' => 999]))
            ->push($this->texteFinal('Vous êtes **le gérant**.')),
        ]);

        $ecran = Volt::actingAs($this->gerant)->test('commun.assistant-ia', ['module' => 'essai']);
        $ecran->assertSee('Qui suis-je ?');

        $id = $ecran->call('envoyer', 'Qui suis-je ?')->get('discussionId');
        $this->assertNotNull($id);
        // Rien n'est encore parti au fournisseur : l'envoi ne fait qu'écrire.
        Http::assertNothingSent();

        $reponse = MessageIA::query()->where('role', 'assistant')->firstOrFail();
        $this->assertSame('en_cours', $reponse->statut);

        // Première étape : l'outil est appelé, la réponse reste en cours et dit ce qu'elle lit.
        $ecran->call('avancer', $reponse->id);
        $this->assertSame('en_cours', $reponse->fresh()->statut);
        $this->assertStringContainsString('Lecture du compte', (string) $reponse->fresh()->progression);
        $ecran->assertSee('Lecture du compte');

        // Seconde étape : la réponse est complète.
        $ecran->call('avancer', $reponse->id);
        $this->assertSame('terminee', $reponse->fresh()->statut);
        $ecran->assertSeeHtml('<strong>le gérant</strong>');

        // Le résultat de l'outil est parti comme une donnée, et pour le compte qui parle — pas le 999 demandé.
        Http::assertSent(fn ($r) => str_contains(json_encode($r->data()), '<donnees outil=\"qui_suis_je\">')
            && str_contains(json_encode($r->data()), 'gerant@alpha.test'));
        $this->assertSame(2, DB::table('appels_ia')->where('discussion_id', $id)->count(), 'Chaque appel est journalisé.');
        $this->assertSame(320, (int) DB::table('appels_ia')->sum('jetons_entree'));
    }

    public function test_on_reprend_une_ancienne_conversation_avec_son_historique(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::sequence()
            ->push($this->texteFinal('Première réponse.'))
            ->push($this->texteFinal('Seconde réponse.')),
        ]);

        $ecran = Volt::actingAs($this->gerant)->test('commun.assistant-ia', ['module' => 'essai']);
        $ecran->call('envoyer', 'Premier message');
        $this->jusquAuBout($ecran, (int) MessageIA::query()->where('role', 'assistant')->max('id'));
        $discussion = DiscussionIA::query()->firstOrFail();
        $this->assertSame('Premier message', $discussion->titre, 'Le titre se tire du premier message.');

        $ecran = Volt::actingAs($this->gerant)->test('commun.assistant-ia', ['module' => 'essai']);
        $ecran->assertSee('Premier message')->call('ouvrir', $discussion->id)->assertSee('Première réponse.');
        $ecran->call('envoyer', 'Suite');
        $this->jusquAuBout($ecran, (int) MessageIA::query()->where('role', 'assistant')->max('id'));

        $this->assertSame(1, DiscussionIA::query()->count());
        Http::assertSent(fn ($r) => str_contains(json_encode($r->data(), JSON_UNESCAPED_UNICODE), 'Première réponse.') && str_contains(json_encode($r->data()), 'Suite'));

        $ecran->call('renommer', $discussion->id, 'Mon analyse');
        $this->assertSame('Mon analyse', $discussion->fresh()->titre);

        // Supprimer : un premier clic demande, le second supprime — sans boîte de dialogue.
        $ecran->call('supprimer', $discussion->id);
        $this->assertNotNull($discussion->fresh());
        $ecran->call('demanderLaSuppression', $discussion->id)->assertSee('Supprimer ?')->call('supprimer', $discussion->id);
        $this->assertNull($discussion->fresh());
        $this->assertSame(0, MessageIA::query()->count());
    }

    public function test_un_compte_ne_voit_ni_ne_reprend_la_conversation_d_un_autre(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response($this->texteFinal('Secret du gérant.'))]);

        $ecran = Volt::actingAs($this->gerant)->test('commun.assistant-ia', ['module' => 'essai']);
        $ecran->call('envoyer', 'Conversation privée');
        $reponse = (int) MessageIA::query()->where('role', 'assistant')->max('id');
        $discussion = DiscussionIA::query()->firstOrFail();

        // Un autre gérant de la même entreprise : la conversation n'existe pas pour lui.
        [$e] = [$this->gerant->entreprise];
        $collegue = $this->compte($e, 'gerant', 'collegue@alpha.test');
        $sienne = Volt::actingAs($collegue)->test('commun.assistant-ia', ['module' => 'essai']);
        $sienne->assertDontSee('Conversation privée');

        try {
            $sienne->call('ouvrir', $discussion->id);
            $this->fail('La conversation d\'un autre ne s\'ouvre pas.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
        }

        try {
            $sienne->call('avancer', $reponse);
            $this->fail('La réponse d\'un autre n\'avance pas.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
        }

        foreach (['demanderLaSuppression', 'renommer'] as $geste) {
            try {
                $geste === 'renommer' ? $sienne->call($geste, $discussion->id, 'Volé') : $sienne->call($geste, $discussion->id);
                $this->fail($geste.' sur la conversation d\'un autre est refusé.');
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            }
        }

        $this->assertSame('Conversation privée', $discussion->fresh()->titre);
        Http::assertNothingSent();
    }

    public function test_sans_le_droit_de_discuter_rien_ne_part(): void
    {
        Http::fake();

        $ecran = Volt::actingAs($this->autre)->test('commun.assistant-ia', ['module' => 'essai']);
        $ecran->assertSee('Cet assistant ne vous est pas ouvert');
        $ecran->call('envoyer', 'Bonjour')->assertForbidden();

        $this->assertSame(0, DiscussionIA::query()->count());
        Http::assertNothingSent();
    }

    public function test_le_module_est_verrouille_et_un_module_inconnu_refuse(): void
    {
        Volt::actingAs($this->gerant)->test('commun.assistant-ia', ['module' => 'inconnu'])->assertNotFound();

        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);
        Volt::actingAs($this->gerant)->test('commun.assistant-ia', ['module' => 'essai'])->set('module', 'rapport');
    }

    public function test_une_panne_du_fournisseur_se_dit_dans_le_fil(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response(['error' => ['message' => 'surcharge']], 529)]);

        $ecran = Volt::actingAs($this->gerant)->test('commun.assistant-ia', ['module' => 'essai']);
        $ecran->call('envoyer', 'Bonjour');
        $reponse = MessageIA::query()->where('role', 'assistant')->firstOrFail();
        $ecran->call('avancer', $reponse->id);

        $this->assertSame('echouee', $reponse->fresh()->statut);
        $ecran->assertSeeHtml('pas pu répondre');
        $this->assertFalse((bool) DB::table('appels_ia')->value('succes'));
    }
}
