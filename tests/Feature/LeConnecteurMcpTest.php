<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SchemaDisponible;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Livewire\Volt\Volt;
use Modules\Noyau\Entreprises\Modeles\Entreprise;
use Modules\Noyau\Entreprises\Modeles\HabilitationAction;
use Modules\Noyau\Entreprises\Modeles\Site;
use Modules\Noyau\Entreprises\Modeles\Ville;
use Modules\Noyau\Entreprises\Services\ProvisionneurEntreprise;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Noyau\Exploitation\Modeles\Facture;
use Modules\Noyau\Mcp\Modeles\JetonMcp;
use Modules\Noyau\Mcp\Support\ConnecteurMcp;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Le connecteur MCP — 30/11.
 *
 * « Que le propriétaire puisse brancher Claude sur GESTION-DE-SITES » : un serveur MCP en lecture
 * seule à /mcp/gestion, un jeton personnel montré une fois (empreinte seule en base), l'OAuth de
 * claude.ai par Passport, la section MCP du Super admin et la page Liaison MCP.
 *
 * Le décor (le 25/11/2026) :
 * - Alpha, connecteur activé : Abidjan et Bouaké, un atelier chacune ; une facture de
 *   1 701 234 567,25 F à Abidjan (le montant ne doit pas être arrondi) et 50 000 F à Bouaké.
 * - Bêta, connecteur activé aussi : une facture de 999 999 F à Korhogo, qu'Alpha ne doit jamais voir.
 * - Le gérant d'Alpha (rapport.voir accordé) ; un superviseur de Bouaké (rapport.voir accordé,
 *   mcp.utiliser accordé à son compte) ; un caissier sans mcp.utiliser.
 */
class LeConnecteurMcpTest extends TestCase
{
    use RefreshDatabase;

    private Entreprise $alpha;

    private Entreprise $beta;

    private Ville $abidjan;

    private Ville $bouake;

    private Ville $korhogo;

    private User $gerant;

    private User $superviseurBouake;

    private User $caissier;

    private User $admin;

    private int $rang = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-25 10:00:00');
        SchemaDisponible::oublier();
        HabilitationsDActions::oublier();

        $this->alpha = Entreprise::create(['nom' => 'Alpha', 'slug' => 'alpha', 'est_active' => true]);
        $this->beta = Entreprise::create(['nom' => 'Bêta', 'slug' => 'beta', 'est_active' => true]);
        $this->alpha->forceFill(['connecteur_mcp_actif' => true])->save();
        $this->beta->forceFill(['connecteur_mcp_actif' => true])->save();
        ProvisionneurEntreprise::creerRoles($this->alpha);
        ProvisionneurEntreprise::creerRoles($this->beta);

        $this->abidjan = Ville::create(['entreprise_id' => $this->alpha->id, 'code' => 'ABJ', 'nom' => 'Abidjan', 'est_actif' => true]);
        $this->bouake = Ville::create(['entreprise_id' => $this->alpha->id, 'code' => 'BKE', 'nom' => 'Bouaké', 'est_actif' => true]);
        $this->korhogo = Ville::create(['entreprise_id' => $this->beta->id, 'code' => 'KOR', 'nom' => 'Korhogo', 'est_actif' => true]);
        $abj = Site::create(['entreprise_id' => $this->alpha->id, 'ville_id' => $this->abidjan->id, 'code' => 'A1', 'nom' => 'Abidjan Zone 4', 'est_actif' => true]);
        $bke = Site::create(['entreprise_id' => $this->alpha->id, 'ville_id' => $this->bouake->id, 'code' => 'B1', 'nom' => 'Bouaké Centre', 'est_actif' => true]);
        $kor = Site::create(['entreprise_id' => $this->beta->id, 'ville_id' => $this->korhogo->id, 'code' => 'K1', 'nom' => 'Korhogo', 'est_actif' => true]);

        $this->gerant = $this->compte($this->alpha, 'gerant', 'gerant@alpha.test', $abj);
        $this->superviseurBouake = $this->compte($this->alpha, 'responsable_ville', 'bke@alpha.test', $bke);
        $this->caissier = $this->compte($this->alpha, 'caissier', 'caisse@alpha.test', $abj);
        $this->bouake->forceFill(['responsable_id' => $this->superviseurBouake->id])->save();

