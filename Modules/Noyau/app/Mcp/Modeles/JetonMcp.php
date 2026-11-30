<?php

namespace Modules\Noyau\Mcp\Modeles;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Noyau\Commun\Concerns\AppartientAUneEntreprise;

/**
 * Un jeton personnel du connecteur MCP — 30/11.
 *
 * Il ne porte que l'**empreinte** du secret (SHA-256) et ses premiers caractères. Le secret lui-même
 * n'existe qu'une fois, dans la réponse qui le crée ; ni la base, ni le journal, ni la session ne
 * l'ont jamais eu. Voir `ConnecteurMcp::generer()`.
 */
class JetonMcp extends Model
{
    use AppartientAUneEntreprise;

    protected $table = 'jetons_mcp';

    protected $guarded = ['id'];

    // L'empreinte ne sert qu'à retrouver le jeton : elle ne sort jamais dans un tableau ni un JSON.
    protected $hidden = ['empreinte'];

    protected $casts = [
        'derniere_utilisation_le' => 'datetime',
        'expire_le' => 'datetime',
        'revoque_le' => 'datetime',
    ];

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withoutGlobalScopes();
    }

    public function estActif(): bool
    {
        return $this->revoque_le === null && ($this->expire_le === null || $this->expire_le->isFuture());
    }

    /** Les jetons qui ouvrent encore la porte : ni révoqués, ni expirés. */
    public function scopeActifs($query)
    {
        return $query->whereNull('revoque_le')
            ->where(fn ($q) => $q->whereNull('expire_le')->orWhere('expire_le', '>', now()));
    }
}
