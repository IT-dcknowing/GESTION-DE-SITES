<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Volt\Volt;
use Modules\Noyau\Commun\Services\MenuNavigation;
use Modules\Noyau\Entreprises\Modeles\Entreprise;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Noyau\Exploitation\Modeles\ObjectifEntreprise;
use Modules\Noyau\IA\Agents\AgentDeLApplication;
use Modules\Noyau\IA\Modeles\ActionIA;
use Modules\Noyau\IA\Modeles\MessageIA;
use Tests\PrepareLesAssistants;
use Tests\TestCase;

/**
 * Le module Assistant — 26/11 : l'IA propose un geste, l'écran montre avant → après, l'utilisateur
 * confirme, le serveur revérifie et exécute par le service de l'écran, la trace dit « par
 * l'assistant, confirmé par X ». Aucune action sans confirmation ; aucune sans le droit.
 */
class LeModuleAssistantAgitApresConfirmationTest extends TestCase
{
    use PrepareLesAssistants;
    use RefreshDatabase;

    private Entreprise $e;

    private User $gerant;

    private ObjectifEntreprise $objectif;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->e, $ville, $site] = $this->entreprise('Alpha');
        $this->gerant = $this->compte($this->e, 'gerant', 'gerant@alpha.test', $ville, $site);
        $this->affecter('assistant');

        $this->objectif = ObjectifEntreprise::withoutGlobalScopes()->create(['entreprise_id' => $this->e->id, 'libelle' => 'Objectif 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'ville_id' => null, 'activite' => null]);
        $this->objectif->tranches()->create(['rang' => 1, 'libelle' => 'Bronze', 'montant' => 100000000]);
        $this->objectif->tranches()->create(['rang' => 2, 'libelle' => 'Or', 'montant' => 150000000]);
    }

    private function tranches(): array
    {
        return ['objectif_id' => $this->objectif->id, 'tranches' => [['libelle' => 'Bronze', 'montant' => '120000000'], ['libelle' => 'Or', 'montant' => '175000000.5']]];
    }

    public function test_le_gerant_a_l_assistant_pour_discuter_mais_personne_pour_agir(): void
    {
        $this->assertTrue(HabilitationsDActions::accorde($this->gerant, 'assistant', 'utiliser'));
        $this->assertFalse(HabilitationsDActions::accorde($this->gerant, 'assistant', 'agir'));

        $this->actingAs($this->gerant)->get(route('assistant'))->assertOk()->assertSeeLivewire('commun.assistant-ia')->assertSee('ne propose aucun geste');
        $this->assertContains('Assistant', array_column(MenuNavigation::pour($this->gerant), 'label'));

        // Sans `agir`, l'IA ne voit aucun geste et une proposition forcée est refusée.
        $agent = new AgentDeLApplication($this->gerant);
        $this->assertNotContains('modifier_objectif', array_column($agent->outils(), 'name'));
        $this->assertStringStartsWith('Refusé', $agent->executer('modifier_objectif', $this->tranches()));
        $this->assertSame(0, ActionIA::query()->count());

        $caissier = $this->compte($this->e, 'caissier', 'caisse@alpha.test');
        $this->actingAs($caissier)->get(route('assistant'))->assertForbidden();
        Volt::actingAs($caissier)->test('commun.assistant-ia', ['module' => 'assistant'])->call('envoyer', 'Bonjour')->assertForbidden();
    }

    public function test_l_action_n_est_executee_qu_apres_confirmation_par_le_service_de_l_ecran(): void
    {
        $this->accorder($this->gerant, 'assistant', 'agir');

        Http::fake(['api.anthropic.com/*' => Http::sequence()
            ->push($this->appelDOutil('objectifs', []))
            ->push($this->appelDOutil('modifier_objectif', $this->tranches(), 't2'))
            ->push($this->texteFinal('La mise à jour attend votre confirmation.')),
        ]);

        $ecran = Volt::actingAs($this->gerant)->test('commun.assistant-ia', ['module' => 'assistant']);
        $ecran->call('envoyer', 'Monte les tranches de l\'objectif 2026');
        $this->jusquAuBout($ecran, (int) MessageIA::query()->where('role', 'assistant')->max('id'));

        $action = ActionIA::query()->firstOrFail();
        $this->assertSame('proposee', $action->statut);
        $this->assertEquals(100000000, $this->objectif->tranches()->where('rang', 1)->value('montant'), 'Rien ne change avant la confirmation.');
        $ecran->assertSee('Mettre à jour l')->assertSee('100 000 000 F')->assertSee('120 000 000 F')->assertSee('Confirmer');

        $ecran->call('confirmerAction', $action->id);

        $this->assertSame('executee', $action->fresh()->statut);
        $this->assertSame($this->gerant->id, $action->fresh()->decide_par);
        $this->assertEquals(120000000, $this->objectif->tranches()->where('rang', 1)->value('montant'));
        $this->assertSame('175000000.5', rtrim(rtrim((string) $this->objectif->tranches()->where('rang', 2)->value('montant'), '0'), '.'), 'Sans arrondi.');
        $this->assertTrue(DB::table('activity_log')->where('description', 'like', '%par l\'assistant, confirmé par Gerant gerant@alpha.test')->exists());
    }

    public function test_le_rejet_n_execute_rien_et_un_refus_de_l_ecran_se_dit(): void
    {
        $this->accorder($this->gerant, 'assistant', 'agir');
        $agent = new AgentDeLApplication($this->gerant);
        $this->actingAs($this->gerant);

        $agent->executer('modifier_objectif', $this->tranches(), ['discussion_id' => null]);
        $ecran = Volt::actingAs($this->gerant)->test('commun.assistant-ia', ['module' => 'assistant']);
        $ecran->call('rejeterAction', ActionIA::query()->value('id'));
        $this->assertSame('rejetee', ActionIA::query()->value('statut'));
        $this->assertEquals(100000000, $this->objectif->tranches()->where('rang', 1)->value('montant'));

        // Les verrous de l'écran tiennent : tranches décroissantes refusées dès la proposition.
        $refus = $agent->executer('modifier_objectif', ['objectif_id' => $this->objectif->id, 'tranches' => [['libelle' => 'A', 'montant' => '200'], ['libelle' => 'B', 'montant' => '100']]]);
        $this->assertStringContainsString('croissant', $refus);

        // Une pièce hors de l'entreprise ou du périmètre n'existe pas pour l'assistant.
        $this->assertStringContainsString('n\'existe pas dans votre périmètre', $agent->executer('supprimer_piece_importee', ['piece_id' => 999]));
        $this->assertSame(1, ActionIA::query()->count());
    }

    public function test_sans_le_droit_de_l_ecran_l_action_est_refusee_meme_confirmee(): void
    {
        $responsable = $this->compte($this->e, 'responsable_ville', 'resp@alpha.test');
        $this->accorder($responsable, 'assistant', 'utiliser');
        $this->accorder($responsable, 'assistant', 'agir');

        // Les objectifs sont au gérant seul : le geste n'est ni décrit à l'IA, ni proposable.
        $this->actingAs($responsable);
        $agent = new AgentDeLApplication($responsable);
        $this->assertNotContains('modifier_objectif', array_column($agent->outils(), 'name'));
        $this->assertStringStartsWith('Refusé', $agent->executer('modifier_objectif', $this->tranches()));

        // Une proposition glissée en base à son nom ne s'exécute pas non plus.
        $action = ActionIA::query()->create(['entreprise_id' => $this->e->id, 'user_id' => $responsable->id, 'module' => 'assistant',
            'action' => 'modifier_objectif', 'parametres' => $this->tranches(), 'recapitulatif' => ['titre' => 'x', 'lignes' => []], 'statut' => 'proposee']);
        Volt::actingAs($responsable)->test('commun.assistant-ia', ['module' => 'assistant'])->call('confirmerAction', $action->id)->assertForbidden();
        $this->assertSame('proposee', $action->fresh()->statut);
        $this->assertEquals(100000000, $this->objectif->tranches()->where('rang', 1)->value('montant'));

        // Le gérant ne confirme pas la proposition d'un autre compte.
        $this->accorder($this->gerant, 'assistant', 'agir');
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Volt::actingAs($this->gerant)->test('commun.assistant-ia', ['module' => 'assistant'])->call('confirmerAction', $action->id);
    }
}
