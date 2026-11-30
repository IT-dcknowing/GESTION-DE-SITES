<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Volt\Volt;
use Modules\Noyau\Comptabilite\Modeles\OperationComptable;
use Modules\Noyau\Entreprises\Modeles\Entreprise;
use Modules\Noyau\IA\Agents\AgentComptable;
use Modules\Noyau\IA\Modeles\MessageIA;
use Modules\Noyau\IA\Modeles\PropositionEcritureIA;
use Tests\PrepareLesAssistants;
use Tests\TestCase;

/**
 * Écritures › Assistant IA — 26/11.
 *
 * L'IA propose des groupes d'écritures que le serveur contrôle (équilibre exact, comptes du plan
 * à 6 chiffres, journal et tiers existants, sans arrondi) ; une personne habilitée
 * (`comptabilite.generer`) les confirme groupe par groupe ou tous ensemble ; confirmer crée
 * l'opération par le moteur des écritures, source « ia ».
 */
class LAssistantDesEcrituresTest extends TestCase
{
    use PrepareLesAssistants;
    use RefreshDatabase;

    private Entreprise $e;

    private User $gerant;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->e, $ville, $site] = $this->entreprise('Alpha');
        $this->gerant = $this->compte($this->e, 'gerant', 'gerant@alpha.test', $ville, $site);
        DB::table('tiers_comptables')->insert([
            'entreprise_id' => $this->e->id, 'nature' => 'fournisseur', 'numero' => '400001', 'compte_general' => '401000',
            'nom' => 'CFAO', 'nom_normalise' => 'CFAO', 'est_divers' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->affecter('imputations');
    }

    private function groupe(array $surcharge = []): array
    {
        return $surcharge + [
            'date' => '2026-11-20', 'journal' => 'ACH', 'libelle' => 'Facture CFAO F-12', 'reference' => 'F-12', 'justification' => 'Pièce du suivi',
            'lignes' => [
                ['compte' => '601000', 'debit' => '100000.25', 'credit' => '0', 'libelle' => 'Pièces'],
                ['compte' => '401000', 'compte_tiers' => '400001', 'debit' => '0', 'credit' => '100000.25'],
            ],
        ];
    }

    private function proposer(User $compte, array $groupes): string
    {
        $this->actingAs($compte);

        return (new AgentComptable($compte))->executer('proposer_ecritures', ['groupes' => $groupes]);
    }

    public function test_la_page_s_appelle_assistant_ia_pose_le_chat_et_reste_fermee_sans_habilitation(): void
    {
        $this->actingAs($this->gerant)->get(route('ecritures.assistant'))->assertOk()->assertSee('Assistant IA')->assertSeeLivewire('commun.assistant-ia');
        // L'ancienne adresse sert la même page.
        $this->actingAs($this->gerant)->get(route('ecritures.imputations'))->assertOk()->assertSee('Propositions IA');

        $caissier = $this->compte($this->e, 'caissier', 'caisse@alpha.test');
        $this->actingAs($caissier)->get(route('ecritures.assistant'))->assertForbidden();
        Volt::actingAs($caissier)->test('commun.assistant-ia', ['module' => 'ecritures'])->call('envoyer', 'Bonjour')->assertForbidden();

        $this->actingAs($this->gerant);
        $menu = collect(\Modules\Noyau\Commun\Services\MenuNavigation::pour($this->gerant))->firstWhere('label', 'Écritures comptables');
        $this->assertContains('Assistant IA', array_column($menu['groupe'], 'label'));
    }

    public function test_une_proposition_desequilibree_ou_hors_plan_est_refusee(): void
    {
        $desequilibre = $this->groupe(['lignes' => [['compte' => '601000', 'debit' => '100000', 'credit' => '0'], ['compte' => '571000', 'debit' => '0', 'credit' => '99999.9999']]]);
        $this->assertStringContainsString('déséquilibrée : débit 100000, crédit 99999.9999', $this->proposer($this->gerant, [$desequilibre]));

        $cas = [
            'n\'est pas au plan' => $this->groupe(['lignes' => [['compte' => '999999', 'debit' => '10', 'credit' => '0'], ['compte' => '571000', 'debit' => '0', 'credit' => '10']]]),
            'pas sur 6 chiffres' => $this->groupe(['lignes' => [['compte' => '601', 'debit' => '10', 'credit' => '0'], ['compte' => '571000', 'debit' => '0', 'credit' => '10']]]),
            'journal « XYZ » n\'existe pas' => $this->groupe(['journal' => 'XYZ']),
            'le tiers 499999 n\'existe pas' => $this->groupe(['lignes' => [['compte' => '601000', 'debit' => '10', 'credit' => '0'], ['compte' => '401000', 'compte_tiers' => '499999', 'debit' => '0', 'credit' => '10']]]),
            'se porte sur son compte collectif 401000' => $this->groupe(['lignes' => [['compte' => '601000', 'debit' => '10', 'credit' => '0'], ['compte' => '571000', 'compte_tiers' => '400001', 'debit' => '0', 'credit' => '10']]]),
            'quatre décimales' => $this->groupe(['lignes' => [['compte' => '601000', 'debit' => '10.123456', 'credit' => '0'], ['compte' => '571000', 'debit' => '0', 'credit' => '10.123456']]]),
            'pas les deux' => $this->groupe(['lignes' => [['compte' => '601000', 'debit' => '10', 'credit' => '10'], ['compte' => '571000', 'debit' => '0', 'credit' => '0']]]),
        ];

        foreach ($cas as $raison => $g) {
            $this->assertStringContainsString($raison, $this->proposer($this->gerant, [$g]), $raison);
        }

        $this->assertSame(0, PropositionEcritureIA::query()->count(), 'Aucun groupe refusé n\'est inscrit.');
    }

    public function test_confirmer_par_groupe_puis_tout_confirmer_cree_les_operations_sans_arrondi(): void
    {
        $this->proposer($this->gerant, [$this->groupe(), $this->groupe(['reference' => 'F-13', 'libelle' => 'Facture CFAO F-13']), $this->groupe(['reference' => 'F-14', 'libelle' => 'Facture CFAO F-14'])]);
        [$premier, $deuxieme, $troisieme] = PropositionEcritureIA::query()->orderBy('id')->pluck('id')->all();
        $this->assertSame(0, OperationComptable::query()->count(), 'Une proposition n\'est pas une écriture.');

        $page = Volt::actingAs($this->gerant)->test('comptabilite.ecritures-assistant');
        $page->assertSee('Groupe n°'.$premier)->assertSee('Tout confirmer')->assertSee('100 000,25');

        $page->call('confirmer', $premier);
        $operation = OperationComptable::query()->where('source', 'ia')->where('source_id', $premier)->firstOrFail();
        $this->assertSame('prete', $operation->statut, $operation->motif ?? '');
        $this->assertSame('ACH', $operation->code_journal);
        $this->assertEquals(['100000.2500', '0.0000'], [$operation->lignes[0]->debit, $operation->lignes[0]->credit]);
        $this->assertSame('400001', $operation->lignes[1]->compte_tiers);
        $this->assertSame($operation->id, PropositionEcritureIA::query()->find($premier)->operation_id);

        // Confirmer deux fois n'écrit pas deux fois.
        $page->call('confirmer', $premier);
        $this->assertSame(1, OperationComptable::query()->where('source_id', $premier)->count());

        $page->call('rejeter', $troisieme);
        $page->call('toutConfirmer');
        $this->assertSame(2, OperationComptable::query()->where('source', 'ia')->count());
        $this->assertSame('confirmee', PropositionEcritureIA::query()->find($deuxieme)->statut);
        $this->assertSame('rejetee', PropositionEcritureIA::query()->find($troisieme)->statut);
        $this->assertTrue(DB::table('activity_log')->where('description', 'like', 'Écriture proposée par l\'assistant, confirmée par %')->exists());
    }

    public function test_sans_generer_on_propose_mais_on_ne_confirme_pas(): void
    {
        $comptable = $this->compte($this->e, 'caissier', 'compta@alpha.test');
        $this->accorder($comptable, 'comptabilite', 'voir');
        $this->accorder($comptable, 'comptabilite', 'imputer_ia');

        $this->assertStringContainsString('1 groupe(s) inscrit(s)', $this->proposer($comptable, [$this->groupe()]));
        $id = PropositionEcritureIA::query()->value('id');

        $page = Volt::actingAs($comptable)->test('comptabilite.ecritures-assistant')->assertDontSee('Tout confirmer');
        $page->call('confirmer', $id)->assertForbidden();
        Volt::actingAs($comptable)->test('comptabilite.ecritures-assistant')->call('toutConfirmer')->assertForbidden();
        $this->assertSame(0, OperationComptable::query()->count());

        // Sans imputer_ia, l'assistant ne propose rien.
        \Modules\Noyau\Entreprises\Modeles\HabilitationAction::query()->where('user_id', $comptable->id)->where('action', 'imputer_ia')->update(['accorde' => false]);
        \Modules\Noyau\Entreprises\Support\HabilitationsDActions::oublier();
        $this->actingAs($comptable->fresh());
        $this->assertFalse((new AgentComptable($comptable->fresh()))->peutDiscuter());
    }

    public function test_une_proposition_d_une_autre_entreprise_n_existe_pas(): void
    {
        $this->proposer($this->gerant, [$this->groupe()]);
        $id = PropositionEcritureIA::query()->value('id');

        [$beta] = $this->entreprise('Beta');
        $autre = $this->compte($beta, 'gerant', 'gerant@beta.test');

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Volt::actingAs($autre)->test('comptabilite.ecritures-assistant')->call('confirmer', $id);
    }

    public function test_le_chat_comptable_propose_et_les_imputations_d_autres_apparaissent(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::sequence()
            ->push($this->appelDOutil('lire_plan_comptable', []))
            ->push($this->appelDOutil('proposer_ecritures', ['groupes' => [$this->groupe()]], 't2'))
            ->push($this->texteFinal('Un groupe attend votre confirmation dans Propositions IA.')),
        ]);

        $ecran = Volt::actingAs($this->gerant)->test('commun.assistant-ia', ['module' => 'ecritures']);
        $ecran->call('envoyer', 'Propose l\'écriture de la facture CFAO F-12');
        $this->jusquAuBout($ecran, (int) MessageIA::query()->where('role', 'assistant')->max('id'));

        $p = PropositionEcritureIA::query()->firstOrFail();
        $this->assertNotNull($p->discussion_id);
        $ecran->assertSee('Écritures proposées : 1 groupe(s)');
        Http::assertSent(fn ($r) => str_contains(json_encode($r->data(), JSON_UNESCAPED_UNICODE), '601000'));
        $this->assertSame('imputations', DB::table('appels_ia')->value('usage'), 'Le chat comptable sert l\'usage « imputations ».');

        // Les imputations des charges « Autres » apparaissent dans la même page.
        $op = OperationComptable::query()->create(['entreprise_id' => $this->e->id, 'numero_saisie' => 1, 'nature' => 'Charge', 'source' => 'charge', 'source_id' => 7,
            'empreinte' => 'x', 'date_operation' => '2026-11-02', 'code_journal' => 'CAI', 'libelle' => 'Achat divers', 'total_debit' => 5000, 'total_credit' => 5000, 'statut' => 'prete']);
        DB::table('imputations_comptables')->insert(['entreprise_id' => $this->e->id, 'source' => 'charge', 'source_id' => 7, 'cle_compte' => 'charge:Fonctionnement',
            'statut' => 'proposee', 'par_ia' => true, 'confiance' => 80, 'raison' => 'eau', 'created_at' => now(), 'updated_at' => now()]);
        Volt::actingAs($this->gerant)->test('comptabilite.ecritures-assistant')->assertSee('Achat divers')->assertSee('charges non classées');
        $this->assertNotNull($op);
    }
}
