<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ParentFaqController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => [],
            'message' => 'Campus FAQ will sync from WhatsApp knowledge base after Autom8 connect.',
        ]);
    }
}
