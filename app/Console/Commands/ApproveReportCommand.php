<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\ApproveReportAction;
use App\Models\Report;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ApproveReportCommand extends Command
{
    protected $signature = 'reports:approve {report_id : ID of the report to approve}';

    protected $description = 'Approve a report ingested in automated mode (status pending_review) and dispatch embedding for its news items. Facoltativo: la stessa azione è disponibile da FE / POST /api/reports/{report}/approve.';

    public function __construct(private readonly ApproveReportAction $action)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $reportId = (int) $this->argument('report_id');
        $report   = Report::find($reportId);

        if ($report === null) {
            $this->error("Report #{$reportId} not found.");

            return self::FAILURE;
        }

        $count = $report->newsItems()->count();

        try {
            $this->action->execute($report);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Report #{$reportId} approved. Dispatched {$count} EmbedNewsItemJob(s).");

        return self::SUCCESS;
    }
}
