<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Http\Response;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    Sanctum::actingAs(User::factory()->create());
    config()->set('rate_limiting.light_attempts', 2);
});

test('throttles the job URL preview endpoint after the configured attempts', function (): void {
    for ($i = 0; $i < 2; $i++) {
        $this->postJson(route('custom-vacancies.preview'), [])
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    $this->postJson(route('custom-vacancies.preview'), [])
        ->assertStatus(Response::HTTP_TOO_MANY_REQUESTS);
});

test('throttles the cover letter endpoint after the configured attempts', function (): void {
    for ($i = 0; $i < 2; $i++) {
        $this->getJson(route('cover-letter.generate', ['customJobVacancy' => \Illuminate\Support\Str::uuid()]))
            ->assertStatus(Response::HTTP_NOT_FOUND);
    }

    $this->getJson(route('cover-letter.generate', ['customJobVacancy' => \Illuminate\Support\Str::uuid()]))
        ->assertStatus(Response::HTTP_TOO_MANY_REQUESTS);
});
