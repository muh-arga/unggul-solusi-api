<?php

use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Exception $exception, Request $request) {
            if ($request->is('api/*')) {
                $status = 500;
                $message = 'Terjadi kesalahan pada server';
                $errors = [];

                if ($exception instanceof ValidationException) {
                    $status = 422;
                    $message = 'Gagal memvalidasi data';
                    $errors = $exception->errors();
                } elseif ($exception instanceof ModelNotFoundException) {
                    $status = 404;
                    $message = 'Data tidak ditemukan';
                } elseif ($exception instanceof NotFoundHttpException) {
                    $status = 404;
                    $message = 'Data tidak ditemukan';
                } elseif ($exception instanceof HttpException) {
                    $status = $exception->getStatusCode();
                    $message = $exception->getMessage() ?: 'Terjadi kesalahan HTTP';
                } elseif ($exception instanceof Exception) {
                    $status = 500;
                    $message = 'Terjadi kesalahan pada server';
                    Log::error($exception);   
                } else {
                    Log::error($exception);
                }

                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'errors' => $errors,
                ], $status);
            }

            // Let Laravel handle non-API requests
            return null;
        });
    })->create();
