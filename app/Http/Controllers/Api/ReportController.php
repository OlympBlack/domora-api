<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReportRequest;
use App\Http\Resources\ReportResource;
use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use App\Services\PlatformService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function store(StoreReportRequest $request, PlatformService $platform): JsonResponse
    {
        $type = $request->string('reportable_type')->toString();
        $modelClass = $type === 'listing' ? Listing::class : User::class;

        $report = Report::create([
            'reporter_id' => $request->user()->id,
            'reportable_type' => $modelClass,
            'reportable_id' => $request->integer('reportable_id'),
            'reason' => $request->string('reason')->toString(),
            'details' => $request->string('details')->toString() ?: null,
        ]);

        $threshold = $platform->settingInt('listing_report_threshold', 3);
        $count = Report::where('reportable_type', $modelClass)->where('reportable_id', $report->reportable_id)->count();

        if ($count >= $threshold) {
            $platform->notifyAdmins(
                'report.threshold',
                'Seuil de signalements atteint',
                'Un contenu a atteint '.$count.' signalements distincts.',
                ['reportable_type' => $modelClass, 'reportable_id' => $report->reportable_id],
            );
        }

        $platform->audit($request->user(), 'report.created', Report::class, $report->id);

        return (new ReportResource($report))->response()->setStatusCode(201);
    }

    public function adminIndex(Request $request): AnonymousResourceCollection
    {
        return ReportResource::collection(
            Report::query()
                ->with(['reporter:id,name', 'reportable', 'handler:id,name'])
                ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
                ->latest()
                ->paginate($request->integer('per_page', 20)),
        );
    }

    public function update(Request $request, Report $report, PlatformService $platform): ReportResource
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['resolved', 'dismissed'])],
            'resolution_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $report->update([...$validated, 'handled_by' => auth()->id()]);
        $report->load('reportable');

        if ($validated['status'] === 'resolved' && $report->reportable instanceof Listing) {
            $listing = $report->reportable;
            $listing->update(['status' => 'archived', 'availability' => 'unavailable']);
            $platform->notify($listing->user, 'listing.archived', 'Annonce archivée', 'Votre annonce « '.$listing->title.' » a été archivée suite à un signalement.', ['listing_id' => $listing->id]);
        }

        $platform->audit(auth()->user(), 'report.updated', Report::class, $report->id, $validated);

        return new ReportResource($report->load(['reporter', 'reportable']));
    }
}
