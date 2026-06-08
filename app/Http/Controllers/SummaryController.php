<?php

namespace App\Http\Controllers;

use App\Services\ExpenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SummaryController extends Controller
{
    protected $expenseService;

    public function __construct(ExpenseService $expenseService)
    {
        $this->expenseService = $expenseService;
    }

    public function index(Request $request): JsonResponse
    {
        $summary = $this->expenseService->getUserSummary($request->user(), $request);
        
        return $this->sendResponse($summary);
    }

    public function weeklyChart(Request $request): JsonResponse
    {
        $data = $this->expenseService->getWeeklyChartData($request->user(), $request);

        return $this->sendResponse($data);
    }

    public function categoryChart(Request $request): JsonResponse
    {
        $data = $this->expenseService->getCategoryChartData($request->user(), $request);

        return $this->sendResponse($data);
    }
}
