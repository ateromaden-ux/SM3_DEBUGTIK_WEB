<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\RekapGrafikService;
use Illuminate\Http\Request;

class RekapGrafikApiController extends Controller
{
    public function __invoke(Request $request, RekapGrafikService $service)
    {
        $guru = $request->user(); // Asumsi auth:guru
        $data = $service->getGrafikData($guru->id, $request->materi_id);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
