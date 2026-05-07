<?php

namespace App\Http\Controllers\Api;

use App\Models\TipoDenuncia;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TipoDenunciaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $tipos = TipoDenuncia::all();
        return response()->json([
            'status' => true,
            'tipos' => $tipos
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'nome' => 'required|string|max:255',
            'icone' => 'nullable|string|max:255',
            'cor' => 'nullable|string|max:255',
        ]);

        $tipo = TipoDenuncia::create($request->all());

        return response()->json([
            'status' => true,
            'tipo' => $tipo,
            'message' => 'Tipo de denúncia criado com sucesso'
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(int $id): JsonResponse
    {
        $tipo = TipoDenuncia::find($id);
        if (!$tipo) {
            return response()->json(['status' => false, 'message' => 'Tipo não encontrado'], 404);
        }
        return response()->json(['status' => true, 'tipo' => $tipo]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $tipo = TipoDenuncia::find($id);
        if (!$tipo) {
            return response()->json(['status' => false, 'message' => 'Tipo não encontrado'], 404);
        }

        $request->validate([
            'nome' => 'string|max:255',
            'icone' => 'nullable|string|max:255',
            'cor' => 'nullable|string|max:255',
        ]);

        $tipo->update($request->all());

        return response()->json([
            'status' => true,
            'tipo' => $tipo,
            'message' => 'Tipo de denúncia atualizado com sucesso'
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $tipo = TipoDenuncia::find($id);
        if (!$tipo) {
            return response()->json(['status' => false, 'message' => 'Tipo não encontrado'], 404);
        }

        $tipo->delete();

        return response()->json([
            'status' => true,
            'message' => 'Tipo de denúncia excluído com sucesso'
        ]);
    }
}
