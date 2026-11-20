<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

class ApiResponse
{
    /** A single item (Resource), a plain list (Resource::collection) or any value. */
    public static function success(mixed $data = null, ?string $message = null, int $status = 200): JsonResponse
    {
        if ($data instanceof JsonResource) {
            $data = $data->resolve();
        }

        return self::make(true, $message ?? __('messages.success'), $data, null, null, null, $status);
    }

    /**
     * A paginated list.
     *
     * @param  class-string<JsonResource>|null  $resource
     * @param  array<string, mixed>  $meta  extra keys merged into `meta`
     */
    public static function paginated(
        LengthAwarePaginator $paginator,
        ?string $message = null,
        ?string $resource = null,
        array $meta = [],
    ): JsonResponse {
        $data = $resource
            ? $resource::collection($paginator->items())->resolve()
            : $paginator->items();

        return self::make(true, $message ?? __('messages.success'), $data, [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            ...$meta,
        ], null, null, 200);
    }

    public static function created(mixed $data = null, ?string $message = null): JsonResponse
    {
        return self::success($data, $message ?? __('messages.created'), 201);
    }

    public static function updated(mixed $data = null, ?string $message = null): JsonResponse
    {
        return self::success($data, $message ?? __('messages.updated'));
    }

    public static function deleted(?string $message = null): JsonResponse
    {
        return self::success(null, $message ?? __('messages.deleted'));
    }

    public static function error(
        string $message,
        mixed $errors = null,
        int $status = 400,
        string $reason = 'error',
        mixed $data = null,
    ): JsonResponse {
        return self::make(false, $message, $data, null, $errors, $reason, $status);
    }

    private static function make(bool $success, string $message, mixed $data, ?array $meta, mixed $errors, ?string $reason, int $status): JsonResponse
    {
        return response()->json([
            'success' => $success,
            'message' => $message,
            'data' => $data,
            'meta' => $meta,
            'errors' => $errors,
            'reason' => $reason,
        ], $status);
    }
}
