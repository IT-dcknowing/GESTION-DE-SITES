<?php

use Modules\Noyau\IA\Modeles\MessageIA;
use Modules\Noyau\IA\Services\AgentsIA;
use Modules\Noyau\IA\Services\MoteurDeConversation;
use Modules\Noyau\IA\Services\RefusDeLAssistant;

use function Livewire\Volt\{computed, mount, protect, state};

/*
|--------------------------------------------------------------------------
| Le chat d'un assistant — 26/11, commun au Rapport, aux Écritures et au module Assistant
|--------------------------------------------------------------------------
| « Une interface comme celle de Claude : on chatte, on retrouve les anciennes conversations pour
| les continuer ; dès qu'on envoie, c'est fluide. » À gauche ses conversations (reprendre, renommer,
| supprimer), au centre le fil, en bas la saisie (Entrée envoie, Maj+Entrée va à la ligne).
|
| Le fluide (voir `MoteurDeConversation`) : le message s'affiche dans le navigateur avant même que
| le serveur l'ait reçu ; `envoyer` l'écrit et rend la main ; puis l'écran appelle `avancer` tant que
| la réponse n'est pas complète — une étape courte par requête, la progression affichée entre deux.
|
| Le module et son contexte sont posés par la page qui pose le composant, et verrouillés : le
| navigateur ne les réécrit pas. Chaque action relit la conversation **du compte** et revérifie le
| droit de discuter (`AgentIA::peutDiscuter`) : un bouton caché n'a jamais autorisé personne.
*/

state(['module' => ''])->locked();
state(['contexte' => []])->locked();
state(['discussionId' => null, 'aSupprimer' => null, 'erreur' => '']);

mount(function () {
    abort_unless(AgentsIA::existe($this->module), 404);
});

$moteur = protect(fn () => new MoteurDeConversation(AgentsIA::pour($this->module, auth()->user(), (array) $this->contexte)));

$disponible = computed(fn () => MoteurDeConversation::disponible());
$peut = computed(fn () => $this->disponible && $this->moteur()->agent()->peutDiscuter());
$iaPrete = computed(fn () => $this->peut && $this->moteur()->iaDisponible());
$discussions = computed(fn () => $this->peut ? $this->moteur()->discussions() : collect());
$courante = computed(fn () => $this->peut && $this->discussionId ? $this->moteur()->discussions()->firstWhere('id', (int) $this->discussionId) : null);
$messages = computed(fn () => $this->courante ? $this->courante->messages()->get() : collect());
$enCours = computed(fn () => $this->messages->firstWhere('statut', MessageIA::EN_COURS)?->id);
$libelle = computed(fn () => AgentsIA::pour($this->module, auth()->user(), (array) $this->contexte)->libelle());
$suggestions = computed(fn () => $this->peut ? $this->moteur()->agent()->suggestions() : []);

/** Reprend une conversation ; rend la réponse restée en cours, que l'écran fera avancer. */
$ouvrir = function (int $id): ?int {
    $this->discussionId = $this->moteur()->discussion($id)->id;
    $this->aSupprimer = null;
    $this->erreur = '';

    return $this->enCours;
};

$nouvelle = function () {
    $this->discussionId = null;
    $this->aSupprimer = null;
    $this->erreur = '';
};

/** Écrit le message et une réponse « en cours » ; rend son identifiant, ou null si refusé. */
$envoyer = function (string $texte): ?int {
    $this->erreur = '';

    try {
        $reponse = $this->moteur()->envoyer($this->discussionId ? (int) $this->discussionId : null, $texte);
    } catch (RefusDeLAssistant $e) {
        $this->erreur = $e->getMessage();

        return null;
    }

    $this->discussionId = $reponse->discussion_id;

    return $reponse->id;
};

/** Une étape de la réponse ; vrai s'il en reste une. */
$avancer = function (int $messageId): bool {
    return $this->moteur()->avancer($messageId)->statut === MessageIA::EN_COURS;
};

$renommer = function (int $id, string $titre) {
    try {
        $this->moteur()->renommer($id, $titre);
    } catch (RefusDeLAssistant $e) {
        $this->erreur = $e->getMessage();
    }
};

/** Pas de dialogue du navigateur (règle 6) : un premier clic demande, le second supprime. */
$demanderLaSuppression = function (int $id) {
    $this->moteur()->discussion($id);
    $this->aSupprimer = $id;
};

$supprimer = function (int $id) {
    if ((int) $this->aSupprimer !== $id) {
        return;
    }

    $this->moteur()->supprimer($id);
    $this->aSupprimer = null;
    $this->discussionId = (int) $this->discussionId === $id ? null : $this->discussionId;
};

?>

