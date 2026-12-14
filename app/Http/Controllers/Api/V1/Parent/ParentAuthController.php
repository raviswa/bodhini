<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Actions\ParentApi\RequestParentOtp;
use App\Actions\ParentApi\VerifyParentOtp;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentAuthController extends Controller
{
    public function requestOtp(Request $request, RequestParentOtp $requestParentOtp): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $result = $requestParentOtp->request($validated['phone']);

        return response()->json($result);
    }

    public function verifyOtp(Request $request, VerifyParentOtp $verifyParentOtp): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        return response()->json($verifyParentOtp->verify($validated['phone'], $validated['code']));
    }
}
