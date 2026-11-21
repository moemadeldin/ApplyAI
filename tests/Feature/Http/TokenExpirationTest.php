<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;

test('a token older than the configured expiration is rejected', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('expiry-test');

    DB::table('personal_access_tokens')
        ->where('id', $token->accessToken->id)
        ->update(['created_at' => now()->subDays(8)]);

    $this->withToken($token->plainTextToken)
        ->getJson(route('me.show'))
        ->assertUnauthorized();
});

test('a fresh token is still accepted', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('expiry-test');

    $this->withToken($token->plainTextToken)
        ->getJson(route('me.show'))
        ->assertOk();
});
