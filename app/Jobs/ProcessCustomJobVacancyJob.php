<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\CustomJobVacancy\CreateCustomJobVacancyAction;
use App\Enums\ProcessingStatus;
use App\Models\CustomJobApplication;
use App\Models\CustomJobVacancy;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Backoff(30)]
#[Tries(3)]
final class ProcessCustomJobVacancyJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        private readonly CustomJobVacancy $vacancy,
        private readonly CustomJobApplication $application,
    ) {}

    public function handle(CreateCustomJobVacancyAction $action): void
    {
        $vacancy = $this->vacancy;
        $application = $this->application;

        if (! $this->claim($vacancy, $application)) {
            Log::info('Skipping duplicate vacancy processing.', [
                'vacancy_id' => $vacancy->id,
                'application_id' => $application->id,
            ]);

            return;
        }

        try {
            $action->handle($vacancy, $vacancy->user);

            $vacancy->refresh();

            $vacancy->update([
                'status' => ProcessingStatus::COMPLETED->value,
                'current_step' => 'completed',
            ]);
            $application->update([
                'status' => ProcessingStatus::COMPLETED->value,
                'current_step' => 'completed',
            ]);

            Cache::increment('vacancies:gen:'.$vacancy->user_id);
            Cache::increment('applications:gen:'.$vacancy->user_id);
        } catch (Throwable $exception) {
            $vacancy->update([
                'status' => ProcessingStatus::FAILED->value,
                'current_step' => 'failed',
                'error_message' => $exception->getMessage(),
            ]);
            $application->update([
                'status' => ProcessingStatus::FAILED->value,
                'current_step' => 'failed',
                'error_message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /**
     * Atomically claim both rows for processing. FAILED is claimable so Laravel's
     * automatic retries still run after a caught failure; PROCESSING is exclusive
     * so a duplicate or concurrently redelivered job cannot start a second pipeline.
     */
    private function claim(CustomJobVacancy $vacancy, CustomJobApplication $application): bool
    {
        $claimable = [ProcessingStatus::PENDING->value, ProcessingStatus::FAILED->value];

        DB::beginTransaction();

        $claimedVacancy = CustomJobVacancy::query()
            ->whereKey($vacancy->id)
            ->whereIn('status', $claimable)
            ->update([
                'status' => ProcessingStatus::PROCESSING->value,
                'current_step' => 'parse',
                'error_message' => null,
            ]);

        $claimedApplication = CustomJobApplication::query()
            ->whereKey($application->id)
            ->whereIn('status', $claimable)
            ->update([
                'status' => ProcessingStatus::PROCESSING->value,
                'current_step' => 'parse',
                'error_message' => null,
            ]);

        if ($claimedVacancy !== 1 || $claimedApplication !== 1) {
            DB::rollBack();

            return false;
        }

        DB::commit();

        return true;
    }
}
