<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

#[Signature('app:create-admin
    {email? : The admin email address}
    {--name= : The display name}
    {--password= : The admin password (min 12 characters)}
    {--password-confirmation= : Confirm the admin password}')]
#[Description('Create an admin user')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $email = $this->argument('email') ?? $this->ask('Email address');
        $name = $this->option('name') ?? $this->ask('Name', 'Admin');

        $passwordOption = $this->option('password');
        $isNonInteractivePassword = $passwordOption !== null;

        if ($isNonInteractivePassword) {
            $password = $passwordOption;
            $confirmation = $this->option('password-confirmation') ?? $password;
        } else {
            $password = $this->secret('Password (at least 12 characters)');
            $confirmation = $this->secret('Confirm password');
        }

        if ($password !== $confirmation) {
            $this->error('The passwords do not match.');

            return self::FAILURE;
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:12', 'max:255'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = new User([
            'name' => $validator->validated()['name'],
            'email' => $validator->validated()['email'],
            'password' => Hash::make($validator->validated()['password']),
        ]);
        $user->is_admin = true;
        $user->save();

        $this->info("Admin {$user->email} created.");

        return self::SUCCESS;
    }
}