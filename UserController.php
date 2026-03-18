<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    // Lister les employés (admin seulement)
    public function index()
    {
        $user = auth('api')->user();

        if ($user->role === 'admin') {
            $users = User::with('chef')->get();
        } elseif ($user->role === 'chef') {
            $users = User::where('chef_id', $user->id)->get();
        } else {
            return response()->json(['message' => 'Accès refusé'], 403);
        }

        return response()->json($users);
    }

    // Voir un utilisateur
    public function show($id)
    {
        $user = auth('api')->user();

        if ($user->role === 'employee' && $user->id != $id) {
            return response()->json(['message' => 'Accès refusé'], 403);
        }

        return response()->json(User::with(['chef', 'congesSolde'])->findOrFail($id));
    }

    // Modifier un utilisateur
    public function update(Request $request, $id)
    {
        $user   = auth('api')->user();
        $target = User::findOrFail($id);

        if ($user->role !== 'admin' && $user->id != $id) {
            return response()->json(['message' => 'Accès refusé'], 403);
        }

        $data = $request->only([
            'nom', 'prenom', 'email', 'departement', 'poste', 'telephone', 'chef_id'
        ]);

        if ($request->password) {
            $data['password'] = Hash::make($request->password);
        }

        $target->update($data);

        return response()->json([
            'message' => 'Utilisateur mis à jour',
            'user'    => $target
        ]);
    }

    // Supprimer (admin seulement)
    public function destroy($id)
    {
        $user = auth('api')->user();

        if ($user->role !== 'admin') {
            return response()->json(['message' => 'Accès refusé'], 403);
        }

        User::findOrFail($id)->delete();
        return response()->json(['message' => 'Utilisateur supprimé']);
    }

    // Dashboard stats (admin)
    public function dashboard()
    {
        $user = auth('api')->user();

        if ($user->role !== 'admin') {
            return response()->json(['message' => 'Accès refusé'], 403);
        }

        return response()->json([
            'total_employes'       => User::where('role', 'employee')->count(),
            'demandes_en_attente'  => \App\Models\Demande::where('statut', 'en_attente')->count(),
            'demandes_approuvees'  => \App\Models\Demande::where('statut', 'approuvee')->count(),
            'demandes_refusees'    => \App\Models\Demande::where('statut', 'refusee')->count(),
            'total_demandes'       => \App\Models\Demande::count(),
        ]);
    }
}
