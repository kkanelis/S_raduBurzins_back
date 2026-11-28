<?php

namespace App\Http\Controllers;

use App\Models\SiteUpdate;
use Illuminate\Http\JsonResponse;

class SiteUpdateController extends Controller
{
    public function index(): JsonResponse
    {
        $updates = SiteUpdate::query()
            ->where('is_published', true)
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->get([
                'id',
                'title',
                'label',
                'text',
                'icon',
                'is_featured',
                'created_at',
            ]);

        return response()->json(['updates' => $updates]);
    }
}
