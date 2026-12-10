<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0b1220">
        <meta name="description" content="Manage customer vehicles, service bookings, repair progress, job cards, and parts inventory in one Kinetic service and vehicle workspace.">

        <title>Kinetic | Service &amp; Vehicle Management</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="landing-page bg-white font-sans text-slate-800 antialiased">
        <header x-data="{ open: false }" class="landing-nav sticky top-0 z-30 border-b border-white/10 text-white backdrop-blur-xl">
            <nav class="mx-auto flex max-w-7xl items-center justify-between px-5 py-5 sm:px-8 lg:px-10" aria-label="Main navigation">
                <a href="/" class="flex items-center gap-3 text-white">
                    <x-application-logo class="h-10 w-10 text-orange-400" />
                    <span class="leading-tight">
                        <span class="block text-sm font-extrabold tracking-[0.18em] text-white">KINETIC</span>
                        <span class="block text-[10px] font-medium tracking-[0.16em] text-slate-400">SERVICE &amp; VEHICLE MANAGEMENT</span>
                    </span>
                </a>

                <div class="hidden items-center gap-8 md:flex">
                    <a href="#features" class="text-sm font-medium text-slate-300 transition hover:text-orange-300">Platform</a>
                    <a href="#how-it-works" class="text-sm font-medium text-slate-300 transition hover:text-orange-300">How it works</a>
                    <a href="#for-everyone" class="text-sm font-medium text-slate-300 transition hover:text-orange-300">For your team</a>
                </div>

                <div class="hidden items-center gap-3 md:flex">
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-300 transition hover:bg-white/10 hover:text-white">Open workspace</a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-300 transition hover:bg-white/10 hover:text-white">Sign in</a>
                        <a href="{{ route('register') }}" class="landing-register-button">
                            <span>Create an account</span>
                            <span class="landing-register-button-icon" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                                    <path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                        </a>
                    @endauth
                </div>

                <button type="button" @click="open = ! open" :aria-expanded="open" aria-label="Toggle navigation"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-white/15 text-slate-300 transition hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-400 md:hidden">
                    <svg x-show="!open" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-width="1.8" d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                    <svg x-cloak x-show="open" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-width="1.8" d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
            </nav>

            <div x-cloak x-show="open" x-transition class="mx-4 rounded-2xl border border-slate-200 bg-white p-3 shadow-xl md:hidden">
                <a @click="open = false" href="#features" class="block rounded-xl px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">Platform</a>
                <a @click="open = false" href="#how-it-works" class="block rounded-xl px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">How it works</a>
                <a @click="open = false" href="#for-everyone" class="block rounded-xl px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">For your team</a>
                <div class="mt-2 grid grid-cols-2 gap-2 border-t border-slate-200 pt-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="col-span-2 rounded-xl bg-orange-600 px-3 py-2.5 text-center text-sm font-semibold text-white">Open workspace</a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-center text-sm font-semibold text-slate-700">Sign in</a>
                        <a href="{{ route('register') }}" class="rounded-xl bg-orange-600 px-3 py-2.5 text-center text-sm font-semibold text-white">Get started</a>
                    @endauth
                </div>
            </div>
        </header>

        <main>
            <section class="landing-hero relative isolate overflow-hidden">
                <div class="relative mx-auto grid min-h-0 max-w-7xl items-center gap-10 px-5 py-14 sm:px-8 sm:py-16 lg:min-h-[680px] lg:grid-cols-[0.95fr_1.05fr] lg:gap-14 lg:px-10 lg:py-20">
                    <div class="landing-hero-copy relative z-10 max-w-2xl">
                        <div class="landing-kicker">
                            <span class="landing-kicker-dot"></span>
                            <span>SERVICE &amp; VEHICLE MANAGEMENT</span>
                        </div>

                        <h1 class="mt-8 text-5xl font-semibold leading-[1.04] tracking-[-0.055em] text-white sm:text-6xl lg:text-[3.8rem]">
                            Vehicle service
                            <span class="landing-title-accent block">from booking to road-ready.</span>
                        </h1>
                        <p class="mt-7 max-w-xl text-lg leading-8 text-slate-300 sm:text-xl">
                            Customers register vehicles, book maintenance, and follow repair progress. Service teams manage job cards and parts, while administrators see the full operation.
                        </p>

                        <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                            @auth
                                <a href="{{ route('dashboard') }}" class="kinetic-button !rounded-full !px-6">
                                    Open your workspace
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.69L10.22 5.03a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 0 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" /></svg>
                                </a>
                            @else
                                <a href="{{ route('register') }}" class="kinetic-button !rounded-full !px-6">Get started <span aria-hidden="true">→</span></a>
                            @endauth
                            @guest
                                <a href="{{ route('login') }}" class="kinetic-button-secondary landing-ghost-button !rounded-full !px-6">Sign in</a>
                            @endguest
                        </div>

                        <div class="mt-9 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm text-slate-300">
                            <span class="inline-flex items-center gap-2"><svg class="h-4 w-4 text-amber-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.25 7.31a1 1 0 0 1-1.42.003L3.29 9.303a1 1 0 1 1 1.42-1.408l4.04 4.076 6.54-6.596a1 1 0 0 1 1.414-.085Z" clip-rule="evenodd" /></svg>Vehicle bookings &amp; repair tracking</span>
                            <span class="inline-flex items-center gap-2"><svg class="h-4 w-4 text-amber-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.25 7.31a1 1 0 0 1-1.42-1.408l4.04 4.076 6.54-6.596a1 1 0 0 1 1.414-.085Z" clip-rule="evenodd" /></svg>Job cards &amp; parts control</span>
                        </div>
                    </div>

                    <div class="landing-vehicle-showcase relative mx-auto w-full max-w-[650px]">
                        <div class="landing-vehicle-stage">
                            <div class="landing-vehicle-stage-label">
                                <span class="landing-vehicle-status-dot"></span>
                                <span>READY FOR THE ROAD</span>
                            </div>
                            <svg class="landing-vehicle-svg" viewBox="30 50 700 340" role="img" aria-labelledby="landing-vehicle-title landing-vehicle-description">
                                <title id="landing-vehicle-title">Vehicle ready for the road</title>
                                <desc id="landing-vehicle-description">A modern car in a softly lit service bay, representing vehicle care and maintenance.</desc>
                                <defs>
                                    <linearGradient id="landing-car-paint" x1="180" y1="135" x2="525" y2="326" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#ffe4b5" />
                                        <stop offset=".35" stop-color="#f8a64d" />
                                        <stop offset=".72" stop-color="#d66b20" />
                                        <stop offset="1" stop-color="#7c351b" />
                                    </linearGradient>
                                    <linearGradient id="landing-car-glass" x1="290" y1="145" x2="440" y2="221" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#c5e1ed" />
                                        <stop offset=".4" stop-color="#597d92" />
                                        <stop offset="1" stop-color="#203447" />
                                    </linearGradient>
                                    <linearGradient id="landing-car-metal" x1="0" y1="0" x2="1" y2="1">
                                        <stop stop-color="#f8fafc" />
                                        <stop offset=".5" stop-color="#94a3b8" />
                                        <stop offset="1" stop-color="#e2e8f0" />
                                    </linearGradient>
                                    <radialGradient id="landing-car-glow" cx="0" cy="0" r="1" gradientTransform="matrix(270 0 0 42 380 324)" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#f59e0b" stop-opacity=".34" />
                                        <stop offset="1" stop-color="#f59e0b" stop-opacity="0" />
                                    </radialGradient>
                                    <filter id="landing-car-shadow" x="48" y="285" width="660" height="90" color-interpolation-filters="sRGB" filterUnits="userSpaceOnUse">
                                        <feGaussianBlur stdDeviation="13" />
                                    </filter>
                                </defs>
                                <ellipse cx="380" cy="326" rx="270" ry="38" fill="url(#landing-car-glow)" />
                                <ellipse cx="380" cy="328" rx="235" ry="18" fill="#030811" fill-opacity=".72" filter="url(#landing-car-shadow)" />
                                <path d="M78 315h606" stroke="#fbbf24" stroke-opacity=".28" stroke-width="2" />
                                <path d="M114 329h536" stroke="#fff" stroke-opacity=".1" />
                                <path d="M82 267q4-22 29-31l80-23 53-55q19-22 49-22h125q34 0 58 28l42 49 103 21q37 8 53 37l7 24q2 15-17 17h-27q0-55-55-55t-55 55H298q0-55-55-55t-55 55h-66q-27 0-36-20l-4-25Z" fill="url(#landing-car-paint)" stroke="#ffdda9" stroke-opacity=".8" stroke-width="2.5" />
                                <path d="m246 207 34-48q8-11 24-11h111q25 0 42 21l31 38H246Z" fill="url(#landing-car-glass)" stroke="#e0f2fe" stroke-opacity=".48" stroke-width="2" />
                                <path d="m356 150-10 57m72-57 28 57" stroke="#d6e5ec" stroke-opacity=".48" stroke-width="2" />
                                <path d="M242 209h249m-139 0v70m76-70 11 70" stroke="#7b351d" stroke-opacity=".62" stroke-width="2" />
                                <path d="m112 238 76-22m365 3 76 19" stroke="#fff3dc" stroke-linecap="round" stroke-opacity=".72" stroke-width="3" />
                                <path d="m274 221-7 12m-45-8-26 7m255-8 29 3m40 8 21 5" stroke="#ffe0b0" stroke-linecap="round" stroke-opacity=".6" stroke-width="2" />
                                <path d="M108 258 143 249l-5 12-29 7-7-3 6-7Zm536-25 24 7 11 12-34-4-8-8 7-7Z" fill="#f8fafc" />
                                <path d="m104 278 24 3m526 20 19-4" stroke="#fb7185" stroke-linecap="round" stroke-width="4" />
                                <path d="m624 251 25 8-11 12h-23l-5-7 14-13Z" fill="#45251b" stroke="#f6c680" stroke-opacity=".5" stroke-width="1.5" />
                                <path d="m631 257 13 3m-14 5 13 3" stroke="#e9a14d" stroke-opacity=".55" stroke-width="1.4" />
                                <path d="m189 218 18 12-41 13-27-4" fill="#fff" fill-opacity=".12" />
                                <g transform="translate(243 281)">
                                    <circle r="51" fill="#101722" stroke="#f4c27e" stroke-opacity=".78" stroke-width="4" />
                                    <circle r="40" fill="#1e293b" stroke="#64748b" stroke-width="2" />
                                    <circle r="29" fill="#0b1220" stroke="url(#landing-car-metal)" stroke-width="2" />
                                    <circle r="10" fill="#334155" stroke="#f8fafc" stroke-opacity=".75" stroke-width="2" />
                                    <g stroke="#cbd5e1" stroke-opacity=".8" stroke-width="3">
                                        <path d="M0-27v17M0 10v17M-27 0h17M10 0h17M-19-19l12 12m14 14 12 12M19-19 7-7M-7 7l-12 12" />
                                    </g>
                                    <circle r="3" fill="#f8fafc" />
                                </g>
                                <g transform="translate(582 281)">
                                    <circle r="51" fill="#101722" stroke="#f4c27e" stroke-opacity=".78" stroke-width="4" />
                                    <circle r="40" fill="#1e293b" stroke="#64748b" stroke-width="2" />
                                    <circle r="29" fill="#0b1220" stroke="url(#landing-car-metal)" stroke-width="2" />
                                    <circle r="10" fill="#334155" stroke="#f8fafc" stroke-opacity=".75" stroke-width="2" />
                                    <g stroke="#cbd5e1" stroke-opacity=".8" stroke-width="3">
                                        <path d="M0-27v17M0 10v17M-27 0h17M10 0h17M-19-19l12 12m14 14 12 12M19-19 7-7M-7 7l-12 12" />
                                    </g>
                                    <circle r="3" fill="#f8fafc" />
                                </g>
                                <path d="M188 281q3-52 55-52t55 52m229 0q3-52 55-52t55 52" fill="none" stroke="#ffe0b0" stroke-opacity=".72" stroke-width="2" />
                            </svg>
                            <span class="landing-vehicle-stage-caption">CARE FOR YOUR CAR. CONFIDENCE FOR EVERY JOURNEY.</span>
                        </div>
                        <div class="landing-vehicle-safety-note">
                            <span class="landing-safety-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3 20 6v5c0 5-3.4 8.2-8 10-4.6-1.8-8-5-8-10V6l8-3Z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m8.5 12 2.2 2.2 4.8-5" /></svg>
                            </span>
                            <span><small>MAINTENANCE MATTERS</small><strong>A well-maintained vehicle helps keep you safer on the road.</strong></span>
                        </div>
                    </div>
                </div>
            </section>

            <section id="features" class="scroll-mt-24 bg-white py-24 sm:py-28">
                <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">
                    <div class="max-w-2xl">
                        <p class="kinetic-eyebrow">Service and vehicle care, connected</p>
                        <h2 class="mt-4 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">Keep every repair moving with confidence.</h2>
                        <p class="mt-5 text-lg leading-8 text-slate-600">From a customer's first booking to the final service record, keep vehicles, service jobs, and parts in one clear workflow.</p>
                    </div>

                    <div class="mt-12 grid gap-5 md:grid-cols-3">
                        <article class="landing-feature-card rounded-3xl border border-slate-200 bg-slate-50 p-7">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-teal-700">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M7 3v3m10-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v13H4V6a1 1 0 0 1 1-1Zm3 8h3m-3 4h6" /></svg>
                            </span>
                            <h3 class="mt-6 text-lg font-semibold text-slate-950">Customers stay in the loop</h3>
                            <p class="mt-3 text-sm leading-6 text-slate-600">Register vehicles, book maintenance, and follow repair progress and service history from one account.</p>
                        </article>
                        <article class="landing-feature-card rounded-3xl border border-slate-200 bg-slate-50 p-7">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-700">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M5 19.5V5.8a1.8 1.8 0 0 1 1.8-1.8h7.6L19 8.6v10.9a1.8 1.8 0 0 1-1.8 1.8H6.8A1.8 1.8 0 0 1 5 19.5Z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M14 4v5h5m-10 4h6m-6 4h6" /></svg>
                            </span>
                            <h3 class="mt-6 text-lg font-semibold text-slate-950">Mechanics know what's next</h3>
                            <p class="mt-3 text-sm leading-6 text-slate-600">Mechanics work from assigned job cards, record repair stages, and request parts when work needs them.</p>
                        </article>
                        <article class="landing-feature-card rounded-3xl border border-slate-200 bg-slate-50 p-7">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 19V9m5 10V5m5 14v-7m5 7V3M2 19h20" /></svg>
                            </span>
                            <h3 class="mt-6 text-lg font-semibold text-slate-950">Service teams stay in control</h3>
                            <p class="mt-3 text-sm leading-6 text-slate-600">Inventory teams keep stock visible, while administrators oversee appointments, active repairs, service bays, and staff.</p>
                        </article>
                    </div>
                </div>
            </section>

            <section id="how-it-works" class="scroll-mt-24 bg-slate-50 py-24 sm:py-28">
                <div class="mx-auto grid max-w-7xl gap-14 px-5 sm:px-8 lg:grid-cols-[0.85fr_1.15fr] lg:items-center lg:px-10">
                    <div>
                        <p class="kinetic-eyebrow">A clear service journey</p>
                        <h2 class="mt-4 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">From vehicle booking to completed service.</h2>
                        <p class="mt-5 text-base leading-7 text-slate-600">Customers, mechanics, parts teams, and administrators follow one clear process from the first appointment to the service record.</p>
                        <a href="{{ route('register') }}" class="kinetic-button mt-8">Create your account <span aria-hidden="true">→</span></a>
                    </div>

                    <div class="space-y-4">
                        <article class="landing-step-card flex gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-950 text-sm font-bold text-orange-300">01</span>
                            <div>
                                <h3 class="font-semibold text-slate-950">Customer books maintenance</h3>
                                <p class="mt-1.5 text-sm leading-6 text-slate-600">Register a vehicle, choose a service bay and time, then submit an appointment request.</p>
                            </div>
                        </article>
                        <article class="landing-step-card flex gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-950 text-sm font-bold text-orange-300">02</span>
                            <div>
                                <h3 class="font-semibold text-slate-950">Service team assigns the repair</h3>
                                <p class="mt-1.5 text-sm leading-6 text-slate-600">An administrator assigns a job card to a mechanic, who records diagnosis and moves work through repair stages.</p>
                            </div>
                        </article>
                        <article class="landing-step-card flex gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-950 text-sm font-bold text-orange-300">03</span>
                            <div>
                                <h3 class="font-semibold text-slate-950">Everyone follows the progress</h3>
                                <p class="mt-1.5 text-sm leading-6 text-slate-600">Mechanics request parts, inventory tracks stock, customers follow repair status, and admins oversee service operations.</p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section id="for-everyone" class="scroll-mt-24 bg-white py-24 sm:py-28">
                <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">
                    <div class="mx-auto max-w-2xl text-center">
                        <p class="kinetic-eyebrow">One service platform, four clear roles</p>
                        <h2 class="mt-4 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">The right tools for every part of the service.</h2>
                    </div>
                    <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        <article class="landing-role-card rounded-3xl p-6">
                            <div class="landing-role-heading">
                                <span>01 / CUSTOMER</span>
                                <span class="landing-role-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="8" r="3.25" /><path stroke-linecap="round" stroke-linejoin="round" d="M5.5 20v-1.25a6.5 6.5 0 0 1 13 0V20h-13Z" /></svg>
                                </span>
                            </div>
                            <h3 class="mt-5 text-xl font-semibold">Book and follow your car.</h3>
                            <p class="mt-3 text-sm leading-6">Register vehicles, request maintenance, track repair stages, and revisit service history.</p>
                        </article>
                        <article class="landing-role-card rounded-3xl p-6">
                            <div class="landing-role-heading">
                                <span>02 / SERVICE TEAM</span>
                                <span class="landing-role-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.5 6.2a5 5 0 0 0-6.3 6.3L3.5 17.2a2.1 2.1 0 0 0 3 3l4.7-4.7a5 5 0 0 0 6.3-6.3L14 12.7l-2.7-2.7 3.2-3.8Z" /></svg>
                                </span>
                            </div>
                            <h3 class="mt-5 text-xl font-semibold">Repair with a clear plan.</h3>
                            <p class="mt-3 text-sm leading-6">Mechanics and foremen use job cards to record diagnosis, repair progress, and part requests.</p>
                        </article>
                        <article class="landing-role-card rounded-3xl p-6">
                            <div class="landing-role-heading">
                                <span>03 / INVENTORY</span>
                                <span class="landing-role-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m12 3 8 4.5-8 4.5-8-4.5L12 3Zm-8 9 8 4.5 8-4.5M4 7.5v9l8 4.5 8-4.5v-9M12 12v9" /></svg>
                                </span>
                            </div>
                            <h3 class="mt-5 text-xl font-semibold">Keep parts ready for the job.</h3>
                            <p class="mt-3 text-sm leading-6">Monitor parts stock, review requests, and keep service inventory organized.</p>
                        </article>
                        <article class="landing-role-card rounded-3xl p-6">
                            <div class="landing-role-heading">
                                <span>04 / ADMIN</span>
                                <span class="landing-role-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19.5h16M6.5 16v-4m5 4V7m5 9v-6" /></svg>
                                </span>
                            </div>
                            <h3 class="mt-5 text-xl font-semibold">Oversee all service operations.</h3>
                            <p class="mt-3 text-sm leading-6">View customer bookings, job cards, team assignments, service bays, and inventory activity.</p>
                        </article>
                    </div>
                </div>
            </section>

            <section id="faq" class="landing-faq scroll-mt-24 px-5 py-20 sm:px-8 sm:py-24 lg:px-10">
                <div class="mx-auto grid max-w-7xl gap-10 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16">
                    <div class="max-w-xl">
                        <p class="kinetic-eyebrow">A few quick answers</p>
                        <h2 class="mt-4 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">A clearer way to manage vehicles and service.</h2>
                        <p class="mt-5 text-base leading-7 text-slate-600">See how customers and service teams stay connected throughout a repair.</p>
                    </div>

                    <div class="space-y-3">
                        <details class="landing-faq-item">
                            <summary>
                                <span>Can customers follow their vehicle repair?</span>
                                <span class="landing-faq-toggle" aria-hidden="true">+</span>
                            </summary>
                            <div class="landing-faq-answer">
                                <p>Customers can book maintenance and follow appointment updates. Once a job card is assigned, they can see whether the repair is waiting, in progress, in quality check, or complete.</p>
                            </div>
                        </details>
                        <details class="landing-faq-item">
                            <summary>
                                <span>Can I add photos of vehicles and parts?</span>
                                <span class="landing-faq-toggle" aria-hidden="true">+</span>
                            </summary>
                            <div class="landing-faq-answer">
                                <p>Yes. Add photos to vehicle and part records to make them easier to recognize while managing service work.</p>
                            </div>
                        </details>
                        <details class="landing-faq-item">
                            <summary>
                                <span>Who is the workspace designed for?</span>
                                <span class="landing-faq-toggle" aria-hidden="true">+</span>
                            </summary>
                            <div class="landing-faq-answer">
                                <p>Kinetic has dedicated views for customers, mechanics, inventory teams, and administrators.</p>
                            </div>
                        </details>
                    </div>
                </div>
            </section>

            <section class="landing-cta-section px-5 py-20 sm:px-8 sm:py-24 lg:px-10">
                <div class="landing-cta relative mx-auto max-w-7xl overflow-hidden rounded-[2rem] px-7 py-12 sm:px-12 sm:py-16">
                    <div class="relative flex flex-col gap-8 md:flex-row md:items-center md:justify-between">
                        <div class="max-w-2xl">
                            <p class="text-xs font-bold uppercase tracking-[0.2em]">Ready when you are</p>
                            <h2 class="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl">Keep every vehicle's service journey in sync.</h2>
                            <p class="mt-4 text-base leading-7">Bring customer bookings, repair work, and parts tracking into one clear workspace.</p>
                        </div>
                        <div class="flex shrink-0 flex-col gap-3 sm:flex-row">
                            @auth
                                <a href="{{ route('dashboard') }}" class="kinetic-button">Go to workspace <span aria-hidden="true">→</span></a>
                            @else
                                <a href="{{ route('register') }}" class="kinetic-button">Get started <span aria-hidden="true">→</span></a>
                                <a href="{{ route('login') }}" class="kinetic-button-secondary">Sign in</a>
                            @endauth
                        </div>
                    </div>
                    <div class="relative mt-10 flex flex-col gap-4 border-t border-white/15 pt-7 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-lg font-semibold">Want to work with us?</h3>
                            <p class="mt-1 text-sm text-white/75">Apply to join our mechanic or inventory team.</p>
                        </div>
                        <a href="{{ route('staff-applications.create') }}" class="kinetic-button-secondary !rounded-full !px-5">
                            Apply here <span aria-hidden="true">→</span>
                        </a>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-5 px-5 py-8 sm:flex-row sm:items-center sm:justify-between sm:px-8 lg:px-10">
                <a href="/" class="flex items-center gap-3">
                    <x-application-logo class="h-9 w-9 text-orange-500" />
                    <span class="text-xs font-extrabold tracking-[0.18em] text-slate-900">KINETIC</span>
                </a>
                <p class="text-sm text-slate-500">From the first booking to the final service record.</p>
                <span class="text-xs text-slate-400">© {{ date('Y') }} Kinetic Service &amp; Vehicle Management</span>
            </div>
        </footer>
    </body>
</html>
