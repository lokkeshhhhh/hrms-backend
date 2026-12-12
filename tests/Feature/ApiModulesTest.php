<?php

namespace Tests\Feature;

use App\Enums\Permission;
use Tests\TestCase;

class ApiModulesTest extends TestCase
{
    public function test_management_endpoints_require_authentication(): void
    {
        foreach (['employees', 'attendance', 'timelog', 'leaves', 'salary', 'asset', 'user', 'project', 'job', 'department'] as $endpoint) {
            $this->getJson('/api/'.$endpoint)->assertUnauthorized();
        }
    }

    public function test_each_api_permission_is_seeded(): void
    {
        $definitions = config('hrms-permissions');
        unset($definitions['roles']);
        $permissionNames = collect($definitions)->flatMap(fn (array $module) => array_keys($module))->unique();

        $this->assertEqualsCanonicalizing(
            $permissionNames->values()->all(),
            array_map(static fn (Permission $permission): string => $permission->value, Permission::cases()),
        );

        foreach (app('router')->getRoutes() as $route) {
            foreach ($route->middleware() as $middleware) {
                if (! str_starts_with($middleware, 'permission:')) {
                    continue;
                }

                foreach (explode('|', substr($middleware, strlen('permission:'))) as $permission) {
                    $this->assertTrue($permissionNames->containsStrict($permission), "Missing permission [{$permission}] for [{$route->uri()}].");
                }
            }
        }
    }

    public function test_employee_routes_use_canonical_urls_and_permissions(): void
    {
        $routes = app('router')->getRoutes();
        $directory = $routes->getByName('employee.index');

        $this->assertSame('api/employees', $directory->uri());
        $this->assertContains('permission:employee.view', $directory->gatherMiddleware());
        $this->assertSame('api/employees/{employee}/account', $routes->getByName('employee.createNewUser')->uri());
        $this->assertSame('api/employee-onboarding/{hashedID}', $routes->getByName('employee.uploadDocumentsReferences')->uri());
        $this->assertSame('api/employee-onboarding/submissions', $routes->getByName('employee.storeDocumentsAndReferences')->uri());

        foreach (array_keys(config('hrms-permissions.employee')) as $key) {
            $this->assertStringStartsWith('employee.', $key);
            $this->assertDoesNotMatchRegularExpression('/(?:^|\.)(?:employee[s]?\.|index$)/', substr($key, strlen('employee.')));
        }
    }
}
