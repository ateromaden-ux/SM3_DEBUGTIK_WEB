<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\RekapGrafikService;
use Illuminate\Http\Request;

class RekapGrafikApiController extends Controller
{
    public function __invoke(Request $request, RekapGrafikService $service)
    {
        $guru = $request->user();
        $guruId = $guru ? $guru->id : (auth('guru')->id() ?? auth()->id() ?? 5);
        $kuisId = $request->query('kuis_id');
        $materiId = $request->query('materi_id');

        $data = $service->getGrafikData($guruId, $kuisId, $materiId);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
