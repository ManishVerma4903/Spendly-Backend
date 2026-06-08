<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        // ✅ Validation
        $validation = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|min:6'
        ]);

        if ($validation->fails()) {
            return $this->sendError('Validation failed', 422, $validation->errors());
        }

        // ✅ Check user
        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return $this->sendError('Invalid email or password', 401);
        }

        // ✅ Generate token
        $token = $user->createToken('auth_token')->plainTextToken;

        // ✅ Safe user data (no password leak)
        $userData = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ];

        return $this->sendResponse([
            'token' => $token,
            'user' => $userData
        ], 'User logged in successfully');
    }

    public function register(Request $request): JsonResponse
    {
        // ✅ Validation
        $validation = Validator::make($request->all(), [
            'name' => 'required|min:3|max:20',
            'email' => 'required|email:rfc,dns|unique:users,email',
            'password' => 'required|min:6'
        ]);

        if ($validation->fails()) {
            return $this->sendError('Validation failed', 422, [
                'error' => $validation->errors()->all()
            ]);
        }

        // ✅ Create user
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // ✅ Safe response
        return $this->sendResponse([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ], 'User registered successfully', 201);
    }
}
