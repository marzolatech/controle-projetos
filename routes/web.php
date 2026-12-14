<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('auth')->get('/seguranca/2fa', fn () => view('seguranca.dois-fatores'))
    ->name('seguranca.2fa');

Route::middleware(['auth', '2fa'])->get('/painel', fn () => view('painel'))
    ->name('painel');
