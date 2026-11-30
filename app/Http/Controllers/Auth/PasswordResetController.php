<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    public function forgot(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);
        Password::broker('users')->sendResetLink(['email' => $request->email]);

        return response()->json([
            'message' => 'Ja konts ar šo e-pastu eksistē, paroles atjaunošanas saite tikko tika nosūtīta.',
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::broker('users')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->password = Hash::make($password);
                $user->save();
                $user->tokens()->delete();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => ['Atjaunošanas saite ir nederīga vai tās derīguma termiņš ir beidzies.'],
            ]);
        }

        return response()->json(['message' => 'Parole veiksmīgi nomainīta.']);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', function (string $attribute, mixed $value, $fail) use ($request): void {
                if (! Hash::check((string) $value, $request->user()->password)) {
                    $fail('Pašreizējā parole nav pareiza.');
                }
            }],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $request->user()->update(['password' => Hash::make($validated['password'])]);
        $currentTokenId = $request->user()->currentAccessToken()?->getKey();
        $request->user()->tokens()
            ->when($currentTokenId !== null, fn ($query) => $query->where('id', '!=', $currentTokenId))
            ->delete();

        return response()->json(['message' => 'Parole nomainīta. Citas ierīces ir atvienotas.']);
    }
}
