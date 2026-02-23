<?php

namespace App\Http\Controllers;

use App\Services\AshyaaAI;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AIController extends Controller
{
    public function __construct(
        private AshyaaAI $ai,
    ) {}

    public function analyze(Request $request): JsonResponse
    {
        $request->validate([
            'images' => 'required|array|min:1|max:5',
            'images.*' => 'required|string',  // base64 strings
        ]);

        $analysis = $this->ai->analyze($request->images);

        if (!$analysis) {
            return response()->json(['message' => 'AI analysis failed. Please try again.'], 500);
        }

        return response()->json(['analysis' => $analysis]);
    }
}
