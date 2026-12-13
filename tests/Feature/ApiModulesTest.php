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

    public function test_each_permission_defines_valid_seed_metadata(): void
    {
        foreach (Permission::cases() as $permission) {
            $definition = $permission->definition();

            $this->assertNotSame('', trim($definition->module), $permission->name);
            $this->assertNotSame('', trim($definition->label), $permission->name);
            $this->assertNotSame('', trim($definition->description), $permission->name);
            $this->assertSame([], array_diff($definition->defaultRoles, Permission::DEFAULT_ROLES), $permission->name);
        }
    }

    public function test_each_api_route_references_a_declared_permission(): void
    {
        foreach (app('router')->getRoutes() as $route) {
            foreach ($route->middleware() as $middleware) {
                if (! str_starts_with($middleware, 'permission:')) {
                    continue;
                }

                foreach (explode('|', substr($middleware, strlen('permission:'))) as $permission) {
                    $this->assertNotNull(Permission::tryFrom($permission), "Missing permission [{$permission}] for [{$route->uri()}].");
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

        foreach (Permission::cases() as $permission) {
            if ($permission->definition()->module === 'employee') {
                $this->assertStringStartsWith('employee.', $permission->value);
                $this->assertDoesNotMatchRegularExpression('/(?:^|\.)(?:employee[s]?\.|index$)/', substr($permission->value, strlen('employee.')));
            }
        }
    }
}
