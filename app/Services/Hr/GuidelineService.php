<?php

namespace App\Services\Hr;

use App\Models\CMS;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class GuidelineService
{
    /**
     * Lists guidelines for the module overview.
     */
    public function index(User $user): array
    {
        return ['guidelines' => $this->visibleTo($user)->latest('updated_at')->get()];
    }

    /**
     * Returns details for the selected guideline.
     */
    public function show(User $user, string $slug): array
    {
        return ['guideline' => $this->visibleTo($user)->where('slug', $slug)->firstOrFail()];
    }

    /**
     * Builds the query for guidelines visible to the supplied employee.
     */
    private function visibleTo(User $user): Builder
    {
        $department = $user->employee?->department_id;

        return CMS::where('visible_on', 0)->where('status', 1)
            ->where(function (Builder $query) use ($user): void {
                $query->whereNull('role_id');
                foreach ($user->roles->modelKeys() as $roleId) {
                    $query->orWhereRaw("? = ANY(string_to_array(role_id, ','))", [(string) $roleId]);
                }
            })->where(function (Builder $query) use ($department): void {
                $query->whereNull('department_id');
                if ($department !== null) {
                    $query->orWhereRaw("? = ANY(string_to_array(department_id, ','))", [(string) $department]);
                }
            });
    }
}
