<?php

use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Noyau\Mcp\Modeles\JetonMcp;
use Modules\Noyau\Mcp\Support\ConnecteurMcp;

use function Livewire\Volt\{computed, mount, protect, state};

/*
|--------------------------------------------------------------------------
| Liaison MCP — brancher Claude sur l'application — 30/11
|--------------------------------------------------------------------------
| « Une page où le compte voit l'adresse exacte du serveur, génère son jeton personnel (affiché une
| fois, avec un bouton copier), le révoque, et lit un mode d'emploi pas à pas pour Claude Code,
| Claude Desktop et claude.ai. »
|
| Ouverte à qui a `mcp.utiliser` (le gérant au départ). Le jeton ne se crée que si le connecteur est
| activé pour l'entreprise : la page le dit au lieu de donner un jeton que le serveur refuserait.
|
| **Le secret n'est montré qu'une fois.** Il vit dans l'état du composant, le temps de l'afficher :
| ni la base (empreinte seule), ni la session, ni le journal ne l'ont. Recharger la page le perd ;
| c'est voulu. Toute autre action l'efface aussitôt de l'écran.
*/

state([
    'nom' => 'Claude Code',
    'duree' => 90,
    'jetonClair' => null,
    'jetonNom' => null,
]);

mount(function () {
    abort_unless(HabilitationsDActions::accorde(auth()->user(), 'mcp', 'utiliser'), 403);
});

$garder = protect(function () {
    abort_unless(HabilitationsDActions::accorde(auth()->user(), 'mcp', 'utiliser'), 403);
});

$disponible = computed(fn () => ConnecteurMcp::disponible());
$refus = computed(fn () => ConnecteurMcp::refus(auth()->user()));
$oauth = computed(fn () => ConnecteurMcp::oauthDisponible());

$jetons = computed(fn () => $this->disponible
    ? JetonMcp::query()->where('user_id', auth()->id())->orderByRaw('revoque_le is not null')->latest('id')->limit(30)->get()
    : collect());

$connexions = computed(fn () => $this->disponible && auth()->user()->entreprise_id
    ? ConnecteurMcp::connexionsOAuth((int) auth()->user()->entreprise_id, (int) auth()->id())
    : collect());

$generer = function () {
    $this->garder();
    $this->jetonClair = null;

    $this->validate([
        'nom' => ['required', 'string', 'max:100'],
        'duree' => ['required', 'integer', 'in:'.implode(',', array_keys(ConnecteurMcp::DUREES))],
    ], ['nom.required' => 'Donnez un nom au jeton (le poste ou le logiciel qui s\'en servira).']);

    // Revérifié ici : un connecteur fermé entre l'ouverture de la page et le clic ne donne rien.
    if (($motif = ConnecteurMcp::refus(auth()->user())) !== null) {
        $this->addError('nom', $motif);

        return;
    }

    [$jeton, $clair] = ConnecteurMcp::generer(auth()->user(), (string) $this->nom, (int) $this->duree);

    $this->jetonClair = $clair;
    $this->jetonNom = $jeton->nom;
    unset($this->jetons);
};

$masquer = function () {
    $this->jetonClair = null;
    $this->jetonNom = null;
};

$revoquer = function (int $id) {
    $this->garder();
    $this->jetonClair = null;

    // Les siens seulement : la portée d'entreprise du modèle, plus le compte.
    $jeton = JetonMcp::query()->where('user_id', auth()->id())->findOrFail($id);
    ConnecteurMcp::revoquer($jeton, auth()->user());
    unset($this->jetons);
};

$revoquerOAuth = function (string $client) {
    $this->garder();
    $this->jetonClair = null;

    ConnecteurMcp::revoquerOAuth((int) auth()->id(), mb_substr($client, 0, 64), auth()->user());
    unset($this->connexions);
};

?>

