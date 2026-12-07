<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Notifications\TwoFactorCode;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name'     => 'required|string|min:2|max:100',
            'contact'  => 'required|string',
            'state'    => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $contact = $request->contact;
        $isEmail = filter_var($contact, FILTER_VALIDATE_EMAIL);

        if ($isEmail) {
            $existingUser = User::where('email', $contact)->first();
            if ($existingUser) {
                if (! $existingUser->hasVerifiedEmail()) {
                    $existingUser->sendEmailVerificationNotification();

                    return response()->json([
                        'message' => 'An account with this email is waiting for verification. We sent a new verification link; check your inbox, then log in.',
                    ], 409);
                }

                return response()->json(['message' => 'Email already registered.'], 422);
            }
            $userData = ['email' => $contact];
        } else {
            $phone = preg_replace('/\s+|-/', '', $contact);
            if (User::where('phone', $phone)->exists()) {
                return response()->json(['message' => 'Phone number already registered.'], 422);
            }
            $userData = ['phone' => $phone];
        }

        $user = User::create(array_merge($userData, [
            'name'     => $request->name,
            'state'    => $request->state,
            'password' => Hash::make($request->password),
        ]));
        if ($user->email) {
            $user->sendEmailVerificationNotification();
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'user'  => $this->userResource($user),
            'token' => $token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'contact'  => 'required|string',
            'password' => 'required|string',
        ]);

        $contact = $request->contact;
        $isEmail = filter_var($contact, FILTER_VALIDATE_EMAIL);

        $user = $isEmail
            ? User::where('email', $contact)->first()
            : User::where('phone', preg_replace('/\s+|-/', '', $contact))->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'contact' => ['These credentials do not match our records.'],
            ]);
        }

        if ($user->is_banned) {
            $reason = $user->ban_reason ? " Reason: {$user->ban_reason}" : '';
            return response()->json(['message' => "Your account has been suspended.{$reason}"], 403);
        }

        if ($user->two_factor_enabled) {
            if (!$user->email) {
                return response()->json([
                    'message' => 'Two-factor authentication requires a verified email address.',
                ], 422);
            }
            $code = (string) random_int(100000, 999999);
            $user->update([
                'two_factor_code' => $code,
                'two_factor_code_expires_at' => now()->addMinutes(10),
            ]);
            $user->notify(new TwoFactorCode($code));
            return response()->json([
                'two_factor_required' => true,
                'contact' => $isEmail ? $user->email : $user->phone,
            ]);
        }

        $user->tokens()->delete();
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'user'  => $this->userResource($user),
            'token' => $token,
        ]);
    }

    public function verifyTwoFactor(Request $request): JsonResponse
    {
        $request->validate([
            'contact' => 'required|string',
            'code' => 'required|string|size:6',
        ]);

        $contact = $request->contact;
        $isEmail = filter_var($contact, FILTER_VALIDATE_EMAIL);
        $user = $isEmail
            ? User::where('email', $contact)->first()
            : User::where('phone', preg_replace('/\s+|-/', '', $contact))->first();

        if (!$user
            || !$user->two_factor_enabled
            || !$user->two_factor_code
            || !hash_equals((string) $user->two_factor_code, (string) $request->code)
            || !$user->two_factor_code_expires_at
            || $user->two_factor_code_expires_at->isPast()) {
            throw ValidationException::withMessages(['code' => ['The two-factor code is invalid or expired.']]);
        }

        $user->update(['two_factor_code' => null, 'two_factor_code_expires_at' => null]);
        $user->tokens()->delete();
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json(['user' => $this->userResource($user), 'token' => $token]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email']);
        $status = Password::sendResetLink(['email' => $request->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['email' => [__($status)]]);
        }

        return response()->json(['message' => 'Password reset link sent.']);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password)])->save();
                $user->tokens()->delete();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => [__($status)]]);
        }

        return response()->json(['message' => 'Password reset successfully.']);
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.']);
        }
        $user->sendEmailVerificationNotification();
        return response()->json(['message' => 'Verification link sent.']);
    }

    public function verifyEmail(Request $request, int $id, string $hash): JsonResponse
    {
        $user = User::findOrFail($id);
        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return response()->json(['message' => 'Invalid verification link.'], 403);
        }
        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }
        return response()->json(['message' => 'Email verified successfully.']);
    }

    public function enableTwoFactor(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->update(['two_factor_enabled' => true]);
        return response()->json(['message' => 'Two-factor authentication enabled.']);
    }

    public function disableTwoFactor(Request $request): JsonResponse
    {
        $request->validate(['password' => 'required|string']);
        $user = $request->user();
        if (!Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages(['password' => ['Password is incorrect.']]);
        }
        $user->update([
            'two_factor_enabled' => false,
            'two_factor_code' => null,
            'two_factor_code_expires_at' => null,
        ]);
        return response()->json(['message' => 'Two-factor authentication disabled.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userResource($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'Current password is incorrect.'], 422);
        }

        $user->update(['password' => Hash::make($request->password)]);
        $user->tokens()->delete();

        return response()->json(['message' => 'Password changed. Please log in again.']);
    }

    private function userResource(User $user): array
    {
        return [
            'id'         => $user->id,
            'name'       => $user->name,
            'username'   => $user->username,
            'email'      => $user->email,
            'phone'      => $user->phone,
            'state'      => $user->state,
            'bio'        => $user->bio,
            'avatar_url' => $user->avatar_url,
            'visibility' => $user->visibility,
            'role'             => $user->role,
            'is_banned'        => $user->is_banned,
            'is_shadow_banned' => $user->is_shadow_banned,
        ];
    }
}
