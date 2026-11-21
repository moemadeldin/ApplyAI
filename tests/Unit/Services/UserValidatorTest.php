<?php

declare(strict_types=1);
use App\Enums\Status;
use App\Exceptions\AuthException;
use App\Models\User;
use App\Services\UserValidator;
use Illuminate\Http\Response;

beforeEach(function (): void {
    $this->validator = new UserValidator();
});

test('user is not found', function (): void {

    $this->expectException(AuthException::class);
    $this->expectExceptionMessage('Invalid credentials.');
    $this->expectExceptionCode(Response::HTTP_BAD_REQUEST);

    $this->validator->validateUser(null);
});
test('user is found', function (): void {
    $user = User::factory()->create();

    $this->validator->validateUser($user);

    expect(true)->toBeTrue();

});
test('user is not active', function (): void {

    $user = User::factory()->create(['status' => Status::INACTIVE]);

    $this->expectException(AuthException::class);
    $this->expectExceptionMessage('Authentication error.');
    $this->expectExceptionCode(Response::HTTP_FORBIDDEN);

    $this->validator->validateUserIsActive($user);
});
test('user is active', function (): void {

    $user = User::factory()->create(['status' => Status::ACTIVE]);

    $this->validator->validateUserIsActive($user);

    expect(true)->toBeTrue();

});
test('user passes wrong credentials', function (): void {

    $user = User::factory()->create(['password' => '0123456789Aa']);

    $this->expectException(AuthException::class);
    $this->expectExceptionMessage('Invalid credentials.');
    $this->expectExceptionCode(Response::HTTP_BAD_REQUEST);

    $this->validator->validateUserCredentials($user, '0123456789');
});
test('user passes correct credentials', function (): void {

    $user = User::factory()->create(['password' => '0123456789Aa']);

    $this->validator->validateUserCredentials($user, '0123456789Aa');

    expect(true)->toBeTrue();

});
test('user passes wrong verfiication code', function (): void {

    $user = User::factory()->create(['verification_code' => '2222']);

    $this->expectException(AuthException::class);
    $this->expectExceptionMessage('Invalid Code.');
    $this->expectExceptionCode(Response::HTTP_BAD_REQUEST);

    $this->validator->validateVerificationCode($user, '2223');

});
test('user passes correct verfiication code', function (): void {

    $user = User::factory()->create([
        'verification_code' => '2222',
        'verification_code_expire_at' => now()->addMinutes(5),
    ]);

    $this->validator->validateVerificationCode($user, '2222');

    expect(true)->toBeTrue();

});

test('user passes an expired verification code', function (): void {

    $user = User::factory()->create([
        'verification_code' => '2222',
        'verification_code_expire_at' => now()->subMinute(),
    ]);

    $this->expectException(AuthException::class);
    $this->expectExceptionMessage('Invalid Code.');
    $this->expectExceptionCode(Response::HTTP_BAD_REQUEST);

    $this->validator->validateVerificationCode($user, '2222');

});

test('user passes a verification code with no expiry set', function (): void {

    $user = User::factory()->create([
        'verification_code' => '2222',
        'verification_code_expire_at' => null,
    ]);

    $this->expectException(AuthException::class);
    $this->expectExceptionMessage('Invalid Code.');
    $this->expectExceptionCode(Response::HTTP_BAD_REQUEST);

    $this->validator->validateVerificationCode($user, '2222');

});
