<?php

namespace Modules\Noyau\Mcp\Support;

use App\Models\User;
use App\Support\SchemaDisponible;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Noyau\Entreprises\Modeles\Entreprise;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Modules\Noyau\Mcp\Modeles\JetonMcp;

/**
 * Le connecteur MCP : qui peut s'en servir, et ses jetons — 30/11.
 *
 * **Trois verrous, dans cet ordre.** L'entreprise a le connecteur ouvert (Super admin, page IA,
 * section MCP) ; le compte a `mcp.utiliser` (le gérant au départ) ; le compte et son entreprise sont
 * actifs. Ils se relisent **à chaque appel**, pas à la création du jeton : retirer l'habilitation,
 * fermer l'entreprise ou désactiver le compte coupe aussitôt les jetons déjà donnés.
 *
 * **Le secret n'est gardé nulle part.** `generer()` le rend une fois ; la base n'en a que
 * l'empreinte SHA-256. Un SHA-256 sans sel suffit ici et vaut mieux qu'un bcrypt : le secret est
 * tiré au hasard sur 48 caractères (≈ 285 bits), aucun dictionnaire ne le retrouve, et l'empreinte
 * doit pouvoir se chercher par index à chaque requête.
 */
final class ConnecteurMcp
{
    /** Le début de chaque jeton : on le reconnaît dans un fichier de configuration ou un journal. */
    public const PREFIXE = 'gds_mcp_';

    /** L'adresse du serveur, sous APP_URL. */
    public const CHEMIN = 'mcp/gestion';

    /** Les durées proposées à la création, en jours ; `0` : sans expiration. */
    public const DUREES = [90 => '90 jours', 365 => 'Un an', 30 => '30 jours', 0 => 'Sans expiration'];

    public static function adresse(): string
    {
        return rtrim((string) config('app.url'), '/').'/'.self::CHEMIN;
    }

    /** La migration du 30/11 est passée : avant, aucun écran ne lit les jetons et le serveur se dit fermé. */
    public static function disponible(): bool
    {
        return SchemaDisponible::table('jetons_mcp') && SchemaDisponible::colonne('entreprises', 'connecteur_mcp_actif');
    }

    public static function actifPour(?Entreprise $entreprise): bool
    {
        return $entreprise !== null && self::disponible() && (bool) $entreprise->connecteur_mcp_actif;
    }

    /** Ce compte peut-il interroger l'application depuis Claude, maintenant ? */
    public static function peutUtiliser(?User $compte): bool
    {
        return self::refus($compte) === null;
    }

    /**
     * Pourquoi ce compte ne peut pas s'en servir, ou `null` s'il le peut. La raison est dite telle
     * quelle au client MCP et sur la page Liaison MCP : « refusé » sans motif fait chercher pour rien.
     */
    public static function refus(?User $compte): ?string
    {
        if ($compte === null) {
            return 'Aucun compte.';
        }

        if (! $compte->est_actif) {
            return 'Ce compte est désactivé.';
        }

        // Le Super admin n'a pas d'entreprise : il n'a rien à lire par ici, et les portées
        // automatiques des modèles ne le filtreraient pas.
        $entreprise = (int) $compte->entreprise_id > 0 ? $compte->entreprise : null;

        if ($entreprise === null) {
            return 'Le connecteur se rattache à une entreprise ; ce compte n\'en a pas.';
        }

        if (! $entreprise->est_active) {
            return 'Cette entreprise est désactivée.';
        }

        if (! self::actifPour($entreprise)) {
            return 'Le connecteur MCP n\'est pas activé pour '.$entreprise->nom.' : le Super admin l\'ouvre dans Intelligence artificielle › MCP.';
        }

        if (! HabilitationsDActions::accorde($compte, 'mcp', 'utiliser')) {
            return 'Ce compte n\'a pas l\'habilitation « Connecteur MCP » (mcp.utiliser).';
        }

        return null;
    }

    /**
     * Crée un jeton et rend son secret, **une seule fois**.
     *
     * @return array{0: JetonMcp, 1: string}
     */
    public static function generer(User $compte, string $nom, int $jours): array
    {
        $clair = self::PREFIXE.Str::random(48);

        $jeton = JetonMcp::query()->create([
            'user_id' => $compte->id,
            'entreprise_id' => $compte->entreprise_id,
            'nom' => mb_substr(trim($nom) !== '' ? trim($nom) : 'Claude', 0, 100),
            'empreinte' => self::empreinte($clair),
            // Les quatre caractères après le préfixe : de quoi distinguer deux jetons, rien pour en deviner un.
            'prefixe' => substr($clair, 0, strlen(self::PREFIXE) + 4),
            'expire_le' => $jours > 0 ? now()->addDays($jours) : null,
        ]);

        activity()->performedOn($jeton)->causedBy($compte)
            ->withProperties(['nom' => $jeton->nom, 'expire_le' => $jeton->expire_le?->toDateTimeString()])
            ->log('Jeton MCP créé');

        return [$jeton, $clair];
    }

