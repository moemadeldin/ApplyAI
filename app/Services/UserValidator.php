<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\AuthException;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;
use SensitiveParameter;

final readonly class UserValidator
{
    public function validateUser(?User $user): void
    {
        throw_unless($user instanceof User, AuthException::class, 'Invalid credentials.', Response::HTTP_BAD_REQUEST);
    }

    public function validateUserIsActive(User $user): void
    {
        throw_unless($user->isActive(), AuthException::class, 'Authentication error.', Response::HTTP_FORBIDDEN);
    }

    public function validateUserCredentials(User $user, #[SensitiveParameter] string $password): void
    {
        /** @var string $hashedPassword */
        $hashedPassword = $user->password;

        throw_unless(Hash::check($password, $hashedPassword), AuthException::class, 'Invalid credentials.', Response::HTTP_BAD_REQUEST);
    }

    public function validateVerificationCode(User $user, string $verificationCode): void
    {
        $expiresAt = $user->verification_code_expire_at;

        throw_if(
            $user->verification_code !== $verificationCode
                || $expiresAt === null
                || Date::now()->greaterThan($expiresAt),
            AuthException::class,
            'Invalid Code.',
            Response::HTTP_BAD_REQUEST,
        );
    }
}