        foreach ([$this->gerant, $this->superviseurBouake] as $c) {
            HabilitationAction::query()->create(['domaine' => 'rapport', 'action' => 'voir', 'role' => null, 'user_id' => $c->id, 'accorde' => true]);
        }
        HabilitationAction::query()->create(['domaine' => 'mcp', 'action' => 'utiliser', 'role' => null, 'user_id' => $this->superviseurBouake->id, 'accorde' => true]);
        HabilitationsDActions::oublier();

        $this->facture($this->alpha, $abj, 1_701_234_567.25);
        $this->facture($this->alpha, $bke, 50_000);
        $this->facture($this->beta, $kor, 999_999);

        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        Role::findOrCreate('super_admin', 'web');
        $this->admin = User::create([
            'name' => 'Fondateur', 'email' => 'fondateur@plateforme.test', 'password' => Hash::make('mot-de-passe-de-test'),
            'est_actif' => true, 'est_fondateur' => true,
        ]);
        $this->admin->assignRole('super_admin');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ───────────────────────────────────────────────────────────── authentification

    public function test_sans_jeton_le_serveur_repond_401_et_montre_le_chemin_de_l_oauth(): void
    {
        $reponse = $this->postJson('/mcp/gestion', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list']);

        $reponse->assertStatus(401);
        $this->assertStringContainsString('Bearer', (string) $reponse->headers->get('WWW-Authenticate'));
        $this->assertStringContainsString('/.well-known/oauth-protected-resource/mcp/gestion', (string) $reponse->headers->get('WWW-Authenticate'));
    }

    public function test_un_jeton_inconnu_revoque_ou_expire_est_refuse(): void
    {
        $this->appeler('gds_mcp_'.str_repeat('x', 48), 'tools/list')->assertStatus(401);
        $this->appeler('nimportequoi', 'tools/list')->assertStatus(401);

        [$jeton, $clair] = ConnecteurMcp::generer($this->gerant, 'Portable', 90);
        $this->appeler($clair, 'tools/list')->assertOk();

        ConnecteurMcp::revoquer($jeton, $this->gerant);
        $this->appeler($clair, 'tools/list')->assertStatus(401);

        [, $expire] = ConnecteurMcp::generer($this->gerant, 'Court', 30);
        Carbon::setTestNow('2027-01-10 10:00:00');
        $this->appeler($expire, 'tools/list')->assertStatus(401);
    }

    public function test_entreprise_fermee_ou_compte_sans_habilitation_sont_refuses(): void
    {
        [, $clairCaissier] = ConnecteurMcp::generer($this->caissier, 'Caisse', 90);
        $this->appeler($clairCaissier, 'tools/list')->assertStatus(403)->assertJsonPath('error_description', fn ($m) => str_contains($m, 'mcp.utiliser'));

        [, $clair] = ConnecteurMcp::generer($this->gerant, 'Portable', 90);
        $this->alpha->forceFill(['connecteur_mcp_actif' => false])->save();
        $this->appeler($clair, 'tools/list')->assertStatus(403)->assertJsonPath('error_description', fn ($m) => str_contains($m, 'pas activé'));

        $this->alpha->forceFill(['connecteur_mcp_actif' => true])->save();
        $this->gerant->forceFill(['est_actif' => false])->save();
        $this->appeler($clair, 'tools/list')->assertStatus(403);
    }

    // ───────────────────────────────────────────────────────────── outils

    public function test_la_poignee_de_main_des_clients_claude(): void
    {
        [, $clair] = ConnecteurMcp::generer($this->gerant, 'Portable', 90);

        // Claude Code, Claude Desktop et claude.ai ouvrent par `initialize` (protocole 2025-06-18).
        $this->appeler($clair, 'initialize', [
            'protocolVersion' => '2025-06-18', 'capabilities' => (object) [], 'clientInfo' => ['name' => 'claude-code', 'version' => '2.0'],
        ])->assertOk()
            ->assertJsonPath('result.serverInfo.name', 'GESTION-DE-SITES')
            ->assertJsonPath('result.protocolVersion', '2025-06-18');
    }

    public function test_la_liste_des_outils_suit_les_habilitations(): void
    {
        [, $clair] = ConnecteurMcp::generer($this->gerant, 'Portable', 90);
        $noms = collect($this->appeler($clair, 'tools/list')->assertOk()->json('result.tools'))->pluck('name')->all();

        $this->assertEqualsCanonicalizing(
            ['perimetre', 'synthese_du_rapport', 'chiffre_d_affaires', 'impayes_et_recouvrement', 'charges', 'devis_et_prospections', 'ecritures_comptables'],
            $noms,
        );

        $outil = collect($this->appeler($clair, 'tools/list')->json('result.tools'))->firstWhere('name', 'chiffre_d_affaires');
        $this->assertTrue($outil['annotations']['readOnlyHint'], 'Tout outil se dit en lecture seule.');

        // Sans rapport.voir, les outils du rapport disparaissent, et les appeler échoue.
        HabilitationAction::query()->where('user_id', $this->gerant->id)->where('domaine', 'rapport')->update(['accorde' => false]);
        HabilitationsDActions::oublier();

        $noms = collect($this->appeler($clair, 'tools/list')->json('result.tools'))->pluck('name')->all();
        $this->assertNotContains('chiffre_d_affaires', $noms);
        $this->assertContains('perimetre', $noms);

        $refus = $this->appeler($clair, 'tools/call', ['name' => 'chiffre_d_affaires', 'arguments' => []]);
        $this->assertNotNull($refus->json('error'), 'Un outil hors habilitation ne s\'appelle pas.');
        $this->assertStringNotContainsString('1701234567', $refus->getContent());
    }

    public function test_les_ecritures_comptables_demandent_comptabilite_voir(): void
    {
        [, $clair] = ConnecteurMcp::generer($this->superviseurBouake, 'Bouaké', 90);
        $noms = collect($this->appeler($clair, 'tools/list')->json('result.tools'))->pluck('name')->all();

        $this->assertNotContains('ecritures_comptables', $noms, 'Le superviseur n\'a pas comptabilite.voir.');
        $this->assertNotNull($this->appeler($clair, 'tools/call', ['name' => 'ecritures_comptables', 'arguments' => []])->json('error'));
    }

    public function test_le_ca_reste_dans_l_entreprise_et_n_est_pas_arrondi(): void
    {
        [, $clair] = ConnecteurMcp::generer($this->gerant, 'Portable', 90);
        $ca = $this->outil($clair, 'chiffre_d_affaires', ['periode' => 'mois', 'mois' => '2026-11']);

        $this->assertSame(1_701_234_567.25 + 50_000, $ca['total']);
        $this->assertSame(2, $ca['nombre']);
        $this->assertEqualsCanonicalizing(['Abidjan', 'Bouaké'], array_column($ca['parVille'], 'ville'));
        $this->assertSame('novembre 2026', $ca['periode']);

        // La facture de Bêta n'apparaît nulle part, pas même par le nom de sa ville.
        $brut = $this->appeler($clair, 'tools/call', ['name' => 'chiffre_d_affaires', 'arguments' => ['periode' => 'mois', 'mois' => '2026-11']])->getContent();
        $this->assertStringNotContainsString('999999', $brut);
        $this->assertStringNotContainsString('Korhogo', $brut);
        $this->assertStringContainsString('1701234567.25', $brut, 'Le montant part exact, sans arrondi.');

        // Une ville d'une autre entreprise, par son identifiant : refusée, jamais élargie.
        $refus = $this->appeler($clair, 'tools/call', ['name' => 'chiffre_d_affaires', 'arguments' => ['ville' => (string) $this->korhogo->id]]);
        $this->assertTrue($refus->json('result.isError'));
        $this->assertStringNotContainsString('999999', $refus->getContent());
    }

    public function test_le_superviseur_ne_lit_que_sa_ville(): void
    {
        [, $clair] = ConnecteurMcp::generer($this->superviseurBouake, 'Bouaké', 90);

        $perimetre = $this->outil($clair, 'perimetre');
        $this->assertSame(['Bouaké'], array_column($perimetre['villes'], 'nom'));

        $ca = $this->outil($clair, 'chiffre_d_affaires', ['periode' => 'mois', 'mois' => '2026-11']);
        $this->assertSame(50_000, $ca['total'], 'Abidjan est hors de son périmètre.');

        $refus = $this->appeler($clair, 'tools/call', ['name' => 'chiffre_d_affaires', 'arguments' => ['ville' => 'Abidjan']]);
        $this->assertTrue($refus->json('result.isError'));
        $refus = $this->appeler($clair, 'tools/call', ['name' => 'synthese_du_rapport', 'arguments' => ['ville' => (string) $this->abidjan->id]]);
        $this->assertTrue($refus->json('result.isError'), 'Par identifiant non plus.');
        $this->assertStringNotContainsString('1701234567', $refus->getContent());
    }

    public function test_les_autres_lectures_repondent(): void
    {
        [, $clair] = ConnecteurMcp::generer($this->gerant, 'Portable', 90);

        $synthese = $this->outil($clair, 'synthese_du_rapport', ['periode' => 'semaine', 'jour' => '2026-11-22']);
        $this->assertSame('FCFA', $synthese['devise']);
        $this->assertArrayHasKey('impayes_total', $synthese);

        $this->assertArrayHasKey('factures', $this->outil($clair, 'impayes_et_recouvrement', ['client' => 'Client 1']));
        $this->assertArrayHasKey('lignes', $this->outil($clair, 'charges'));
        $this->assertSame(0, $this->outil($clair, 'devis_et_prospections')['devis']['nombre']);
        $this->assertSame(0, $this->outil($clair, 'ecritures_comptables', ['du' => '2026-11-01', 'au' => '2026-11-30'])['nombre']);
    }

    // ───────────────────────────────────────────────────────────── page Liaison MCP

    public function test_la_page_liaison_montre_le_jeton_une_seule_fois_et_ne_garde_que_son_empreinte(): void
    {
        $this->actingAs($this->gerant);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->alpha->id);

        $this->get(route('liaison-mcp'))->assertOk()
            ->assertSee(ConnecteurMcp::adresse())
            ->assertSee('claude mcp add --transport http', false)
            ->assertSee('claude_desktop_config.json')
            ->assertSee('claude.ai (navigateur)');

        $composant = Volt::test('pilotage.liaison-mcp')
            ->set('nom', 'Claude Code — portable')->set('duree', 90)
            ->call('generer')->assertHasNoErrors();

        $clair = $composant->get('jetonClair');
        $this->assertStringStartsWith('gds_mcp_', $clair);
        $composant->assertSee($clair)->assertSee('il ne sera plus jamais affiché');

        $ligne = DB::table('jetons_mcp')->first();
        $this->assertSame(hash('sha256', $clair), $ligne->empreinte);
        foreach ((array) $ligne as $valeur) {
            $this->assertNotSame($clair, $valeur);
        }
        $this->assertStringNotContainsString($clair, (string) DB::table('activity_log')->pluck('properties')->implode(' '));
        $this->assertStringNotContainsString($clair, json_encode(session()->all()));

        // Une nouvelle ouverture de la page ne le montre plus ; le jeton, lui, ouvre le serveur.
        $this->get(route('liaison-mcp'))->assertOk()->assertDontSee($clair)->assertSee(substr($clair, 0, 12));
        Volt::test('pilotage.liaison-mcp')->assertDontSee($clair);
        $this->appeler($clair, 'tools/list')->assertOk();

        // Révoqué depuis la page : refusé aussitôt.
        Volt::test('pilotage.liaison-mcp')->call('revoquer', (int) $ligne->id);
        $this->appeler($clair, 'tools/list')->assertStatus(401);
    }

