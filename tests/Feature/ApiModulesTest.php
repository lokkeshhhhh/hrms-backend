<?php

namespace Tests\Feature;

use App\Enums\Permission;
use Tests\TestCase;

class ApiModulesTest extends TestCase
{
    public function test_management_endpoints_require_authentication(): void
    {
        foreach (['employees', 'attendance', 'timelog', 'leaves', 'salary', 'asset', 'user', 'project', 'job', 'department'] as $endpoint) {
            $this->getJson('/api/v1/'.$endpoint)->assertUnauthorized();
        }
    }

    public function test_authentication_endpoints_use_the_versioned_prefix(): void
    {
        $this->postJson('/api/v1/auth/login')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_employee_and_user_modules_use_write_endpoints_without_form_routes(): void
    {
        $routes = app('router')->getRoutes();

        foreach (['employee', 'department', 'subDepartment', 'designation', 'headquarters', 'user', 'role', 'permission'] as $module) {
            $this->assertNull($routes->getByName("$module.create"));
            $this->assertNull($routes->getByName("$module.edit"));
        }

        foreach (['department', 'subDepartment', 'designation', 'headquarters', 'user', 'role', 'permission'] as $module) {
            $this->assertSame(['POST'], $routes->getByName("$module.store")->methods());
            $this->assertSame(['PATCH'], $routes->getByName("$module.update")->methods());
        }

        $this->assertSame(['POST'], $routes->getByName('adminemployee.store')->methods());
        $this->assertSame(['POST'], $routes->getByName('employee.career.edit')->methods());
    }

    public function test_leave_routes_expose_lookup_data_and_resource_writes_without_form_routes(): void
    {
        $routes = app('router')->getRoutes();
        foreach ($routes as $route) {
            if (str_starts_with((string) $route->getName(), 'leaves.') && in_array('GET', $route->methods(), true)) {
                $this->assertDoesNotMatchRegularExpression('~/(?:create|edit)(?:/|$)~', $route->uri());
            }
        }

        $this->assertSame('api/v1/leaves/application-options', $routes->getByName('leaves.application-options')->uri());
        $this->assertSame('api/v1/leaves/employees/{employee}/types', $routes->getByName('leaves.employees.types')->uri());
        $this->assertSame(['POST'], $routes->getByName('leaves.store')->methods());
        $this->assertContains('PATCH', $routes->getByName('leaves.update')->methods());
        $this->getJson('/api/v1/leaves/application-options')->assertUnauthorized();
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

        $this->assertSame('api/v1/employees', $directory->uri());
        $this->assertContains('permission:employee.view', $directory->gatherMiddleware());
        $this->assertSame('api/v1/employees/{employee}/account', $routes->getByName('employee.createNewUser')->uri());
        $this->assertSame('api/v1/employee-onboarding/{hashedID}', $routes->getByName('employee.uploadDocumentsReferences')->uri());
        $this->assertSame('api/v1/employee-onboarding/submissions', $routes->getByName('employee.storeDocumentsAndReferences')->uri());

        foreach (Permission::cases() as $permission) {
            if ($permission->definition()->module === 'employee') {
                $this->assertStringStartsWith('employee.', $permission->value);
                $this->assertDoesNotMatchRegularExpression('/(?:^|\.)(?:employee[s]?\.|index$)/', substr($permission->value, strlen('employee.')));
            }
        }
    }
}
