<?php

namespace App\Http\Controllers;

/**
 * @OA\Tag(
 *     name="Ping",
 *     description="Ping Test API"
 * )
 */
class PingController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/ping",
     *     summary="Ping API",
     *     tags={"Ping"},
     *     @OA\Response(
     *         response=200,
     *         description="Success"
     *     )
     * )
     */
    public function index()
    {
        return response()->json([
            "message" => "pong"
        ]);
    }
}