<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Bank;
use Illuminate\Http\JsonResponse;

class BankController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $banks = Bank::orderBy('name')->get();
        
        return response()->json([
            'success' => true,
            'data' => $banks,
        ]);
    }
}
