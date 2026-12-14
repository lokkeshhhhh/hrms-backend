<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class ApiPagination
{
    private function __construct(public int $page, public int $perPage) {}

    /**
     * Validates page size and position using the shared HRMS API pagination limits.
     */
    public static function fromRequest(Request $request): self
    {
        $input = $request->validate([
            'page' => 'sometimes|required|integer|between:1,1000000000',
            'per_page' => 'sometimes|required|integer|between:1,100',
        ]);

        return new self((int) ($input['page'] ?? 1), (int) ($input['per_page'] ?? 25));
    }

    /** Paginate lists stored inside a JSONB value. Queryable records use LengthAwarePaginator from Eloquent. */
    public function slice(array $items): LengthAwarePaginator
    {
        return new LengthAwarePaginator(
            array_slice($items, ($this->page - 1) * $this->perPage, $this->perPage),
            count($items),
            $this->perPage,
            $this->page,
        );
    }
}
