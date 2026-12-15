<?php

namespace App\Modules\Auth\Http;

use App\Models\User;
use App\Modules\Auth\Http\Requests\LoginRequest;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

#[Group(name: 'Auth', description: 'Autenticação por sessão.')]
class AuthController
{
    #[Endpoint(operationId: 'auth.csrf', title: 'Obter token CSRF')]
    public function csrf(Request $request): JsonResponse
    {
        return response()->json(['token' => $request->session()->token()]);
    }

    #[Endpoint(operationId: 'auth.login', title: 'Iniciar sessão')]
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $credentials['is_active'] = true;

        if (! Auth::attemptWhen($credentials, fn (User $user): bool => $user->doctor()->exists())) {
            throw ValidationException::withMessages([
                'email' => 'Credenciais inválidas ou conta desativada.',
            ]);
        }

        $request->session()->regenerate();

        return $this->user($request);
    }

    #[Endpoint(operationId: 'auth.user', title: 'Consultar sessão')]
    public function user(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'name' => $user->name,
            'email' => $user->email,
            'csrf_token' => $request->session()->token(),
        ]);
    }

    #[Endpoint(operationId: 'auth.logout', title: 'Encerrar sessão')]
    public function logout(Request $request): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
