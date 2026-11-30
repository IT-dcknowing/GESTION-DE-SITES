<?php

namespace Modules\SuperAdmin\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Noyau\Entreprises\Modeles\Entreprise;
use Modules\Noyau\Mcp\Modeles\JetonMcp;
use Modules\Noyau\Mcp\Support\ConnecteurMcp;

/**
 * Le connecteur MCP, vu du Super admin — 30/11 (page Intelligence artificielle, section 5).
 *
 * Ouvrir ou fermer le connecteur d'une entreprise, voir les jetons actifs (jamais leur secret, que
 * personne n'a) et les révoquer, couper une connexion OAuth de claude.ai. Les habilitations
 * (`mcp.utiliser`) passent par `ConfigurationIAController::habiliter`, la même règle que l'IA.
 *
 * De vrais POST, et le Super admin revérifié dans chaque action, comme le reste de la page.
 */
class ConnecteurMcpController extends Controller
{
    public function activer(Request $request): RedirectResponse
    {
        $moi = $this->garder($request);

        $data = $request->validate([
            'entreprise_id' => ['required', 'integer'],
            'actif' => ['required', 'in:0,1'],
        ]);

        $entreprise = Entreprise::query()->find((int) $data['entreprise_id']);
        $retour = redirect()->to(route('super-admin.ia.configuration', ['entreprise' => $entreprise?->id]).'#mcp');

        if ($entreprise === null) {
            return $retour->withErrors(['entreprise_id' => 'Cette entreprise n\'existe pas.']);
        }

        if (! ConnecteurMcp::disponible()) {
            return $retour->withErrors(['entreprise_id' => 'La mise à jour du serveur n\'est pas encore passée (migration du 30/11).']);
        }

        $actif = $data['actif'] === '1';
        $entreprise->forceFill(['connecteur_mcp_actif' => $actif])->save();

        activity()->performedOn($entreprise)->causedBy($moi)->withProperties(['connecteur_mcp_actif' => $actif])
            ->log($actif ? 'Connecteur MCP activé' : 'Connecteur MCP désactivé');

        return $retour->with('success', 'Connecteur MCP '.($actif ? 'activé' : 'désactivé').' pour '.$entreprise->nom.'.'
            .($actif ? '' : ' Les jetons existants sont gardés mais refusés tant qu\'il reste fermé.'));
    }

    public function revoquerJeton(Request $request): RedirectResponse
    {
        $moi = $this->garder($request);

        $id = (int) $request->validate(['jeton' => ['required', 'integer']])['jeton'];
        $jeton = JetonMcp::query()->withoutGlobalScopes()->find($id);

        abort_if($jeton === null, 404);

        ConnecteurMcp::revoquer($jeton, $moi);

        return redirect()->to(route('super-admin.ia.configuration', ['entreprise' => $jeton->entreprise_id]).'#mcp')
            ->with('success', 'Jeton « '.$jeton->nom.' » révoqué : il est refusé dès le prochain appel.');
    }

    public function revoquerOAuth(Request $request): RedirectResponse
    {
        $moi = $this->garder($request);

        $data = $request->validate([
            'compte' => ['required', 'integer'],
            'client' => ['required', 'string', 'max:64'],
        ]);

        // Le compte est relu en base : on ne coupe que ce qui appartient à un compte réel.
        $compte = User::query()->withoutGlobalScopes()->find((int) $data['compte']);
        abort_if($compte === null, 404);

        $n = ConnecteurMcp::revoquerOAuth($compte->id, $data['client'], $moi);

        return redirect()->to(route('super-admin.ia.configuration', ['entreprise' => $compte->entreprise_id]).'#mcp')
            ->with('success', 'Connexion OAuth de '.$compte->name.' coupée ('.$n.' jeton(s) d\'accès révoqué(s)).');
    }

    /** Même garde que la page : Super admin, section Maintenance. Vérifiée dans chaque action. */
    private function garder(Request $request): User
    {
        $moi = $request->user();

        abort_unless($moi !== null && $moi->hasRole('super_admin') && $moi->peutAccederA('maintenance'), 403);

        return $moi;
    }
}
