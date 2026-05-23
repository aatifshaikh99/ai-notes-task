<?php

use App\Http\Controllers\Api\NoteController;
use Illuminate\Support\Facades\Route;

Route::get('notes', [NoteController::class, 'index']);
Route::post('notes', [NoteController::class, 'store']);

Route::middleware('throttle:ai')->group(function () {
    Route::post('notes/search', [NoteController::class, 'semanticSearch']);
    Route::post('notes/{id}/summary', [NoteController::class, 'generateSummary'])->whereNumber('id');
});

Route::get('notes/{id}', [NoteController::class, 'show'])->whereNumber('id');
Route::put('notes/{id}', [NoteController::class, 'update'])->whereNumber('id');
Route::delete('notes/{id}', [NoteController::class, 'destroy'])->whereNumber('id');
