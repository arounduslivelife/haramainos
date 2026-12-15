<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\ApiToken;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\ChromePrint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends BaseApiController
{
    public function appConfig(): JsonResponse
    {
        return $this->ok([
            'app_name' => 'HaramainOS',
            'travel_name' => Setting::getValue('travel_name', 'HaramainOS Travel'),
            'travel_phone' => Setting::getValue('travel_phone', ''),
            'travel_email' => Setting::getValue('travel_email', ''),
            'travel_address' => Setting::getValue('travel_address', ''),
            'travel_ppiu' => Setting::getValue('travel_ppiu', ''),
            'logo_url' => ChromePrint::storageAssetUrl(Setting::getValue('travel_logo_path', '')),
            'brand_color' => Setting::getValue('travel_brand_color', '#065f46'),
            'ai_ocr_enabled' => Setting::getValue('ai_ocr_enabled', '0') === '1' && ! empty(Setting::getValue('gemini_api_key', '')),
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return $this->error('Email atau password salah.', 401);
        }

        if (! $user->is_active) {
            return $this->error('Akun Anda sedang dinonaktifkan.', 403);
        }

        $plainToken = Str::random(60);
        ApiToken::create([
            'user_id' => $user->id,
            'name' => $validated['device_name'] ?? 'flutter-client',
            'token' => hash('sha256', $plainToken),
            'expires_at' => now()->addDays(30),
        ]);

        ActivityLogger::log(
            action: 'login',
            module: 'auth_api',
            description: "Login API oleh {$user->name} ({$user->email}).",
            subject: $user
        );

        return $this->ok([
            'token' => $plainToken,
            'token_type' => 'Bearer',
            'expires_in_days' => 30,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ], 'Login berhasil.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->ok([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'travel' => [
                'name' => Setting::getValue('travel_name', 'HaramainOS Travel'),
                'logo_url' => ChromePrint::storageAssetUrl(Setting::getValue('travel_logo_path', '')),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var ApiToken|null $token */
        $token = $request->attributes->get('api_token');
        $token?->delete();

        return $this->ok(null, 'Logout berhasil.');
    }
}

