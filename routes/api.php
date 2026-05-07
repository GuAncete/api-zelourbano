<?php

use App\Http\Controllers\Api\AtendimentoDenunciaController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\DenunciaController;
use App\Http\Controllers\Api\DepartamentoController;
use App\Http\Controllers\Api\FotoDenunciaController;
use App\Http\Controllers\Api\NotificacaoController;
use App\Http\Controllers\Api\PrioridadeController;
use App\Http\Controllers\Api\TipoDenunciaController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Rota pública para login
Route::post('/', [AuthController::class, 'login'])->name('login');
// Alias para compatibilidade com frontend que posta em /api/login
Route::post('/login', [AuthController::class, 'login']);

// Proxy para arquivos estáticos (resolve problema de CORS do Flutter Web rodando no artisan serve)
Route::get('/file/{path}', function ($path) {
    $fullPath = storage_path('app/public/' . $path);
    if (!file_exists($fullPath)) {
        abort(404);
    }
    return response()->file($fullPath, [
        'Access-Control-Allow-Origin' => '*'
    ]);
})->where('path', '.*');

// Proxy para rotas OSRM (resolve problema de CORS do mapa no Flutter Web)
Route::get('/route/{start}/{end}', function ($start, $end) {
    $url = "http://router.project-osrm.org/route/v1/driving/{$start};{$end}?geometries=geojson";
    
    try {
        $response = Illuminate\Support\Facades\Http::timeout(5)
            ->withHeaders([
                'User-Agent' => 'ZeloUrbanoApp/1.0'
            ])->get($url);
        
        return response($response->body(), $response->status())
            ->header('Content-Type', 'application/json')
            ->header('Access-Control-Allow-Origin', '*');
    } catch (\Throwable $e) {
        return response()->json([
            'error' => 'API de roteamento indisponível',
            'details' => $e->getMessage()
        ], 503)->header('Access-Control-Allow-Origin', '*');
    }
});

Route::post('/users', [UserController::class, 'store']);

// Rotas protegidas por autenticação
Route::group(['middleware' => ['auth:sanctum']], function () {

    Route::post('/logout/{user}', [AuthController::class, 'logout']);

    // ── Departamentos ─────────────────────────────────
    Route::get('/departamentos', [DepartamentoController::class, 'index']);
    Route::post('/departamentos', [DepartamentoController::class, 'store']);
    Route::get('/departamentos/{id}', [DepartamentoController::class, 'show']);
    Route::put('/departamentos/{departamento}', [DepartamentoController::class, 'update']);
    Route::delete('/departamentos/{departamento}', [DepartamentoController::class, 'destroy']);
    Route::post('/departamentos/{id}/assign-collaborator', [DepartamentoController::class, 'assignCollaborator']);
    Route::post('/departamentos/{id}/update-head', [DepartamentoController::class, 'updateHead']);
    Route::post('/departamentos/{id}/remove-collaborator', [DepartamentoController::class, 'removeCollaborator']);

    // ── Prioridades ───────────────────────────────────
    Route::get('/prioridades', [PrioridadeController::class, 'index']);
    Route::post('/prioridades', [PrioridadeController::class, 'store']);
    Route::put('/prioridades/{prioridade}', [PrioridadeController::class, 'update']);
    Route::delete('/prioridades/{prioridade}', [PrioridadeController::class, 'destroy']);

    // ── Tipos de Denúncia ─────────────────────────────
    Route::get('/tipos-denuncia', [TipoDenunciaController::class, 'index']);
    Route::post('/tipos-denuncia', [TipoDenunciaController::class, 'store']);
    Route::put('/tipos-denuncia/{id}', [TipoDenunciaController::class, 'update']);
    Route::delete('/tipos-denuncia/{id}', [TipoDenunciaController::class, 'destroy']);

    // ── Usuários ──────────────────────────────────────
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/colaboradores', [UserController::class, 'getColaboradores']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);

    // ── Status (lista fixa para frontends) ────────────
    Route::get('/status-denuncia', [DenunciaController::class, 'statusList']);

    // ── Denúncias ─────────────────────────────────────
    Route::get('/denuncias-stats', [DenunciaController::class, 'stats']);
    Route::get('/denuncias', [DenunciaController::class, 'index']);
    Route::get('/denuncias/{denuncia}', [DenunciaController::class, 'show']);
    Route::post('/denuncias', [DenunciaController::class, 'store']);
    Route::put('/denuncias/{denuncia}', [DenunciaController::class, 'update']);
    Route::delete('/denuncias/{denuncia}', [DenunciaController::class, 'destroy']);

    // Ações de negócio (transições de status)
    Route::post('/denuncias/{denuncia}/atender', [DenunciaController::class, 'atender']);
    Route::post('/denuncias/{denuncia}/iniciar', [DenunciaController::class, 'iniciarAtendimento']);
    Route::post('/denuncias/{denuncia}/parar', [DenunciaController::class, 'pararAtendimento']);
    Route::post('/denuncias/{denuncia}/pre-finalizar', [DenunciaController::class, 'preFinalizar']);
    Route::post('/denuncias/{denuncia}/finalizar', [DenunciaController::class, 'finalizar']);
    Route::post('/denuncias/{denuncia}/cancelar', [DenunciaController::class, 'cancelar']);
    Route::post('/denuncias/{denuncia}/rejeitar', [DenunciaController::class, 'rejeitar']);

    // ── Fotos Denúncia ────────────────────────────────
    Route::get('/fotos-denuncias', [FotoDenunciaController::class, 'index']);
    Route::get('/fotos-denuncias/{foto}', [FotoDenunciaController::class, 'show']);
    Route::post('/fotos-denuncias', [FotoDenunciaController::class, 'store']);
    Route::put('/fotos-denuncias/{foto}', [FotoDenunciaController::class, 'update']);
    Route::delete('/fotos-denuncias/{foto}', [FotoDenunciaController::class, 'destroy']);

    // ── Atendimentos ──────────────────────────────────
    Route::get('/atendimentos', [AtendimentoDenunciaController::class, 'index']);
    Route::get('/atendimentos/{atendimento}', [AtendimentoDenunciaController::class, 'show']);
    Route::post('/atendimentos', [AtendimentoDenunciaController::class, 'store']);
    Route::put('/atendimentos/{atendimento}', [AtendimentoDenunciaController::class, 'update']);
    Route::delete('/atendimentos/{atendimento}', [AtendimentoDenunciaController::class, 'destroy']);

    // ── Notificações ──────────────────────────────────
    Route::get('/notificacoes', [NotificacaoController::class, 'index']);
    Route::get('/notificacoes/nao-lidas/count', [NotificacaoController::class, 'contarNaoLidas']);
    Route::put('/notificacoes/marcar-todas-lidas', [NotificacaoController::class, 'marcarTodasComoLidas']);
    Route::put('/notificacoes/{id}/lida', [NotificacaoController::class, 'marcarComoLida']);
});
