<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Prioridade;
use Illuminate\Http\Request;

class PrioridadeController extends Controller
{
    public function index()
    {
        $prioridades = Prioridade::orderBy('ordem', 'ASC')->get();
        return response()->json([
            'status' => true,
            'prioridades' => $prioridades
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nome_prioridade' => 'required|string|max:255',
            'cor_prioridade' => 'required|string|max:20',
            'ordem' => 'integer'
        ]);

        $prioridade = Prioridade::create($request->all());

        return response()->json([
            'status' => true,
            'prioridade' => $prioridade,
            'message' => 'Prioridade criada com sucesso'
        ], 201);
    }

    public function update(Request $request, Prioridade $prioridade)
    {
        $request->validate([
            'nome_prioridade' => 'required|string|max:255',
            'cor_prioridade' => 'required|string|max:20',
            'ordem' => 'integer'
        ]);

        $prioridade->update($request->all());

        return response()->json([
            'status' => true,
            'prioridade' => $prioridade,
            'message' => 'Prioridade atualizada com sucesso'
        ]);
    }

    public function destroy(Prioridade $prioridade)
    {
        $prioridade->delete();
        return response()->json([
            'status' => true,
            'message' => 'Prioridade excluída com sucesso'
        ]);
    }
}
