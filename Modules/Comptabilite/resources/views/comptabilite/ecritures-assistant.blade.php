<?php

use Illuminate\Support\Facades\DB;
use Modules\Noyau\Comptabilite\Services\AccesALaComptabilite;
use Modules\Noyau\Comptabilite\Services\PropositionsDEcrituresIA;
use Modules\Noyau\Comptabilite\Services\PropositionsDImputation;
use Modules\Noyau\IA\Services\RefusDAction;

use function Livewire\Volt\{computed, mount, protect, state};

/*
|--------------------------------------------------------------------------
| Écritures comptables : l'Assistant IA — 26/11 (« Propositions de l'IA » du 25/11, renommée)
|--------------------------------------------------------------------------
| Le chat de l'assistant comptable, et la section « Propositions IA » : les groupes d'écritures que
| l'IA a proposés (depuis ce chat ou depuis le rapport), un bouton Confirmer par groupe et « Tout
| confirmer » ; puis les imputations des charges restées « Autres » (l'IA d'imputation du 24/11).
|
| Les gestes, revérifiés dans chaque action (un bouton caché n'a jamais autorisé personne) :
| - discuter et proposer : `comptabilite.imputer_ia` ;
| - confirmer une écriture : `comptabilite.generer`, le geste qui écrit les opérations ;
| - décider d'une imputation : `comptabilite.imputer_ia`, comme avant.
| La page s'ouvre à qui a l'un ou l'autre : qui confirme n'a pas forcément à discuter.
*/

state(['refus' => []]);

mount(function () {
    $this->garder();
});

$garder = protect(function () {
    abort_unless(AccesALaComptabilite::peut(auth()->user(), 'imputer_ia') || AccesALaComptabilite::peut(auth()->user(), 'generer'), 403,
        'Ce geste comptable ne vous est pas ouvert.');
});

$entreprise = protect(fn () => (int) auth()->user()->entreprise_id);

$peutDiscuter = computed(fn () => AccesALaComptabilite::peut(auth()->user(), 'imputer_ia'));
$peutConfirmer = computed(fn () => AccesALaComptabilite::peut(auth()->user(), 'generer'));

$groupes = computed(fn () => PropositionsDEcrituresIA::enAttente(auth()->user()));
$decidees = computed(fn () => PropositionsDEcrituresIA::decidees(auth()->user(), 10));

/** Les imputations proposées en attente de décision, avec l'opération qu'elles touchent (écran du 25/11). */
$imputations = computed(fn () => PropositionsDImputation::disponible() && $this->peutDiscuter
    ? DB::table('imputations_comptables as i')
        ->join('operations_comptables as o', fn ($j) => $j->on('o.source', '=', 'i.source')->on('o.source_id', '=', 'i.source_id')->on('o.entreprise_id', '=', 'i.entreprise_id'))
        ->where('i.entreprise_id', $this->entreprise())->where('i.statut', 'proposee')->where('o.statut', '!=', 'contrepassee')
        ->orderBy('o.date_operation')->limit(50)
        ->get(['i.id', 'i.cle_compte', 'i.confiance', 'i.raison', 'o.date_operation', 'o.libelle', 'o.total_debit'])
    : collect());

$natures = computed(fn () => PropositionsDImputation::disponible() ? (new PropositionsDImputation($this->entreprise()))->natures() : []);

$oublier = protect(function () {
    unset($this->groupes, $this->decidees, $this->imputations);
});

/** Confirmer un groupe : l'opération est créée par le moteur des écritures, source « ia ». */
$confirmer = function (int $id) {
    $this->garder();
    $this->refus = [];

    try {
        PropositionsDEcrituresIA::confirmer(auth()->user(), $id);
        $this->dispatch('annonce', ton: 'succes', texte: 'Groupe n°'.$id.' confirmé : l\'opération est au journal des écritures.');
    } catch (RefusDAction $e) {
        $this->refus = ['n°'.$id.' : '.$e->getMessage()];
    }
    $this->oublier();
};

$toutConfirmer = function () {
    $this->garder();
    $bilan = PropositionsDEcrituresIA::toutConfirmer(auth()->user());
    $this->refus = $bilan['refus'];
    $this->dispatch('annonce', ton: 'succes', texte: $bilan['confirmees'].' groupe(s) confirmé(s).'.($bilan['refus'] ? ' '.count($bilan['refus']).' refusé(s), voir ci-dessous.' : ''));
    $this->oublier();
};

