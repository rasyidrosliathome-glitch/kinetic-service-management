<x-guest-layout>
    <div class="mb-7">
        <p class="kinetic-eyebrow">Welcome back</p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-950">Sign in to Kinetic</h1>
        <p class="mt-2 text-sm leading-6 text-slate-500">Pick up where you left off in your service and vehicle workspace.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-5">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-orange-500 shadow-sm focus:ring-orange-500" name="remember">
                <span class="ms-2 text-sm text-slate-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="mt-6 flex flex-col-reverse items-center justify-between gap-4 sm:flex-row">
            @if (Route::has('password.request'))
                <a class="rounded-md text-sm font-medium text-slate-500 transition hover:text-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-400" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="w-full justify-center sm:w-auto">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>

    @if (Route::has('register'))
        <p class="mt-7 border-t border-slate-100 pt-5 text-center text-sm text-slate-500">
            New to Kinetic?
            <a href="{{ route('register') }}" class="font-semibold text-orange-600 transition hover:text-orange-700">Create an account</a>
        </p>
    @endif
</x-guest-layout>
