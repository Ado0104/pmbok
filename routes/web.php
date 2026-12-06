<?php

declare(strict_types=1);

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): Response {
    return response('Gestor de Proyectos PMBOK - Base inicial', 200);
})->name('home');
