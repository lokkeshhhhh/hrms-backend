<?php

namespace Tests\Feature;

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
}
