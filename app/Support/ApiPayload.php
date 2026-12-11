<?php

namespace App\Support;

use Illuminate\Contracts\Support\MessageProvider;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class ApiPayload
{
    public static function result(string $type, mixed $message): JsonResponse
    {
        $text = is_string($message) ? $message : '';
        $status = match (true) {
            preg_match('/unauthori[sz]ed|access denied|permission denied/i', $text) === 1 => 403,
            preg_match('/not found|no record found/i', $text) === 1 => 404,
            in_array($type, ['error', 'danger'], true) => 422,
            str_starts_with($text, 'An error occurred') => 422,
            default => 200,
        };

        return response()->json(['success' => $status < 400, 'message' => $message], $status);
    }

    public static function invalid(array|string|MessageProvider $errors): never
    {
        $messages = match (true) {
            $errors instanceof MessageProvider => $errors->getMessageBag()->getMessages(),
            is_string($errors) => ['request' => [$errors]],
            default => $errors,
        };

        throw ValidationException::withMessages($messages);
    }

    public static function exception(Throwable $exception): never
    {
        if ($exception instanceof ValidationException || $exception instanceof HttpExceptionInterface) {
            throw $exception;
        }

        report($exception);
        abort(500, 'The operation could not be completed.');
    }
}
