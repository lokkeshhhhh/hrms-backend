<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

final class CreateAdmin extends Command
{
    protected $signature = 'hrms:create-admin {email} {--name=}';

    protected $description = 'Create an HRMS administrator with a password entered at the prompt';

    public function handle(): int
    {
        $role = Role::where(['name' => 'admin', 'guard_name' => 'web'])->first();
        if (! $role) {
            $this->error('Run the permission seeder first.');

            return self::FAILURE;
        }

        $data = [
            'name' => $this->option('name') ?? $this->ask('Name'),
            'email' => strtolower(trim($this->argument('email'))),
            'password' => $this->secret('Password'),
        ];
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:72'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(fn () => User::create($validator->validated())->assignRole($role));
        $this->info('Administrator created.');

        return self::SUCCESS;
    }
}
