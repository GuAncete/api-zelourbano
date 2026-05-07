<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FotoDenuncia;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FotoDenunciaController extends Controller
{
    public function index(): JsonResponse
    {
        $fotos = FotoDenuncia::orderBy('id_foto', 'DESC')->paginate(10);
        return response()->json([
            'status' => true,
            'fotos' => $fotos
        ], 200);
    }

    public function show($id): JsonResponse
    {
        $foto = FotoDenuncia::find($id);

        if (!$foto) {
            return response()->json([
                'status' => false,
                'message' => 'Foto não encontrada'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'foto' => $foto
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'id_denuncia' => 'required|exists:denuncias,id_denuncia',
                'caminho_foto' => 'required_without:photo',
                'photo' => 'required_without:caminho_foto|image|max:10240', // max 10MB
            ], [
                'id_denuncia.required' => 'O ID da denúncia é obrigatório',
                'id_denuncia.exists' => 'A denúncia informada não existe',
                'caminho_foto.required_without' => 'Você precisa enviar a imagem no campo photo ou o caminho no campo caminho_foto',
                'photo.required_without' => 'O arquivo da foto é obrigatório',
                'photo.image' => 'O arquivo enviado deve ser uma imagem válida',
            ]);
        }
        catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Erro de validação da foto',
                'errors' => $e->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Se veio um arquivo multipart com a chave 'photo', salva no storage
            $caminho = null;
            if ($request->hasFile('photo')) {
                $file = $request->file('photo');
                $path = $file->store('fotos', 'public'); // storage/app/public/fotos
                $caminho = $path;
            }
            elseif ($request->filled('caminho_foto')) {
                $caminho = $request->caminho_foto;
            }

            $foto = FotoDenuncia::create([
                'caminho_foto' => $caminho,
                'id_denuncia' => $request->id_denuncia,
            ]);
            DB::commit();
            return response()->json([
                'status' => true,
                'foto' => $foto,
                'message' => 'Foto criada com sucesso'
            ], 201);
        }
        catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao criar foto',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function update(Request $request, FotoDenuncia $foto): JsonResponse
    {
        DB::beginTransaction();

        try {
            $foto->update([
                'caminho_foto' => $request->caminho_foto,
                'id_denuncia' => $request->id_denuncia,
            ]);

            DB::commit();
            return response()->json([
                'status' => true,
                'foto' => $foto,
                'message' => 'Foto atualizada com sucesso'
            ], 200);
        }
        catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao atualizar foto',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function destroy(FotoDenuncia $foto): JsonResponse
    {
        DB::beginTransaction();

        try {
            $foto->delete();

            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Foto deletada com sucesso'
            ], 200);
        }
        catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao deletar foto',
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
