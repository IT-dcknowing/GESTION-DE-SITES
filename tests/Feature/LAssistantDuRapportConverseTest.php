<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Volt\Volt;
use Modules\Noyau\Entreprises\Modeles\Entreprise;
use Modules\Noyau\Entreprises\Modeles\Site;
use Modules\Noyau\Entreprises\Modeles\Ville;
use Modules\Noyau\IA\Modeles\ActionIA;
use Modules\Noyau\IA\Modeles\MessageIA;
use Modules\Noyau\IA\Modeles\PropositionEcritureIA;
use Modules\Noyau\Rapport\Modeles\PieceRapport;
use Modules\Noyau\Rapport\Services\AgentDuRapport;
use Tests\PrepareLesAssistants;
use Tests\TestCase;

/**
 * L'onglet « Assistant IA » du rapport devient le chat commun — 26/11.
 *
 * Il lit toute l'application dans le périmètre du compte, ses écritures (analyse, document, pièce)
 * attendent une confirmation dans l'écran, et il peut proposer des écritures comptables à qui a
 * `comptabilite.imputer_ia` — vers les propositions du module Écritures, jamais directement.
 */
class LAssistantDuRapportConverseTest extends TestCase
{
    use PrepareLesAssistants;
    use RefreshDatabase;

    private Entreprise $e;

    private Ville $abidjan;

    private Ville $bouake;

