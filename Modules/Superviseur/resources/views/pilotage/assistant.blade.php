<?php

use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Noyau\IA\Services\ActionsConfirmables;

use function Livewire\Volt\{computed, mount};

/*
|--------------------------------------------------------------------------
| Le module Assistant — 26/11
|--------------------------------------------------------------------------
| « Une IA qui agit dans l'application comme l'utilisateur. » Le chat commun (module `assistant`) :
| il lit dans le périmètre du compte et propose des gestes précis — chacun affiché avant → après,
| exécuté seulement au clic « Confirmer », par le service de l'écran concerné et sous l'habilitation
| que cet écran demanderait. Ouvrir la page : `assistant.utiliser` ; proposer des gestes :
| `assistant.agir` en plus.
*/

mount(function () {
    abort_unless(HabilitationsDActions::accorde(auth()->user(), 'assistant', 'utiliser'), 403);
});

$gestes = computed(fn () => collect(ActionsConfirmables::outils('assistant', auth()->user()))->pluck('name')
    ->map(fn ($n) => [
        'supprimer_piece_importee' => 'supprimer une pièce fournisseur importée',
        'relier_prospection_devis' => 'relier une prospection à son devis',
        'modifier_objectif' => 'mettre à jour un objectif mensuel',
        'corriger_client' => 'corriger ou fusionner un client du recouvrement',
        'enregistrer_tva_lue' => 'recopier la TVA lue sur une facture',
    ][$n] ?? $n)->all());

?>

<div>
    <x-titre-ecran titre="Assistant"
        sous-titre="Posez vos questions sur l'activité : l'assistant lit les données de votre périmètre. Il peut aussi préparer des gestes dans l'application ; aucun ne s'exécute sans votre confirmation." />

    <div class="carte" style="margin-bottom:12px; font-size:12.5px;">
        @if ($this->gestes !== [])
            Gestes que l'assistant peut vous proposer, selon vos habilitations : {{ implode(' ; ', $this->gestes) }}. Chacun s'affiche avant → après, puis attend « Confirmer ».
        @else
            L'assistant lit et analyse ; il ne propose aucun geste à ce compte (habilitation « agir » non accordée, ou habilitations des écrans concernés absentes).
        @endif
    </div>

    <livewire:commun.assistant-ia module="assistant" wire:key="aia-assistant" />
</div>
