<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    @php
        $isManajemenDataActive = request()->routeIs('fakultas.*', 'prodi.*', 'session.*', 'visitors.*', 'site-settings.*', 'users.*', 'visi-misi.*');
        $isKurikulumObeActive = request()->routeIs('kurikulum.*', 'pl.*', 'cpl.*', 'cpl-pl.*', 'bk.*', 'cpl-bk.*', 'mata-kuliah.*', 'bk-mk.*', 'cpl-mk.*', 'cplbk-mk.*', 'cpmk.*', 'sub-cpmk.*', 'relasi.*', 'metodepenilaian.*');
        $isRpsActive = request()->routeIs('rps.*');
        $isPenilaianObeActive = request()->routeIs('mahasiswa.*', 'penilaian.*', 'portofolio.*', 'cpl.ketercapaian', 'cpl.analisis');
    @endphp
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" wire:navigate.hover>
                        <img src="{{ \App\Models\SiteSetting::get()->logo ? asset('img/' . \App\Models\SiteSetting::get()->logo) : asset('img/simpobe.png') }}" alt="Logo SIMPOBE" class="block h-10 w-auto">
                    </a>
                </div>

                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link href="{{ route('dashboard') }}" :active="request()->routeIs('dashboard')" wire:navigate.hover>
                        {{ __('Dashboard') }}
                    </x-nav-link>

                    <div class="hidden sm:flex sm:items-center sm:ms-6">
                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md {{ $isManajemenDataActive ? 'text-indigo-600 bg-indigo-50/60 font-bold' : 'text-gray-500 bg-white hover:text-gray-700' }} focus:outline-none transition ease-in-out duration-150">
                                    <div>Manajemen Data</div>
                                    <div class="ms-1">
                                        <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                </button>
                            </x-slot>
                            <x-slot name="content">
                                @if(! config('simpobe.personal_mode'))
                                    @if(auth()->user()->level == 1 || auth()->user()->isKaprodiOrSetara())
                                        <x-dropdown-link href="{{ route('fakultas.index') }}" :active="request()->routeIs('fakultas.*')" wire:navigate.hover> Data Fakultas </x-dropdown-link>
                                        <x-dropdown-link href="{{ route('prodi.index') }}" :active="request()->routeIs('prodi.*')" wire:navigate.hover> Data Prodi </x-dropdown-link>
                                        @if(auth()->user()->level == 1)
                                            <x-dropdown-link href="{{ route('session.index') }}" :active="request()->routeIs('session.*')" wire:navigate.hover> Log Akses User </x-dropdown-link>
                                        @endif
                                        <div class="border-t border-gray-100"></div>
                                        <x-dropdown-link href="{{ route('site-settings.index') }}" :active="request()->routeIs('site-settings.*')" wire:navigate.hover> Pengaturan Situs </x-dropdown-link>
                                    @endif
                                    @if(auth()->user()->level == 1 || auth()->user()->isKaprodiOrSetara())
                                        <x-dropdown-link href="{{ route('users.dosen') }}" :active="request()->routeIs('users.*')" wire:navigate.hover> Data Dosen </x-dropdown-link>
                                        <x-dropdown-link href="{{ route('visi-misi.index') }}" :active="request()->routeIs('visi-misi.*')" wire:navigate.hover> Visi &amp; Misi </x-dropdown-link>
                                    @endif
                                    <div class="border-t border-gray-100"></div>
                                    <x-dropdown-link href="{{ route('visitors.index') }}" :active="request()->routeIs('visitors.*')"> Catatan Pengunjung </x-dropdown-link>
                                @else
                                    @if(auth()->user()->level == 1 || auth()->user()->isKaprodiOrSetara())
                                        <x-dropdown-link href="{{ route('site-settings.index') }}" :active="request()->routeIs('site-settings.*')" wire:navigate.hover> Pengaturan Situs </x-dropdown-link>
                                    @endif
                                    @if(auth()->user()->level == 1 || auth()->user()->isKaprodiOrSetara())
                                        <x-dropdown-link href="{{ route('visi-misi.index') }}" :active="request()->routeIs('visi-misi.*')" wire:navigate.hover> Visi &amp; Misi </x-dropdown-link>
                                    @endif
                                @endif
                            </x-slot>
                        </x-dropdown>
                    </div>

                    {{-- Kurikulum OBE: Mega-menu landscape 3 kolom --}}
                    <div class="hidden sm:flex sm:items-center sm:ms-6 relative" x-data="{ open: false }" @click.away="open = false">
                        <button @click="open = !open"
                            class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md {{ $isKurikulumObeActive ? 'text-indigo-600 bg-indigo-50/60 font-bold' : 'text-gray-500 bg-white hover:text-gray-700' }} focus:outline-none transition ease-in-out duration-150">
                            <span>Kurikulum OBE</span>
                            <svg class="ms-1 fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>

                        <div x-show="open"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            @click="open = false"
                            class="absolute top-full mt-2 left-0 z-50 w-[640px] rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5"
                            style="display: none;">
                            <div class="p-4 grid grid-cols-3 gap-x-4 gap-y-0">

                                {{-- Kolom 1: Kurikulum & Profil Lulusan --}}
                                <div>
                                    <p class="px-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Kurikulum</p>
                                    <a href="{{ route('kurikulum.index') }}" wire:navigate.hover class="block px-2 py-1.5 text-sm rounded-md {{ request()->routeIs('kurikulum.*') ? 'text-indigo-700 bg-indigo-50/70 font-semibold border-l-2 border-indigo-550 pl-1.5' : 'text-gray-700 hover:bg-gray-100 border-l-2 border-transparent' }}">Kurikulum</a>
                                    <a href="{{ route('pl.index') }}" wire:navigate.hover class="block px-2 py-1.5 text-sm rounded-md {{ request()->routeIs('pl.*') ? 'text-indigo-700 bg-indigo-50/70 font-semibold border-l-2 border-indigo-550 pl-1.5' : 'text-gray-700 hover:bg-gray-100 border-l-2 border-transparent' }}">Profil Lulusan (PL)</a>
                                    <a href="{{ route('cpl.index') }}" wire:navigate.hover class="block px-2 py-1.5 text-sm rounded-md {{ request()->routeIs('cpl.*') ? 'text-indigo-700 bg-indigo-50/70 font-semibold border-l-2 border-indigo-550 pl-1.5' : 'text-gray-700 hover:bg-gray-100 border-l-2 border-transparent' }}">CPL Prodi</a>
                                    <a href="{{ route('cpl-pl.index') }}" wire:navigate.hover class="block px-2 py-1.5 text-sm rounded-md {{ request()->routeIs('cpl-pl.*') ? 'text-indigo-700 bg-indigo-50/70 font-semibold border-l-2 border-indigo-550 pl-1.5' : 'text-gray-700 hover:bg-gray-100 border-l-2 border-transparent' }}">Pemetaan CPL - PL</a>
                                </div>

                                {{-- Kolom 2: Bahan Kajian --}}
                                <div>
                                    <p class="px-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Bahan Kajian</p>
                                    <a href="{{ route('bk.index') }}" wire:navigate.hover class="block px-2 py-1.5 text-sm rounded-md {{ request()->routeIs('bk.*') ? 'text-indigo-700 bg-indigo-50/70 font-semibold border-l-2 border-indigo-550 pl-1.5' : 'text-gray-700 hover:bg-gray-100 border-l-2 border-transparent' }}">Bahan Kajian (BK)</a>
                                    <a href="{{ route('cpl-bk.index') }}" wire:navigate.hover class="block px-2 py-1.5 text-sm rounded-md {{ request()->routeIs('cpl-bk.*') ? 'text-indigo-700 bg-indigo-50/70 font-semibold border-l-2 border-indigo-550 pl-1.5' : 'text-gray-700 hover:bg-gray-100 border-l-2 border-transparent' }}">Pemetaan CPL - BK</a>
                                    <a href="{{ route('mata-kuliah.index') }}" wire:navigate.hover class="block px-2 py-1.5 text-sm rounded-md {{ request()->routeIs('mata-kuliah.*') ? 'text-indigo-700 bg-indigo-50/70 font-semibold border-l-2 border-indigo-550 pl-1.5' : 'text-gray-700 hover:bg-gray-100 border-l-2 border-transparent' }}">Mata Kuliah</a>
                                    <a href="{{ route('bk-mk.index') }}" wire:navigate.hover class="block px-2 py-1.5 text-sm rounded-md {{ request()->routeIs('bk-mk.*') ? 'text-indigo-700 bg-indigo-50/70 font-semibold border-l-2 border-indigo-550 pl-1.5' : 'text-gray-700 hover:bg-gray-100 border-l-2 border-transparent' }}">Pemetaan BK - MK</a>
                                </div>

                                {{-- Kolom 3: Capaian Pembelajaran --}}
                                <div>
                                    <p class="px-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Capaian Pembelajaran</p>
                                    <a href="{{ route('cpl-mk.index') }}" wire:navigate.hover class="block px-2 py-1.5 text-sm rounded-md {{ request()->routeIs('cpl-mk.*') ? 'text-indigo-700 bg-indigo-50/70 font-semibold border-l-2 border-indigo-550 pl-1.5' : 'text-gray-700 hover:bg-gray-100 border-l-2 border-transparent' }}">Pemetaan CPL - MK</a>
                                    <a href="{{ route('cplbk-mk.index') }}" wire:navigate.hover class="block px-2 py-1.5 text-sm rounded-md {{ request()->routeIs('cplbk-mk.*') ? 'text-indigo-700 bg-indigo-50/70 font-semibold border-l-2 border-indigo-550 pl-1.5' : 'text-gray-700 hover:bg-gray-100 border-l-2 border-transparent' }}">Pemetaan CPL &amp; BK - MK</a>
                                    <a href="{{ route('cpmk.index') }}" wire:navigate.hover class="block px-2 py-1.5 text-sm rounded-md {{ request()->routeIs('cpmk.*') ? 'text-indigo-700 bg-indigo-50/70 font-semibold border-l-2 border-indigo-550 pl-1.5' : 'text-gray-700 hover:bg-gray-100 border-l-2 border-transparent' }}">CPMK</a>
                                    <a href="{{ route('sub-cpmk.index') }}" wire:navigate.hover class="block px-2 py-1.5 text-sm rounded-md {{ request()->routeIs('sub-cpmk.*') ? 'text-indigo-700 bg-indigo-50/70 font-semibold border-l-2 border-indigo-550 pl-1.5' : 'text-gray-700 hover:bg-gray-100 border-l-2 border-transparent' }}">Sub CPMK</a>
                                    <a href="{{ route('relasi.index') }}" wire:navigate.hover class="block px-2 py-1.5 text-sm rounded-md {{ request()->routeIs('relasi.*') ? 'text-indigo-700 bg-indigo-50/70 font-semibold border-l-2 border-indigo-550 pl-1.5' : 'text-gray-700 hover:bg-gray-100 border-l-2 border-transparent' }}">Relasi Capaian</a>
                                    <a href="{{ route('metodepenilaian.index') }}" wire:navigate.hover class="block px-2 py-1.5 text-sm rounded-md {{ request()->routeIs('metodepenilaian.*') ? 'text-indigo-700 bg-indigo-50/70 font-semibold border-l-2 border-indigo-550 pl-1.5' : 'text-gray-700 hover:bg-gray-100 border-l-2 border-transparent' }}">Metode Penilaian</a>
                                </div>

                            </div>
                        </div>
                    </div>

                    <div class="hidden sm:flex sm:items-center sm:ms-6">
                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md {{ $isRpsActive ? 'text-indigo-600 bg-indigo-50/60 font-bold' : 'text-gray-500 bg-white hover:text-gray-700' }} focus:outline-none transition ease-in-out duration-150">
                                    <div>RPS</div>
                                    <div class="ms-1">
                                        <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                </button>
                            </x-slot>
                            <x-slot name="content">
                                <x-dropdown-link href="{{ route('rps.index') }}" :active="request()->routeIs('rps.index', 'rps.show', 'rps.edit')" wire:navigate.hover> Daftar RPS </x-dropdown-link>
                                <x-dropdown-link href="{{ route('rps.create') }}" :active="request()->routeIs('rps.create')" wire:navigate.hover> Buat RPS Baru </x-dropdown-link>
                            </x-slot>
                        </x-dropdown>
                    </div>

                    <div class="hidden sm:flex sm:items-center sm:ms-6">
                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md {{ $isPenilaianObeActive ? 'text-indigo-600 bg-indigo-50/60 font-bold' : 'text-gray-500 bg-white hover:text-gray-700' }} focus:outline-none transition ease-in-out duration-150">
                                    <div>Penilaian OBE</div>
                                    <div class="ms-1">
                                        <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                </button>
                            </x-slot>
                            <x-slot name="content">
                                <x-dropdown-link href="{{ route('mahasiswa.index') }}" :active="request()->routeIs('mahasiswa.*')" wire:navigate.hover> Data Mahasiswa </x-dropdown-link>
                                <div class="border-t border-gray-100"></div>
                                <x-dropdown-link href="{{ route('penilaian.import') }}" :active="request()->routeIs('penilaian.import')" wire:navigate.hover> 
                                    <span class="text-blue-600 font-bold">Import Nilai Excel</span> 
                                </x-dropdown-link>
                                <x-dropdown-link href="{{ route('portofolio.index') }}" :active="request()->routeIs('portofolio.*')" wire:navigate.hover> Portofolio </x-dropdown-link>
                                @if(auth()->user()->level == 1 || auth()->user()->isKaprodiOrSetara())
                                    <x-dropdown-link href="{{ route('cpl.ketercapaian') }}" :active="request()->routeIs('cpl.ketercapaian')" wire:navigate.hover> Ketercapaian CPL Mahasiswa </x-dropdown-link>
                                    <x-dropdown-link href="{{ route('cpl.analisis') }}" :active="request()->routeIs('cpl.analisis')" wire:navigate.hover> Analisis CPL </x-dropdown-link>
                                @endif
                            </x-slot>
                        </x-dropdown>
                    </div>

                    <div class="hidden sm:flex sm:items-center sm:ms-4">
                        <x-nav-link href="{{ route('tutorial.pdf') }}" :active="request()->routeIs('tutorial.*')" target="_blank" title="Panduan Tutorial SIMPOBE" aria-label="Panduan Tutorial SIMPOBE" class="inline-flex items-center justify-center p-2 text-emerald-600 hover:text-emerald-700 hover:bg-emerald-50 rounded-xl transition">
                            <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                            </svg>
                        </x-nav-link>
                    </div>
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <div class="ms-3 relative">
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
                                <button class="flex text-sm border-2 border-transparent rounded-full focus:outline-none focus:border-gray-300 transition">
                                    <img class="size-8 rounded-full object-cover" src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}" />
                                </button>
                            @else
                                <span class="inline-flex rounded-md">
                                    <button type="button" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none focus:bg-gray-50 active:bg-gray-50 transition ease-in-out duration-150">
                                        {{ Auth::user()->name }}
                                        <svg class="ms-2 -me-0.5 size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </button>
                                </span>
                            @endif
                        </x-slot>
                        <x-slot name="content">
                            <div class="block px-4 py-2 text-xs text-gray-400">{{ __('Manage Account') }}</div>
                            <x-dropdown-link href="{{ route('profile.show') }}" wire:navigate.hover>{{ __('Profile') }}</x-dropdown-link>
                            <form method="POST" action="{{ route('logout') }}" x-data>
                                @csrf
                                <x-dropdown-link href="{{ route('logout') }}" @click.prevent="$root.submit();">{{ __('Log Out') }}</x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="size-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link href="{{ route('dashboard') }}" :active="request()->routeIs('dashboard')" wire:navigate.hover>
                {{ __('Dashboard') }}
            </x-responsive-nav-link>

            <div class="border-t border-gray-200 pt-2">
                <div class="px-4 font-medium text-sm text-gray-500">Manajemen Data</div>
                @if(! config('simpobe.personal_mode'))
                    @if(auth()->user()->level == 1 || auth()->user()->isKaprodiOrSetara())
                        <x-responsive-nav-link href="{{ route('fakultas.index') }}" :active="request()->routeIs('fakultas.*')" wire:navigate.hover> Data Fakultas </x-responsive-nav-link>
                        <x-responsive-nav-link href="{{ route('prodi.index') }}" :active="request()->routeIs('prodi.*')" wire:navigate.hover> Data Prodi </x-responsive-nav-link>
                        @if(auth()->user()->level == 1)
                            <x-responsive-nav-link href="{{ route('session.index') }}" :active="request()->routeIs('session.*')" wire:navigate.hover> Log Akses User </x-responsive-nav-link>
                        @endif
                        <x-responsive-nav-link href="{{ route('site-settings.index') }}" :active="request()->routeIs('site-settings.*')" wire:navigate.hover> Pengaturan Situs </x-responsive-nav-link>
                    @endif
                    @if(auth()->user()->level == 1 || auth()->user()->isKaprodiOrSetara())
                        <x-responsive-nav-link href="{{ route('users.dosen') }}" :active="request()->routeIs('users.*')" wire:navigate.hover> Data Dosen </x-responsive-nav-link>
                        <x-responsive-nav-link href="{{ route('visi-misi.index') }}" :active="request()->routeIs('visi-misi.*')" wire:navigate.hover> Visi &amp; Misi </x-responsive-nav-link>
                    @endif
                    <x-responsive-nav-link href="{{ route('visitors.index') }}" :active="request()->routeIs('visitors.*')"> Catatan Pengunjung </x-responsive-nav-link>
                @else
                    @if(auth()->user()->level == 1 || auth()->user()->isKaprodiOrSetara())
                        <x-responsive-nav-link href="{{ route('site-settings.index') }}" :active="request()->routeIs('site-settings.*')" wire:navigate.hover> Pengaturan Situs </x-responsive-nav-link>
                    @endif
                    @if(auth()->user()->level == 1 || auth()->user()->isKaprodiOrSetara())
                        <x-responsive-nav-link href="{{ route('visi-misi.index') }}" :active="request()->routeIs('visi-misi.*')" wire:navigate.hover> Visi &amp; Misi </x-responsive-nav-link>
                    @endif
                @endif
            </div>

            <div class="border-t border-gray-200 pt-2">
                <div class="px-4 font-medium text-sm text-gray-500">Kurikulum OBE</div>
                <x-responsive-nav-link href="{{ route('kurikulum.index') }}" :active="request()->routeIs('kurikulum.*')" wire:navigate.hover> Kurikulum </x-responsive-nav-link>
                <x-responsive-nav-link href="{{ route('pl.index') }}" :active="request()->routeIs('pl.*')" wire:navigate.hover> Profil Lulusan (PL) </x-responsive-nav-link>
                <x-responsive-nav-link href="{{ route('cpl.index') }}" :active="request()->routeIs('cpl.*')" wire:navigate.hover> CPL Prodi </x-responsive-nav-link>
                <x-responsive-nav-link href="{{ route('cpl-pl.index') }}" :active="request()->routeIs('cpl-pl.*')" wire:navigate.hover> Pemetaan CPL - PL </x-responsive-nav-link>
                <x-responsive-nav-link href="{{ route('bk.index') }}" :active="request()->routeIs('bk.*')" wire:navigate.hover> Bahan Kajian (BK) </x-responsive-nav-link>
                <x-responsive-nav-link href="{{ route('mata-kuliah.index') }}" :active="request()->routeIs('mata-kuliah.*')" wire:navigate.hover> Mata Kuliah </x-responsive-nav-link>
                <x-responsive-nav-link href="{{ route('cpmk.index') }}" :active="request()->routeIs('cpmk.*')" wire:navigate.hover> CPMK </x-responsive-nav-link>
                <x-responsive-nav-link href="{{ route('sub-cpmk.index') }}" :active="request()->routeIs('sub-cpmk.*')" wire:navigate.hover> Sub CPMK </x-responsive-nav-link>
                <x-responsive-nav-link href="{{ route('relasi.index') }}" :active="request()->routeIs('relasi.*')" wire:navigate.hover> Relasi Capaian </x-responsive-nav-link>
                <x-responsive-nav-link href="{{ route('metodepenilaian.index') }}" :active="request()->routeIs('metodepenilaian.*')" wire:navigate.hover> Metode Penilaian </x-responsive-nav-link>
            </div>

            <div class="border-t border-gray-200 pt-2">
                <div class="px-4 font-medium text-sm text-gray-500">RPS</div>
                <x-responsive-nav-link href="{{ route('rps.index') }}" :active="request()->routeIs('rps.index', 'rps.show', 'rps.edit')" wire:navigate.hover> Daftar RPS </x-responsive-nav-link>
                <x-responsive-nav-link href="{{ route('rps.create') }}" :active="request()->routeIs('rps.create')" wire:navigate.hover> Buat RPS Baru </x-responsive-nav-link>
            </div>

            <div class="border-t border-gray-200 pt-2">
                <div class="px-4 font-medium text-sm text-gray-500">Penilaian OBE</div>
                <x-responsive-nav-link href="{{ route('mahasiswa.index') }}" :active="request()->routeIs('mahasiswa.*')" wire:navigate.hover> Data Mahasiswa </x-responsive-nav-link>
                <x-responsive-nav-link href="{{ route('penilaian.import') }}" :active="request()->routeIs('penilaian.import')" wire:navigate.hover> Import Nilai Excel </x-responsive-nav-link>
                <x-responsive-nav-link href="{{ route('portofolio.index') }}" :active="request()->routeIs('portofolio.*')" wire:navigate.hover> Portofolio </x-responsive-nav-link>
                @if(auth()->user()->level == 1 || auth()->user()->isKaprodiOrSetara())
                    <x-responsive-nav-link href="{{ route('cpl.ketercapaian') }}" :active="request()->routeIs('cpl.ketercapaian')" wire:navigate.hover> Ketercapaian CPL Mahasiswa </x-responsive-nav-link>
                @endif
            </div>
        </div>

        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="flex items-center px-4">
                @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
                    <div class="shrink-0 me-3">
                        <img class="size-10 rounded-full object-cover" src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}" />
                    </div>
                @endif
                <div>
                    <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                    <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                </div>
            </div>
            <div class="mt-3 space-y-1">
                <x-responsive-nav-link href="{{ route('profile.show') }}" :active="request()->routeIs('profile.show')" wire:navigate.hover>{{ __('Profile') }}</x-responsive-nav-link>
                <form method="POST" action="{{ route('logout') }}" x-data>
                    @csrf
                    <x-responsive-nav-link href="{{ route('logout') }}" @click.prevent="$root.submit();">{{ __('Log Out') }}</x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>