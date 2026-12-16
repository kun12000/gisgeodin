<div>
    <style>
        html,
        body {
            margin: 0;
            padding: 0;
            background: #f8fafc;
            font-family: Inter, sans-serif;
            overflow-x: hidden;
        }

        /* HIDE FILAMENT WRAPPER */
        .fi-simple-layout,
        .fi-simple-main,
        .fi-simple-page,
        .fi-page,
        .fi-simple-main-ctn {
            min-height: 100vh !important;
            background: transparent !important;
            box-shadow: none !important;
            border: none !important;
            padding: 0 !important;
            margin: 0 !important;
            max-width: 100% !important;
        }

        .fi-logo,
        .fi-simple-header,
        .fi-simple-header-heading,
        .fi-simple-header-subheading {
            display: none !important;
        }

        /* REMOVE DEFAULT ACTIONS */
        .fi-form-actions {
            display: none !important;
        }

        /* FORM SPACING */
        .fi-fo {
            display: flex !important;
            flex-direction: column !important;
            gap: 16px !important;
        }

        /* LABEL STYLING */
        .fi-fo-field-wrp-label label {
            font-size: 11px !important;
            font-weight: 700 !important;
            letter-spacing: .05em !important;
            text-transform: uppercase !important;
            color: #475569 !important;
        }

        .dark .fi-fo-field-wrp-label label {
            color: #94a3b8 !important;
        }

        /* INPUT WRAPPER */
        .fi-input-wrp {
            min-height: 50px !important;
            border-radius: 10px !important;
            border: 1px solid #e2e8f0 !important;
            background: #f1f5f9 !important;
            /* Abu-abu muda sesuai desain */
            box-shadow: none !important;
            transition: all 0.2s;
        }

        .fi-input-wrp:focus-within {
            background: #ffffff !important;
            border-color: #2563eb !important;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, .10) !important;
        }

        .dark .fi-input-wrp {
            border-color: #334155 !important;
            background: #1e293b !important;
        }

        .dark .fi-input-wrp:focus-within {
            background: #0f172a !important;
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, .2) !important;
        }

        /* INPUT TEXT & ICON STYLING */
        .geodin-input {
            color: #0f172a !important;
        }
        .dark .geodin-input {
            color: #f8fafc !important;
        }
        .dark .fi-input-wrp .fi-input-wrp-inner svg {
            color: #94a3b8 !important;
        }

        /* BUTTON GEODIN */
        .btn-geodin {
            background-color: #0056b3 !important;
            color: white !important;
            width: 100%;
            height: 52px;
            border-radius: 8px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background 0.3s;
        }

        .btn-geodin:hover {
            background-color: #004494 !important;
        }
    </style>

    <div class="min-h-screen bg-[#f8fafc] dark:bg-slate-950 relative flex flex-col">

        {{-- DOT BACKGROUND --}}
        <div class="fixed inset-0 pointer-events-none"
            style="background-image: radial-gradient(circle, rgba(148,163,184,.16) 1px, transparent 1px); background-size: 24px 24px;">
        </div>

        {{-- MAIN CONTENT (Menaikkan posisi dengan -mt-20 atau justify-start + pt) --}}
        <main class="relative z-10 flex-grow flex items-center justify-center px-4">
            <div class="w-full max-w-[420px] -mt-24"> {{-- -mt-24 untuk menaikkan form --}}

                {{-- LOGO & HEADER --}}
                <div class="text-center mb-8">
                    <div
                        class="w-14 h-14 rounded-xl bg-[#0056b3] flex items-center justify-center mx-auto mb-5 shadow-lg shadow-blue-100">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 2L22 8.5V15.5L12 22L2 15.5V8.5L12 2Z" />
                        </svg>
                    </div>

                    <h1 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">Sign in to Geodin-GIS</h1>
                    <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">Access your precision mapping and geospatial data</p>
                </div>

                {{-- CARD --}}
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm p-8">
                    <form wire:submit="authenticate" class="space-y-6">
                        {{ $this->form }}

                        <div class="flex justify-end">
                            @if (Route::has('filament.admin.auth.password-reset.request'))
                                <a href="{{ route('filament.admin.auth.password-reset.request') }}"
                                    class="text-xs font-bold text-[#0056b3] dark:text-blue-400 hover:underline">
                                    Forgot password?
                                </a>
                            @endif
                        </div>

                        <button type="submit" class="btn-geodin">
                            <span>Continue to Workspace</span>
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </button>
                    </form>
                </div>

                {{-- STATUS --}}
                <div class="mt-8 text-center text-[12px] text-slate-400 dark:text-slate-500">
                    <span class="inline-flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        All systems operational: Geoinformation Network v4.2
                    </span>
                </div>
            </div>
        </main>

        {{-- FOOTER (Fixed menempel ke ujung layar) --}}
        <footer class="relative z-20 w-full bg-white dark:bg-slate-900 border-t border-slate-100 dark:border-slate-800 px-6 py-4">
            <div
                class="flex flex-col md:flex-row justify-between items-center gap-4 text-[10px] font-bold tracking-widest text-slate-400 dark:text-slate-500 uppercase">
                <div class="text-slate-800 dark:text-slate-200">GEODIN-GIS</div>

                <div class="flex gap-8">

                </div>

                <div>© {{ date('Y') }} GEODIN GIS. ALL RIGHTS RESERVED.</div>
            </div>
        </footer>
    </div>
</div>
