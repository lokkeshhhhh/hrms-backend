<?php

namespace Tests\Feature;

use App\Http\Middleware\ApiPublicIdentifiers;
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

    public function test_employee_paths_reject_numeric_record_ids(): void
    {
        foreach (['employees/1', 'department/1', 'user/1', 'headquarter/1', 'employees/documents/1/download'] as $endpoint) {
            $this->getJson('/api/v1/'.$endpoint)->assertNotFound();
        }
    }

    public function test_public_response_uses_the_uuid_and_preserves_the_employee_code(): void
    {
        $uuid = 'c247af04-8b3e-489d-9cea-98119f573c87';
        $request = Request::create('/api/v1/employees');
        $request->setRouteResolver(fn () => app('router')->getRoutes()->getByName('employee.index'));
        $response = (new ApiPublicIdentifiers)->handle($request, fn () => ApiPayload::send([[
            'id' => 80,
            'uuid' => $uuid,
            'employee_code' => '10001',
            'employee_id' => '10001',
            'parent_id' => 20,
            'status' => 2,
        ]]));

        $this->assertSame([
            'id' => $uuid, 'uuid' => $uuid, 'employee_code' => '10001', 'status' => 2,
        ], $response->getData(true)['data'][0]);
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
