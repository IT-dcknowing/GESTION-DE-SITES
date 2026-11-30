@php
    $refus = \Modules\Noyau\Mcp\Support\ConnecteurMcp::refus($user);
    $retour = request()->query('redirect_uri', $client->redirect_uris[0] ?? null);
@endphp

{{-- L'écran « Autoriser » du connecteur MCP — 30/11.

     claude.ai (Paramètres › Connecteurs › connecteur personnalisé) ouvre cette page après la
     connexion : la personne y accepte que Claude lise l'application **avec son propre compte**. On
     dit tout de suite si ce compte pourra s'en servir : autoriser un compte sans l'habilitation
     donnerait un jeton que le serveur refuserait à chaque appel, sans que personne comprenne
     pourquoi. Deux vrais formulaires, sans script : Passport vérifie le jeton de la session
     (`auth_token`) et retrouve la demande qu'il y a rangée. --}}

<x-coquille-auth :entreprise="$user->entreprise" titre="Autoriser Claude"
    sous-titre="Une application demande à lire GESTION-DE-SITES avec votre compte.">

    <div class="carte" style="margin-bottom:14px;">
        <p style="margin:0 0 6px;font-size:14px;"><b>{{ $client->name }}</b> pourra, au nom de <b>{{ $user->name }}</b> ({{ $user->email }}) :</p>
        <ul style="margin:0;padding-left:18px;font-size:13.5px;line-height:1.6;">
            <li>lire le rapport, le chiffre d'affaires, les impayés, les charges, les devis et les écritures comptables
                <b>que votre compte lit déjà</b>, dans votre périmètre ;</li>
            <li>rien modifier : le connecteur est en lecture seule.</li>
        </ul>
        @if ($retour)
            <p style="margin:8px 0 0;font-size:12px;color:var(--th-gris,#6B6E76);word-break:break-all;">Vous reviendrez ensuite sur {{ $retour }}</p>
        @endif
    </div>

    @if ($refus !== null)
        <div class="encart encart-alerte" style="margin-bottom:14px;">
            Ce compte ne pourra pas encore se servir du connecteur : {{ $refus }}
        </div>
    @endif

    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <form method="POST" action="{{ route('passport.authorizations.deny') }}" style="flex:1;min-width:140px;">
            @csrf
            @method('DELETE')
            <input type="hidden" name="state" value="">
            <input type="hidden" name="client_id" value="{{ $client->id }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button type="submit" class="bouton bouton-secondaire" style="width:100%;justify-content:center;padding:12px;">Refuser</button>
        </form>

        @if ($refus === null)
            <form method="POST" action="{{ route('passport.authorizations.approve') }}" style="flex:1;min-width:140px;">
                @csrf
                <input type="hidden" name="state" value="">
                <input type="hidden" name="client_id" value="{{ $client->id }}">
                <input type="hidden" name="auth_token" value="{{ $authToken }}">
                <button type="submit" class="bouton bouton-sombre" style="width:100%;justify-content:center;padding:12px;">Autoriser</button>
            </form>
        @endif
    </div>

    <p style="text-align:center;font-size:12.5px;color:var(--th-gris,#6B6E76);margin:18px 0 0;">
        Une autorisation se retire à tout moment depuis la page Liaison MCP, ou par le Super admin.
    </p>
</x-coquille-auth>
