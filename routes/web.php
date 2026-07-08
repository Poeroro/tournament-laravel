<?php

use App\Http\Controllers\TournamentController;
use Illuminate\Support\Facades\Route;

// ─── Public ───────────────────────────────────────────────────────────────
Route::get('/', [TournamentController::class, 'index'])->name('tournaments.index');
Route::get('/t/{tournament}', [TournamentController::class, 'show'])->name('tournaments.show');
Route::get('/t/{tournament}/bracket', [TournamentController::class, 'bracket'])->name('tournaments.bracket');
Route::get('/t/{tournament}/standings', [TournamentController::class, 'standings'])->name('tournaments.standings');
Route::get('/t/{tournament}/participants', [TournamentController::class, 'participants'])->name('tournaments.participants');

// ─── Admin auth (public) ───────────────────────────────────────────────────
Route::get('/admin/login', [TournamentController::class, 'loginForm'])->name('admin.login');
Route::post('/admin/login', [TournamentController::class, 'authenticate'])->name('admin.authenticate');
Route::post('/admin/logout', [TournamentController::class, 'logout'])->name('admin.logout');

// ─── Admin (protected) ─────────────────────────────────────────────────────
Route::middleware('admin')->group(function () {
    Route::get('/admin', [TournamentController::class, 'adminIndex'])->name('admin.tournaments.index');
    Route::post('/admin/tournaments', [TournamentController::class, 'store'])->name('admin.tournaments.store');
    Route::get('/admin/tournaments/{tournament}', [TournamentController::class, 'adminShow'])->name('admin.tournaments.show');
    Route::post('/admin/tournaments/{tournament}/update', [TournamentController::class, 'update'])->name('admin.tournaments.update');
    Route::post('/admin/tournaments/{tournament}/destroy', [TournamentController::class, 'destroy'])->name('admin.tournaments.destroy');
    Route::post('/admin/tournaments/{tournament}/participants', [TournamentController::class, 'addParticipant'])->name('admin.tournaments.participants.store');
    Route::post('/admin/tournaments/{tournament}/generate', [TournamentController::class, 'generate'])->name('admin.tournaments.generate');
    Route::post('/admin/participants/{participant}', [TournamentController::class, 'updateParticipant'])->name('admin.participants.update');
    Route::post('/admin/participants/{participant}/remove', [TournamentController::class, 'removeParticipant'])->name('admin.participants.remove');
    Route::post('/admin/matches/{match}', [TournamentController::class, 'updateMatch'])->name('admin.matches.update');
});
