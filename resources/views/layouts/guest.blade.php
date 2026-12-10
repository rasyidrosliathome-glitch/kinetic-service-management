<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0b1220">

        <title>Kinetic — Service &amp; Vehicle Management</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="guest-workspace min-h-screen font-sans text-slate-900 antialiased">
        <x-action-notifications />
        <div class="relative isolate flex min-h-screen flex-col overflow-hidden">
            <div class="pointer-events-none absolute -left-40 top-20 h-96 w-96 rounded-full bg-orange-500/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-40 bottom-0 h-[32rem] w-[32rem] rounded-full bg-blue-500/10 blur-3xl"></div>

            <header class="relative z-10 mx-auto flex w-full max-w-7xl items-center justify-between px-5 py-5 sm:px-8">
                <a href="/" class="flex items-center gap-3 text-white">
                    <x-application-logo class="h-10 w-10 text-orange-400" />
                    <span class="leading-tight">
                        <span class="block text-sm font-extrabold tracking-[0.18em]">KINETIC</span>
                        <span class="block text-[10px] font-medium tracking-[0.16em] text-slate-400">SERVICE &amp; VEHICLE MANAGEMENT</span>
                    </span>
                </a>
                <a href="/" class="rounded-full border border-white/15 px-4 py-2 text-sm font-medium text-slate-300 transition hover:border-white/30 hover:text-white">
                    Back to home
                </a>
            </header>

            <main class="relative z-10 mx-auto grid w-full max-w-7xl flex-1 items-center gap-12 px-5 py-8 sm:px-8 lg:grid-cols-[1fr_0.9fr] lg:gap-20 lg:py-14">
                <section class="hidden max-w-xl text-white lg:block">
                    <p class="kinetic-eyebrow text-orange-300">Service and vehicle management</p>
                    <h1 class="mt-5 text-5xl font-semibold leading-[1.08] tracking-tight xl:text-6xl">
                        Every vehicle,
                        <span class="block text-orange-300">every service, in sync.</span>
                    </h1>
                    <p class="mt-6 max-w-lg text-lg leading-8 text-slate-300">
                        Customers book service and follow repair progress, while service teams coordinate job cards and parts in one clear workspace.
                    </p>
                    <div class="mt-10 flex items-center gap-3 text-sm text-slate-300">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 text-orange-300">↗</span>
                        Simple for customers. Clear for the people servicing vehicles.
                    </div>
                </section>

                <section class="mx-auto w-full max-w-lg">
                    <div class="mb-5 text-center lg:hidden">
                        <p class="kinetic-eyebrow text-orange-300">Welcome to Kinetic</p>
                    </div>
                    <div class="guest-card rounded-[1.75rem] border border-white/70 bg-white p-6 shadow-2xl shadow-black/30 sm:p-9">
                        {{ $slot }}
                    </div>
                    <p class="mt-5 text-center text-xs text-slate-400">
                        Secure access for customers and service teams.
                    </p>
                </section>
            </main>
        </div>
    </body>
</html>
