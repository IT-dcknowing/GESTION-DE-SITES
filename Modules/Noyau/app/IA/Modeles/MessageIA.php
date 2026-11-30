<?php

namespace Modules\Noyau\IA\Modeles;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Un message d'une conversation — 26/11.
 *
 * Une réponse de l'assistant naît « en cours » et avance d'une étape par requête (un appel au
 * fournisseur, puis les outils qu'il demande) : `etat` garde entre deux le fil tel que le
 * fournisseur l'attend. Terminée, elle ne garde que son texte.
 */
#[Fillable(['discussion_id', 'role', 'contenu', 'statut', 'etat', 'etapes', 'progression', 'verrou'])]
class MessageIA extends Model
{
    public const EN_COURS = 'en_cours';

    public const TERMINEE = 'terminee';

    public const ECHOUEE = 'echouee';

    protected $table = 'messages_ia';

    protected function casts(): array
    {
        return ['verrou' => 'datetime', 'etapes' => 'integer'];
    }

    public function discussion(): BelongsTo
    {
        return $this->belongsTo(DiscussionIA::class, 'discussion_id');
    }

    /** Le Markdown de l'IA devient du HTML : le HTML qu'elle aurait glissé est neutralisé (comme `ProductionIA::html`). */
    public function html(): string
    {
        return (string) Str::markdown((string) $this->contenu, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }
}
