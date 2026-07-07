<?php

namespace App\Http\Controllers;

use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function events(Request $request, CalendarService $service): JsonResponse
    {
        $from = $request->filled('start') ? Carbon::parse($request->get('start')) : now()->startOfMonth();
        $to   = $request->filled('end')   ? Carbon::parse($request->get('end'))   : now()->endOfMonth();

        $sources = array_filter(explode(',', (string) $request->get('sources', '')));

        $events = $service->events($from, $to, $sources);

        return response()->json($events);
    }
}
