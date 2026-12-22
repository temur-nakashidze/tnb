<?php

namespace App\Console\Commands;

use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

#[Signature('operator:create {--name= : Operator full name} {--email= : Operator email address} {--password= : Operator password (prompted if omitted)}')]
#[Description('Create the single operator account')]
class CreateOperatorCommand extends Command
{
    use ProfileValidationRules;

    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->components->error('An operator account already exists. Only one operator is allowed.');

            return self::FAILURE;
        }

        $name = $this->option('name') ?? $this->ask('Operator name');
        $email = $this->option('email') ?? $this->ask('Operator email');
        $password = $this->option('password');
        $passwordConfirmation = $password;

        if ($password === null) {
            $password = $this->secret('Operator password');
            $passwordConfirmation = $this->secret('Confirm operator password');
        }

        $normalizedEmail = is_string($email) ? Str::lower(trim($email)) : $email;

        $validator = Validator::make([
            'name' => is_string($name) ? trim($name) : $name,
            'email' => $normalizedEmail,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            ...$this->profileRules(),
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        /** @var array{name: string, email: string, password: string} $validated */
        $validated = $validator->validated();

        $operator = new User;
        $operator->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'email_verified_at' => now(),
        ])->save();

        $this->components->info("Operator account created for {$operator->email}.");

        return self::SUCCESS;
    }
}
