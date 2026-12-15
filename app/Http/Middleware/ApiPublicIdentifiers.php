<?php

namespace App\Http\Middleware;

use App\Support\ApiRecordTypes;
use App\Support\PublicIdentifiers;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class ApiPublicIdentifiers
{
    public function handle(Request $request, Closure $next): Response
    {
        $ids = new PublicIdentifiers;
        $route = (string) $request->route()?->getName();
        if (isset(ApiRecordTypes::RAW_PATHS[$route])) {
            [$parameter, $table] = ApiRecordTypes::RAW_PATHS[$route];
            $id = $ids->findInternal($table, $request->route($parameter), includeArchived: $route === 'user.forceDelete');
            abort_if($id === null, 404, 'Record not found.');
            $request->route()->setParameter($parameter, $id);
        }

        $request->query->replace($this->input($ids, $route, $request->query->all()));
        $body = $request->isJson() ? $request->json() : $request->request;
        $body->replace($this->input($ids, $route, $body->all()));
        $response = $next($request);
        if (! $response instanceof JsonResponse || $response->isEmpty()) {
            return $response;
        }

        $payload = json_decode((string) $response->getContent(), true);
        if (! is_array($payload)) {
            return $response;
        }
        $type = ApiRecordTypes::responseType($route, (string) $request->input('resource'));
        $references = [];
        $this->output($payload, $type, function (string $table, int|string $id) use (&$references): null {
            $references[$table][$id] = true;

            return null;
        });
        $ids->preload($references);

        return $response->setData($this->output($payload, $type, $ids->uuid(...)));
    }

    private function input(PublicIdentifiers $ids, string $route, array $data, string $prefix = ''): array
    {
        foreach ($data as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            if ($value === null || $value === '') {
                continue;
            }
            if ($route === 'employee.sendJoiningConfirmationEmail' && $path === 'document_fields' && is_string($value)) {
                $value = json_decode($value, true) ?? $value;
            }
            $table = match (true) {
                isset(ApiRecordTypes::LEAVE_INPUTS[$route][$path]) => ApiRecordTypes::LEAVE_INPUTS[$route][$path],
                $path === 'id' => ApiRecordTypes::BODY_IDS[$route] ?? null,
                $path === 'employee_id' && $route === 'employee.store' => null,
                $path === 'role_id' && in_array($route, ['adminemployee.store', 'employee.store', 'employee.additionalWorkDetails'], true) => null,
                $path === 'permission' && in_array($route, ['role.store', 'role.update'], true) => 'permissions',
                default => ApiRecordTypes::RELATION_FIELDS[Str::snake((string) $key)] ?? null,
            };
            if ($route === 'leaves.quotas.monthly.store' && $path === 'count' && is_array($value)) {
                $data[$key] = [];
                foreach ($value as $type => $quantities) {
                    $typeId = $ids->internal('leave_types', $type, 'count.'.$type);
                    $data[$key][$typeId] = $quantities;
                }
            } elseif ($table !== null && is_array($value) && array_is_list($value)) {
                $data[$key] = array_map(
                    fn ($entry, $index) => $entry === null ? null : $ids->internal($table, $entry, $path.'.'.$index),
                    $value,
                    array_keys($value),
                );
            } elseif ($table !== null && ! is_array($value)) {
                $data[$key] = $ids->internal($table, $value, $path);
            } elseif (is_array($value)) {
                $data[$key] = $this->input($ids, $route, $value, $path);
            }
        }

        return $data;
    }

    private function output(array $data, ?string $table, Closure $uuid): array
    {
        foreach ($data as $key => $value) {
            if (is_int($key)) {
                if (is_array($value)) {
                    $data[$key] = $this->output($value, $table, $uuid);
                }

                continue;
            }
            $field = Str::snake($key);
            if ($field === 'pivot' || $field === 'trace' || $field === 'exception') {
                unset($data[$key]);

                continue;
            }
            if ($field === 'employee_id' && array_key_exists('employee_code', $data)) {
                unset($data[$key]);

                continue;
            }
            if (is_array($value)) {
                $context = ApiRecordTypes::RELATION_OBJECTS[$field] ?? match (true) {
                    $field === 'data', $table === 'permissions' => $table,
                    default => null,
                };
                $data[$key] = $this->output($value, $context, $uuid);

                continue;
            }

            if (! is_int($value) && (! is_string($value) || ! ctype_digit($value))) {
                continue;
            }
            if ($field === 'id' && is_string($data['uuid'] ?? null) && Str::isUuid($data['uuid'])) {
                $data[$key] = $data['uuid'];

                continue;
            }
            $target = $field === 'id' ? $table : (ApiRecordTypes::RELATION_FIELDS[$field] ?? null);
            if ($target !== null) {
                $data[$key] = $uuid($target, $value);
            } elseif ($field === 'id' || str_ends_with($field, '_id') || str_ends_with($field, '_by')) {
                unset($data[$key]);
            }
        }

        return $data;
    }
}
