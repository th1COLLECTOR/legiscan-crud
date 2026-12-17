<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Sangguniang Bayan') }} - Sign In</title>

        <script src="https://cdn.tailwindcss.com"></script>
        <style>
            :root {
                --tx: 0px;
                --ty: 0px;
                --sb-green: #15803d;
                --sb-green-dark: #14532d;
                --sb-green-bright: #16a34a;
                --sb-yellow: #eab308;
                --sb-red: #dc2626;
                --sb-ink: #0f172a;
                --sb-muted: #64748b;
            }

            * {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                background: #ffffff;
                color: var(--sb-ink);
                font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            }

            @keyframes floo-rise {
                from {
                    opacity: 0;
                    transform: translateY(12px);
                }
            }

            @keyframes floo-orbit {
                to {
                    transform: rotate(360deg);
                }
            }

            @keyframes floo-wave {
                0% {
                    transform: scale(1);
                    opacity: 0;
                }
                10% {
                    opacity: 0.75;
                }
                100% {
                    transform: scale(3.3);
                    opacity: 0;
                }
            }

            @keyframes floo-sweep {
                0%, 60% {
                    left: -50%;
                }
                100% {
                    left: 130%;
                }
            }

            .floo-signin {
                position: relative;
                min-height: 100vh;
                width: 100%;
                overflow: hidden;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 24px 16px;
                background: #ffffff;
            }

            .floo-defs {
                position: absolute;
                width: 0;
                height: 0;
                overflow: hidden;
                pointer-events: none;
            }

            /* Ambient yellow, red, green radial portal glow */
            .glow {
                position: fixed;
                inset: -20%;
                pointer-events: none;
                z-index: 0;
                transform: translate3d(calc(var(--tx) * 0.8), calc(var(--ty) * 0.8), 0);
                background:
                    radial-gradient(circle at 82% 16%, rgba(234, 179, 8, 0.22) 0%, rgba(234, 179, 8, 0) 42%),
                    radial-gradient(circle at 18% 82%, rgba(22, 163, 74, 0.16) 0%, rgba(22, 163, 74, 0) 44%),
                    radial-gradient(circle at 50% 50%, rgba(220, 38, 38, 0.08) 0%, rgba(234, 179, 8, 0.06) 35%, rgba(255, 255, 255, 0) 65%);
                transition: opacity 0.45s ease, filter 0.45s ease;
            }

            .floo-signin.is-hovering .glow {
                filter: saturate(1.25);
                opacity: 1;
            }

            /* Concentric animated SVG rings */
            .rings {
                position: fixed;
                top: 50%;
                left: 50%;
                width: min(170vmax, 1700px);
                height: min(170vmax, 1700px);
                transform: translate(calc(-50% + var(--tx)), calc(-50% + var(--ty)));
                pointer-events: none;
                z-index: 0;
                will-change: transform;
            }

            .rings .base {
                fill: none;
                stroke: rgba(21, 128, 61, 0.09);
                stroke-width: 1.2;
            }

            .rings .arc {
                fill: none;
                stroke: url(#floo-arc-gradient);
                stroke-width: 2;
                stroke-linecap: round;
                transform-origin: 1000px 1000px;
                animation: floo-orbit var(--duration, 48s) linear infinite;
                opacity: 0.72;
                transition: opacity 0.35s ease, stroke-width 0.35s ease;
            }

            .rings .arc.reverse {
                animation-direction: reverse;
            }

            .floo-signin.is-hovering .rings .arc {
                opacity: 1;
                stroke-width: 2.5;
            }

            .rings .wave {
                fill: none;
                stroke: rgba(22, 163, 74, 0.25);
                stroke-width: 1.4;
                transform-origin: 1000px 1000px;
                animation: floo-wave 9s cubic-bezier(0.22, 1, 0.36, 1) infinite;
            }

            .rings .wave-b {
                stroke: rgba(234, 179, 8, 0.28);
                animation-delay: -4.5s;
            }

            .center-identity {
                display: flex;
                flex-direction: column;
                align-items: center;
                text-align: center;
                margin-bottom: 14px;
                gap: 4px;
            }

            .center-identity-title {
                font-size: 16px;
                font-weight: 700;
                letter-spacing: -0.01em;
                color: var(--sb-ink);
            }

            .center-identity-sub {
                font-size: 12px;
                font-weight: 500;
                color: var(--sb-muted);
            }

            .join-pill {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                margin-top: 6px;
                padding: 5px 12px;
                border-radius: 9999px;
                background: rgba(255, 255, 255, 0.88);
                border: 1px solid rgba(21, 128, 61, 0.18);
                box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
                backdrop-filter: blur(8px);
                color: var(--sb-green-dark);
                font-weight: 600;
                font-size: 11.5px;
            }

            .join-dot {
                width: 7px;
                height: 7px;
                border-radius: 9999px;
                background: var(--sb-green-bright);
                box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.18);
            }

            /* Center card holder */
            .col {
                position: relative;
                z-index: 2;
                width: 100%;
                max-width: 420px;
                margin: 0 auto;
                padding: 28px 28px 24px;
                border-radius: 22px;
                background: rgba(255, 255, 255, 0.88);
                border: 1px solid rgba(21, 128, 61, 0.14);
                box-shadow:
                    0 24px 54px -16px rgba(15, 23, 42, 0.12),
                    0 0 0 1px rgba(234, 179, 8, 0.12);
                backdrop-filter: blur(16px);
                -webkit-backdrop-filter: blur(16px);
                display: flex;
                flex-direction: column;
                align-items: center;
            }

            .floo-signin.is-hovering .col {
                border-color: rgba(21, 128, 61, 0.24);
                box-shadow:
                    0 28px 60px -16px rgba(21, 128, 61, 0.18),
                    0 0 0 1px rgba(234, 179, 8, 0.28);
            }

            .rise {
                animation: floo-rise 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
            }

            .rise-1 { animation-delay: 0.04s; }
            .rise-2 { animation-delay: 0.10s; }
            .rise-3 { animation-delay: 0.16s; }
            .rise-4 { animation-delay: 0.22s; }
            .rise-5 { animation-delay: 0.28s; }
            .rise-6 { animation-delay: 0.34s; }
            .rise-7 { animation-delay: 0.40s; }

            .mark {
                width: 56px;
                height: 56px;
                border-radius: 15px;
                background: #ffffff;
                border: 1px solid rgba(21, 128, 61, 0.22);
                box-shadow:
                    0 12px 28px -8px rgba(21, 128, 61, 0.24),
                    0 0 0 4px rgba(234, 179, 8, 0.14);
                display: flex;
                align-items: center;
                justify-content: center;
                margin-bottom: 12px;
            }

            .col h1 {
                margin: 0;
                font-size: 26px;
                font-weight: 700;
                letter-spacing: -0.03em;
                color: var(--sb-ink);
                text-align: center;
            }

            .col .sub {
                margin: 4px 0 18px;
                font-size: 13.5px;
                color: var(--sb-muted);
                text-align: center;
                line-height: 1.45;
            }

            .auth-form {
                width: 100%;
                display: flex;
                flex-direction: column;
                gap: 12px;
            }

            .field {
                position: relative;
                width: 100%;
                display: flex;
                align-items: center;
                gap: 10px;
                height: 48px;
                padding: 0 14px;
                border-radius: 12px;
                background: rgba(255, 255, 255, 0.92);
                border: 1px solid #e2e8f0;
                box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
                backdrop-filter: blur(8px);
                transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
            }

            .field:focus-within {
                background: #ffffff;
                border-color: var(--sb-green-bright);
                box-shadow:
                    0 0 0 3px rgba(22, 163, 74, 0.16),
                    0 6px 18px -6px rgba(234, 179, 8, 0.28);
            }

            .field.field-error {
                border-color: var(--sb-red);
                box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.14);
            }

            .field .ic {
                width: 18px;
                height: 18px;
                color: #94a3b8;
                flex-shrink: 0;
                transition: color 0.2s ease;
            }

            .field:focus-within .ic {
                color: var(--sb-green);
            }

            .field input {
                width: 100%;
                height: 100%;
                border: none;
                outline: none;
                background: transparent;
                font-size: 14px;
                color: var(--sb-ink);
            }

            .field input::placeholder {
                color: #94a3b8;
            }

            .eye-btn {
                border: none;
                background: transparent;
                padding: 4px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                color: #94a3b8;
                cursor: pointer;
                border-radius: 6px;
                transition: color 0.2s ease, background-color 0.2s ease;
            }

            .eye-btn:hover {
                color: var(--sb-green-dark);
                background: rgba(21, 128, 61, 0.08);
            }

            .form-meta {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 2px 2px 4px;
                font-size: 13px;
                color: var(--sb-muted);
            }

            .remember-label {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                cursor: pointer;
                user-select: none;
            }

            .remember-label input[type="checkbox"] {
                width: 15px;
                height: 15px;
                accent-color: var(--sb-green);
                cursor: pointer;
            }

            .primary {
                position: relative;
                overflow: hidden;
                width: 100%;
                height: 48px;
                border: none;
                border-radius: 12px;
                background: linear-gradient(135deg, var(--sb-green-dark) 0%, var(--sb-green) 55%, var(--sb-green-bright) 100%);
                color: #ffffff;
                font-size: 14px;
                font-weight: 600;
                letter-spacing: 0.01em;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                cursor: pointer;
                box-shadow:
                    0 10px 24px -8px rgba(21, 128, 61, 0.55),
                    0 0 0 1px rgba(234, 179, 8, 0.35);
                transition: transform 0.2s ease, box-shadow 0.25s ease, filter 0.2s ease;
            }

            .primary::after {
                content: "";
                position: absolute;
                top: 0;
                left: -50%;
                width: 45%;
                height: 100%;
                background: linear-gradient(
                    90deg,
                    transparent,
                    rgba(250, 204, 21, 0.35),
                    rgba(255, 255, 255, 0.35),
                    transparent
                );
                transform: skewX(-20deg);
                animation: floo-sweep 4.2s ease-in-out infinite;
                pointer-events: none;
            }

            .primary:hover {
                transform: translateY(-1px);
                box-shadow:
                    0 14px 28px -8px rgba(21, 128, 61, 0.65),
                    0 0 0 2px rgba(234, 179, 8, 0.55);
                filter: brightness(1.04);
            }

            .primary:active {
                transform: translateY(0);
            }

            .primary svg {
                width: 17px;
                height: 17px;
                transition: transform 0.2s ease;
            }

            .primary:hover svg {
                transform: translateX(3px);
            }

            .tricolor-bar {
                display: flex;
                width: 100%;
                height: 3px;
                border-radius: 9999px;
                overflow: hidden;
                margin-top: 10px;
                opacity: 0.85;
            }

            .tricolor-bar span:nth-child(1) { flex: 1; background: var(--sb-green); }
            .tricolor-bar span:nth-child(2) { flex: 1; background: var(--sb-yellow); }
            .tricolor-bar span:nth-child(3) { flex: 1; background: var(--sb-red); }

            /* Centered Footer */
            .foot {
                position: relative;
                z-index: 2;
                margin-top: 18px;
                display: flex;
                flex-direction: column;
                align-items: center;
                text-align: center;
                font-size: 11.5px;
                color: var(--sb-muted);
                gap: 3px;
            }

            .visually-hidden {
                position: absolute !important;
                clip-path: inset(50%) !important;
                overflow: hidden !important;
                width: 1px !important;
                height: 1px !important;
                margin: -1px !important;
                padding: 0 !important;
                border: 0 !important;
                white-space: nowrap !important;
            }

            @media (prefers-reduced-motion: reduce) {
                .rings .arc,
                .rings .wave,
                .primary::after,
                .rise {
                    animation: none !important;
                }
            }
        </style>
        @stack('styles')
    </head>
    <body>
        <a href="#main-content" class="visually-hidden">
            Skip to main content
        </a>

        <div id="portal-root" class="floo-signin">
            <!-- SVG icon definitions -->
            <svg class="floo-defs" aria-hidden="true">
                <symbol id="floo-mail" viewBox="0 0 24 24">
                    <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="1.5">
                        <path d="M10 20H14C17.7712 20 19.6569 20 20.8284 18.8284C22 17.6569 22 15.7712 22 12C22 8.22876 22 6.34315 20.8284 5.17157C19.6569 4 17.7712 4 14 4H10C6.22876 4 4.34315 4 3.17157 5.17157C2 6.34315 2 8.22876 2 12C2 15.7712 2 17.6569 3.17157 18.8284C4.34315 20 6.22876 20 10 20Z" />
                        <path d="M6 8L8.1589 9.79908C9.99553 11.3296 10.9139 12.0949 12 12.0949C13.0861 12.0949 14.0045 11.3296 15.8411 9.79908L18 8" />
                    </g>
                </symbol>

                <symbol id="floo-lock" viewBox="0 0 24 24">
                    <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="1.5">
                        <path d="M8 22H16C18.8284 22 20.2426 22 21.1213 21.1213C22 20.2426 22 18.8284 22 16C22 13.1716 22 11.7574 21.1213 10.8787C20.2426 10 18.8284 10 16 10H8C5.17157 10 3.75736 10 2.87868 10.8787C2 11.7574 2 13.1716 2 16C2 18.8284 2 20.2426 2.87868 21.1213C3.75736 22 5.17157 22 8 22Z" />
                        <path d="M12 14V18M6 10V8C6 4.68629 8.68629 2 12 2C15.3137 2 18 4.68629 18 8V10" />
                    </g>
                </symbol>

                <symbol id="floo-eye" viewBox="0 0 24 24">
                    <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="1.5">
                        <path d="M12 4C7.81811 4 4.97196 6.49956 3.27489 8.70433C2.42496 9.80853 2 10.3606 2 12C2 13.6394 2.42496 14.1915 3.27489 15.2957C4.97196 17.5004 7.81811 20 12 20C16.1819 20 19.028 17.5004 20.7251 15.2957C21.575 14.1915 22 13.6394 22 12C22 10.3606 21.575 9.80853 20.7251 8.70433C19.028 6.49956 16.1819 4 12 4Z" />
                        <path d="M15 12C15 13.6569 13.6569 15 12 15C10.3431 15 9 13.6569 9 12C9 10.3431 10.3431 9 12 9C13.6569 9 15 10.3431 15 12Z" />
                    </g>
                </symbol>

                <symbol id="floo-eye-off" viewBox="0 0 24 24">
                    <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5">
                        <path d="M3 3L21 21" />
                        <path d="M10.584 10.587A2 2 0 0 0 13.414 13.417" />
                        <path d="M9.363 5.365A9.466 9.466 0 0 1 12 5C16.182 5 19.028 7.5 20.725 9.704C21.575 10.809 22 11.361 22 12C22 12.639 21.575 13.191 20.725 14.296A14.5 14.5 0 0 1 18.678 16.43" />
                        <path d="M6.228 6.23C4.88 7.163 3.91 8.332 3.275 9.157C2.425 10.261 2 10.813 2 12C2 13.639 2.425 14.191 3.275 15.296C4.972 17.5 7.818 20 12 20C13.86 20 15.49 19.506 16.885 18.746" />
                    </g>
                </symbol>

                <symbol id="floo-arrow" viewBox="0 0 24 24">
                    <path
                        fill="none"
                        stroke="currentColor"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.6"
                        d="M4 12H20M14 18L20 12L14 6"
                    />
                </symbol>
            </svg>

            <!-- Background portal -->
            <div class="glow"></div>

            <svg class="rings" viewBox="0 0 2000 2000" aria-hidden="true">
                <defs>
                    <linearGradient
                        id="floo-arc-gradient"
                        gradientUnits="userSpaceOnUse"
                        x1="300"
                        y1="300"
                        x2="1700"
                        y2="1700"
                    >
                        <stop offset="0%" stop-color="#eab308" />
                        <stop offset="50%" stop-color="#16a34a" />
                        <stop offset="100%" stop-color="#dc2626" />
                    </linearGradient>
                </defs>

                <circle class="wave" cx="1000" cy="1000" r="300" />
                <circle class="wave wave-b" cx="1000" cy="1000" r="300" />

                @php
                    $ringSizes = [300, 372, 452, 542, 644, 758, 884, 1000];
                @endphp
                @foreach($ringSizes as $index => $radius)
                    @php
                        $length = 9 + ($index % 3) * 5;
                        $duration = 38 + $index * 12;
                        $delay = -($index * 7.3);
                    @endphp
                    <circle class="base" cx="1000" cy="1000" r="{{ $radius }}" />
                    <circle
                        class="arc {{ $index % 2 ? 'reverse' : '' }}"
                        cx="1000"
                        cy="1000"
                        r="{{ $radius }}"
                        pathLength="100"
                        stroke-dasharray="{{ $length }} {{ 100 - $length }}"
                        style="--duration: {{ $duration }}s; animation-delay: {{ $delay }}s;"
                    />
                @endforeach
            </svg>

            <!-- Main Sign-In Form -->
            <main id="main-content" class="col">
                <div class="mark rise rise-1">
                    <svg viewBox="0 0 64 64" class="h-11 w-11" role="img" aria-label="Municipality of Sulop Seal">
                        <circle cx="32" cy="32" r="30" fill="#14532d" stroke="#eab308" stroke-width="2.5"/>
                        <circle cx="32" cy="32" r="24" fill="#ffffff"/>
                        <path d="M12 34h40v12a20 20 0 0 1-40 0V34z" fill="#16a34a" opacity="0.14"/>
                        <path d="M20 36l12-16 12 16H20z" fill="#15803d"/>
                        <circle cx="32" cy="18" r="4" fill="#eab308"/>
                        <rect x="22" y="36" width="20" height="8" rx="1" fill="#dc2626"/>
                        <path d="M18 46h28" stroke="#eab308" stroke-width="2" stroke-linecap="round"/>
                        <circle cx="32" cy="32" r="27" fill="none" stroke="#15803d" stroke-width="1" stroke-dasharray="2 2"/>
                    </svg>
                </div>

                <div class="center-identity rise rise-1">
                    <span class="center-identity-title">Sangguniang Bayan</span>
                    <span class="center-identity-sub">Municipality of Sulop, Davao del Sur</span>
                    <span class="join-pill">
                        <span class="join-dot"></span>
                        Legislative Portal &bull; Records System
                    </span>
                </div>

                <h1 class="rise rise-2">Welcome back.</h1>
                <p class="sub rise rise-3">Enter your credentials to access the legislative records system.</p>

                @if(session('success'))
                    <div class="w-full mb-3 rounded-xl bg-green-50 border border-green-300 px-3.5 py-2.5 text-sm text-green-900 rise rise-3">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="w-full mb-3 rounded-xl bg-red-50 border border-red-300 px-3.5 py-2.5 text-sm text-red-900 rise rise-3">
                        {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="w-full mb-3 rounded-xl bg-red-50 border border-red-300 px-3.5 py-2.5 text-sm text-red-900 rise rise-3">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="auth-form">
                    @csrf

                    <div class="rise rise-4">
                        <label for="email" class="visually-hidden">Email Address</label>
                        <div class="field @error('email') field-error @enderror">
                            <svg class="ic" viewBox="0 0 24 24" aria-hidden="true">
                                <use href="#floo-mail" />
                            </svg>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                required
                                autocomplete="email"
                                autofocus
                                placeholder="Email address"
                            />
                        </div>
                        @error('email')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="rise rise-5">
                        <label for="password" class="visually-hidden">Password</label>
                        <div class="field @error('password') field-error @enderror">
                            <svg class="ic" viewBox="0 0 24 24" aria-hidden="true">
                                <use href="#floo-lock" />
                            </svg>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                required
                                autocomplete="current-password"
                                placeholder="Password"
                            />
                            <button
                                type="button"
                                id="toggle-password"
                                class="eye-btn"
                                aria-label="Toggle password visibility"
                            >
                                <svg id="eye-icon" class="w-4 h-4" viewBox="0 0 24 24" aria-hidden="true">
                                    <use href="#floo-eye" />
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-meta rise rise-6">
                        <label class="remember-label" for="remember">
                            <input
                                type="checkbox"
                                name="remember"
                                id="remember"
                                {{ old('remember') ? 'checked' : '' }}
                            />
                            <span>Remember me</span>
                        </label>
                    </div>

                    <button
                        id="submit-btn"
                        class="primary rise rise-7"
                        type="submit"
                    >
                        Sign In
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <use href="#floo-arrow" />
                        </svg>
                    </button>

                    <div class="tricolor-bar rise rise-7" aria-hidden="true">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </form>

                <footer class="foot rise rise-7">
                    <span>Legislative Records Management</span>
                    <span>Sangguniang Bayan &bull; Municipality of Sulop, Davao del Sur</span>
                </footer>
            </main>
        </div>

        <script>
            (() => {
                const portal = document.getElementById('portal-root');
                const submitBtn = document.getElementById('submit-btn');
                const passwordInput = document.getElementById('password');
                const togglePasswordBtn = document.getElementById('toggle-password');
                const eyeIconUse = document.querySelector('#eye-icon use');

                if (submitBtn && portal) {
                    submitBtn.addEventListener('pointerenter', () => {
                        portal.classList.add('is-hovering');
                    });
                    submitBtn.addEventListener('pointerleave', () => {
                        portal.classList.remove('is-hovering');
                    });
                }

                if (togglePasswordBtn && passwordInput && eyeIconUse) {
                    togglePasswordBtn.addEventListener('click', () => {
                        const isHidden = passwordInput.type === 'password';
                        passwordInput.type = isHidden ? 'text' : 'password';
                        eyeIconUse.setAttribute('href', isHidden ? '#floo-eye-off' : '#floo-eye');
                    });
                }

                if (!portal) return;

                const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (reducedMotion) return;

                let px = 0;
                let py = 0;
                let targetX = 0;
                let targetY = 0;
                let frameId = null;

                window.addEventListener('pointermove', (event) => {
                    targetX = (event.clientX / window.innerWidth) * 2 - 1;
                    targetY = (event.clientY / window.innerHeight) * 2 - 1;
                });

                const animate = () => {
                    px += (targetX - px) * 0.05;
                    py += (targetY - py) * 0.05;

                    portal.style.setProperty('--tx', `${px * -14}px`);
                    portal.style.setProperty('--ty', `${py * -10}px`);

                    frameId = requestAnimationFrame(animate);
                };

                frameId = requestAnimationFrame(animate);

                window.addEventListener('beforeunload', () => {
                    if (frameId !== null) cancelAnimationFrame(frameId);
                });
            })();
        </script>

        @stack('scripts')
    </body>
</html>
