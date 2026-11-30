<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;
use Modules\Noyau\Entreprises\Modeles\Entreprise;
use Modules\Noyau\Entreprises\Modeles\HabilitationAction;
use Modules\Noyau\Entreprises\Modeles\Site;
use Modules\Noyau\Entreprises\Modeles\Ville;
use Modules\Noyau\Entreprises\Services\ProvisionneurEntreprise;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Noyau\Exploitation\Modeles\Facture;
use Modules\Noyau\Rapport\Modeles\PieceRapport;
use Modules\Noyau\Rapport\Services\AssistantDuRapport;
use Modules\Noyau\Rapport\Services\RapportFinancier;
use Modules\Noyau\Rapport\Support\PeriodeDuRapport;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Le rapport se lit par période et par lieu, et s'écrit sans abréviation ni tiret long — 25/11.
 *
 * Les demandes du propriétaire : retirer les lignes « Source : » ; plus de tiret long dans le texte
 * affiché ; « écrire correctement les montants » (en entier, exacts) ; une semaine du jeudi au
 * mercredi, un mois ou des dates libres ; la ville, l'atelier et l'activité, vérifiés au serveur ;
 * le détail par semaine et par mois.
 *
 * Puis, le même jour : les Commerciaux **avant** la Conclusion (l'ordre inverse, posé le matin, est
 * retourné) ; un sélecteur plus simple, la liste des semaines de l'exercice, la liste des mois et
 * une plage de dates avec ses raccourcis ; plus aucune boîte du navigateur dans le rapport.
 *
 * Le décor, en novembre 2026 (le 25/11 est un mercredi) :
 *
 * - Abidjan (deux ateliers) et Bouaké (un atelier) ; une ville d'une autre entreprise.
 * - Des factures datées autour de la semaine du jeudi 19 au mercredi 25 novembre : le 18 (mercredi
 *   de la semaine d'avant), le 19, le 25, le 26 (jeudi de la semaine d'après), et une d'octobre.
 * - Une facture sans ville (code éditeur perdu), pour la remarque des « non rattachées ».
 */
class LeRapportSeLitParPeriodeEtParLieuTest extends TestCase
{
    use RefreshDatabase;

    private Entreprise $e;

    private Ville $abidjan;

    private Ville $bouake;

    private Site $abj1;

    private Site $abj2;

    private Site $bke;

    private User $gerant;

    private int $rang = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-25 10:00:00');

