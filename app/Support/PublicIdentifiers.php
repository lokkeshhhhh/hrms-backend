<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PublicIdentifiers
{
    public const TABLES = [
        'users', 'roles', 'permissions', 'personal_access_tokens', 'activity_log', 'countries',
        'departments', 'sub_departments', 'designations', 'headquarters', 'headquarter_key_persons',
        'employees', 'employee_document_types', 'employee_document_requests', 'employee_documents', 'career_histories',
        'model_has_roles', 'model_has_permissions', 'role_has_permissions',
    ];

    private array $available = [];

    private array $public = [];

    /**
     * Resolves a public UUID to the internal record key or raises a validation error for the submitted field.
     */
    public function internal(string $table, mixed $uuid, string $field): int
    {
        return $this->findInternal($table, $uuid)
            ?? throw ValidationException::withMessages([$field => 'Select a valid record UUID.']);
    }

    /**
     * Validates and looks up a public UUID, with optional access to archived rows.
     */
    public function findInternal(string $table, mixed $uuid, bool $includeArchived = false): ?int
    {
        if (! is_string($uuid) || ! Str::isUuid($uuid) || ! $this->hasUuid($table)) {
            return null;
        }

        $uuid = strtolower($uuid);
        $query = DB::table($table)->where('uuid', $uuid);
        if (! $includeArchived && in_array($table, self::TABLES, true) && ! str_contains($table, '_has_')) {
            $query->whereNull('deleted_at');
        }
        $id = $query->value('id');
        if ($id === null) {
            return null;
        }
        $this->public[$table][$id] = $uuid;

        return (int) $id;
    }

    /** Load response identifiers by table, including historical associations. */
    public function preload(array $references): void
    {
        foreach ($references as $table => $ids) {
            $missing = array_diff_key($ids, $this->public[$table] ?? []);
            if ($missing === [] || ! $this->hasUuid($table)) {
                continue;
            }
            $this->public[$table] = ($this->public[$table] ?? [])
                + DB::table($table)->whereIntegerInRaw('id', array_keys($missing))->pluck('uuid', 'id')->all();
        }
    }

    /**
     * Reads a previously cached public UUID for the internal record key.
     */
    public function uuid(string $table, int|string $id): ?string
    {
        return $this->public[$table][$id] ?? null;
    }

    /**
     * Checks and caches whether the table supports public UUIDs.
     */
    private function hasUuid(string $table): bool
    {
        return $this->available[$table] ??= in_array($table, self::TABLES, true)
            || Schema::hasColumn($table, 'uuid');
    }
}
