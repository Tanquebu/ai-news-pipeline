<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\EmbedNewsItemJob;
use App\Models\NewsItem;
use App\Models\Report;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class ApproveReportCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_approves_pending_review_report_and_dispatches_embed_jobs(): void
    {
        Bus::fake();

        $report = $this->createPendingReportWithItems(2);

        $this->artisan('reports:approve', ['report_id' => $report->id])
            ->assertExitCode(0);

        $this->assertSame('approved', $report->fresh()->status);
        Bus::assertDispatchedTimes(EmbedNewsItemJob::class, 2);
    }

    public function test_fails_for_unknown_report(): void
    {
        $this->artisan('reports:approve', ['report_id' => 99999])
            ->assertExitCode(1);
    }

    public function test_fails_for_report_not_pending_review(): void
    {
        Bus::fake();

        $report = $this->createPendingReportWithItems(1, status: 'pre_approved');

        $this->artisan('reports:approve', ['report_id' => $report->id])
            ->assertExitCode(1);

        $this->assertSame('pre_approved', $report->fresh()->status);
        Bus::assertNothingDispatched();
    }

    // --- helpers ---

    private function createPendingReportWithItems(int $count, string $status = 'pending_review'): Report
    {
        static $seq = 0;
        $seq++;

        $report = Report::create([
            'report_date'  => '2026-05-15',
            'source_ai'    => 'codex',
            'ingest_mode'  => 'automated',
            'status'       => $status,
            'payload'      => ['items' => []],
            'payload_hash' => str_repeat((string) $seq, 64),
            'ingested_at'  => now(),
        ]);

        for ($i = 0; $i < $count; $i++) {
            NewsItem::create([
                'report_id' => $report->id,
                'section'   => 'strategic',
                'title'     => "Item {$i}",
                'summary'   => 'Summary',
                'entities'  => [],
                'raw_tags'  => [],
            ]);
        }

        return $report;
    }
}
