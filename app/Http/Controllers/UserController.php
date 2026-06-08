<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    /**
     * Get all users.
     */
    public function getUsers(): JsonResponse
    {
        $users = User::select('id', 'name', 'email')->get();
        
        return $this->sendResponse($users);
    }
}
