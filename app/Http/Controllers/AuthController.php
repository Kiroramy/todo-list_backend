<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Http\Controllers\AccessTokenController;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ServerRequestInterface;
use Exception;

class AuthController extends Controller 
{
    /**
     * Register a new user
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */

public function register(Request $request, ServerRequestInterface $serverRequest)
{
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|string|email|max:255',
        'password' => 'required|string|min:6',
        'is_admin' => 'boolean',
        'phone' => 'nullable|string',
        'role' => 'nullable|in:student,teacher,admin,parent,assistant',
    ]);

    // 🔹 تحقق من البيانات المكررة
    if (User::where('email', $validated['email'])->exists()) {
        return response()->json(['error' => 'Email already exists'], 400);
    }
    if (User::where('name', $validated['name'])->exists()) {
        return response()->json(['error' => 'Name already exists'], 400);
    }
    if (!empty($validated['phone']) && User::where('phone', $validated['phone'])->exists()) {
        return response()->json(['error' => 'Phone already exists'], 400);
    }

    // 🔹 إنشاء المستخدم
    $user = User::create([
        'name' => $validated['name'],
        'email' => $validated['email'],
        'password' => Hash::make($validated['password']),
        'is_admin' => $validated['is_admin'] ?? false,
        'phone' => $validated['phone'] ?? null,
        'role' => $validated['role'] ?? 'student',
    ]);

    // 🔹 إعداد بيانات إصدار التوكن
    $data = [
        'grant_type' => 'password',
        'client_id' => config('services.passport.client_id'),
        'client_secret' => config('services.passport.client_secret'),
        'username' => $validated['email'],
        'password' => $validated['password'],
        'scope' => '',
    ];

    try {
        /** @var ServerRequestInterface $psrRequest */
        $psrRequest = $serverRequest->withParsedBody($data);
        $response = new Response();

        // استدعاء إصدار التوكن
        $tokenResponse = app(AccessTokenController::class)->issueToken($psrRequest, $response);

        // قراءة بيانات التوكن من الاستجابة
        $tokenData = json_decode($tokenResponse->getContent(), true);

        // إرجاع البيانات مع التوكن
        return response()->json([
            'user' => $user,
            'token' => $tokenData,
        ], 201);

    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Registration succeeded but token generation failed',
            'details' => $e->getMessage(),
            'user' => $user, // يمكن إرجاع بيانات المستخدم حتى لو فشل التوكن
        ], 500);
    }
}


    /**
     * Login and issue access token using Passport
     *
     * @param ServerRequestInterface $serverRequest
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(ServerRequestInterface $serverRequest, Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        $data = $this->prepareTokenData($validated, 'password');

        try {
            $serverRequest = $serverRequest->withParsedBody($data);

            $response = new \Nyholm\Psr7\Response();
            return app(AccessTokenController::class)->issueToken($serverRequest, $response);
        } catch (Exception $e) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }
    }

    /**
     * Refresh access token
     *
     * @param ServerRequestInterface $serverRequest
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function refresh(ServerRequestInterface $serverRequest, Request $request)
    {
        $validated = $request->validate([
            'refresh_token' => 'required|string',
        ]);

        $data = [
            'grant_type' => 'refresh_token',
            'refresh_token' => $validated['refresh_token'],
            'client_id' => config('services.passport.client_id'),
            'client_secret' => config('services.passport.client_secret'),
            'scope' => '',
        ];

        try {
            $serverRequest = $serverRequest->withParsedBody($data);
            $response = new Response();
            return app(AccessTokenController::class)->issueToken($serverRequest, $response);
        } catch (Exception $e) {
            return response()->json(['error' => 'Invalid refresh token'], 401);
        }
    }

    /**
     * Prepare token data for OAuth2 requests
     *
     * @param array $validated
     * @param string $grantType
     * @return array
     */
    private function prepareTokenData(array $validated, string $grantType): array
    {
        return [
            'grant_type' => $grantType,
            'client_id' => config('services.passport.client_id'),
            'client_secret' => config('services.passport.client_secret'),
            'username' => $validated['email'] ?? null,
            'password' => $validated['password'] ?? null,
            'scope' => '',
        ];
    }
    function onlyUserData(Request $request){
        return response()->json([
            'user' => $request->user(),
            //'user_profile' => $request->user()->patientProfile ?? $request->user()->doctorProfile,
            'message' => 'User data retrieved successfully'
        ]);

    }
function allUserData(Request $request) {
    $user = $request->user();

    // نسخ بيانات المستخدم بدون تحميل العلاقة لتجنب التكرار
    $userData = $user->only(['id', 'name', 'email', 'phone', 'role', 'is_admin', 'created_at', 'updated_at']);

    $profile = $user->student_profile ?? $user->parent_profile;

    return response()->json([
        'user' => $userData,
        'user_profile' => $profile,
    ]);
}

}