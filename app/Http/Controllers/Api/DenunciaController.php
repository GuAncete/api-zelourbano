<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Denuncia;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DenunciaController extends Controller
{
    public function index() : JsonResponse
    {
        $denuncias = Denuncia::orderBy('id_denuncia', 'DESC')->paginate(10);
        return response()->json([
            'status' => true,
            'denuncias' => $denuncias
        ], 200);
    }

    public function show($id) : JsonResponse
    {
        $denuncia = Denuncia::find($id);

        if (!$denuncia) {
            return response()->json([
                'status' => false,
                'message' => 'Denúncia não encontrada'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'denuncia' => $denuncia
        ], 200);
    }

    public function store(Request $request) : JsonResponse
    {
        DB::beginTransaction();
        try {
            $denuncia = Denuncia::create([
                'data_denuncia' => now(),
                'titulo_denuncia' => $request->titulo_denuncia,
                'tipo_denuncia' => $request->tipo_denuncia,
                'descricao_denuncia' => $request->descricao_denuncia,
                'status_denuncia' => $request->status_denuncia,
                'latitude_denuncia' => $request->latitude_denuncia,
                'longitude_denuncia' => $request->longitude_denuncia,
                'id_user' => $request->id_user,
            ]);
            DB::commit();
            return response()->json([
                'status' => true,
                'denuncia' => $denuncia,
                'message' => 'Denúncia criada com sucesso'
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao criar denúncia',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function update(Request $request, Denuncia $denuncia) : JsonResponse
    {
        DB::beginTransaction();

        try {
            $denuncia->update([
                'titulo_denuncia' => $request->titulo_denuncia,
                'tipo_denuncia' => $request->tipo_denuncia,
                'descricao_denuncia' => $request->descricao_denuncia,
                'status_denuncia' => $request->status_denuncia,
                'latitude_denuncia' => $request->latitude_denuncia,
                'longitude_denuncia' => $request->longitude_denuncia,
                'id_user' => $request->id_user,
            ]);

            DB::commit();
            return response()->json([
                'status' => true,
                'denuncia' => $denuncia,
                'message' => 'Denúncia atualizada com sucesso'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao atualizar denúncia',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function destroy(Denuncia $denuncia) : JsonResponse
    {
        DB::beginTransaction();

        try {
            $denuncia->delete();

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Denúncia deletada com sucesso'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao deletar denúncia',
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
