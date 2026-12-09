<x-guest-layout>
    <div class="mb-7">
        <div class="flex items-start gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-orange-50 text-orange-600 ring-1 ring-orange-100" aria-hidden="true">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m16-11v6m3-3h-6M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" />
                </svg>
            </div>
            <div>
                <p class="kinetic-eyebrow">Customer registration</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Create your account</h1>
                <p class="mt-2 text-sm leading-6 text-slate-500">
                    Keep your vehicle details, service bookings, and repair updates together.
                </p>
            </div>
        </div>

        <div class="mt-5 flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-slate-50/80 px-4 py-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-teal-700 shadow-sm" aria-hidden="true">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                </svg>
            </span>
            <div>
                <p class="text-sm font-semibold text-slate-800">Made for vehicle owners</p>
                <p class="mt-0.5 text-xs leading-5 text-slate-500">Your account is set up with customer access.</p>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="name" :value="__('Full name')" />
            <x-text-input id="name" class="mt-1.5 block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" placeholder="Your name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="you@example.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="mt-1.5 block w-full"
                          type="password"
                          name="password"
                          required autocomplete="new-password"
                          placeholder="Create a password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
            <x-text-input id="password_confirmation" class="mt-1.5 block w-full"
                          type="password"
                          name="password_confirmation"
                          required autocomplete="new-password"
                          placeholder="Enter your password again" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="mt-2 w-full justify-center gap-2 !py-3.5">
            {{ __('Create customer account') }}
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
            </svg>
        </x-primary-button>
    </form>

    <p class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-500">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-orange-600 transition hover:text-orange-700 focus:outline-none focus-visible:rounded-sm focus-visible:ring-2 focus-visible:ring-orange-400">
            {{ __('Sign in') }}
        </a>
    </p>
</x-guest-layout>
