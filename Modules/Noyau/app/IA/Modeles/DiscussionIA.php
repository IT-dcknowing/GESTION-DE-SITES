<?php

namespace Modules\Noyau\IA\Modeles;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Noyau\Commun\Concerns\AppartientAUneEntreprise;

/**
 * Une conversation d'un compte avec l'assistant d'un module — 26/11.
 *
 * Elle n'appartient qu'à son compte : `duCompte()` est la seule porte par laquelle un écran la lit,
 * et l'entreprise est filtrée en plus par la portée globale. Un identifiant venu du navigateur ne
 * suffit jamais à ouvrir la conversation d'un autre.
 */
#[Fillable(['entreprise_id', 'user_id', 'module', 'titre', 'dernier_message_le'])]
class DiscussionIA extends Model
{
    use AppartientAUneEntreprise;

    protected $table = 'discussions_ia';

    protected function casts(): array
    {
        return ['dernier_message_le' => 'datetime'];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(MessageIA::class, 'discussion_id')->orderBy('id');
    }

    /** @param  Builder<DiscussionIA>  $q */
    public function scopeDuCompte(Builder $q, User $compte, string $module): Builder
    {
        return $q->where('discussions_ia.entreprise_id', (int) $compte->entreprise_id)
            ->where('discussions_ia.user_id', $compte->id)
            ->where('discussions_ia.module', $module);
    }
}
