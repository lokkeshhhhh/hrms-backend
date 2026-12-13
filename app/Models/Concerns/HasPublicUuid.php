<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

trait HasPublicUuid
{
    protected static function bootHasPublicUuid(): void
    {
        static::creating(function ($record): void {
            $record->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        if (($field ?? $this->getRouteKeyName()) === 'uuid' && (! is_string($value) || ! Str::isUuid($value))) {
            return $query->whereRaw('false');
        }

        return parent::resolveRouteBindingQuery($query, $value, $field);
    }
}
