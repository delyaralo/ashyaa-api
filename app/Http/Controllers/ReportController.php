<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Services\ImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        private ImageService $imageService,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'listing_id' => 'nullable|exists:listings,id',
            'reported_user_id' => 'nullable|exists:users,id',
            'reason' => 'required|in:scam,fake_photos,wrong_category,offensive,item_mismatch,other',
            'description' => 'nullable|string|max:1000',
            'evidence' => 'nullable|image|max:5120',
        ]);

        $evidenceUrl = null;
        if ($request->hasFile('evidence')) {
            $result = $this->imageService->upload($request->file('evidence'), 'reports');
            $evidenceUrl = $result['image_url'];
        }

        $report = Report::create([
            'reporter_id' => $request->user()->id,
            'listing_id' => $request->listing_id,
            'reported_user_id' => $request->reported_user_id,
            'reason' => $request->reason,
            'description' => $request->description,
            'evidence_url' => $evidenceUrl,
        ]);

        return response()->json(['report' => $report], 201);
    }
}
