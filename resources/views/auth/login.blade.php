<x-guest-layout>
    <div class="min-h-screen flex bg-white font-sans selection:bg-indigo-500 selection:text-white">
        <!-- Left Panel: Brand & Info (Visible on md and up - Light Gradient) -->
        <div class="hidden md:flex md:w-1/2 bg-gradient-to-tr from-indigo-50/80 via-violet-50/50 to-white p-12 flex-col justify-between relative overflow-hidden border-r border-slate-200/80">
            <!-- Decorative Light Glow Circles -->
            <div class="absolute -top-20 -left-20 w-80 h-80 bg-indigo-200/30 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-20 -right-20 w-80 h-80 bg-violet-200/30 rounded-full blur-3xl pointer-events-none"></div>
            
            @php
                $siteSetting = \App\Models\SiteSetting::get();
                $univLogoUrl = $siteSetting->university_logo ? asset('img/' . $siteSetting->university_logo) : asset('img/logo.png');
                $prodiLogoUrl = $siteSetting->logo ? asset('img/' . $siteSetting->logo) : null;
            @endphp

            <!-- Logo & Brand Header -->
            <div class="flex items-center gap-3 relative z-10">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 flex items-center justify-center shrink-0">
                        <img src="{{ $univLogoUrl }}" alt="Logo Universitas" class="w-full h-full object-contain">
                    </div>
                    @if($prodiLogoUrl)
                        <div class="h-8 w-px bg-slate-300"></div>
                        <div class="h-10 flex items-center">
                            <img src="{{ $prodiLogoUrl }}" alt="Logo Prodi" class="h-9 w-auto object-contain">
                        </div>
                    @else
                        <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center p-1 shadow-sm">
                            <img src="{{ asset('img/simpobe.png') }}" alt="Logo SIMPOBE" class="w-full h-full object-contain">
                        </div>
                    @endif
                </div>
                <div class="flex flex-col border-l border-slate-200 pl-3">
                    <span class="text-sm font-extrabold text-slate-900 tracking-tight leading-none">SIM<span class="text-indigo-600">POBE</span></span>
                    <span class="text-[8px] uppercase tracking-widest text-slate-500 font-bold mt-0.5">{{ config('simpobe.institution.university_name', 'Universitas Darwan Ali') }}</span>
                </div>
            </div>

            <!-- Main Marketing / Info Content -->
            <div class="my-auto relative z-10 max-w-lg">
                <h2 class="text-3xl lg:text-4xl font-extrabold text-slate-900 leading-tight mb-4">
                    Sistem Integrasi Manajemen Penjaminan <br>
                    <span class="text-indigo-600">Outcome-Based Education</span>
                </h2>
                <p class="text-slate-500 text-sm leading-relaxed mb-8">
                    Kelola data kurikulum, pemetaan CPL, CPMK, bahan kajian, hingga portofolio capaian pembelajaran mahasiswa dalam satu aplikasi terintegrasi.
                </p>

                <!-- Micro-statistics / Highlights Card -->
                <div class="bg-white/80 backdrop-blur-sm border border-slate-200 p-4 rounded-xl space-y-3 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="w-2 h-2 rounded-full bg-emerald-500"></div>
                        <span class="text-xs text-slate-700 font-semibold">100% Terintegrasi dengan Standar Akreditasi LAM-INFOKOM</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-2 h-2 rounded-full bg-indigo-500"></div>
                        <span class="text-xs text-slate-700 font-semibold">Ekspor RPS ke format PDF terstandarisasi Universitas</span>
                    </div>
                </div>
            </div>

            <!-- Footer Text -->
            <div class="text-[10px] text-slate-400 relative z-10 font-medium">
                &copy; {{ date('Y') }} {{ config('simpobe.institution.university_short', 'UNDA') }} {{ config('simpobe.institution.city', 'Sampit') }} • Berbasis SIMPOBE.
            </div>
        </div>

        <!-- Right Panel: Login Form -->
        <div class="w-full md:w-1/2 flex flex-col justify-center px-6 py-12 lg:px-20 bg-white relative">
            @if(! config('simpobe.personal_mode'))
                <div class="absolute top-10 right-10">
                    <a href="/" class="text-xs font-semibold text-slate-500 hover:text-slate-900 transition flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                        Kembali ke Beranda
                    </a>
                </div>
            @endif

            <div class="mx-auto w-full max-w-sm">
                <!-- Header (Mobile Logo & Form Title) -->
                <div class="text-left mb-8">
                    <div class="md:hidden flex items-center gap-3 mb-6">
                        <img src="{{ $univLogoUrl }}" alt="Logo Universitas" class="h-9 w-auto object-contain">
                        @if($prodiLogoUrl)
                            <div class="h-7 w-px bg-slate-300"></div>
                            <img src="{{ $prodiLogoUrl }}" alt="Logo Prodi" class="h-8 w-auto object-contain">
                        @endif
                    </div>
                    <h3 class="text-2xl font-bold text-slate-900 tracking-tight">Selamat Datang</h3>
                    <p class="text-xs text-slate-500 mt-1">Masukkan kredensial akun Anda untuk masuk ke sistem.</p>
                </div>

                <x-validation-errors class="mb-4 bg-red-50 border border-red-150 text-red-600 p-3 rounded-lg text-xs" />

                @session('status')
                    <div class="mb-4 font-semibold text-xs text-emerald-700 bg-emerald-50 border border-emerald-100 p-3 rounded-lg">
                        {{ $value }}
                    </div>
                @endsession

                <form method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <div>
                        <x-label for="email" value="{{ __('Email / Username') }}" class="text-slate-700 font-semibold text-xs" />
                        <x-input id="email" class="block mt-1.5 w-full bg-slate-50 border-slate-200 text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-indigo-550 rounded-lg text-sm shadow-sm" type="text" name="email" :value="old('email')" required autofocus autocomplete="username" />
                    </div>

                    <div>
                        <div class="flex justify-between items-center">
                            <x-label for="password" value="{{ __('Password') }}" class="text-slate-700 font-semibold text-xs" />
                            @if (Route::has('password.request'))
                                <a class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 transition" href="{{ route('password.request') }}">
                                    {{ __('Lupa password?') }}
                                </a>
                            @endif
                        </div>
                        <x-input id="password" class="block mt-1.5 w-full bg-slate-50 border-slate-200 text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-indigo-550 rounded-lg text-sm shadow-sm" type="password" name="password" required autocomplete="current-password" />
                    </div>

                    <div class="flex items-center justify-between">
                        <label for="remember_me" class="flex items-center cursor-pointer">
                            <x-checkbox id="remember_me" name="remember" class="bg-white border-slate-300 text-indigo-600 focus:ring-indigo-500 rounded" />
                            <span class="ms-2 text-xs text-slate-500 hover:text-slate-700 transition select-none">{{ __('Ingat saya di perangkat ini') }}</span>
                        </label>
                    </div>

                    <button type="submit" class="w-full py-3 px-4 bg-indigo-600 hover:bg-indigo-750 text-white font-bold rounded-lg text-xs uppercase tracking-widest shadow-lg shadow-indigo-600/10 hover:shadow-xl hover:shadow-indigo-600/20 transition duration-300">
                        {{ __('Masuk Sekarang') }}
                    </button>
                </form>

                @if(! config('simpobe.personal_mode'))
                    <!-- Register Redirect link -->
                    <p class="text-center text-xs text-slate-500 mt-8">
                        Belum punya akun? 
                        <a href="{{ route('register') }}" class="text-indigo-600 hover:text-indigo-700 font-semibold transition">Daftar Akun Dosen</a>
                    </p>
                @endif
            </div>
        </div>
    </div>
</x-guest-layout>

