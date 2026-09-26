<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\ExecucaoController;
use App\Http\Controllers\FormularioController;
use App\Http\Controllers\PacienteController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Caminhos preservados do Spring Boot (sem prefixo /api).
|
*/

Route::get('/health', fn () => response()->json(['status' => 'ok']));

// Rotas públicas
Route::post('/register', [AuthController::class, 'register']); // adição de conveniência
Route::post('/login', [AuthController::class, 'login']);
Route::post('/users/forgot-password', [UsuarioController::class, 'forgotPassword']);
Route::post('/users/reset-password', [UsuarioController::class, 'resetPassword']);
Route::get('/users/validate-token', [UsuarioController::class, 'validateToken']);

// Pacientes (permitAll no SecurityConfig do Spring; sem autenticação)
Route::post('/pacientes', [PacienteController::class, 'store']);
Route::patch('/pacientes', [PacienteController::class, 'toggleAtivo']);

// Rotas estáticas antes de /pacientes/{id}
Route::get('/pacientes/listar', [PacienteController::class, 'listar']);
Route::get('/pacientes/buscar', [PacienteController::class, 'buscar']);

Route::get('/pacientes/{id}', [PacienteController::class, 'show']);
Route::put('/pacientes/{id}', [PacienteController::class, 'update']);

// Consultas (permitAll no SecurityConfig do Spring; sem autenticação)
Route::post('/consultas', [ConsultaController::class, 'store']);

// Rotas estáticas antes de /consultas/{id}
Route::get('/consultas/listar', [ConsultaController::class, 'listar']);
Route::get('/consultas/buscar', [ConsultaController::class, 'buscar']);

Route::get('/consultas/{id}', [ConsultaController::class, 'show']);
Route::put('/consultas/{id}', [ConsultaController::class, 'update']);
Route::patch('/consultas/{id}', [ConsultaController::class, 'cancelar']);

// Formulários (leitura pública; escrita exige autenticação)
Route::get('/form/buscar', [FormularioController::class, 'buscar']);
Route::get('/form/{id}', [FormularioController::class, 'show']);
Route::get('/form', [FormularioController::class, 'listar']);
Route::patch('/form/{id}/toggle', [FormularioController::class, 'toggle']);

// Execuções de formulário (leitura pública; escrita exige autenticação)
Route::get('/exec', [ExecucaoController::class, 'index']);
Route::get('/exec/{id}', [ExecucaoController::class, 'show']);

// Rotas autenticadas (Sanctum). No Spring, /users/** exigia qualquer papel válido.
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/login/logout', [AuthController::class, 'logout']);
    Route::get('/login/me', [AuthController::class, 'me']);
    Route::put('/login/me', [AuthController::class, 'updateMe']);
    Route::patch('/login/me/change-password', [AuthController::class, 'changePassword']);

    Route::post('/users', [UsuarioController::class, 'store']);
    Route::patch('/users', [UsuarioController::class, 'toggleAtivo']);

    // Rotas estáticas antes de /users/{id}
    Route::get('/users/buscar', [UsuarioController::class, 'buscar']);
    Route::get('/users/check', [UsuarioController::class, 'check']);

    Route::put('/users/{id}', [UsuarioController::class, 'update']);
    Route::get('/users/{id}', [UsuarioController::class, 'show']);
    Route::patch('/users/{id}/change-password', [UsuarioController::class, 'changePassword']);

    // Formulários: escrita exige usuário autenticado (papel/especialidade).
    Route::post('/form', [FormularioController::class, 'store']);
    Route::patch('/form/{id}/liberado-para-uso', [FormularioController::class, 'liberar']);

    // Execuções de formulário: escrita exige usuário autenticado.
    Route::post('/exec', [ExecucaoController::class, 'store']);
    Route::put('/exec/{id}', [ExecucaoController::class, 'update']);
    Route::patch('/exec/{id}', [ExecucaoController::class, 'liberar']);
    Route::delete('/exec/{id}', [ExecucaoController::class, 'destroy']);
});