<div class="aia" x-data="{
        texte: '',
        attente: '',
        occupe: false,
        bas() { this.$nextTick(() => { const f = this.$refs.fil; if (f) { f.scrollTop = f.scrollHeight; } }); },
        async envoyer(t) {
            t = (t ?? this.texte).trim();
            if (t === '' || this.occupe) { return; }
            this.attente = t; this.texte = ''; this.occupe = true; this.bas();
            try {
                const id = await $wire.envoyer(t);
                this.attente = '';
                if (id) { await this.suivre(id); }
            } finally { this.occupe = false; this.attente = ''; this.bas(); }
        },
        async suivre(id) {
            this.occupe = true;
            try {
                for (let n = 0; n < 12; n++) { this.bas(); if (! await $wire.avancer(id)) { break; } }
            } finally { this.occupe = false; this.bas(); }
        },
        async ouvrir(id) { const p = await $wire.ouvrir(id); this.bas(); if (p) { await this.suivre(p); } },
    }" x-init="bas(); @if ($this->enCours) suivre({{ (int) $this->enCours }}); @endif">
<style>
.aia{display:grid;grid-template-columns:250px minmax(0,1fr);gap:12px;align-items:stretch;min-height:520px}
@media (max-width:820px){.aia{grid-template-columns:1fr}}
.aia-liste{background:#fff;border:1px solid #E2E0D8;border-radius:8px;padding:8px;display:flex;flex-direction:column;gap:4px;max-height:640px;overflow:auto}
.aia-liste .aia-nouv{padding:8px 10px;border-radius:6px;border:1px solid #C8102E;background:#C8102E;color:#fff;font-weight:800;font-size:13px;cursor:pointer;margin-bottom:6px}
.aia-conv{display:flex;gap:4px;align-items:center;border-radius:6px;padding:6px 8px;cursor:pointer;font-size:12.5px}
.aia-conv:hover{background:#F4F3EF}.aia-conv.actif{background:#FDECEE}
.aia-conv .t{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:700;color:#191B20}
.aia-conv .d{font-size:10.5px;color:#6B6F78;display:block;font-weight:400}
.aia-conv button{border:0;background:none;color:#6B6F78;cursor:pointer;font-size:12px;padding:2px 4px}
.aia-centre{display:flex;flex-direction:column;background:#fff;border:1px solid #E2E0D8;border-radius:8px;min-width:0}
.aia-fil{flex:1;overflow:auto;padding:14px;max-height:600px;min-height:340px}
.aia-msg{max-width:86%;padding:9px 13px;border-radius:12px;margin:8px 0;font-size:13.5px;line-height:1.55;overflow-wrap:anywhere}
.aia-msg.user{margin-left:auto;background:#FDECEE;border:1px solid #F3C5CB;white-space:pre-wrap}
.aia-msg.assistant{background:#F4F3EF;border:1px solid #E2E0D8}
.aia-msg.echouee{border-color:#F3C5CB;color:#8A1020}
.aia-msg table{border-collapse:collapse;margin:6px 0;font-size:12.5px}.aia-msg th{background:#191B20;color:#fff;padding:4px 8px}.aia-msg td{border:1px solid #D4D1C7;padding:4px 8px}
.aia-msg p{margin:4px 0}.aia-msg h1,.aia-msg h2,.aia-msg h3{font-size:14.5px;margin:10px 0 4px}
.aia-pense{color:#6B6F78;font-style:italic}
.aia-pense::after{content:'';display:inline-block;width:1.2em;text-align:left;animation:aia-points 1.2s steps(4,end) infinite}
@keyframes aia-points{0%{content:''}25%{content:'.'}50%{content:'..'}75%{content:'...'}}
.aia-sugg{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.aia-sugg button{border:1px solid #D4D1C7;background:#fff;border-radius:16px;padding:6px 12px;font-size:12.5px;cursor:pointer;text-align:left}
.aia-sugg button:hover{border-color:#C8102E;color:#C8102E}
.aia-saisie{border-top:1px solid #E2E0D8;padding:10px;display:flex;gap:8px;align-items:flex-end}
.aia-saisie textarea{flex:1;resize:vertical;min-height:44px;max-height:220px;padding:9px 11px;border:1px solid #D4D1C7;border-radius:8px;font:inherit;font-size:13.5px}
.aia-saisie button{padding:10px 16px;font-weight:800;font-size:13px;border:1px solid #C8102E;background:#C8102E;color:#fff;border-radius:8px;cursor:pointer}
.aia-saisie button:disabled{opacity:.5;cursor:default}
.aia-aide{color:#6B6F78;font-size:11.5px;padding:0 12px 8px}
.aia-erreur{color:#C8102E;font-weight:700;font-size:12.5px;padding:6px 12px}
</style>

@if (! $this->disponible)
    <div style="grid-column:1/-1;" class="aia-erreur">La mise à jour du serveur n'est pas encore passée (migration du 26/11) : lancez <code>php artisan app:deployer</code>.</div>
@elseif (! $this->peut)
    <div style="grid-column:1/-1;" class="aia-erreur">Cet assistant ne vous est pas ouvert.</div>
@else
    {{-- Les conversations du compte, les plus récentes d'abord. --}}
    <nav class="aia-liste" aria-label="Vos conversations">
        <button type="button" class="aia-nouv" wire:click="nouvelle">+ Nouvelle conversation</button>
        @forelse ($this->discussions as $d)
            <div class="aia-conv {{ (int) $this->discussionId === $d->id ? 'actif' : '' }}" wire:key="aia-d-{{ $d->id }}" x-data="{ edite: false, titre: @js($d->titre ?? '') }">
                @if ((int) $this->aSupprimer === $d->id)
                    <span class="t" style="color:#C8102E;">Supprimer ?</span>
                    <button type="button" wire:click="supprimer({{ $d->id }})" style="color:#C8102E;font-weight:800;">Oui</button>
                    <button type="button" wire:click="$set('aSupprimer', null)">Non</button>
                @else
                    <template x-if="edite">
                        <form style="display:flex;gap:4px;flex:1" x-on:submit.prevent="$wire.renommer({{ $d->id }}, titre); edite = false">
                            <input type="text" x-model="titre" maxlength="200" style="flex:1;min-width:0;font-size:12px;padding:3px 6px;border:1px solid #D4D1C7;border-radius:4px">
                            <button type="submit" title="Enregistrer le titre">✓</button>
                        </form>
                    </template>
                    <span class="t" x-show="! edite" x-on:click="ouvrir({{ $d->id }})" title="{{ $d->titre }}">
                        {{ $d->titre ?: 'Conversation' }}
                        <span class="d">{{ ($d->dernier_message_le ?? $d->created_at)?->format('d/m/Y H:i') }}</span>
                    </span>
                    <button type="button" x-show="! edite" x-on:click="edite = true" title="Renommer" aria-label="Renommer">✎</button>
                    <button type="button" x-show="! edite" wire:click="demanderLaSuppression({{ $d->id }})" title="Supprimer" aria-label="Supprimer">✕</button>
                @endif
            </div>
        @empty
            <div style="color:#6B6F78;font-size:12px;padding:6px;">Aucune conversation pour l'instant.</div>
        @endforelse
    </nav>

    <section class="aia-centre">
        <div class="aia-fil" x-ref="fil">
            @if ($this->messages->isEmpty())
                <div style="color:#6B6F78;font-size:13px;" x-show="attente === ''">
                    <div style="font-weight:800;color:#191B20;font-size:14px;margin-bottom:4px;">{{ $this->libelle }}</div>
                    Posez une question, ou partez d'une de ces analyses :
                    <div class="aia-sugg">
                        @foreach ($this->suggestions as $s)
                            <button type="button" x-on:click="envoyer(@js($s))" :disabled="occupe">{{ $s }}</button>
                        @endforeach
                    </div>
                </div>
            @endif

            @foreach ($this->messages as $m)
                <div wire:key="aia-m-{{ $m->id }}" class="aia-msg {{ $m->role }} {{ $m->statut === MessageIA::ECHOUEE ? 'echouee' : '' }}">
                    @if ($m->role === 'user')
                        {{ $m->contenu }}
                    @elseif ($m->statut === MessageIA::EN_COURS)
                        <span class="aia-pense">{{ $m->progression ?: 'L\'IA réfléchit…' }}</span>
                    @else
                        {!! $m->html() !!}
                    @endif
                </div>
            @endforeach

            {{-- Le message part dans le navigateur avant que le serveur ne l'ait reçu. --}}
            <template x-if="attente !== ''">
                <div>
                    <div class="aia-msg user" x-text="attente"></div>
                    <div class="aia-msg assistant"><span class="aia-pense">L'IA réfléchit…</span></div>
                </div>
            </template>

        </div>

        @if ($this->erreur !== '')<div class="aia-erreur">{{ $this->erreur }}</div>@endif
        @if (! $this->iaPrete)
            <div class="aia-erreur">L'IA de ce module n'est pas configurée : le Super admin doit renseigner une clé et affecter un fournisseur (Super admin › IA).</div>
        @endif

        <form class="aia-saisie" x-on:submit.prevent="envoyer()">
            <textarea x-model="texte" rows="2" placeholder="Votre message… (Entrée pour envoyer, Maj+Entrée pour aller à la ligne)"
                x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); envoyer(); }" aria-label="Votre message"></textarea>
            <button type="submit" :disabled="occupe || texte.trim() === ''" @disabled(! $this->iaPrete)>Envoyer</button>
        </form>
        <div class="aia-aide">Ce que l'assistant lit est envoyé au fournisseur d'IA affecté par le Super admin. Il ne lit que ce que vos habilitations et votre périmètre vous ouvrent ; ce qu'il propose de faire attend votre confirmation.</div>
    </section>
@endif
</div>
