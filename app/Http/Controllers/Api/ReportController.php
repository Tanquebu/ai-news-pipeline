<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\ApproveReportAction;
use App\Actions\DeleteReportAction;
use App\Actions\IngestReportAction;
use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Report::withCount([
            'newsItems',
            'newsItems as processed_items_count' => fn ($q) => $q
                ->whereHas('cluster', fn ($cluster) => $cluster->whereNotNull('total_score')),
        ])
            ->orderByDesc('report_date')
            ->orderByDesc('ingested_at');

        $request->boolean('archived')
            ? $query->whereNotNull('archived_at')
            : $query->whereNull('archived_at');

        return response()->json($query->paginate(50));
    }

    public function archive(Report $report): JsonResponse
    {
        $report->update(['archived_at' => now()]);

        return response()->json($report->fresh());
    }

    public function unarchive(Report $report): JsonResponse
    {
        $report->update(['archived_at' => null]);

        return response()->json($report->fresh());
    }

    public function show(Report $report): JsonResponse
    {
        $report->load(['newsItems.sources', 'newsItems.tags']);

        return response()->json($report);
    }

    public function generators(): JsonResponse
    {
        $generators = Report::select('source_ai')
            ->distinct()
            ->orderBy('source_ai')
            ->pluck('source_ai');

        return response()->json($generators);
    }

    public function ingest(Request $request, IngestReportAction $action): JsonResponse
    {
        try {
            $data = $request->validate([
                'source_ai'   => ['required', 'string'],
                'report_date' => ['required', 'date_format:Y-m-d'],
                'items'       => ['required', 'array'],
            ]);

            $ingested = $action->execute($data, 'automated');
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->implode(' ');

            return response()->json(['error' => $message], 422);
        }

        return $ingested
            ? response()->json(['status' => 'ingested'], 201)
            : response()->json(['status' => 'duplicate'], 200);
    }

    public function approve(Report $report, ApproveReportAction $action): JsonResponse
    {
        try {
            $action->execute($report);
        } catch (InvalidArgumentException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json($report->fresh());
    }

    public function destroy(Report $report, DeleteReportAction $action): Response
    {
        $action->execute($report);

        return response()->noContent();
    }
}
