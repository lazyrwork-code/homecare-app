<?php

namespace App\Http\Controllers;

use App\Actions\Caregiver\CaregiverForgotPasswordAction;
use App\Actions\Caregiver\CaregiverLoginAction;
use App\Actions\Caregiver\CaregiverLogoutAction;
use App\Actions\Caregiver\CaregiverRegisterAction;
use App\Actions\Caregiver\CaregiverResetPasswordAction;
use App\Http\Requests\Caregiver\CaregiverForgotPasswordRequest;
use App\Http\Requests\Caregiver\CaregiverLoginRequest;
use App\Http\Requests\Caregiver\CaregiverRegisterRequest;
use App\Http\Requests\Caregiver\CaregiverResetPasswordRequest;
use App\Actions\Caregiver\CaregiverVerifyForgotPasswordOtpAction;
use App\Http\Requests\Caregiver\CaregiverVerifyForgotPasswordOtpRequest;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaregiverAuthController extends Controller
{
    use ApiResponse;

    // -------------------------------------------------------
    // Login
    // -------------------------------------------------------

    /**
     * @OA\Post(
     *     path="/api/caregiver/login",
     *     tags={"Caregiver - Auth"},
     *     summary="Login perawat dengan email & password",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(property="email", type="string", format="email"),
     *             @OA\Property(property="password", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function login(CaregiverLoginRequest $request, CaregiverLoginAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success('Login caregiver berhasil.', $result);
    }

    // -------------------------------------------------------
    // Logout
    // -------------------------------------------------------

    /**
     * @OA\Post(
     *     path="/api/caregiver/logout",
     *     tags={"Caregiver - Auth"},
     *     summary="Logout perawat",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function logout(Request $request, CaregiverLogoutAction $action): JsonResponse
    {
        $authorization = $request->header('Authorization');

        if (!$authorization || !str_starts_with($authorization, 'Bearer ')) {
            return $this->error('Token tidak ditemukan.', null, 401);
        }

        $result = $action->execute(substr($authorization, 7));

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success('Logout caregiver berhasil.');
    }

    // -------------------------------------------------------
    // Password
    // -------------------------------------------------------

    /**
     * @OA\Post(
     *     path="/api/caregiver/forgot-password",
     *     tags={"Caregiver - Auth"},
     *     summary="Kirim link reset password perawat",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(property="email", type="string", format="email")
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=422, description="Gagal")
     * )
     */
    public function forgotPassword(CaregiverForgotPasswordRequest $request, CaregiverForgotPasswordAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success($result['message']);
    }

    public function verifyForgotPasswordOtp(CaregiverVerifyForgotPasswordOtpRequest $request, CaregiverVerifyForgotPasswordOtpAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success($result['message'], ['reset_token' => $result['reset_token']]);
    }
    
    /**
     * @OA\Post(
     *     path="/api/caregiver/reset-password",
     *     tags={"Caregiver - Auth"},
     *     summary="Reset password perawat",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","token","password","password_confirmation"},
     *             @OA\Property(property="email", type="string", format="email"),
     *             @OA\Property(property="token", type="string"),
     *             @OA\Property(property="password", type="string"),
     *             @OA\Property(property="password_confirmation", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=422, description="Token invalid atau kedaluwarsa")
     * )
    */
    public function resetPassword(CaregiverResetPasswordRequest $request, CaregiverResetPasswordAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success('Password caregiver berhasil direset.');
    }
}