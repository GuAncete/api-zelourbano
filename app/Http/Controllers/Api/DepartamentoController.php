<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Departamento;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DepartamentoController extends Controller
{
    /**
     * Listar departamentos ativos
     */
    public function index(): JsonResponse
    {
        $departamentos = Departamento::orderBy('nome_departamento', 'ASC')->get();

        return response()->json([
            'status' => true,
            'departamentos' => $departamentos
        ], 200);
    }

    /**
     * Criar novo departamento
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'nome_departamento' => 'required|string|max:255|unique:departamentos,nome_departamento',
        ]);

        DB::beginTransaction();
        try {
            $departamento = Departamento::create([
                'nome_departamento' => $request->nome_departamento,
                'status_departamento' => true,
            ]);

            DB::commit();
            return response()->json([
                'status' => true,
                'departamento' => $departamento,
                'message' => 'Departamento criado com sucesso'
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'Erro ao criar'], 400);
        }
    }

    /**
     * Exibir detalhes do departamento com estatísticas otimizadas
     */
    public function show($id): JsonResponse
    {
        try {
            $departamento = Departamento::with(['responsavel', 'users' => function($q) {
                $q->where('status_usuario', true);
            }])->findOrFail($id);

            $colaboradorIds = $departamento->users->pluck('id');

            // Estatísticas via SQL (muito mais rápido que trazer tudo para o PHP)
            $queryBase = \App\Models\Denuncia::whereNotIn('status_denuncia', [
                \App\Enums\StatusDenuncia::FINALIZADO,
                \App\Enums\StatusDenuncia::CANCELADO
            ])
            ->whereHas('atendimentos', function($q) use ($colaboradorIds) {
                $q->whereIn('id_user', $colaboradorIds);
            });

            $total = (clone $queryBase)->count();
            
            $porTipo = (clone $queryBase)
                ->select('tipo_denuncia', DB::raw('count(*) as total'))
                ->groupBy('tipo_denuncia')
                ->pluck('total', 'tipo_denuncia');

            $porStatus = (clone $queryBase)
                ->select('status_denuncia', DB::raw('count(*) as total'))
                ->groupBy('status_denuncia')
                ->pluck('total', 'status_denuncia');

            $porPrioridade = (clone $queryBase)
                ->select('prioridade_id', DB::raw('count(*) as total'))
                ->groupBy('prioridade_id')
                ->pluck('total', 'prioridade_id');

            return response()->json([
                'status' => true,
                'departamento' => $departamento,
                'stats' => [
                    'total' => $total,
                    'por_tipo' => $porTipo,
                    'por_status' => $porStatus,
                    'por_prioridade' => $porPrioridade,
                ]
            ], 200);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => 'Departamento não encontrado'], 404);
        }
    }

    /**
     * Atribuir colaborador ao departamento
     */
    public function assignCollaborator(Request $request, $id): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|exists:users,id'
        ]);

        try {
            $user = \App\Models\User::findOrFail($request->user_id);
            $user->update(['departamento_id' => $id]);

            return response()->json([
                'status' => true,
                'message' => 'Colaborador atribuído com sucesso'
            ], 200);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => 'Erro ao atribuir'], 400);
        }
    }

    /**
     * Atualizar responsável pelo departamento
     */
    public function updateHead(Request $request, $id): JsonResponse
    {
        $request->validate([
            'id_responsavel' => 'required|exists:users,id'
        ]);

        try {
            $departamento = Departamento::findOrFail($id);
            $departamento->update(['id_responsavel' => $request->id_responsavel]);

            return response()->json([
                'status' => true,
                'message' => 'Responsável atualizado com sucesso'
            ], 200);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => 'Erro ao atualizar responsável', 'error' => $e->getMessage()], 400);
        }
    }

    /**
     * Remover colaborador do departamento
     */
    public function removeCollaborator(Request $request, $id): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|exists:users,id'
        ]);

        try {
            $user = \App\Models\User::where('id', $request->user_id)
                                   ->where('departamento_id', $id)
                                   ->firstOrFail();
            $user->update(['departamento_id' => null]);

            return response()->json([
                'status' => true,
                'message' => 'Colaborador removido do departamento'
            ], 200);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => 'Erro ao remover colaborador'], 400);
        }
    }

    /**
     * Atualizar departamento
     */
    public function update(Request $request, Departamento $departamento): JsonResponse
    {
        $request->validate([
            'nome_departamento' => 'required|string|max:255|unique:departamentos,nome_departamento,' . $departamento->id,
            'status_departamento' => 'required|boolean',
        ]);

        DB::beginTransaction();
        try {
            $departamento->update([
                'nome_departamento' => $request->nome_departamento,
                'status_departamento' => $request->status_departamento,
            ]);

            DB::commit();
            return response()->json([
                'status' => true,
                'departamento' => $departamento,
                'message' => 'Departamento atualizado com sucesso'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'Erro ao atualizar'], 400);
        }
    }

    /**
     * Deletar departamento
     */
    public function destroy(Departamento $departamento): JsonResponse
    {
        DB::beginTransaction();
        try {
            // Verificar se há usuários vinculados
            if ($departamento->users()->count() > 0) {
                return response()->json([
                    'status' => false,
                    'message' => 'Não é possível excluir um departamento que possui colaboradores vinculados.'
                ], 400);
            }

            $departamento->delete();

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Departamento excluído com sucesso'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'Erro ao excluir'], 400);
        }
    }
}