    private User $gerant;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->e, $this->abidjan, $site] = $this->entreprise('Alpha');
        $this->bouake = Ville::create(['entreprise_id' => $this->e->id, 'code' => 'BKE', 'nom' => 'Bouaké', 'est_actif' => true]);
        Site::create(['entreprise_id' => $this->e->id, 'ville_id' => $this->bouake->id, 'code' => 'B1', 'nom' => 'Bouaké 1', 'est_actif' => true]);
        $this->gerant = $this->compte($this->e, 'gerant', 'gerant@alpha.test', $this->abidjan, $site);
        $this->accorder($this->gerant, 'rapport', 'voir');
        $this->accorder($this->gerant, 'rapport', 'ia');
        $this->affecter('rapport');
    }

    /** Envoie un message dans le chat du rapport et le mène au bout. */
    private function discuter(User $compte, string $message): \Livewire\Features\SupportTesting\Testable
    {
        $ecran = Volt::actingAs($compte)->test('commun.assistant-ia', ['module' => 'rapport', 'contexte' => ['exercice' => 2026]]);
        $ecran->call('envoyer', $message);
        $this->jusquAuBout($ecran, (int) MessageIA::query()->where('role', 'assistant')->max('id'));

        return $ecran;
    }

    public function test_l_onglet_assistant_pose_le_chat_commun_et_n_a_plus_de_dialogue_navigateur(): void
    {
        $ecran = Volt::actingAs($this->gerant)->test('pilotage.rapport')->set('exercice', 2026)->call('aller', 'ia');

        $ecran->assertSeeLivewire('commun.assistant-ia')->assertDontSeeHtml('wire:confirm');
        // « Revenir à l'état » : un premier clic demande, le second retire.
        $ecran->call('demanderLeRetour')->assertSet('retraitDemande', true)->call('revenirALEtat')->assertSet('retraitDemande', false);
    }

    public function test_les_outils_lisent_dans_le_perimetre_et_refusent_un_lieu_hors_perimetre(): void
    {
        $responsable = $this->compte($this->e, 'responsable_ville', 'resp@alpha.test', $this->abidjan);
        $this->abidjan->forceFill(['responsable_id' => $responsable->id])->save();
        $this->accorder($responsable, 'rapport', 'voir');
        $this->accorder($responsable, 'rapport', 'ia');

        Http::fake(['api.anthropic.com/*' => Http::sequence()
            ->push($this->appelDOutil('lieux', []))
            ->push($this->appelDOutil('chiffre_affaires', ['ville' => $this->bouake->id], 't2'))
            ->push($this->appelDOutil('chiffre_affaires', ['ville' => $this->abidjan->id, 'periode' => 'mois', 'mois' => '2026-03'], 't3'))
            ->push($this->texteFinal('Voilà.')),
        ]);

        $this->discuter($responsable, 'Le CA de Bouaké ?');

        $envois = collect(Http::recorded())->map(fn ($p) => json_encode($p[0]->data(), JSON_UNESCAPED_UNICODE));
        $this->assertStringContainsString('Alpha Site 1', $envois[1]);
        $this->assertStringNotContainsString('Bouaké 1', $envois[1], 'Les lieux sont ceux du périmètre du compte.');
        $this->assertStringContainsString('Refusé : ce lieu est hors de votre périmètre', $envois[2]);
        $this->assertStringContainsString('moyenneMensuelle', $envois[3], 'Dans le périmètre, l\'outil lit le CA.');
        $this->assertStringContainsString('mars 2026', mb_strtolower($envois[3]));
    }

    public function test_sans_l_habilitation_ia_l_assistant_ne_lit_rien(): void
    {
        $caissier = $this->compte($this->e, 'caissier', 'caisse@alpha.test', $this->abidjan);
        $this->accorder($caissier, 'rapport', 'voir');

        Volt::actingAs($caissier)->test('commun.assistant-ia', ['module' => 'rapport'])->assertSee('Cet assistant ne vous est pas ouvert');

        $this->actingAs($caissier);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        (new AgentDuRapport($caissier, 2026))->executer('chiffre_affaires', []);
    }

    public function test_deposer_une_piece_attend_la_confirmation_puis_passe_par_le_depot(): void
    {
        $this->accorder($this->gerant, 'rapport', 'deposer');

        Http::fake(['api.anthropic.com/*' => Http::sequence()
            ->push($this->appelDOutil('deposer_piece', ['nature' => 'impot', 'statut' => 'du', 'date' => '2026-11-03', 'libelle' => 'Avis DGI', 'montant' => '174861255']))
            ->push($this->texteFinal('La pièce attend votre confirmation.')),
        ]);

        $ecran = $this->discuter($this->gerant, 'Dépose l\'avis DGI de 174 861 255 F');

        $action = ActionIA::query()->firstOrFail();
        $this->assertSame('proposee', $action->statut);
        $this->assertSame(0, PieceRapport::query()->count(), 'Rien n\'est déposé avant la confirmation.');
        $ecran->assertSee('Déposer la pièce')->assertSee('174 861 255 F')->assertSee('Confirmer');

        // Un autre compte ne confirme pas la proposition d'un autre.
        $autre = $this->compte($this->e, 'gerant', 'autre@alpha.test');
        $this->accorder($autre, 'rapport', 'voir');
        $this->accorder($autre, 'rapport', 'ia');
        $this->accorder($autre, 'rapport', 'deposer');
        try {
            Volt::actingAs($autre)->test('commun.assistant-ia', ['module' => 'rapport'])->call('confirmerAction', $action->id);
            $this->fail('La proposition d\'un autre n\'existe pas pour lui.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
        }
        $this->assertSame(0, PieceRapport::query()->count());

        $this->actingAs($this->gerant);
        $ecran->call('confirmerAction', $action->id);
        $this->assertSame('executee', $action->fresh()->statut);
        $this->assertSame(174861255, (int) PieceRapport::query()->value('montant'));
        $this->assertTrue(DB::table('activity_log')->where('description', 'like', '%par l\'assistant, confirmé par Gerant gerant@alpha.test%')->exists());

        // Confirmer deux fois n'exécute pas deux fois.
        $ecran->call('confirmerAction', $action->id);
        $this->assertSame(1, PieceRapport::query()->count());
    }

    public function test_sans_l_habilitation_de_depot_l_outil_n_est_pas_offert_et_la_proposition_est_refusee(): void
    {
        $agent = new AgentDuRapport($this->gerant, 2026);
        $this->actingAs($this->gerant);

        $this->assertNotContains('deposer_piece', array_column($agent->outils(), 'name'));
        $this->assertStringStartsWith('Refusé', $agent->executer('deposer_piece', ['nature' => 'impot', 'statut' => 'du', 'libelle' => 'X', 'montant' => '10']));
        $this->assertSame(0, ActionIA::query()->count());
    }

    public function test_un_montant_a_centimes_n_est_pas_arrondi_mais_refuse(): void
    {
        $this->accorder($this->gerant, 'rapport', 'deposer');
        $this->actingAs($this->gerant);

        $reponse = (new AgentDuRapport($this->gerant, 2026))->executer('deposer_piece', ['nature' => 'cnps', 'statut' => 'du', 'libelle' => 'CNPS', 'montant' => '1250.50']);

        $this->assertStringContainsString('ne s\'arrondit pas', $reponse);
        $this->assertSame(0, ActionIA::query()->count());
    }

    public function test_avec_imputer_ia_le_rapport_propose_des_ecritures_aux_propositions_jamais_aux_ecritures(): void
    {
        $agent = new AgentDuRapport($this->gerant, 2026);
        $this->actingAs($this->gerant);

        // Le gérant a `comptabilite.imputer_ia` au départ.
        $this->assertContains('proposer_ecritures', array_column($agent->outils(), 'name'));

        $reponse = $agent->executer('proposer_ecritures', ['groupes' => [[
            'date' => '2026-11-20', 'journal' => 'OD', 'libelle' => 'Frais bancaires de novembre',
            'lignes' => [['compte' => '631000', 'debit' => '15000.5', 'credit' => '0'], ['compte' => '571000', 'debit' => '0', 'credit' => '15000.5']],
        ]]], ['discussion_id' => null]);

        $this->assertStringContainsString('1 groupe(s) inscrit(s)', $reponse);
        $p = PropositionEcritureIA::query()->firstOrFail();
        $this->assertSame('rapport', $p->module);
        $this->assertSame('15000.5', $p->lignes[0]['debit'], 'Le montant est gardé tel quel, sans arrondi.');
        $this->assertSame(0, DB::table('operations_comptables')->count(), 'Aucune écriture tant que personne ne confirme.');

        // Sans l'habilitation, l'outil disparaît.
        $this->accorder($this->gerant, 'comptabilite', 'imputer_ia', false);
        $this->assertNotContains('proposer_ecritures', array_column((new AgentDuRapport($this->gerant->fresh(), 2026))->outils(), 'name'));
    }
}
