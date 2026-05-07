<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Js;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        // Espera receber os campos `email` e `password` do cliente.
        // O campo real no banco é `email_usuario`, e a senha é armazenada em `password_usuario`.
        // Para o `Auth::attempt` funcionar com campos personalizados, passe o par
        // [<email_field> => <email_value>, 'password' => <plain_password>]
        $credentials = [
            'email_usuario' => $request->input('email'),
            'password'      => $request->input('password'),
        ];

        if (Auth::attempt($credentials)) {
            /** @var \App\Models\User $user */
            $user = Auth::user();

            // Verificar se o usuário está ativo
            if (!$user->status_usuario) {
                Auth::logout();
                return response()->json([
                    'status' => false,
                    'message' => 'Sua conta está desativada. Entre em contato com a administração.'
                ], 403);
            }

            // Agora o PHP sabe que $user tem o método createToken
            $token = $user->createToken('access_token')->plainTextToken;

            // Carrega o departamento se existir
            $user->load('departamento');

            return response()->json([
                'status' => true,
                'access_token' => $token,
                'user' => $user
            ], 200);
        }

        return response()->json([
            'status' => false,
            'message' => 'Credenciais inválidas'
        ], 401); // 401 Unauthorized é o correto para falha de login
    }

    public function logout(User $user): JsonResponse
    {
        try {
            $user->tokens()->delete();

            return response()->json([
                'status' => true,
                'message' => 'Deslogado com sucesso'
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Erro ao deslogar'
            ], 400);
        }
    }
}
