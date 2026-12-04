<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LocaleRequest;
use Illuminate\Http\JsonResponse;

/** Save the screen language the user chose, so every device opens in that language. */
class LocaleController extends Controller
{
    use ApiResponses;

    public function update(LocaleRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->forceFill(['locale' => $request->validated('locale')])->saveQuietly();

        return $this->ok(['locale' => $user->locale]);
    }
}
