<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdminCommand extends Command
{
    protected $signature = 'admin:create {--name= : Display name} {--email= : Login email} {--password= : Password (omit to be prompted)} {--force : Reset an existing account without asking}';

    protected $description = 'Create (or reset) the portfolio admin account';

    public function handle(): int
    {
        $name = $this->stringOption('name') ?? text('Name', default: 'Sarthak Neupane', required: true);
        $email = Str::lower($this->stringOption('email') ?? text('Email', required: true));
        $password = $this->stringOption('password') ?? password('Password', required: true);

        $validator = Validator::make(compact('name', 'email', 'password'), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $exists = User::query()->where('email', $email)->exists();

        if ($exists && ! $this->option('force') && $this->input->isInteractive()
            && ! $this->confirm("{$email} already exists. Reset its password?")) {
            return self::FAILURE;
        }

        User::query()->updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password]);
        $this->components->info(($exists ? 'Updated' : 'Created')." admin {$email}.");

        return self::SUCCESS;
    }

    private function stringOption(string $name): ?string
    {
        $value = $this->option($name);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
