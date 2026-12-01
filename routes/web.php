<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CharacterController;
use App\Http\Controllers\CharacterCastingController;
use App\Http\Controllers\CharacterSpellController;
use App\Http\Controllers\SpellCollectionController;
use App\Http\Controllers\SpellController;
use App\Http\Controllers\SpellLoadoutController;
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
    Route::patch('/characters/{character}/slots', [CharacterCastingController::class, 'updateSlot'])->name('characters.slots.update');
    Route::patch('/characters/{character}/slots/configure', [CharacterCastingController::class, 'configure'])->name('characters.slots.configure');
    Route::post('/characters/{character}/rest', [CharacterCastingController::class, 'rest'])->name('characters.rest');
    Route::post('/characters/{character}/spells/{spell}/cast', [CharacterCastingController::class, 'cast'])->name('characters.spells.cast');
    Route::patch('/characters/{character}/spells/{spell}/resources', [CharacterSpellController::class, 'resources'])->name('characters.spells.resources');
    Route::post('/characters/{character}/loadouts', [SpellLoadoutController::class, 'store'])->name('characters.loadouts.store');
    Route::patch('/characters/{character}/loadouts/{loadout}', [SpellLoadoutController::class, 'update'])->name('characters.loadouts.update');
    Route::post('/characters/{character}/loadouts/{loadout}/apply', [SpellLoadoutController::class, 'apply'])->name('characters.loadouts.apply');
    Route::delete('/characters/{character}/loadouts/{loadout}', [SpellLoadoutController::class, 'destroy'])->name('characters.loadouts.destroy');
    Route::delete('/characters/{character}/concentration', [CharacterCastingController::class, 'stopConcentration'])->name('characters.concentration.destroy');
    Route::post('/characters/{character}/spells', [CharacterSpellController::class, 'store'])->name('characters.spells.store');
    Route::patch('/characters/{character}/spells/{spell}', [CharacterSpellController::class, 'update'])->name('characters.spells.update');
    Route::patch('/characters/{character}/spells/{spell}/notes', [CharacterSpellController::class, 'notes'])->name('characters.spells.notes');
    Route::get('/characters/{character}/spells/{spell}/image', [CharacterSpellController::class, 'image'])->name('characters.spells.image');
    Route::post('/characters/{character}/spells/{spell}/image', [CharacterSpellController::class, 'uploadImage'])->name('characters.spells.image.store');
    Route::delete('/characters/{character}/spells/{spell}/image', [CharacterSpellController::class, 'removeImage'])->name('characters.spells.image.destroy');
    Route::delete('/characters/{character}/spells/{spell}', [CharacterSpellController::class, 'destroy'])->name('characters.spells.destroy');
});

require __DIR__.'/auth.php';