$rejeter = function (int $id) {
    $this->garder();
    PropositionsDEcrituresIA::rejeter(auth()->user(), $id);
    $this->oublier();
};

/** L'IA d'imputation propose une nature pour les charges restées « Autres » — elle n'écrit rien. */
$proposerParIA = function () {
    AccesALaComptabilite::exiger('imputer_ia');
    try {
        $n = (new PropositionsDImputation($this->entreprise()))->proposer();
        $this->dispatch('annonce', ton: 'succes', texte: $n.' proposition(s) de l’IA, à valider ci-dessous.');
    } catch (\Throwable $e) {
        $this->dispatch('annonce', texte: $e->getMessage());
    }
    $this->oublier();
};

/** Une personne décide ; seule une imputation validée change l'écriture. */
$decider = function (int $id, bool $valider, ?string $cle = null) {
    AccesALaComptabilite::exiger('imputer_ia');
    try {
        (new PropositionsDImputation($this->entreprise()))->decider($id, $valider, $cle ?: null, (int) auth()->id());
    } catch (\RuntimeException $e) {
        $this->dispatch('annonce', texte: $e->getMessage());
    }
    $this->oublier();
};

?>

<div>
    <x-titre-ecran titre="Écritures comptables : Assistant IA"
        sous-titre="Discutez avec l'assistant comptable : il lit le plan, les tiers, les opérations à vérifier et les pièces, et propose des écritures équilibrées. Rien n'est écrit tant qu'une personne habilitée n'a pas confirmé." />

    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
        <a href="{{ route('ecritures.index') }}" wire:navigate class="bouton bouton-secondaire">← Écritures</a>
        <a href="{{ route('ecritures.parametrage') }}" wire:navigate class="bouton bouton-secondaire">Paramétrage des comptes</a>
    </div>

    @if ($this->peutDiscuter)
        <x-carte-section titre="Conversation avec l'assistant comptable">
            <livewire:commun.assistant-ia module="ecritures" wire:key="aia-ecritures" />
        </x-carte-section>
    @endif

    <div id="propositions-ia"></div>
    <x-carte-section titre="Propositions IA : écritures à confirmer">
        @if (! PropositionsDEcrituresIA::disponible())
            <p style="margin:0; color:#B45309;">La mise à jour du serveur n'est pas encore passée (migration du 26/11).</p>
        @else
            @foreach ($this->refus as $r)
                <div style="color:#C8102E; font-weight:700; font-size:12.5px; margin-bottom:6px;">Refusé par le serveur, {{ $r }}</div>
            @endforeach

            @if ($this->groupes->isEmpty())
                <p style="font-size:12.5px; color:#6B6E76; margin:0;">Aucune écriture proposée en attente.</p>
            @else
                <div style="display:flex; gap:8px; align-items:center; margin-bottom:10px; flex-wrap:wrap;">
                    <span style="font-size:13px;"><b>{{ $this->groupes->count() }}</b> groupe(s) en attente.</span>
                    @if ($this->peutConfirmer)
                        <button type="button" class="bouton" wire:click="toutConfirmer" wire:loading.attr="disabled">Tout confirmer</button>
                    @else
                        <span style="font-size:12px; color:#6B6E76;">Confirmer demande l'habilitation « Générer les écritures ».</span>
                    @endif
                </div>

                @foreach ($this->groupes as $g)
                    <div wire:key="grp-{{ $g->id }}" style="border:1px solid #E2E0D8; border-left:5px solid #2563EB; border-radius:8px; padding:10px 12px; margin-bottom:10px; background:#fff;">
                        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:baseline;">
                            <b>Groupe n°{{ $g->id }}</b>
                            <span>{{ $g->date_operation->format('d/m/Y') }} · journal {{ $g->code_journal }}@if ($g->reference) · réf. {{ $g->reference }}@endif</span>
                            <span style="font-weight:700;">{{ $g->libelle }}</span>
                            <span style="margin-left:auto; font-variant-numeric:tabular-nums;">{{ montant_nombre($g->total) }} F</span>
                        </div>
                        @if ($g->justification)<div style="font-size:12px; color:#6B6E76; margin:4px 0;">{{ $g->justification }}</div>@endif
                        <div class="tableau-conteneur">
                            <table class="tableau">
                                <thead><tr><th>Compte</th><th>Tiers</th><th>Libellé</th><th style="text-align:right;">Débit</th><th style="text-align:right;">Crédit</th></tr></thead>
                                <tbody>
                                    @foreach ($g->lignes as $l)
                                        <tr>
                                            <td>{{ $l['compte'] }}</td><td>{{ $l['compte_tiers'] ?? '' }}</td><td>{{ $l['libelle'] }}</td>
                                            <td style="text-align:right;">{{ $l['debit'] !== '0' ? montant_nombre($l['debit']) : '' }}</td>
                                            <td style="text-align:right;">{{ $l['credit'] !== '0' ? montant_nombre($l['credit']) : '' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div style="display:flex; gap:6px; margin-top:8px;">
                            @if ($this->peutConfirmer)
                                <button type="button" class="bouton" style="padding:3px 12px;" wire:click="confirmer({{ $g->id }})" wire:loading.attr="disabled">Confirmer</button>
                            @endif
                            <button type="button" class="bouton bouton-secondaire" style="padding:3px 12px;" wire:click="rejeter({{ $g->id }})">Rejeter</button>
                            <span style="font-size:11.5px; color:#6B6E76; align-self:center;">Proposé depuis {{ $g->module === 'rapport' ? 'le rapport' : 'cette page' }} le {{ $g->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                    </div>
                @endforeach
            @endif

            @if ($this->decidees->isNotEmpty())
                <details style="margin-top:8px;"><summary style="cursor:pointer; font-size:12.5px;">Dernières décisions</summary>
                    @foreach ($this->decidees as $d)
                        <div style="font-size:12px;">n°{{ $d->id }} · {{ $d->libelle }} · {{ montant_nombre($d->total) }} F · {{ $d->statut === 'confirmee' ? 'confirmée' : 'rejetée' }} le {{ $d->decide_le?->format('d/m/Y H:i') }}</div>
                    @endforeach
                </details>
            @endif
        @endif
    </x-carte-section>

    @if ($this->peutDiscuter && PropositionsDImputation::disponible())
        <x-carte-section titre="Propositions IA : charges non classées (« Autres »)">
            <button type="button" wire:click="proposerParIA" class="bouton bouton-secondaire" style="margin-bottom:8px;">Demander des propositions à l'IA</button>
            @if ($this->imputations->isNotEmpty())
                <div class="tableau-conteneur">
                    <table class="tableau">
                        <thead><tr><th>Date</th><th>Libellé</th><th style="text-align:right;">Montant</th><th>Nature proposée</th><th>Confiance</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($this->imputations as $p)
                                <tr wire:key="prop-{{ $p->id }}" x-data="{ cle: @js($p->cle_compte) }">
                                    <td>{{ \Illuminate\Support\Carbon::parse($p->date_operation)->format('d/m/Y') }}</td>
                                    <td>{{ $p->libelle }}<div style="font-size:11.5px; color:#6B6E76;">{{ $p->raison }}</div></td>
                                    <td style="text-align:right;">{{ montant_nombre($p->total_debit) }}</td>
                                    <td><select x-model="cle" class="champ" style="width:240px;">
                                        @foreach ($this->natures as $cle => $n)<option value="{{ $cle }}">{{ $n['numero'] }} : {{ $n['libelle'] }}</option>@endforeach
                                    </select></td>
                                    <td>{{ $p->confiance }} %</td>
                                    <td style="white-space:nowrap;">
                                        <button type="button" class="bouton" style="padding:2px 8px; font-size:12px;" x-on:click="$wire.decider({{ $p->id }}, true, cle)">Valider</button>
                                        <button type="button" class="bouton bouton-secondaire" style="padding:2px 8px; font-size:12px;" wire:click="decider({{ $p->id }}, false)">Rejeter</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p style="font-size:12.5px; color:#6B6E76; margin:0;">Aucune proposition d'imputation en attente.</p>
            @endif
        </x-carte-section>
    @endif
</div>
