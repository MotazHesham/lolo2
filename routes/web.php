<?php

use App\Http\Controllers\QuizSessionController;
use Illuminate\Support\Facades\Route;

// Quiz and replay pages
Route::get('/', fn () => view('quiz'));
Route::get('/replay', fn () => view('replay'));

// API for session save/list/show (used by quiz and replay)
Route::post('/api/save-session', [QuizSessionController::class, 'save']);
Route::get('/api/sessions', [QuizSessionController::class, 'list']);
Route::get('/api/session/{filename}', [QuizSessionController::class, 'show']);
