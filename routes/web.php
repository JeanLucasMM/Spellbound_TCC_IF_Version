<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CharacterController;
use App\Http\Controllers\CharacterSpellController;
use App\Http\Controllers\SpellCollectionController;
use App\Http\Controllers\SpellController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::get('/dashboard', [CharacterController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('/spell-collections', [SpellCollectionController::class, 'store'])->name('spell-collections.store');
    Route::patch('/spell-collections/{collection}', [SpellCollectionController::class, 'update'])->name('spell-collections.update');
    Route::delete('/spell-collections/{collection}', [SpellCollectionController::class, 'destroy'])->name('spell-collections.destroy');
    Route::resource('spells', SpellController::class)->except('show');
    Route::get('/characters/{character}/image', [CharacterController::class, 'image'])->name('characters.image');
    Route::resource('characters', CharacterController::class)->except('index');
    Route::post('/characters/{character}/spells', [CharacterSpellController::class, 'store'])->name('characters.spells.store');
    Route::patch('/characters/{character}/spells/{spell}', [CharacterSpellController::class, 'update'])->name('characters.spells.update');
    Route::delete('/characters/{character}/spells/{spell}', [CharacterSpellController::class, 'destroy'])->name('characters.spells.destroy');
});

require __DIR__.'/auth.php';
