<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AtendimentoDenuncia;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AtendimentoDenunciaController extends Controller
{
      public function index() : JsonResponse
    {
        $atendimentos = AtendimentoDenuncia::orderBy('id_atendimento', 'DESC')->paginate(10);
        return response()->json([
            'status' => true,
            'atendimentos' => $atendimentos
        ], 200);
    }

    public function show($id) : JsonResponse
    {
        $atendimento = AtendimentoDenuncia::find($id);

        if (!$atendimento) {
            return response()->json([
                'status' => false,
                'message' => 'Atendimento não encontrado'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'atendimento' => $atendimento
        ], 200);
    }

    public function store(Request $request) : JsonResponse
    {
        DB::beginTransaction();
        try {
            $atendimento = AtendimentoDenuncia::create([
                'id_denuncia' => $request->id_denuncia,
                'id_user' => $request->id_user,
                'descricao_atendimento' => $request->descricao_atendimento,
                'data_atendimento' => now(),
                'status_atendimento' => $request->status_atendimento,
            ]);
            DB::commit();
            return response()->json([
                'status' => true,
                'atendimento' => $atendimento,
                'message' => 'Atendimento criado com sucesso'
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao criar atendimento',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function update(Request $request, AtendimentoDenuncia $atendimento) : JsonResponse
    {
        DB::beginTransaction();

        try {
            $atendimento->update([
                'id_denuncia' => $request->id_denuncia,
                'id_user' => $request->id_user,
                'descricao_atendimento' => $request->descricao_atendimento,
                'status_atendimento' => $request->status_atendimento,
            ]);

            DB::commit();
            return response()->json([
                'status' => true,
                'atendimento' => $atendimento,
                'message' => 'Atendimento atualizado com sucesso'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao atualizar atendimento',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function destroy(AtendimentoDenuncia $atendimento) : JsonResponse
    {
        DB::beginTransaction();

        try {
            $atendimento->delete();

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Atendimento deletado com sucesso'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao deletar atendimento',
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