<div class="liaison-mcp">
    <style>
        .liaison-mcp .lm-grille { display: grid; gap: 14px; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
        @media (max-width: 900px) { .liaison-mcp .lm-grille { grid-template-columns: minmax(0, 1fr); } }
        .liaison-mcp .lm-adresse { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .liaison-mcp code, .liaison-mcp pre { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12.5px; }
        .liaison-mcp .lm-code { background: #F4F3EF; border: 1px solid #E2E0D8; border-radius: 6px; padding: 8px 10px; word-break: break-all; flex: 1; min-width: 220px; }
        .liaison-mcp pre { background: #191B20; color: #F4F3EF; border-radius: 6px; padding: 10px 12px; overflow-x: auto; white-space: pre; margin: 6px 0 10px; }
        .liaison-mcp .lm-secret { border: 2px solid #15803D; background: #F0FDF4; border-radius: 8px; padding: 12px; margin-bottom: 14px; }
        .liaison-mcp ol { margin: 6px 0 10px; padding-left: 20px; font-size: 13.5px; line-height: 1.6; }
        .liaison-mcp .lm-aide { margin: 0 0 8px; color: #6B7280; font-size: 12.5px; line-height: 1.5; }
        .liaison-mcp h3 { margin: 0 0 8px; font-size: 15px; }
        .liaison-mcp .lm-pastille { display: inline-block; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 10px; }
        .liaison-mcp .lm-pastille.ok { background: #DCFCE7; color: #15803D; }
        .liaison-mcp .lm-pastille.non { background: #F3F4F6; color: #6B7280; }
    </style>

    <x-titre-ecran titre="Liaison MCP"
        sous-titre="Brancher Claude (Claude Code, Claude Desktop, claude.ai) sur l'application : il lira, avec votre compte et dans votre périmètre, ce que vous lisez déjà. Rien n'est modifié." />

    @unless ($this->disponible)
        <div class="carte" style="border-left:3px solid #B45309;margin-bottom:14px;">
            La mise à jour du serveur n'est pas encore passée (migration du 30/11) : le connecteur n'est pas disponible.
        </div>
    @endunless

    @if ($this->disponible && $this->refus)
        <div class="carte" style="border-left:3px solid #B45309;margin-bottom:14px;">{{ $this->refus }}</div>
    @endif

    {{-- L'adresse exacte, celle qu'on colle dans chaque client. --}}
    <div class="carte" style="margin-bottom:14px;">
        <h3>Adresse du serveur</h3>
        <div class="lm-adresse">
            <code class="lm-code" id="lm-adresse">{{ ConnecteurMcp::adresse() }}</code>
            <button type="button" class="bouton bouton-secondaire" data-copier="lm-adresse">Copier</button>
        </div>
        <p class="lm-aide" style="margin-top:8px;">
            Transport « HTTP » (Streamable HTTP). Authentification : jeton personnel (Claude Code, Claude Desktop)
            @if ($this->oauth) ou OAuth (claude.ai, connecteur personnalisé) @else ; l'OAuth pour claude.ai n'est pas encore servi par ce serveur @endif.
        </p>
    </div>

    @if ($jetonClair)
        <div class="lm-secret" wire:key="secret">
            <strong>Votre jeton « {{ $jetonNom }} » — copiez-le maintenant : il ne sera plus jamais affiché.</strong>
            <div class="lm-adresse" style="margin-top:8px;">
                <code class="lm-code" id="lm-jeton">{{ $jetonClair }}</code>
                <button type="button" class="bouton" data-copier="lm-jeton">Copier</button>
            </div>
            <p class="lm-aide" style="margin-top:8px;">Gardez-le comme un mot de passe. Perdu, il se révoque et se refait. Commande prête pour Claude Code :</p>
            <pre>claude mcp add --transport http gestion-de-sites {{ ConnecteurMcp::adresse() }} --header "Authorization: Bearer {{ $jetonClair }}"</pre>
            <button type="button" class="bouton bouton-secondaire" wire:click="masquer">J'ai copié le jeton, le masquer</button>
        </div>
    @endif

    <div class="lm-grille" style="margin-bottom:14px;">
        <div class="carte">
            <h3>Créer un jeton personnel</h3>
            <p class="lm-aide">Un jeton par poste ou par logiciel : on révoque l'un sans couper les autres.</p>
            <form wire:submit="generer" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
                <div style="flex:1;min-width:180px;">
                    <label class="champ-libelle" for="lm-nom">Nom</label>
                    <input id="lm-nom" type="text" class="champ" wire:model="nom" maxlength="100" placeholder="Claude Code — portable">
                </div>
                <div>
                    <label class="champ-libelle" for="lm-duree">Validité</label>
                    <select id="lm-duree" class="champ" style="width:auto" wire:model="duree">
                        @foreach (ConnecteurMcp::DUREES as $jours => $libelle)
                            <option value="{{ $jours }}">{{ $libelle }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="bouton" @disabled(! $this->disponible || $this->refus)>Générer le jeton</button>
            </form>
            @error('nom') <p style="margin:8px 0 0;color:#B91C1C;font-size:13px;">{{ $message }}</p> @enderror
            @error('duree') <p style="margin:8px 0 0;color:#B91C1C;font-size:13px;">{{ $message }}</p> @enderror
        </div>

        <div class="carte">
            <h3>Mes jetons</h3>
            @forelse ($this->jetons as $jeton)
                <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;padding:6px 0;border-bottom:1px solid #F0EFEA;flex-wrap:wrap;" wire:key="jeton-{{ $jeton->id }}">
                    <div style="font-size:13px;min-width:0;">
                        <b>{{ $jeton->nom }}</b> <code>{{ $jeton->prefixe }}…</code>
                        @if ($jeton->estActif()) <span class="lm-pastille ok">Actif</span> @else <span class="lm-pastille non">{{ $jeton->revoque_le ? 'Révoqué' : 'Expiré' }}</span> @endif
                        <div style="font-size:11.5px;color:#6B7280;">
                            créé le {{ $jeton->created_at?->format('d/m/Y') }}
                            · {{ $jeton->expire_le ? 'expire le '.$jeton->expire_le->format('d/m/Y') : 'sans expiration' }}
                            · {{ $jeton->derniere_utilisation_le ? 'dernier appel le '.$jeton->derniere_utilisation_le->format('d/m/Y à H:i') : 'jamais utilisé' }}
                        </div>
                    </div>
                    @if ($jeton->estActif())
                        <form wire:submit="revoquer({{ $jeton->id }})">
                            <button type="submit" class="bouton bouton-secondaire" style="padding:4px 10px;font-size:12px;"
                                data-confirmer="Révoquer le jeton « {{ $jeton->nom }} » ?"
                                data-confirmer-detail="Le logiciel qui s'en sert perdra l'accès aussitôt. Cela ne se défait pas : il faudra créer un nouveau jeton."
                                data-confirmer-ton="alerte">Révoquer</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="lm-aide">Aucun jeton.</p>
            @endforelse

            @if ($this->connexions->isNotEmpty())
                <h3 style="margin-top:14px;">Connexions OAuth (claude.ai)</h3>
                @foreach ($this->connexions as $c)
                    <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;padding:6px 0;flex-wrap:wrap;" wire:key="oauth-{{ $c->client_id }}">
                        <div style="font-size:13px;"><b>{{ $c->client }}</b>
                            <div style="font-size:11.5px;color:#6B7280;">autorisé le {{ \Illuminate\Support\Carbon::parse($c->depuis)->format('d/m/Y') }} · dernier jeton le {{ \Illuminate\Support\Carbon::parse($c->dernier)->format('d/m/Y à H:i') }}</div>
                        </div>
                        <form wire:submit="revoquerOAuth('{{ $c->client_id }}')">
                            <button type="submit" class="bouton bouton-secondaire" style="padding:4px 10px;font-size:12px;"
                                data-confirmer="Retirer l'autorisation donnée à « {{ $c->client }} » ?" data-confirmer-ton="alerte">Retirer</button>
                        </form>
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    {{-- Le mode d'emploi, client par client. --}}
    <div class="carte" style="margin-bottom:14px;">
        <h3>Claude Code (terminal)</h3>
        <ol>
            <li>Générez un jeton ci-dessus et copiez-le.</li>
            <li>Dans un terminal, lancez (une seule ligne ; <code>--scope user</code> le garde pour tous vos projets) :</li>
        </ol>
        <pre>claude mcp add --transport http --scope user gestion-de-sites {{ ConnecteurMcp::adresse() }} --header "Authorization: Bearer VOTRE_JETON"</pre>
        <ol start="3">
            <li>Ouvrez Claude Code et tapez <code>/mcp</code> : « gestion-de-sites » doit paraître « connected », avec ses outils.</li>
            <li>Demandez par exemple : « Quel est le chiffre d'affaires de la semaine, par ville ? »</li>
        </ol>
        <p class="lm-aide">Pour le retirer : <code>claude mcp remove gestion-de-sites</code>, puis révoquez le jeton ici.</p>
    </div>

    <div class="carte" style="margin-bottom:14px;">
        <h3>Claude Desktop</h3>
        <p class="lm-aide">
            @if ($this->oauth)
                Le plus simple : <b>Paramètres › Connecteurs › Ajouter un connecteur personnalisé</b>, comme sur claude.ai ci-dessous
                (les connecteurs ajoutés sur claude.ai paraissent aussi dans Claude Desktop). Sinon, avec un jeton :
            @else
                Avec un jeton personnel, par le pont <code>mcp-remote</code> (il faut Node.js sur le poste) :
            @endif
        </p>
        <ol>
            <li>Claude Desktop › <b>Paramètres › Développeur › Modifier la configuration</b> : le fichier <code>claude_desktop_config.json</code> s'ouvre.</li>
            <li>Ajoutez le serveur (en remplaçant VOTRE_JETON ; gardez le mot <code>Bearer</code> et l'espace) :</li>
        </ol>
        <pre>{
  "mcpServers": {
    "gestion-de-sites": {
      "command": "npx",
      "args": ["-y", "mcp-remote", "{{ ConnecteurMcp::adresse() }}", "--header", "Authorization:${AUTH_HEADER}"],
      "env": { "AUTH_HEADER": "Bearer VOTRE_JETON" }
    }
  }
}</pre>
        <ol start="3">
            <li>Enregistrez, quittez complètement Claude Desktop et rouvrez-le : « gestion-de-sites » paraît dans le menu des outils de la conversation.</li>
        </ol>
    </div>

    <div class="carte">
        <h3>claude.ai (navigateur)</h3>
        @if ($this->oauth)
            <ol>
                <li>Sur claude.ai : <b>Paramètres › Connecteurs › Ajouter un connecteur personnalisé</b>.</li>
                <li>Nom : <code>GESTION-DE-SITES</code> ; URL : <code>{{ ConnecteurMcp::adresse() }}</code> ; puis <b>Ajouter</b>. Rien à mettre dans les paramètres avancés.</li>
                <li>Cliquez <b>Se connecter</b> : la page de connexion de l'application s'ouvre ; connectez-vous avec <b>votre</b> compte, puis <b>Autoriser</b>.</li>
                <li>Dans une conversation, activez « GESTION-DE-SITES » dans le menu des outils, et posez votre question.</li>
            </ol>
            <p class="lm-aide">Sur un abonnement Team ou Enterprise, c'est le propriétaire de l'organisation qui ajoute le connecteur dans les réglages d'administration ; chacun s'y connecte ensuite avec son compte.</p>
        @else
            <p class="lm-aide">claude.ai passe par OAuth, que ce serveur ne sert pas encore : l'administrateur doit poser les clés de Passport (<code>php artisan passport:keys</code>, voir docs/MCP.md). En attendant, utilisez Claude Code ou Claude Desktop avec un jeton.</p>
        @endif
    </div>

    {{-- Copier sans dialogue : le texte de l'élément désigné, et le bouton dit « Copié ». Sans script, le
         texte reste sélectionnable à la main. --}}
    <script>
        // Une seule fois par onglet : la page revient par wire:navigate, et chaque retour rejouerait ce script.
        if (! window.liaisonMcpCopier) {
        window.liaisonMcpCopier = true;
        document.addEventListener('click', function (e) {
            var bouton = e.target.closest('.liaison-mcp [data-copier]');
            if (! bouton) { return; }
            var cible = document.getElementById(bouton.getAttribute('data-copier'));
            if (! cible || ! navigator.clipboard) { return; }
            navigator.clipboard.writeText(cible.textContent.trim()).then(function () {
                var avant = bouton.textContent;
                bouton.textContent = 'Copié';
                setTimeout(function () { bouton.textContent = avant; }, 1500);
            });
        });
        }
    </script>
</div>
