<?php

namespace App\Support;

use Illuminate\Contracts\Support\MessageProvider;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class ApiPayload
{
    /**
     * Returns the standard HRMS JSON envelope with the supplied HTTP status and optional metadata.
     */
    public static function send(mixed $data = null, ?string $message = null, int $code = 200, array $meta = []): JsonResponse
    {
        $payload = ['code' => $code, 'data' => $data, 'message' => $message];
        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $code);
    }

    /**
     * Returns the current page in the standard envelope along with record counts and page information.
     */
    public static function paginated(LengthAwarePaginator $page, array $meta = []): JsonResponse
    {
        return self::send($page->items(), meta: ['pagination' => [
            'current_page' => $page->currentPage(),
            'per_page' => $page->perPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ]] + $meta);
    }

    /**
     * Normalizes older JSON responses while preserving validation errors and avoiding internal server error details.
     */
    public static function format(Response $response): Response
    {
        if (! $response instanceof JsonResponse || $response->isEmpty()) {
            return $response;
        }

        $payload = json_decode((string) $response->getContent(), true);
        $code = $response->getStatusCode();
        if (is_array($payload) && ($payload['code'] ?? null) === $code
            && array_key_exists('data', $payload) && array_key_exists('message', $payload)) {
            return $response;
        }

        $fields = is_array($payload) && ! array_is_list($payload) ? $payload : ['data' => $payload];
        $message = $fields['message'] ?? $fields['error'] ?? (is_string($fields['success'] ?? null) ? $fields['success'] : null);
        $data = array_key_exists('data', $fields)
            ? $fields['data']
            : (array_diff_key($fields, array_flip(['code', 'message', 'error', 'success', 'errors'])) ?: null);
        $body = [
            'code' => $code,
            'data' => $code >= 400 ? null : $data,
            'message' => $code >= 500 ? 'The operation could not be completed.' : $message,
        ];
        if (isset($fields['errors'])) {
            $body['errors'] = $fields['errors'];
        }

        return $response->setData($body);
    }

    /**
     * Maps the application's legacy result type and message to a JSON response with the appropriate status.
     */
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

    /**
     * Converts validation messages into the normal field-level API errors.
     */
    public static function invalid(array|string|MessageProvider $errors): never
    {
        $messages = match (true) {
            $errors instanceof MessageProvider => $errors->getMessageBag()->getMessages(),
            is_string($errors) => ['request' => [$errors]],
            default => $errors,
        };

        throw ValidationException::withMessages($messages);
    }

    /**
     * Rethrows validation and HTTP exceptions. Reports unexpected failures and aborts with a generic server error.
     */
    public static function exception(Throwable $exception): never
    {
        if ($exception instanceof ValidationException || $exception instanceof HttpExceptionInterface) {
            throw $exception;
        }

        report($exception);
        abort(500, 'The operation could not be completed.');
    }
}