    public function test_la_page_liaison_est_fermee_sans_habilitation_et_refuse_un_jeton_si_l_entreprise_est_fermee(): void
    {
        $this->actingAs($this->caissier)->get(route('liaison-mcp'))->assertForbidden();

        $this->alpha->forceFill(['connecteur_mcp_actif' => false])->save();
        $this->actingAs($this->gerant);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->alpha->id);

        Volt::test('pilotage.liaison-mcp')->call('generer')->assertHasErrors('nom')->assertSet('jetonClair', null);
        $this->assertSame(0, JetonMcp::query()->withoutGlobalScopes()->count());
    }

    public function test_le_gerant_voit_l_onglet_liaison_mcp_et_pas_le_caissier(): void
    {
        $this->actingAs($this->gerant);
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->alpha->id);
        $this->assertContains('Liaison MCP', array_column(\Modules\Noyau\Commun\Services\MenuNavigation::pour($this->gerant), 'label'));

        $this->actingAs($this->caissier);
        $this->assertNotContains('Liaison MCP', array_column(\Modules\Noyau\Commun\Services\MenuNavigation::pour($this->caissier), 'label'));
    }

    // ───────────────────────────────────────────────────────────── Super admin

    public function test_le_super_admin_voit_les_jetons_sans_secret_et_les_revoque(): void
    {
        [$jeton, $clair] = ConnecteurMcp::generer($this->gerant, 'Portable du gérant', 90);

        $this->actingAs($this->admin)->get(route('super-admin.ia.configuration', ['entreprise' => $this->alpha->id]))
            ->assertOk()
            ->assertSeeInOrder(['4. Qui peut utiliser l', '5. MCP'])
            ->assertSee('Portable du gérant')->assertSee($jeton->prefixe)
            ->assertDontSee($clair);

        $this->actingAs($this->admin)->post(route('super-admin.mcp.jetons.revoquer'), ['jeton' => $jeton->id])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertNotNull($jeton->fresh()->revoque_le);
        $this->appeler($clair, 'tools/list')->assertStatus(401);
    }

    public function test_le_super_admin_ouvre_et_ferme_le_connecteur_et_accorde_mcp_utiliser(): void
    {
        $this->actingAs($this->admin)->post(route('super-admin.mcp.activer'), ['entreprise_id' => $this->alpha->id, 'actif' => '0'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse((bool) $this->alpha->fresh()->connecteur_mcp_actif);

        [, $clair] = ConnecteurMcp::generer($this->caissier, 'Caisse', 90);
        $this->actingAs($this->admin)->post(route('super-admin.mcp.activer'), ['entreprise_id' => $this->alpha->id, 'actif' => '1']);

        // Le caissier reçoit mcp.utiliser par son rôle, chez Alpha seulement.
        $this->actingAs($this->admin)->post(route('super-admin.ia.habiliter'), [
            'entreprise_id' => $this->alpha->id, 'beneficiaire' => 'role', 'role' => 'caissier',
            'gestes' => ['mcp.utiliser'], 'sens' => 'accorder', 'section' => 'mcp',
        ])->assertRedirect(route('super-admin.ia.configuration', ['entreprise' => $this->alpha->id]).'#mcp')->assertSessionHasNoErrors();

        HabilitationsDActions::oublier();
        Auth::forgetGuards();
        $this->appeler($clair, 'tools/list')->assertOk();

        // Un compte ordinaire ne touche à rien de tout cela.
        $this->actingAs($this->gerant)->post(route('super-admin.mcp.activer'), ['entreprise_id' => $this->alpha->id, 'actif' => '0'])->assertForbidden();
    }

    // ───────────────────────────────────────────────────────────── OAuth (claude.ai)

    public function test_l_oauth_de_claude_ai_de_bout_en_bout(): void
    {
        $this->poserLesClesPassport();

        $meta = $this->getJson('/.well-known/oauth-authorization-server')->assertOk();
        $this->assertStringEndsWith('/oauth/authorize', $meta->json('authorization_endpoint'));
        $this->assertStringEndsWith('/oauth/register', $meta->json('registration_endpoint'));
        $this->getJson('/.well-known/oauth-protected-resource/mcp/gestion')->assertOk()
            ->assertJsonPath('resource', url('/mcp/gestion'));

        // L'enregistrement dynamique : claude.ai oui, une adresse quelconque non.
        $this->postJson('/oauth/register', ['client_name' => 'Pirate', 'redirect_uris' => ['https://pirate.example/cb']])->assertStatus(400);
        $client = $this->postJson('/oauth/register', ['client_name' => 'Claude', 'redirect_uris' => ['https://claude.ai/api/mcp/auth_callback']])
            ->assertCreated()->json('client_id');

        // L'écran « Autoriser », connecté comme le gérant.
        $verifieur = str_repeat('v', 64);
        $defi = rtrim(strtr(base64_encode(hash('sha256', $verifieur, true)), '+/', '-_'), '=');
        $this->actingAs($this->gerant);
        $page = $this->get('/oauth/authorize?'.http_build_query([
            'client_id' => $client, 'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback', 'response_type' => 'code',
            'scope' => 'mcp:use', 'state' => 'etat-123', 'code_challenge' => $defi, 'code_challenge_method' => 'S256',
        ]))->assertOk()->assertSee('Autoriser Claude')->assertSee('Autoriser');

        preg_match('/name="auth_token" value="([^"]+)"/', $page->getContent(), $m);
        $retour = $this->post('/oauth/authorize', ['state' => '', 'client_id' => $client, 'auth_token' => $m[1]]);
        $retour->assertRedirect();
        parse_str((string) parse_url($retour->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->assertSame('etat-123', $q['state']);

        Auth::forgetGuards();
        $jeton = $this->postJson('/oauth/token', [
            'grant_type' => 'authorization_code', 'client_id' => $client, 'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback',
            'code' => $q['code'], 'code_verifier' => $verifieur,
        ])->assertOk()->json('access_token');

        Auth::forgetGuards();
        $noms = collect($this->appeler($jeton, 'tools/list')->assertOk()->json('result.tools'))->pluck('name')->all();
        $this->assertContains('chiffre_d_affaires', $noms);
        $this->assertSame(1_701_234_567.25 + 50_000, $this->outil($jeton, 'chiffre_d_affaires', ['periode' => 'mois', 'mois' => '2026-11'])['total']);

        // Le Super admin coupe la connexion : le jeton OAuth est refusé.
        $this->actingAs($this->admin)->get(route('super-admin.ia.configuration', ['entreprise' => $this->alpha->id]))->assertSee('OAuth · Claude');
        $this->actingAs($this->admin)->post(route('super-admin.mcp.oauth.revoquer'), ['compte' => $this->gerant->id, 'client' => $client])
            ->assertRedirect()->assertSessionHasNoErrors();
        Auth::forgetGuards();
        $this->appeler($jeton, 'tools/list')->assertStatus(401);
    }

    public function test_l_ecran_autoriser_previent_un_compte_sans_habilitation(): void
    {
        $this->poserLesClesPassport();
        $client = $this->postJson('/oauth/register', ['client_name' => 'Claude', 'redirect_uris' => ['https://claude.ai/api/mcp/auth_callback']])->json('client_id');

        $this->actingAs($this->caissier)->get('/oauth/authorize?'.http_build_query([
            'client_id' => $client, 'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback', 'response_type' => 'code',
            'scope' => 'mcp:use', 'state' => 's', 'code_challenge' => str_repeat('a', 43), 'code_challenge_method' => 'S256',
        ]))->assertOk()->assertSee('mcp.utiliser')->assertDontSee('>Autoriser</button>', false);
    }

    // ───────────────────────────────────────────────────────────── outillage

    private function compte(Entreprise $e, string $role, string $email, Site $site): User
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($e->id);
        $c = User::create([
            'entreprise_id' => $e->id, 'name' => ucfirst($role).' '.$e->nom, 'email' => $email, 'password' => Hash::make('motdepasse123'),
            'ville_id' => $site->ville_id, 'site_id' => $site->id, 'est_actif' => true, 'doit_changer_mot_de_passe' => false,
        ]);
        $c->assignRole($role);

        return $c->fresh();
    }

    private function facture(Entreprise $e, Site $site, int|float $montant): Facture
    {
        return Facture::query()->withoutGlobalScopes()->create([
            'entreprise_id' => $e->id, 'site_id' => $site->id, 'ville_id' => $site->ville_id, 'numero' => 'FAC-'.(++$this->rang),
            'n_facture' => 'F-'.$this->rang, 'date' => '2026-11-20', 'client' => 'Client '.$this->rang, 'montant' => $montant,
            'activite' => 'Mécanique',
        ]);
    }

    /** Une requête JSON-RPC au serveur, comme l'envoie un client MCP. */
    private function appeler(string $jeton, string $methode, array $params = []): TestResponse
    {
        // Un serveur réel ne garde rien d'une requête à l'autre ; l'application de test, si.
        Auth::forgetGuards();
        HabilitationsDActions::oublier();

        return $this->withHeaders(['Authorization' => 'Bearer '.$jeton, 'Accept' => 'application/json, text/event-stream'])
            ->postJson('/mcp/gestion', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $methode] + ($params !== [] ? ['params' => $params] : []));
    }

    /** @return array<string, mixed> */
    private function outil(string $jeton, string $nom, array $arguments = []): array
    {
        $reponse = $this->appeler($jeton, 'tools/call', ['name' => $nom, 'arguments' => (object) $arguments])->assertOk();
        $this->assertFalse((bool) $reponse->json('result.isError'), $nom.' : '.$reponse->json('result.content.0.text'));

        return json_decode($reponse->json('result.content.0.text'), true, flags: JSON_THROW_ON_ERROR);
    }

    private function poserLesClesPassport(): void
    {
        $cle = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($cle, $privee);
        config(['passport.private_key' => $privee, 'passport.public_key' => openssl_pkey_get_details($cle)['key']]);
    }
}
