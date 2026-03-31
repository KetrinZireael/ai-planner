<?php

use App\Services\AnthropicService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/ask', function (Request $request, AnthropicService $anthropic) {
    $request->validate([
        'prompt' => 'required|string|max:2000',
    ]);

    return response()->json([
        'answer' => $anthropic->ask($request->string('prompt')),
        'model'  => config('anthropic.default_model'),
    ]);
});
