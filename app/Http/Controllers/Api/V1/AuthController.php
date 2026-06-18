<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Requests\Api\V1\MfaVerifyRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PragmaRX\Google2FA\Google2FA;

class AuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        $credentials = [
            'email' => $request->email,
            'password' => $request->mot_de_passe,
        ];

        if (!Auth::attempt($credentials)) {
            return response()->json(['message' => 'Identifiants invalides'], 401);
        }

        $user = Auth::user();

        if ($user->statut !== 'actif') {
            return response()->json(['message' => 'Compte inactif ou suspendu'], 403);
        }

        // Rôles sensibles nécessitant MFA
        $rolesSensibles = ['admin', 'superviseur', 'agent_validation'];
        
        if ($user->hasAnyRole($rolesSensibles) && $user->mfa_active) {
            return response()->json([
                'message' => 'Validation MFA requise',
                'user_id' => $user->id,
            ], 202);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Connexion réussie',
            'access_token' => $token,
            'token_type' => 'Bearer',
        ], 200);
    }

    public function verifyMfa(MfaVerifyRequest $request)
    {
        $user = User::findOrFail($request->user_id);

        if (!$user->mfa_active || !$user->mfa_secret) {
            return response()->json(['message' => 'MFA non configuré pour cet utilisateur'], 400);
        }

        $google2fa = new Google2FA();
        $valid = $google2fa->verifyKey($user->mfa_secret, $request->code_mfa);

        if (!$valid) {
            return response()->json(['message' => 'Code MFA invalide'], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Connexion réussie',
            'access_token' => $token,
            'token_type' => 'Bearer',
        ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(null, 204);
    }
}
