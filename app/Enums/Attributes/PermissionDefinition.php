<?php

namespace App\Enums\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
final readonly class PermissionDefinition
{
    /** @param list<string> $defaultRoles */
    public function __construct(
        public string $module,
        public string $label,
        public string $description,
        public array $defaultRoles,
    ) {}
}
