<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <meta name="theme-color" content="#0b1220">
        <title>Kinetic — Workshop workspace</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen font-sans antialiased text-slate-900">
        <div class="app-workspace min-h-screen" x-data="{ sidebarOpen: false }">
            @include('layouts.navigation')

            <div class="workspace-shell mx-auto flex max-w-[100rem]">
                @include('layouts.workspace-sidebar')

                <div class="workspace-content min-w-0 flex-1">
                    <x-action-notifications />

                    @isset($header)
                        <header class="workspace-header border-b border-slate-200/80 bg-white/90 shadow-sm shadow-slate-900/[0.02]">
                            <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                                {{ $header }}
                            </div>
                        </header>
                    @endisset

                    <main id="workspace-dashboard" class="pb-12">
                        {{ $slot }}
                    </main>

                    <footer class="workspace-footer mt-auto border-t border-slate-200/80 bg-white/80">
                        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                            <span>© {{ date('Y') }} Kinetic Service Management</span>
                            <span>Keep every workshop moving.</span>
                        </div>
                    </footer>
                </div>
            </div>
        </div>
    </body>
</html>
