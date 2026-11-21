<?php

declare(strict_types=1);

use App\Console\Commands\RecoverStaleProcessingVacancies;
use App\Enums\ProcessingStatus;
use App\Jobs\ProcessCustomJobVacancyJob;
use App\Models\CustomJobApplication;
use App\Models\CustomJobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

/**
 * @return array{vacancy: CustomJobVacancy, application: CustomJobApplication}
 */
function staleProcessingSetup(bool $stale): array
{
    $user = User::factory()->create();

    $vacancy = CustomJobVacancy::factory()->for($user)->create([
        'status' => ProcessingStatus::PROCESSING->value,
        'current_step' => 'parse',
    ]);
    $application = CustomJobApplication::factory()->for($user)->create([
        'custom_job_vacancy_id' => $vacancy->id,
        'status' => ProcessingStatus::PROCESSING->value,
    ]);

    if ($stale) {
        $cutoff = now()->subMinutes(16);
        DB::table('custom_job_vacancies')->where('id', $vacancy->id)->update(['updated_at' => $cutoff]);
    }

    return compact('vacancy', 'application');
}

beforeEach(function (): void {
    Queue::fake();
    config()->set('ai_services.processing_stale_minutes', 15);
});

it('recovers a stale PROCESSING vacancy and re-dispatches it', function (): void {
    $setup = staleProcessingSetup(true);

    resolve(RecoverStaleProcessingVacancies::class)->handle();

    Queue::assertPushed(ProcessCustomJobVacancyJob::class, 1);
    expect($setup['vacancy']->refresh()->status)->toBe(ProcessingStatus::PENDING)
        ->and($setup['application']->refresh()->status)->toBe(ProcessingStatus::PENDING);
});

it('leaves a fresh PROCESSING vacancy untouched', function (): void {
    $setup = staleProcessingSetup(false);

    resolve(RecoverStaleProcessingVacancies::class)->handle();

    Queue::assertNothingPushed();
    expect($setup['vacancy']->refresh()->status)->toBe(ProcessingStatus::PROCESSING);
});

it('dispatches each stale vacancy only once across two runs', function (): void {
    $setup = staleProcessingSetup(true);
    $command = resolve(RecoverStaleProcessingVacancies::class);

    // Simulated race: run A completes its guarded claim first, run B then sees
    // no PROCESSING row and must not dispatch a duplicate.
    $command->handle();
    $command->handle();

    Queue::assertPushed(ProcessCustomJobVacancyJob::class, 1);
});