        $this->e = Entreprise::create(['nom' => 'Alpha', 'slug' => 'alpha']);
        ProvisionneurEntreprise::creerRoles($this->e);
        $this->abidjan = Ville::create(['entreprise_id' => $this->e->id, 'code' => 'ABJ', 'nom' => 'Abidjan', 'est_actif' => true]);
        $this->bouake = Ville::create(['entreprise_id' => $this->e->id, 'code' => 'BKE', 'nom' => 'Bouaké', 'est_actif' => true]);
        $this->abj1 = Site::create(['entreprise_id' => $this->e->id, 'ville_id' => $this->abidjan->id, 'code' => 'A1', 'nom' => 'Abidjan Zone 4', 'est_actif' => true]);
        $this->abj2 = Site::create(['entreprise_id' => $this->e->id, 'ville_id' => $this->abidjan->id, 'code' => 'A2', 'nom' => 'Abidjan Yopougon', 'est_actif' => true]);
        $this->bke = Site::create(['entreprise_id' => $this->e->id, 'ville_id' => $this->bouake->id, 'code' => 'B1', 'nom' => 'Bouaké Centre', 'est_actif' => true]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($this->e->id);
        $this->gerant = User::create([
            'entreprise_id' => $this->e->id, 'name' => 'Gérant', 'email' => 'gerant@alpha.test', 'password' => Hash::make('motdepasse123'),
            'ville_id' => $this->abidjan->id, 'site_id' => $this->abj1->id, 'est_actif' => true, 'doit_changer_mot_de_passe' => false,
        ]);
        $this->gerant->assignRole('gerant');
        $this->gerant = $this->gerant->fresh();
        $this->actingAs($this->gerant);

        foreach (['voir', 'deposer', 'ia'] as $action) {
            HabilitationAction::query()->create(['domaine' => 'rapport', 'action' => $action, 'role' => null, 'user_id' => $this->gerant->id, 'accorde' => true]);
        }
        HabilitationsDActions::oublier();

        $this->facture($this->abj1, '2026-11-18', 100_000);
        $this->facture($this->abj1, '2026-11-19', 1_701_234_567.25);
        $this->facture($this->abj2, '2026-11-25', 300_000, 'Sinistre');
        $this->facture($this->bke, '2026-11-25', 50_000);
        $this->facture($this->bke, '2026-11-26', 7_000);
        $this->facture($this->bke, '2026-10-10', 20_000, 'Sinistre');
        $this->facture(null, '2026-11-20', 4_000);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_la_semaine_va_du_jeudi_au_mercredi_et_se_choisit_par_n_importe_quel_jour(): void
    {
        foreach (['2026-11-19', '2026-11-22', '2026-11-25'] as $jour) {
            $p = PeriodeDuRapport::lire('semaine', 2026, $jour);
            $this->assertSame('2026-11-19', $p->debut->toDateString(), "Le {$jour} est dans la semaine qui commence le jeudi 19.");
            $this->assertSame('2026-11-25', $p->fin->toDateString(), 'Elle finit le mercredi 25.');
        }

        $this->assertSame('2026-11-26', PeriodeDuRapport::lire('semaine', 2026, '2026-11-26')->debut->toDateString(), 'Un jeudi ouvre sa propre semaine.');

        $ca = RapportFinancier::pour($this->gerant, 2026, ['periode' => 'semaine', 'jour' => '2026-11-22'])->chiffreDAffaires();

        // Le 19, le 25 (deux factures) et la facture sans ville du 20 ; ni le mercredi 18 ni le jeudi 26.
        $this->assertSame(1_701_234_567.25 + 300_000 + 50_000 + 4_000, $ca['total']);
        $this->assertSame(4, $ca['nombre']);
        $this->assertCount(1, $ca['parSemaine'], 'Une semaine, une ligne.');
        $this->assertFalse($ca['parSemaine'][0]['partielle']);
    }

    public function test_le_mois_et_son_detail_par_semaine(): void
    {
        $ca = RapportFinancier::pour($this->gerant, 2026, ['periode' => 'mois', 'mois' => '2026-10'])->chiffreDAffaires();

        $this->assertSame(20_000, $ca['total'], 'Seule la facture d\'octobre.');
        $this->assertCount(1, $ca['parMois']);
        $this->assertTrue($ca['parMois'][0]['complet'], 'Octobre est fini et entier dans la période.');
        $this->assertSame(20_000, $ca['moyenneMensuelle']);

        // Octobre 2026 commence un jeudi et finit un samedi : cinq semaines, la dernière coupée.
        $this->assertSame('2026-10-01', $ca['parSemaine'][0]['debut']->toDateString());
        $this->assertSame('2026-10-31', end($ca['parSemaine'])['fin']->toDateString());
        $this->assertTrue(end($ca['parSemaine'])['partielle']);
        $this->assertSame(20_000, collect($ca['parSemaine'])->sum('montant'), 'Les semaines redonnent le total.');

        $novembre = RapportFinancier::pour($this->gerant, 2026, ['periode' => 'mois', 'mois' => '2026-11'])->chiffreDAffaires();
        $this->assertFalse($novembre['parMois'][0]['complet'], 'Novembre est en cours.');
    }

    public function test_les_dates_libres_sont_incluses_et_une_fin_avant_le_debut_est_ramenee(): void
    {
        $ca = RapportFinancier::pour($this->gerant, 2026, ['periode' => 'dates', 'du' => '2026-11-19', 'au' => '2026-11-20'])->chiffreDAffaires();
        $this->assertSame(1_701_234_567.25 + 4_000, $ca['total'], 'Les deux bornes comptent.');

        $p = PeriodeDuRapport::lire('dates', 2026, null, null, '2026-11-25', '2026-11-01');
        $this->assertSame(['2026-11-25', '2026-11-25'], [$p->debut->toDateString(), $p->fin->toDateString()]);

        $this->assertSame('exercice', PeriodeDuRapport::lire('nimporte', 2026)->mode, 'Un mode inconnu vaut l\'exercice.');
    }

    public function test_la_ville_l_atelier_et_l_activite_filtrent_le_chiffre_d_affaires_et_les_charges(): void
    {
        $semaine = ['periode' => 'semaine', 'jour' => '2026-11-25'];

        $bouake = RapportFinancier::pour($this->gerant, 2026, $semaine + ['ville' => $this->bouake->id])->chiffreDAffaires();
        $this->assertSame(50_000, $bouake['total'], 'Bouaké seule : la facture sans ville n\'y est pas.');

        $atelier = RapportFinancier::pour($this->gerant, 2026, $semaine + ['ville' => $this->abidjan->id, 'atelier' => $this->abj2->id])->chiffreDAffaires();
        $this->assertSame(300_000, $atelier['total']);

        $sinistre = RapportFinancier::pour($this->gerant, 2026, ['activite' => 'Sinistre'])->chiffreDAffaires();
        $this->assertSame(320_000, $sinistre['total'], 'Le Sinistre de l\'exercice, toutes villes.');

        $inconnue = RapportFinancier::pour($this->gerant, 2026, $semaine + ['activite' => 'Carrosserie'])->chiffreDAffaires();
        $this->assertSame(1_701_234_567.25 + 300_000 + 50_000 + 4_000, $inconnue['total'], 'Une activité inconnue ne filtre rien.');

        $this->assertSame(0, RapportFinancier::pour($this->gerant, 2026, $semaine + ['activite' => 'Sinistre', 'ville' => $this->bouake->id])->chiffreDAffaires()['total']);
    }

    public function test_une_ville_ou_un_atelier_hors_du_perimetre_est_refuse(): void
    {
        $autre = Entreprise::create(['nom' => 'Beta', 'slug' => 'beta']);
        $ailleurs = Ville::create(['entreprise_id' => $autre->id, 'code' => 'SPD', 'nom' => 'San Pédro', 'est_actif' => true]);

        $this->assertFalse(RapportFinancier::lieuAutorise($this->gerant, $ailleurs->id, null));
        $this->assertFalse(RapportFinancier::lieuAutorise($this->gerant, $this->bouake->id, $this->abj1->id), 'Un atelier d\'Abidjan n\'est pas à Bouaké.');
        $this->assertTrue(RapportFinancier::lieuAutorise($this->gerant, $this->abidjan->id, $this->abj1->id));

        try {
            RapportFinancier::pour($this->gerant, 2026, ['ville' => $ailleurs->id]);
            $this->fail('Une ville hors périmètre aurait dû être refusée.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        Volt::actingAs($this->gerant)->test('pilotage.rapport')->set('ville', (string) $ailleurs->id)->assertForbidden();
        // Par l'adresse : la page entière est refusée, l'identifiant forgé ne retombe pas sur « toutes les villes ».
        $this->get('/rapport?ville='.$ailleurs->id)->assertForbidden();
        $this->get('/rapport?ville='.$this->bouake->id)->assertOk();
        Volt::actingAs($this->gerant)->test('pilotage.rapport')->set('ville', (string) $this->bouake->id)->assertOk()->assertSee('Bouaké');
    }

    public function test_les_commerciaux_viennent_avant_la_conclusion(): void
    {
        $page = Volt::actingAs($this->gerant)->test('pilotage.rapport');
        $cles = array_keys($page->instance()->onglets);

        $this->assertLessThan(array_search('conclusion', $cles, true), array_search('commerciaux', $cles, true));
        $this->assertSame(array_search('charges', $cles, true) + 1, array_search('commerciaux', $cles, true), 'Juste après les Charges.');
        // La barre d'onglets, puis le tableau « Contenu du rapport » de la présentation.
        $page->assertSeeHtmlInOrder(["aller('charges')", "aller('commerciaux')", "aller('conclusion')", "aller('precedent')"]);
        $page->assertSeeInOrder(['Contenu du rapport', 'Commerciaux', 'Récapitulatif par commercial', 'Conclusion', 'Trésorerie, engagements']);
        $page->assertSeeInOrder(['Charges', 'Commerciaux', 'Conclusion']);
    }

    public function test_la_liste_des_semaines_couvre_l_exercice_du_jeudi_au_mercredi(): void
    {
        foreach ([2024, 2025, 2026, 2027] as $annee) {
            $semaines = PeriodeDuRapport::semainesDeLExercice($annee);

            $this->assertLessThanOrEqual("{$annee}-01-01", $semaines[0]['debut']->toDateString(), "La première semaine de {$annee} contient le 1er janvier.");
            $this->assertGreaterThanOrEqual("{$annee}-01-01", $semaines[0]['fin']->toDateString());
            $this->assertGreaterThanOrEqual("{$annee}-12-31", end($semaines)['fin']->toDateString(), 'La dernière contient le 31 décembre.');

            foreach ($semaines as $i => $s) {
                $this->assertSame(4, $s['debut']->dayOfWeekIso, "Semaine {$s['numero']} de {$annee} : elle ouvre un jeudi.");
                $this->assertSame(3, $s['fin']->dayOfWeekIso, 'Elle finit un mercredi.');
                $this->assertSame(6, (int) $s['debut']->diffInDays($s['fin']), 'Sept jours.');
                $this->assertSame($i + 1, $s['numero']);
                $this->assertSame($s['debut']->toDateString(), $s['valeur'], 'La valeur est le jeudi, celle de ?jour=.');
                if ($i > 0) {
                    $this->assertSame($semaines[$i - 1]['fin']->copy()->addDay()->toDateString(), $s['debut']->toDateString(), 'Sans trou ni chevauchement.');
                }
            }
        }

        $s2026 = PeriodeDuRapport::semainesDeLExercice(2026);
        $this->assertCount(53, $s2026, '2026 commence un jeudi et finit un jeudi.');
        $this->assertSame('Semaine 47 : du jeudi 19/11 au mercredi 25/11/2026', $s2026[46]['libelle']);
        $this->assertSame('Semaine 53 : du jeudi 31/12/2026 au mercredi 06/01/2027', $s2026[52]['libelle']);

        // Le champ liste ces semaines, la semaine en cours présélectionnée en passant en mode semaine.
        $page = Volt::actingAs($this->gerant)->test('pilotage.rapport')->set('periode', 'semaine')
            ->assertSet('jour', '2026-11-19')
            ->assertSeeHtml('<option value="2026-11-19">Semaine 47 : du jeudi 19/11 au mercredi 25/11/2026 (en cours)</option>')
            ->assertSeeHtml('<option value="2026-01-01">Semaine 1 : du jeudi 01/01 au mercredi 07/01/2026</option>')
            ->assertSee('Semaine du jeudi 19/11/2026 au mercredi 25/11/2026');

        // Le navigateur renvoie un autre jour que le jeudi : ramené au jeudi de sa semaine.
        $page->set('jour', '2026-11-03')->assertSet('jour', '2026-10-29');
        // Un autre exercice : sa liste, sa dernière semaine présélectionnée.
        $page->set('exercice', 2025)->assertSet('jour', '2025-12-25')
            ->assertSeeHtml('<option value="2024-12-26">Semaine 1 : du jeudi 26/12/2024 au mercredi 01/01/2025</option>');

        // Une adresse d'avant (un jour quelconque de la semaine) retrouve la semaine de la liste.
        $this->get('/rapport?periode=semaine&jour=2026-11-22')->assertOk()->assertSee('Semaine 47 : du jeudi 19/11 au mercredi 25/11/2026');

        // Le champ mois liste les douze mois de l'exercice.
        Volt::actingAs($this->gerant)->test('pilotage.rapport')->set('periode', 'mois')
            ->assertSet('mois', '2026-11')
            ->assertSeeHtml('<option value="2026-01">Janvier 2026</option>')
            ->assertSeeHtml('<option value="2026-12">Décembre 2026</option>')
            ->set('mois', '2026-13')->assertSet('mois', '2026-11');
    }

    public function test_la_plage_de_dates_libre_est_controlee_au_serveur(): void
    {
        $page = Volt::actingAs($this->gerant)->test('pilotage.rapport')->set('periode', 'dates')
            ->assertSee('Cette semaine')->assertSee('Ce mois')->assertSee('30 derniers jours')
            ->set('du', '2026-11-19')->set('au', '2026-11-20')
            ->assertHasNoErrors()
            ->assertSee('1 701 238 567,25');

        // Une fin avant le début est refusée, et ramenée sur le début.
        $page->set('au', '2026-11-10')->assertHasErrors('au')->assertSet('au', '2026-11-19')
            ->assertSee('La date de fin ne peut pas précéder la date de début.');

        // Un début porté après la fin entraîne la fin.
        $page->set('du', '2026-11-25')->assertHasNoErrors('du')->assertSet('au', '2026-11-25');

        // Des dates forgées : illisibles ou hors des bornes, refusées et ramenées dans les bornes.
        $page->set('du', '1900-01-01')->assertHasErrors('du')->assertSet('du', PeriodeDuRapport::premierJourPermis()->toDateString());
        $page->set('au', '9999-12-31')->assertHasErrors('au')->assertSet('au', '2026-12-31');
        $page->set('du', 'n\'importe quoi')->assertHasErrors('du');

        $p = PeriodeDuRapport::lire('dates', 2026, null, null, '0001-01-01', '9999-12-31');
        $this->assertSame(['2016-01-01', '2026-12-31'], [$p->debut->toDateString(), $p->fin->toDateString()]);

        // Les raccourcis basculent en plage, depuis n'importe quelle lecture.
        $raccourci = Volt::actingAs($this->gerant)->test('pilotage.rapport');
        $raccourci->call('raccourci', 'semaine')->assertSet('periode', 'dates')->assertSet('du', '2026-11-19')->assertSet('au', '2026-11-25');
        $raccourci->call('raccourci', 'mois')->assertSet('du', '2026-11-01')->assertSet('au', '2026-11-30');
        $raccourci->call('raccourci', '30jours')->assertSet('du', '2026-10-27')->assertSet('au', '2026-11-25');
        $raccourci->call('raccourci', 'inconnu')->assertSet('du', '2026-10-27');
    }

    public function test_plus_de_boite_du_navigateur_dans_le_rapport(): void
    {
        $source = file_get_contents(base_path('Modules/Superviseur/resources/views/pilotage/rapport.blade.php'));

        $this->assertStringNotContainsString('wire:confirm', $source);
        $this->assertDoesNotMatchRegularExpression('/\b(confirm|alert|prompt)\s*\(/', $source);
        // La confirmation se fait sur la page même, en deux clics (assistants IA du 26/11).
        $this->assertStringContainsString('wire:click="demanderLeRetour"', $source, 'La page demande la confirmation avant de revenir.');
    }

    public function test_ni_tiret_long_ni_ligne_source_dans_aucun_onglet(): void
    {
        PieceRapport::query()->create([
            'entreprise_id' => $this->e->id, 'nature' => 'impot', 'statut' => 'du', 'exercice' => 2026, 'date_piece' => '2026-11-20',
            'libelle' => 'Droits simples', 'montant' => 174_861_255, 'compte' => true, 'saisie_manuelle' => true, 'empreinte' => 'x1',
        ]);

        foreach ([[], ['periode' => 'semaine', 'jour' => '2026-11-25'], ['periode' => 'mois', 'mois' => '2026-11', 'ville' => (string) $this->abidjan->id]] as $criteres) {
            foreach (['presentation', 'ca', 'recouvrement', 'charges', 'conclusion', 'commerciaux', 'precedent', 'depot', 'ia'] as $vue) {
                $page = Volt::actingAs($this->gerant)->test('pilotage.rapport')->set($criteres)->call('aller', $vue)->assertOk();
                $html = $page->html();

                $this->assertStringNotContainsString('—', $html, "Tiret long dans l'onglet {$vue}.");
                $this->assertStringNotContainsString('–', $html, "Tiret moyen dans l'onglet {$vue}.");
                $this->assertStringNotContainsString('Source :', $html, "Ligne « Source » dans l'onglet {$vue}.");
                $this->assertStringNotContainsString('Sources :', $html);
            }
        }

        $semaine = Volt::actingAs($this->gerant)->test('pilotage.rapport')->set(['periode' => 'semaine', 'jour' => '2026-11-22'])->call('aller', 'charges');
        $semaine->assertSee('Charges : semaine du jeudi 19/11/2026 au mercredi 25/11/2026')
            ->assertSee('Charges comptées par semaine')
            ->assertSee('Droits simples')
            ->assertSee('174 861 255');
    }

    public function test_les_montants_s_ecrivent_en_entier_et_exacts(): void
    {
        $rapport = RapportFinancier::pour($this->gerant, 2026, ['periode' => 'dates', 'du' => '2026-11-19', 'au' => '2026-11-19']);
        $textes = collect(AssistantDuRapport::commentaires($rapport->tout()))->flatten(1)->pluck('texte')->implode("\n");

        $this->assertStringContainsString('Le CA de la période est de 1 701 234 567,25 F sur 1 factures', $textes);
        $this->assertStringNotContainsString(' M ', $textes.' ');
        $this->assertStringNotContainsString('FCFA', $textes);
        $this->assertStringNotContainsString('—', $textes);

        Volt::actingAs($this->gerant)->test('pilotage.rapport')->set(['periode' => 'dates', 'du' => '2026-11-19', 'au' => '2026-11-19'])
            ->assertSee('1 701 234 567,25 F')
            ->assertDontSee('1 701,2 M')
            ->assertDontSee('M FCFA');
    }

    private function facture(?Site $site, string $date, int|float $montant, string $activite = 'Mécanique'): Facture
    {
        return Facture::create([
            'entreprise_id' => $this->e->id, 'site_id' => $site?->id, 'ville_id' => $site?->ville_id, 'numero' => 'FAC-'.(++$this->rang),
            'n_facture' => 'F-'.$this->rang, 'date' => $date, 'client' => 'Client '.$this->rang, 'montant' => $montant,
            'activite' => $activite,
        ]);
    }
}
