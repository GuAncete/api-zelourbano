<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\DenunciaController;
use App\Http\Controllers\Api\FotoDenunciaController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Rota pública para login
Route::post('/', [AuthController::class, 'login'])->name('login');
// Alias para compatibilidade com frontend que posta em /api/login
Route::post('/login', [AuthController::class, 'login']);

Route::post('/users', [UserController::class, 'store']);
// Rotas protegidas por autenticação
Route::group(['middleware' => ['auth:sanctum']], function () {

    Route::post('/logout/{user}', [AuthController::class, 'logout']);

    //Rotas Usuário
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);

    //Rotas Denúncia
    Route::get('/denuncias', [DenunciaController::class, 'index']);
    Route::get('/denuncias/{denuncia}', [DenunciaController::class, 'show']);
    Route::post('/denuncias', [DenunciaController::class, 'store']);
    Route::put('/denuncias/{denuncia}', [DenunciaController::class, 'update']);
    Route::delete('/denuncias/{denuncia}', [DenunciaController::class, 'destroy']);

    //Rotas Foto Denúncia
    Route::get('/fotos-denuncias', [FotoDenunciaController::class, 'index']);
    Route::get('/fotos-denuncias/{foto}', [FotoDenunciaController::class, 'show']);
    Route::post('/fotos-denuncias', [FotoDenunciaController::class, 'store']);
    Route::put('/fotos-denuncias/{foto}', [FotoDenunciaController::class, 'update']);
    Route::delete('/fotos-denuncias/{foto}', [FotoDenunciaController::class, 'destroy']);
});
