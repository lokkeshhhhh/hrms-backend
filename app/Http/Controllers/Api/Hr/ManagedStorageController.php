<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Models\StorageConnection;
use App\Models\StorageMigration;
use App\Models\StorageMigrationItem;
use App\Services\Storage\StorageConnectionService;
use App\Services\Storage\StorageMigrationService;
use App\Support\ApiPagination;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class ManagedStorageController extends Controller
{
    public function __construct(
        private readonly StorageConnectionService $connections,
        private readonly StorageMigrationService $migrations,
    ) {}

    public function connections(Request $request): JsonResponse
    {
        $page = ApiPagination::fromRequest($request);

        return ApiPayload::paginated(StorageConnection::orderBy('id')->paginate($page->perPage, page: $page->page));
    }

    public function configure(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'bucket' => ['required', 'string', 'regex:/^[a-z0-9][a-z0-9-]{1,61}[a-z0-9]$/D'],
            'region' => ['required', 'string', 'max:50', 'regex:/^[a-z]{2}(?:-[a-z0-9]+)+-[0-9]+$/D'],
            'prefix' => ['nullable', 'string', 'max:200', 'regex:~^[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*$~D'],

        ] + $this->credentialRules());

        return ApiPayload::send($this->connections->save($data, $request->user()), code: 201);
    }

    public function rotate(Request $request, StorageConnection $storageConnection): JsonResponse
    {
        $data = $request->validate($this->credentialRules());

        return ApiPayload::send($this->connections->rotate($storageConnection, $data, $request->user()));
    }

    private function credentialRules(): array
    {
        return [
            'authentication' => 'required|in:iam_role,access_key',
            'access_key' => 'required_if:authentication,access_key|prohibited_unless:authentication,access_key|string|max:128',
            'secret_key' => 'required_if:authentication,access_key|prohibited_unless:authentication,access_key|string|max:256',
            'session_token' => 'prohibited_unless:authentication,access_key|string|max:4096',
        ];
    }

    public function test(StorageConnection $storageConnection): JsonResponse
    {
        $passed = $this->connections->test($storageConnection);

        return ApiPayload::send(['connected' => $passed], $passed ? null : 'Storage connection test failed.', $passed ? 200 : 422);
    }

    public function preflight(StorageConnection $storageConnection): JsonResponse
    {
        return ApiPayload::send($this->migrations->preflight($storageConnection));
    }

    public function start(Request $request): JsonResponse
    {
        $data = $request->validate(['destination' => ['required', 'uuid', Rule::exists('storage_connections', 'uuid')]]);
        $destination = StorageConnection::where('uuid', $data['destination'])->firstOrFail();

        return ApiPayload::send($this->migrations->start($destination, $request->user())->load('destination'), code: 202);
    }

    public function history(Request $request): JsonResponse
    {
        $page = ApiPagination::fromRequest($request);

        return ApiPayload::paginated(StorageMigration::with('destination')->latest('id')->paginate($page->perPage, page: $page->page));
    }

    public function progress(StorageMigration $storageMigration): JsonResponse
    {
        $transferred = $storageMigration->items()->where('status', 'transferred');
        $progress = $transferred->selectRaw('count(*) as files, coalesce(sum(size_bytes), 0) as bytes')->first();

        return ApiPayload::send([
            'migration' => $storageMigration->load('destination'), 'transferred_files' => (int) $progress->files,
            'transferred_bytes' => (int) $progress->bytes, 'failed_items' => $storageMigration->items()->whereNotNull('failure')->count(),
        ]);
    }

    public function items(Request $request, StorageMigration $storageMigration): JsonResponse
    {
        $page = ApiPagination::fromRequest($request);

        return ApiPayload::paginated($storageMigration->items()->when($request->boolean('failed'),
            fn ($query) => $query->whereNotNull('failure'))->orderBy('id')->paginate($page->perPage, page: $page->page));
    }

    public function retry(Request $request, StorageMigration $storageMigration): JsonResponse
    {
        $this->migrations->retry($storageMigration, $request->user());

        return ApiPayload::send(message: 'Storage migration queued.', code: 202);
    }

    public function cancel(Request $request, StorageMigration $storageMigration): JsonResponse
    {
        $this->migrations->cancel($storageMigration, $request->user());

        return ApiPayload::send(message: 'Storage migration cancelled.');
    }

    public function cleanup(Request $request, StorageMigration $storageMigration, StorageMigrationItem $storageMigrationItem): JsonResponse
    {
        $this->migrations->cleanup($storageMigration, $storageMigrationItem, $request->user());

        return ApiPayload::send(message: 'Retained source copy deleted.');
    }
}