    public static function empreinte(string $clair): string
    {
        return hash('sha256', $clair);
    }

    /** Le jeton actif que désigne ce secret, ou rien. Aucune portée d'entreprise : personne n'est encore connecté. */
    public static function authentifier(string $clair): ?JetonMcp
    {
        if (! str_starts_with($clair, self::PREFIXE) || ! self::disponible()) {
            return null;
        }

        return JetonMcp::query()->withoutGlobalScopes()->actifs()
            ->where('empreinte', self::empreinte($clair))->first();
    }

    /** L'heure et l'adresse du dernier appel — écrites au plus une fois par minute, Claude enchaîne les appels. */
    public static function noterLUtilisation(JetonMcp $jeton, ?string $ip): void
    {
        if ($jeton->derniere_utilisation_le !== null && $jeton->derniere_utilisation_le->gt(now()->subMinute())) {
            return;
        }

        JetonMcp::query()->withoutGlobalScopes()->whereKey($jeton->id)
            ->update(['derniere_utilisation_le' => now(), 'derniere_ip' => $ip !== null ? mb_substr($ip, 0, 45) : null]);
    }

    public static function revoquer(JetonMcp $jeton, User $par): void
    {
        if ($jeton->revoque_le !== null) {
            return;
        }

        $jeton->forceFill(['revoque_le' => now(), 'revoque_par' => $par->id])->save();

        activity()->performedOn($jeton)->causedBy($par)
            ->withProperties(['nom' => $jeton->nom, 'compte' => $jeton->user_id])
            ->log('Jeton MCP révoqué');
    }

    // ─────────────────────────────────────────────────────────────── OAuth (claude.ai)

    /**
     * OAuth est servi : Passport est installé, ses tables existent et ses clés sont posées
     * (`php artisan passport:keys`, ou PASSPORT_PRIVATE_KEY / PASSPORT_PUBLIC_KEY dans le .env).
     */
    public static function oauthDisponible(): bool
    {
        if (! class_exists(\Laravel\Passport\Passport::class) || ! SchemaDisponible::table('oauth_access_tokens')) {
            return false;
        }

        return filled(config('passport.private_key'))
            || is_file(\Laravel\Passport\Passport::keyPath('oauth-private.key'));
    }

    /**
     * Les connexions OAuth encore ouvertes (claude.ai), une ligne par compte et par client : chaque
     * rafraîchissement crée un jeton d'accès, on ne montre que le plus récent.
     *
     * @return Collection<int, object{user_id: int, nom_compte: string, client_id: string, client: string, depuis: string, dernier: string, expire: string}>
     */
    public static function connexionsOAuth(int $entrepriseId, ?int $userId = null): Collection
    {
        if (! SchemaDisponible::table('oauth_access_tokens') || ! SchemaDisponible::table('oauth_clients')) {
            return collect();
        }

        return DB::table('oauth_access_tokens as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->leftJoin('oauth_clients as c', 'c.id', '=', 't.client_id')
            ->where('u.entreprise_id', $entrepriseId)
            ->when($userId !== null, fn ($q) => $q->where('t.user_id', $userId))
            ->where('t.revoked', false)
            ->where('t.expires_at', '>', now())
            ->groupBy('t.user_id', 'u.name', 't.client_id', 'c.name')
            ->orderBy('u.name')
            ->get([
                't.user_id', 'u.name as nom_compte', 't.client_id', DB::raw("coalesce(c.name, 'Client OAuth') as client"),
                DB::raw('min(t.created_at) as depuis'), DB::raw('max(t.created_at) as dernier'), DB::raw('max(t.expires_at) as expire'),
            ]);
    }

    /** Coupe une connexion OAuth : tous les jetons d'accès de ce compte pour ce client, et leurs jetons de rafraîchissement. */
    public static function revoquerOAuth(int $userId, string $clientId, User $par): int
    {
        if (! SchemaDisponible::table('oauth_access_tokens')) {
            return 0;
        }

        $ids = DB::table('oauth_access_tokens')->where('user_id', $userId)->where('client_id', $clientId)
            ->where('revoked', false)->pluck('id');

        DB::table('oauth_access_tokens')->whereIn('id', $ids)->update(['revoked' => true, 'updated_at' => now()]);

        if (SchemaDisponible::table('oauth_refresh_tokens')) {
            DB::table('oauth_refresh_tokens')->whereIn('access_token_id', $ids)->update(['revoked' => true]);
        }

        activity()->causedBy($par)->withProperties(['compte' => $userId, 'client' => $clientId, 'jetons' => $ids->count()])
            ->log('Connexion OAuth MCP révoquée');

        return $ids->count();
    }
}
