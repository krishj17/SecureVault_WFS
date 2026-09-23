<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:254', 'unique:users,email'], 'password' => ['required', 'string', 'min:6']]);
        $user = User::create(['name' => Str::before(Str::lower(trim($data['email'])), '@'), 'email' => Str::lower(trim($data['email'])), 'password' => Hash::make($data['password'])]);
        return $this->authenticatedResponse($user, ['message' => 'User registered successfully!'], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::where('email', Str::lower(trim($data['email'])))->first();
        if (!$user || !Hash::check($data['password'], $user->password)) return response()->json(['message' => 'Invalid credentials.'], 401);
        return $this->authenticatedResponse($user, ['message' => 'Login successful!']);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        return response()->json(['user' => ['_id' => $user->id, 'email' => $user->email, 'createdAt' => $user->created_at, 'updatedAt' => $user->updated_at]]);
    }

    public function logout()
    {
        return response()->json(['message' => 'Logout successful!'])->withCookie(cookie('token', '', -60, '/', null, (bool) env('COOKIE_SECURE', false), true, false, 'Lax'));
    }

    private function authenticatedResponse(User $user, array $body, int $status = 200)
    {
        $header = $this->base64url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = $this->base64url(json_encode(['sub' => $user->id, 'iat' => time(), 'exp' => time() + 86400]));
        $signature = $this->base64url(hash_hmac('sha256', "$header.$payload", (string) config('app.key'), true));
        return response()->json($body, $status)->withCookie(cookie('token', "$header.$payload.$signature", 1440, '/', null, (bool) env('COOKIE_SECURE', false), true, false, 'Lax'));
    }

    private function base64url(string $value): string { return rtrim(strtr(base64_encode($value), '+/', '-_'), '='); }
}
