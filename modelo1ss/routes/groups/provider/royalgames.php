<?php

use App\Http\Controllers\Api\Games\GameController;
use Illuminate\Support\Facades\Route;

Route::post('/gold_api/game_callback', [GameController::class, 'webhookRoyalGamesGameCallback']);
Route::post('/gold_api/user_balance', [GameController::class, 'webhookRoyalGamesUserBalance']);
/*

*/