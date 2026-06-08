<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AuthController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\SummaryController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\BankAccountController;
use App\Http\Controllers\Api\BankController;
use App\Http\Controllers\BudgetController;



Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::get('/get-users', [UserController::class, 'getUsers']);
Route::get('banks', [BankController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::apiResource('expenses', ExpenseController::class);
    Route::get('expenses-categories', [ExpenseController::class, 'categories']);
    Route::get('summary', [SummaryController::class, 'index']);
    Route::get('account/summary', [BankAccountController::class, 'summary']);
    Route::get('summary/weekly-chart', [SummaryController::class, 'weeklyChart']);
    Route::get('summary/category-chart', [SummaryController::class, 'categoryChart']);
    Route::post('transactions', [TransactionController::class, 'store']);
    Route::post('bank-accounts/transfer', [BankAccountController::class, 'transfer']);
    Route::apiResource('bank-accounts', BankAccountController::class);
    Route::patch('bank-accounts/{bankAccount}/default', [BankAccountController::class, 'setDefault']);
    Route::apiResource('budgets', BudgetController::class);
});

