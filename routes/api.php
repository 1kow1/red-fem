<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Fase 0+1: fundação e schema. As rotas de cada módulo (auth, usuários,
| pacientes, consultas, formulários e execuções) serão adicionadas nas
| próximas fases, preservando os contratos do Spring Boot.
|
*/

Route::get('/health', fn () => response()->json(['status' => 'ok']));
