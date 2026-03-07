<?php

namespace App\Http\Controllers;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="Homecare-go API",
 *     description="API Documentation for Admin Homecare"
 * )
 * @OA\Server(
 *     url="http://localhost:8000",
 *     description="Local Development"
 * )
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="Token"
 * )
 */
abstract class Controller
{
    //
}
