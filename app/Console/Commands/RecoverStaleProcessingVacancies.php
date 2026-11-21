<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ProcessingStatus;
use App\Jobs\ProcessCustomJobVacancyJob;
use App\Models\CustomJobApplication;
use App\Models\CustomJobVacancy;
use Carbon\CarbonInterface;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Description('requeues vacancies stuck in PROCESSING for longer than the configured threshold')]
#[Signature('vacancies:recover-stale')]
final class RecoverStaleProcessingVacancies extends Command
{
    public function handle(): void
    {
        $configured = config('ai_services.processing_stale_minutes', 15);
        $minutes = is_int($configured) && $configured > 0 ? $configured : 15;
        $cutoff = now()->subMinutes($minutes);

        CustomJobVacancy::query()
            ->where('status', ProcessingStatus::PROCESSING->value)
            ->where('updated_at', '<', $cutoff)
            ->eachById(fn (CustomJobVacancy $vacancy): null => $this->recover($vacancy, $cutoff));
    }

    private function recover(CustomJobVacancy $vacancy, CarbonInterface $cutoff): null
    {
        DB::beginTransaction();

        $claimed = CustomJobVacancy::query()
            ->whereKey($vacancy->id)
            ->where('status', ProcessingStatus::PROCESSING->value)
            ->where('updated_at', '<', $cutoff)
            ->update([
                'status' => ProcessingStatus::PENDING->value,
                'current_step' => null,
                'error_message' => null,
            ]);

        if ($claimed !== 1) {
            DB::rollBack();

            return null;
        }

        $application = $vacancy->customJobApplications()->first();

        if ($application === null) {
            DB::rollBack();

            return null;
        }

        CustomJobApplication::query()
            ->whereKey($application->id)
            ->update([
                'status' => ProcessingStatus::PENDING->value,
                'current_step' => null,
                'error_message' => null,
            ]);

        DB::commit();

        ProcessCustomJobVacancyJob::dispatch($vacancy->refresh(), $application->refresh());

        return null;
    }
}
