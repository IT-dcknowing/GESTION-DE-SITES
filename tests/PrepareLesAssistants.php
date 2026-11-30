<?php

namespace Tests;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\Noyau\Entreprises\Modeles\Entreprise;
use Modules\Noyau\Entreprises\Modeles\HabilitationAction;
use Modules\Noyau\Entreprises\Modeles\Site;
use Modules\Noyau\Entreprises\Modeles\Ville;
use Modules\Noyau\Entreprises\Services\ProvisionneurEntreprise;
use Modules\Noyau\Entreprises\Support\HabilitationsDActions;
use Spatie\Permission\PermissionRegistrar;

/**
 * Ce que les épreuves des assistants IA partagent — 26/11 : une entreprise, ses comptes, une IA
 * affectée à un usage, une habilitation accordée à un compte, et les réponses simulées du
 * fournisseur (au format Anthropic).
 */
trait PrepareLesAssistants
{
    protected function entreprise(string $nom): array
    {
        $e = Entreprise::create(['nom' => $nom, 'slug' => strtolower($nom)]);
        ProvisionneurEntreprise::creerRoles($e);
        $ville = Ville::create(['entreprise_id' => $e->id, 'code' => strtoupper(substr($nom, 0, 3)), 'nom' => $nom.' Ville', 'est_actif' => true]);
        $site = Site::create(['entreprise_id' => $e->id, 'ville_id' => $ville->id, 'code' => strtoupper(substr($nom, 0, 2)).'1', 'nom' => $nom.' Site 1', 'est_actif' => true]);

        return [$e, $ville, $site];
    }

    protected function compte(Entreprise $e, string $role, string $email, ?Ville $ville = null, ?Site $site = null): User
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($e->id);
        $u = User::create([
            'entreprise_id' => $e->id, 'name' => ucfirst($role).' '.$email, 'email' => $email, 'password' => Hash::make('motdepasse123'),
            'ville_id' => $ville?->id, 'site_id' => $site?->id, 'est_actif' => true, 'doit_changer_mot_de_passe' => false,
        ]);
        $u->assignRole($role);

        return $u->fresh();
    }

    protected function accorder(User $compte, string $domaine, string $action, bool $accorde = true): void
    {
        HabilitationAction::query()->create(['domaine' => $domaine, 'action' => $action, 'role' => null, 'user_id' => $compte->id, 'accorde' => $accorde]);
        HabilitationsDActions::oublier();
    }

    protected function affecter(string $usage, string $fournisseur = 'anthropic'): void
    {
        DB::table('configurations_ia')->updateOrInsert(['fournisseur' => $fournisseur], [
            'modele' => 'modele-test', 'cle_api_chiffree' => Crypt::encryptString('cle-secrete'), 'actif' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('affectations_ia')->updateOrInsert(['usage' => $usage], ['fournisseur' => $fournisseur, 'actif' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    /** Une réponse Anthropic qui demande un outil. */
    protected function appelDOutil(string $nom, array $arguments, string $id = 't1'): array
    {
        return ['stop_reason' => 'tool_use', 'usage' => ['input_tokens' => 120, 'output_tokens' => 30],
            'content' => [['type' => 'tool_use', 'id' => $id, 'name' => $nom, 'input' => $arguments ?: new \stdClass]]];
    }

    /** Une réponse Anthropic finale. */
    protected function texteFinal(string $texte): array
    {
        return ['stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 200, 'output_tokens' => 50], 'content' => [['type' => 'text', 'text' => $texte]]];
    }

    /** Fait avancer une réponse jusqu'au bout, comme l'écran le fait. */
    protected function jusquAuBout(\Livewire\Features\SupportTesting\Testable $ecran, int $messageId): void
    {
        for ($n = 0; $n < 10; $n++) {
            $ecran->call('avancer', $messageId);

            if (\Modules\Noyau\IA\Modeles\MessageIA::query()->find($messageId)?->statut !== 'en_cours') {
                return;
            }
        }
    }
}
