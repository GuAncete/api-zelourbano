<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notificacao;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificacaoController extends Controller
{
    /**
     * Lista as notificações do usuário autenticado (mais recentes primeiro).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $notificacoes = Notificacao::where('id_user', $user->id)
            ->with('denuncia:id_denuncia,titulo_denuncia,status_denuncia')
            ->orderBy('created_at', 'DESC')
            ->paginate(30);

        return response()->json([
            'status'       => true,
            'notificacoes' => $notificacoes,
        ], 200);
    }

    /**
     * Marca uma notificação como lida.
     */
    public function marcarComoLida(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $notificacao = Notificacao::where('id', $id)
            ->where('id_user', $user->id)
            ->first();

        if (!$notificacao) {
            return response()->json([
                'status'  => false,
                'message' => 'Notificação não encontrada.',
            ], 404);
        }

        $notificacao->update(['lida' => true]);

        return response()->json([
            'status'  => true,
            'message' => 'Notificação marcada como lida.',
        ], 200);
    }

    /**
     * Marca todas as notificações do usuário como lidas.
     */
    public function marcarTodasComoLidas(Request $request): JsonResponse
    {
        $user = $request->user();

        Notificacao::where('id_user', $user->id)
            ->where('lida', false)
            ->update(['lida' => true]);

        return response()->json([
            'status'  => true,
            'message' => 'Todas as notificações foram marcadas como lidas.',
        ], 200);
    }

    /**
     * Retorna a contagem de notificações não lidas.
     */
    public function contarNaoLidas(Request $request): JsonResponse
    {
        $user = $request->user();

        $count = Notificacao::where('id_user', $user->id)
            ->where('lida', false)
            ->count();

        return response()->json([
            'status' => true,
            'count'  => $count,
        ], 200);
    }
}
