<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>{{ $title ?? 'Portal Karyawan' }} - HRIS Kanwil DJPb Provinsi Lampung</title>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#0058A8">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Presensi PPNPN">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-djpb.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300..800;1,300..800&display=swap" rel="stylesheet">
    <!-- FaceAPI Client Library via CDN with Local Support -->
    <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F4F6F9] text-gray-900 font-sans min-h-screen flex flex-col antialiased">
    <!-- PWA Offline Floating Banner (FR-208 / US-702) -->
    <x-offline-banner />

    <!-- Top Header -->
    <header class="sticky top-0 z-40 bg-gradient-to-r from-[#004A93] via-[#0058A8] to-[#0D6EC7] text-white shadow-md overflow-hidden">
        <div class="max-w-md mx-auto px-4 pt-3 pb-4 flex items-center justify-between relative z-10">
            <div class="flex items-center space-x-2.5 min-w-0">
                <img src="{{ asset('images/white-logo-djpb.png') }}" alt="Logo DJPb" class="h-9 w-auto object-contain shrink-0">
                <div class="h-7 w-px bg-white/25 shrink-0"></div>
                <div class="min-w-0">
                    <h1 class="text-[11px] font-extrabold tracking-wider uppercase leading-tight truncate">Kanwil DJPb Lampung</h1>
                    <p class="text-[10px] text-blue-100 leading-tight truncate">Sistem Presensi PPNPN</p>
                </div>
            </div>

            @auth
            <div class="flex items-center gap-2 shrink-0">
                <!-- In-App Notification Bell (FR-701 / US-601) -->
                <a href="{{ route('mobile.notifications.index') }}" class="relative p-1.5 rounded-xl text-blue-100 hover:text-white hover:bg-white/10 transition" title="Pusat Notifikasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                    </svg>
                    @php
                        $unreadNotificationsCount = Auth::user()->unreadNotifications()->count();
                    @endphp
                    @if($unreadNotificationsCount > 0)
                        <span class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-black text-white shadow-sm ring-2 ring-[#0058A8] animate-pulse">
                            {{ $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount }}
                        </span>
                    @endif
                </a>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="text-[11px] bg-white/10 hover:bg-red-600/90 border border-white/15 px-2.5 py-1.5 rounded-xl text-white font-semibold transition flex items-center gap-1 cursor-pointer" title="Keluar">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
            @endauth
        </div>
        <!-- Curved Gold Bottom Accent -->
        <div class="h-1.5 w-full bg-gradient-to-r from-[#0058A8] via-[#F8B810] to-[#F8B810]"></div>
    </header>

    <!-- Main Content -->
    <main class="grow max-w-md w-full mx-auto px-4 py-5 pb-28">
        @if(session('success'))
        <div class="mb-4 p-3.5 rounded-xl bg-[#E0F5EA] border border-[#00A050] text-[#007A3D] text-xs flex items-center space-x-2 shadow-sm">
            <svg class="w-4 h-4 shrink-0 text-[#007A3D]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            <div>{{ session('success') }}</div>
        </div>
        @endif

        @if(session('error'))
        <div class="mb-4 p-3.5 rounded-xl bg-[#FDECEA] border border-[#C62828] text-[#C62828] text-xs flex items-center space-x-2 shadow-sm">
            <svg class="w-4 h-4 shrink-0 text-[#C62828]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            <div>{{ session('error') }}</div>
        </div>
        @endif

        {{ $slot }}
    </main>

    <!-- Bottom Navigation Bar (Mobile App Style with Curved Center Notch) -->
    <nav aria-label="Navigasi Utama Pegawai" class="fixed bottom-0 left-0 right-0 z-40">
        <!-- Seamless Curved-Notch Dock Background -->
        <div class="pointer-events-none absolute inset-x-0 top-0 flex h-[66px] drop-shadow-[0_-4px_14px_rgba(11,42,74,0.09)]">
            <div class="flex-1 bg-white"></div>
            <svg
                class="-mx-[1px] h-[66px] w-[112px] shrink-0"
                viewBox="0 0 112 66"
                fill="none"
                preserveAspectRatio="none"
                aria-hidden="true"
            >
                <path
                    d="M 0 0 L 10 0 C 20 0, 22 6, 25 14 C 30 28, 41 37, 56 37 C 71 37, 82 28, 87 14 C 90 6, 92 0, 102 0 L 112 0 L 112 66 L 0 66 Z"
                    fill="#ffffff"
                />
            </svg>
            <div class="flex-1 bg-white"></div>
        </div>

        <!-- 5 Navigation Slots: Beranda | Riwayat | (FAB Presensi) | Cuti/Izin | Profil -->
        @php
            $isHomeActive = request()->routeIs('mobile.home');
            $isHistoryActive = request()->routeIs('mobile.attendance.history*');
            $isAttendanceActive = request()->routeIs('mobile.attendance');
            $isLeavesActive = request()->routeIs('mobile.leaves*');
            $isProfileActive = request()->routeIs('mobile.profile*');
        @endphp

        <div class="relative z-10 mx-auto grid h-[66px] max-w-md grid-cols-5 items-end px-1 text-center">
            <!-- 1: Beranda -->
            <a
                href="{{ route('mobile.home') }}"
                aria-label="Beranda"
                @if($isHomeActive) aria-current="page" @endif
                class="flex flex-col items-center justify-end gap-1 pb-2 pt-2.5 transition {{ $isHomeActive ? 'text-[#0058A8] font-bold' : 'text-slate-400 hover:text-[#0058A8] font-medium' }}"
            >
                @if($isHomeActive)
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M11.47 3.841a.75.75 0 0 1 1.06 0l8.69 8.69a.75.75 0 1 0 1.06-1.061l-8.689-8.69a2.25 2.25 0 0 0-3.182 0l-8.69 8.69a.75.75 0 1 0 1.061 1.06l8.69-8.689Z" />
                        <path d="m12 5.432 8.159 8.159c.03.03.06.058.091.086v6.198c0 1.035-.84 1.875-1.875 1.875H15a.75.75 0 0 1-.75-.75v-4.5a.75.75 0 0 0-.75-.75h-3a.75.75 0 0 0-.75.75V21a.75.75 0 0 1-.75.75H5.625a1.875 1.875 0 0 1-1.875-1.875v-6.198a2.29 2.29 0 0 0 .091-.086L12 5.432Z" />
                    </svg>
                @else
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                @endif
                <span class="text-[10px] leading-none">Beranda</span>
            </a>

            <!-- 2: Riwayat -->
            <a
                href="{{ route('mobile.attendance.history') }}"
                aria-label="Riwayat Presensi"
                @if($isHistoryActive) aria-current="page" @endif
                class="flex flex-col items-center justify-end gap-1 pb-2 pt-2.5 transition {{ $isHistoryActive ? 'text-[#0058A8] font-bold' : 'text-slate-400 hover:text-[#0058A8] font-medium' }}"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="text-[10px] leading-none">Riwayat</span>
            </a>

            <!-- 3: Center Raised Floating Action Button — Presensi -->
            <a
                href="{{ route('mobile.attendance') }}"
                aria-label="Presensi Langsung"
                @if($isAttendanceActive) aria-current="page" @endif
                class="group relative flex h-full flex-col items-center justify-end pb-2"
            >
                <span class="absolute -top-[27px] left-1/2 flex h-[58px] w-[58px] -translate-x-1/2 items-center justify-center rounded-full bg-gradient-to-b from-[#1E88E5] via-[#0066C0] to-[#004E98] shadow-[0_6px_18px_rgba(0,88,168,0.34)] transition-transform duration-150 group-hover:scale-105 group-active:scale-95 {{ $isAttendanceActive ? 'ring-4 ring-[#F8B810]/55' : 'ring-2 ring-white/90' }}">
                    <!-- Face-ID Scan Reticle & Person Icon matching reference -->
                    <svg class="h-7 w-7 text-[#F8B810]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V6a2 2 0 0 1 2-2h2" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 4h2a2 2 0 0 1 2 2v2" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 16v2a2 2 0 0 1-2 2h-2" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 20H6a2 2 0 0 1-2-2v-2" />
                        <circle cx="12" cy="10" r="2.2" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 16.5c.6-1.7 1.9-2.5 3.5-2.5s2.9.8 3.5 2.5" />
                    </svg>
                </span>
                <span class="text-[10px] leading-none font-bold {{ $isAttendanceActive ? 'text-[#0058A8]' : 'text-[#0B2A4A]' }}">Presensi</span>
            </a>

            <!-- 4: Cuti/Izin -->
            <a
                href="{{ route('mobile.leaves.index') }}"
                aria-label="Cuti atau Izin"
                @if($isLeavesActive) aria-current="page" @endif
                class="flex flex-col items-center justify-end gap-1 pb-2 pt-2.5 transition {{ $isLeavesActive ? 'text-[#0058A8] font-bold' : 'text-slate-400 hover:text-[#0058A8] font-medium' }}"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <span class="text-[10px] leading-none">Cuti/Izin</span>
            </a>

            <!-- 5: Profil -->
            <a
                href="{{ route('mobile.profile') }}"
                aria-label="Profil Pegawai"
                @if($isProfileActive) aria-current="page" @endif
                class="flex flex-col items-center justify-end gap-1 pb-2 pt-2.5 transition {{ $isProfileActive ? 'text-[#0058A8] font-bold' : 'text-slate-400 hover:text-[#0058A8] font-medium' }}"
            >
                @if($isProfileActive)
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 1 1 9 0 4.5 4.5 0 0 1-9 0ZM3.751 20.105a8.25 8.25 0 0 1 16.498 0 .75.75 0 0 1-.437.695A18.683 18.683 0 0 1 12 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 0 1-.437-.695Z" clip-rule="evenodd" />
                    </svg>
                @else
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                @endif
                <span class="text-[10px] leading-none">Profil</span>
            </a>
        </div>

        <!-- Safe-area bottom extension -->
        <div class="bg-white pb-[env(safe-area-inset-bottom)]"></div>
    </nav>
    <!-- PWA Service Worker Registration (US-702) -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/service-worker.js')
                    .then(function(reg) {
                        console.log('HRIS DJPb PWA Service Worker terdaftar:', reg.scope);
                    })
                    .catch(function(err) {
                        console.warn('Registrasi PWA Service Worker gagal:', err);
                    });
            });
        }
    </script>
</body>
</html>
