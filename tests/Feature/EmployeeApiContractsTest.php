<?php

namespace Tests\Feature;

use App\Http\Middleware\FormatApiResponse;
use App\Support\ApiPagination;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Tests\TestCase;

final class EmployeeApiContractsTest extends TestCase
{
    public function test_employee_and_organization_routes_share_the_error_response(): void
    {
        foreach (['employees', 'employees/career', 'department', 'headquarter'] as $endpoint) {
            $this->getJson('/api/v1/'.$endpoint)
                ->assertUnauthorized()
                ->assertExactJson(['code' => 401, 'data' => null, 'message' => 'Unauthenticated.']);
        }

        $this->postJson('/api/v1/employee-onboarding/submissions', [])
            ->assertUnprocessable()
            ->assertJsonPath('code', 422)
            ->assertJsonPath('data', null)
            ->assertJsonValidationErrors('id');
    }

    public function test_employee_list_routes_are_canonical_and_permission_gated(): void
    {
        $routes = app('router')->getRoutes();

        foreach (['employee.index', 'employees.career.index', 'department.index', 'headquarters.index'] as $name) {
            $middleware = $routes->getByName($name)->gatherMiddleware();
            $this->assertContains(FormatApiResponse::class, $middleware);
            $this->assertNotEmpty(array_filter($middleware, fn ($value) => str_starts_with($value, 'permission:')));
            $this->assertEmpty(array_filter($middleware, fn ($value) => str_starts_with($value, 'role:')));
        }

        $this->assertNull($routes->getByName('employee.archived'));
        $this->assertNull($routes->getByName('employee.view.career'));
    }

    public function test_paginator_uses_the_same_envelope_for_jsonb_collections(): void
    {
        $request = Request::create('/api/v1/employees/references/search?page=2&per_page=2', 'POST');
        $page = ApiPagination::fromRequest($request)->slice([['id' => 1], ['id' => 2], ['id' => 3]]);

        $this->assertSame([
            'code' => 200,
            'data' => [['id' => 3]],
            'message' => null,
            'meta' => ['pagination' => ['current_page' => 2, 'per_page' => 2, 'last_page' => 2, 'total' => 3]],
        ], ApiPayload::paginated($page)->getData(true));
    }
}
