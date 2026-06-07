<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    //Função para listar todos os usuários
    public function index(): JsonResponse
    {
        $query = User::with('departamento')->orderBy('id', 'DESC');

        if (request()->has('all')) {
            $users = $query->get();
        } else {
            $users = $query->paginate(100);
        }

        return response()->json([
            'status' => true,
            'users' => $users
        ], 200);
    }
    
    //Função para listar exclusivamente os colaboradores
    public function getColaboradores(): JsonResponse
    {
        $colaboradores = User::with('departamento')->where('tipo_usuario', 2)->orderBy('nome_usuario', 'ASC')->get();
        return response()->json([
            'status' => true,
            'colaboradores' => $colaboradores
        ], 200);
    }

    //Função para mostrar um usuário específico
    public function show(int $id): JsonResponse
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Usuário não encontrado'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'user' => $user
        ], 200);
    }

    //Função para criar um novo usuário
    public function store(UserRequest $request): JsonResponse
    {
        DB::beginTransaction();

        try {
            $tipoUsuario = $request->tipo_usuario ?? 0;
            
            // Segurança: Apenas administrador pode criar outros admins (1) ou colaboradores (2).
            // Se for cadastro público, força para cidadão (0).
            $userLogado = request()->user('sanctum');
            if (!$userLogado || $userLogado->tipo_usuario != 1) {
                $tipoUsuario = 0; // Força Cidadão
            }

            $user = User::create([
                'nome_usuario' => $request->nome_usuario,
                'email_usuario' => $request->email_usuario,
                'password_usuario' => bcrypt($request->password_usuario),
                'documento_usuario' => $request->documento_usuario,
                'telefone_usuario' => $request->telefone_usuario,
                'tipo_usuario' => $tipoUsuario,
                'departamento_id' => ($tipoUsuario != 0) ? $request->departamento_id : null,
                'status_usuario' => $request->status_usuario ?? true,
                'data_cadastro_usuario' => now(),
            ]);

            DB::commit();
            return response()->json([
                'status' => true,
                'user' => $user,
                'message' => 'Usuário criado com sucesso'
            ], 201);
        }
        catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao criar usuário: ' . $e->getMessage(),
            ], 400);
        }
    }

    //Função para atualizar um usuário existente
    public function update(UserRequest $request, User $user): JsonResponse
    {
        DB::beginTransaction();

        try {
            $data = [
                'nome_usuario' => $request->nome_usuario,
                'email_usuario' => $request->email_usuario,
                'documento_usuario' => $request->documento_usuario,
                'telefone_usuario' => $request->telefone_usuario,
                'tipo_usuario' => $request->tipo_usuario,
                'departamento_id' => $request->departamento_id,
                'status_usuario' => $request->status_usuario,
            ];

            if ($request->filled('password_usuario')) {
                $data['password_usuario'] = bcrypt($request->password_usuario);
            }

            $user->update($data);

            // Se o usuário foi desativado, revoga todos os tokens para derrubar logins ativos
            if (!$user->status_usuario) {
                $user->tokens()->delete();
            }

            DB::commit();
            return response()->json([
                'status' => true,
                'user' => $user,
                'message' => 'Usuário atualizado com sucesso'
            ], 200);
        }
        catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao atualizar usuário',
            ], 400);
        }
    }

    //Função para deletar um usuário
    public function destroy(User $user): JsonResponse
    {
        DB::beginTransaction();

        try {
            $user->delete();

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Usuário deletado com sucesso'
            ], 200);
        }
        catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao deletar usuário',
            ], 400);
        }
    }
}
