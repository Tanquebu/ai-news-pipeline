<?php

declare(strict_types=1);

namespace App\Actions;

use App\Jobs\EmbedNewsItemJob;
use App\Models\Report;
use InvalidArgumentException;

class ApproveReportAction
{
    /**
     * @throws InvalidArgumentException if the report is not pending_review
     */
    public function execute(Report $report): void
    {
        if ($report->status !== 'pending_review') {
            throw new InvalidArgumentException(
                "Report #{$report->id} has status '{$report->status}', expected 'pending_review'.",
            );
        }

        $report->update(['status' => 'approved']);

        $report->newsItems()->each(function ($item) {
            EmbedNewsItemJob::dispatch($item->id);
        });
    }
}
