<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * Which side of the desk the account is signing up for.
     * Customers open tickets; agents work them. Admins are provisioned internally.
     */
    public string $account_type = 'requester';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
            'account_type' => ['required', 'in:requester,agent'],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        $role = Role::query()->firstOrCreate(
            ['name' => $validated['account_type']],
            [
                'label' => $validated['account_type'] === 'agent' ? 'Support Agent' : 'Requester',
                'description' => $validated['account_type'] === 'agent'
                    ? 'Handles, replies to and resolves assigned tickets.'
                    : 'Opens tickets and follows their progress.',
            ],
        );

        if (! $role->permissions()->exists()) {
            $role->syncDefaultPermissions();
        }

        unset($validated['account_type']);

        $user = User::create($validated + [
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        event(new Registered($user));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <form wire:submit="register">
        <!-- Account type -->
        <div>
            <x-input-label :value="__('I am signing up as')" />

            <div class="mt-2 grid grid-cols-2 gap-2">
                <label class="cursor-pointer">
                    <input type="radio" name="account_type" value="requester" wire:model="account_type" class="peer sr-only">
                    <span class="block rounded-lg border border-slate-200 px-3 py-2.5 text-center text-sm font-medium text-slate-600 transition peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 dark:border-slate-700 dark:text-slate-300 dark:peer-checked:bg-indigo-500/10 dark:peer-checked:text-indigo-300">
                        {{ __('Customer') }}
                    </span>
                </label>

                <label class="cursor-pointer">
                    <input type="radio" name="account_type" value="agent" wire:model="account_type" class="peer sr-only">
                    <span class="block rounded-lg border border-slate-200 px-3 py-2.5 text-center text-sm font-medium text-slate-600 transition peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 dark:border-slate-700 dark:text-slate-300 dark:peer-checked:bg-indigo-500/10 dark:peer-checked:text-indigo-300">
                        {{ __('Support agent') }}
                    </span>
                </label>
            </div>

            <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                {{ __('Customers open and follow tickets. Agents work the shared queue.') }}
            </p>

            <x-input-error :messages="$errors->get('account_type')" class="mt-2" />
        </div>

        <!-- Name -->
        <div class="mt-4">
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input wire:model="name" id="name" class="block mt-1 w-full" type="text" name="name" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input wire:model="email" id="email" class="block mt-1 w-full" type="email" name="email" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input wire:model="password" id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input wire:model="password_confirmation" id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800" href="{{ route('login') }}" wire:navigate>
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</div>
