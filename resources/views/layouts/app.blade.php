<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $globalAppName ?? 'SI PIKET SMK' }}</title>

    <!-- CSS & Framework -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <!-- Pemuatan Script Awal -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <!-- PWA Meta Tags -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#0f172a">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192x192.png') }}">

    <style>
        #sidebar-wrapper {
            min-height: 100vh;
            width: 280px;
            min-width: 280px;
            flex-shrink: 0;
            background-color: #0f172a;
            transition: all 0.3s ease;
            z-index: 1040;
        }

        .sidebar-link {
            color: #94a3b8;
            padding: 10px 15px;
            margin: 4px 12px;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.2s ease-in-out;
            font-size: 0.95rem;
            white-space: nowrap;
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            background-color: #1e293b;
            color: #ffffff;
        }

        .sidebar-icon {
            font-size: 1.1rem;
            width: 24px;
            text-align: center;
            display: inline-block;
        }

        .dropdown-toggle::after {
            display: none;
        }

        .dropdown-icon {
            font-size: 0.75rem;
            transition: transform 0.3s ease;
            color: #64748b;
        }

        .sidebar-link[aria-expanded="true"] .dropdown-icon {
            transform: rotate(180deg);
            color: #ffffff;
        }

        .sidebar-link[aria-expanded="true"] {
            background-color: #1e293b;
            color: #ffffff;
        }

        .submenu-container {
            margin-left: 28px;
            border-left: 1px solid #334155;
            padding-left: 8px;
            margin-top: 4px;
            margin-bottom: 12px;
        }

        .submenu-link {
            color: #94a3b8;
            padding: 8px 12px;
            text-decoration: none;
            display: flex;
            align-items: center;
            border-radius: 6px;
            font-size: 0.88rem;
            transition: 0.2s;
            white-space: nowrap;
        }

        .submenu-link:hover,
        .submenu-link.active {
            background-color: #1e293b;
            color: #ffffff;
        }

        /* Penyesuaian tampilan Select2 agar serasi dengan Bootstrap 5 */
        .select2-container .select2-selection--single {
            height: 42px !important;
            padding: 6px 12px !important;
            border: 1px solid #dee2e6 !important;
            border-radius: 0.375rem !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px !important;
        }

        @media (min-width: 768px) {
            #sidebar-wrapper.toggled {
                margin-left: -280px;
            }
        }

        @media (max-width: 767.98px) {
            #sidebar-wrapper {
                position: fixed;
                left: -280px;
                height: 100vh;
                overflow-y: auto;
            }

            #sidebar-wrapper.toggled {
                left: 0;
            }

            #sidebar-overlay {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background-color: rgba(0, 0, 0, 0.5);
                z-index: 1030;
                display: none;
                backdrop-filter: blur(2px);
            }

            #sidebar-overlay.active {
                display: block;
            }
        }
    </style>
</head>

<body class="bg-light" style="overflow-x: hidden;">

    @php
        $isMasterOpen = request()->routeIs('students.*', 'class-rooms.*', 'violation-categories.*', 'guest_books.*');
        $isLaporanOpen = request()->routeIs('absences.*', 'latenesses.*', 'violations.*', 'student_permits.*', 'reports.*', 'broadcast.*', 'teacher_attendances.index', 'walikelas.*');
        $isPengaturanOpen = request()->routeIs('users.*', 'settings.*', 'activity-logs.*');
    @endphp

    <div class="d-flex" id="wrapper">

        <div id="sidebar-overlay"></div>

        <!-- ================= SIDEBAR KIRI ================= -->
        <div class="shadow-lg border-end border-secondary flex-shrink-0" id="sidebar-wrapper">
            <div class="d-flex justify-content-between align-items-center px-4 py-4 border-bottom border-secondary mb-2">
                <span class="text-white fw-bold fs-5 text-truncate" title="{{ $globalAppName ?? 'SI PIKET' }}">
                    <i class="bi bi-mortarboard-fill text-primary me-2"></i> {{ $globalAppName ?? 'SI PIKET' }}
                </span>
                <button class="btn btn-sm btn-outline-light d-md-none border-0" id="close-sidebar">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <!-- Tombol Aksi Cepat (Khusus Mobile) -->
            @if (auth()->check())
                <div class="px-3 pb-3 mb-2 d-md-none border-bottom border-secondary">
                    <p class="text-secondary mb-2 ms-2" style="font-size: 0.75rem; font-weight: bold; letter-spacing: 1px;">AKSI CEPAT</p>
                    <div class="d-flex flex-column gap-2">
                        <a href="{{ route('absences.create') }}" class="btn btn-sm btn-success text-white fw-bold text-start shadow-sm">
                            <i class="bi bi-check-circle me-1"></i> Input Absen
                        </a>
                        <a href="{{ route('violations.create') }}" class="btn btn-sm btn-danger text-white fw-bold text-start shadow-sm">
                            <i class="bi bi-exclamation-triangle me-1"></i> Catat Pelanggaran
                        </a>

                        @if (in_array(auth()->user()->role, ['admin', 'piket']))
                            <a href="{{ route('student_permits.create') }}" class="btn btn-sm btn-info text-white fw-bold text-start shadow-sm">
                                <i class="bi bi-door-open me-1"></i> Buat Izin Keluar
                            </a>
                            <a href="{{ route('latenesses.create') }}" class="btn btn-sm btn-warning text-dark fw-bold text-start shadow-sm">
                                <i class="bi bi-clock-history me-1"></i> Catat Terlambat
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            <div class="mt-1 pb-4">
                <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <div><i class="bi bi-grid-1x2-fill sidebar-icon me-2"></i> Dashboard</div>
                </a>

                <a href="{{ route('teacher_attendances.create') }}" class="sidebar-link {{ request()->routeIs('teacher_attendances.create') ? 'active' : '' }}">
                    <div><i class="bi bi-person-bounding-box sidebar-icon me-2"></i> Absen Guru</div>
                </a>

                <!-- Menu Data Master (HANYA ADMIN & PIKET) -->
                @if (auth()->check() && in_array(auth()->user()->role, ['admin', 'piket']))
                    <a class="sidebar-link" data-bs-toggle="collapse" href="#menuDataMaster" role="button" aria-expanded="{{ $isMasterOpen ? 'true' : 'false' }}">
                        <div><i class="bi bi-database-fill sidebar-icon me-2"></i> Data Master</div>
                        <span class="dropdown-icon"><i class="bi bi-chevron-down"></i></span>
                    </a>
                    <div class="collapse {{ $isMasterOpen ? 'show' : '' }}" id="menuDataMaster">
                        <div class="submenu-container">
                            <a href="{{ route('students.index') }}" class="submenu-link {{ request()->routeIs('students.*') ? 'active' : '' }}">
                                <i class="bi bi-people me-2"></i> Data Siswa
                            </a>
                            @if (auth()->user()->role === 'admin')
                                <a href="{{ route('class-rooms.index') }}" class="submenu-link {{ request()->routeIs('class-rooms.*') ? 'active' : '' }}">
                                    <i class="bi bi-building me-2"></i> Manajemen Kelas
                                </a>
                                <a href="{{ route('violation-categories.index') }}" class="submenu-link {{ request()->routeIs('violation-categories.*') ? 'active' : '' }}">
                                    <i class="bi bi-journal-check me-2"></i> Master Tata Tertib
                                </a>
                            @endif
                            <a href="{{ route('guest_books.index') }}" class="submenu-link {{ request()->routeIs('guest_books.*') ? 'active' : '' }}">
                                <i class="bi bi-journal-text me-2"></i> Buku Tamu
                            </a>
                        </div>
                    </div>
                @endif

                <!-- Menu Rekap & Laporan -->
                <a class="sidebar-link" data-bs-toggle="collapse" href="#menuLaporan" role="button" aria-expanded="{{ $isLaporanOpen ? 'true' : 'false' }}">
                    <div><i class="bi bi-bar-chart-fill sidebar-icon me-2"></i> Rekap & Laporan</div>
                    <span class="dropdown-icon"><i class="bi bi-chevron-down"></i></span>
                </a>
                <div class="collapse {{ $isLaporanOpen ? 'show' : '' }}" id="menuLaporan">
                    <div class="submenu-container">
                        <a href="{{ route('absences.index') }}" class="submenu-link {{ request()->routeIs('absences.*') ? 'active' : '' }}">
                            <i class="bi bi-box-arrow-in-right me-2"></i> Data Absensi Siswa
                        </a>
                        <a href="{{ route('violations.index') }}" class="submenu-link {{ request()->routeIs('violations.*') ? 'active' : '' }}">
                            <i class="bi bi-shield-exclamation me-2"></i> Data Pelanggaran
                        </a>

                        @if (auth()->check() && in_array(auth()->user()->role, ['admin', 'piket']))
                            <a href="{{ route('latenesses.index') }}" class="submenu-link {{ request()->routeIs('latenesses.*') ? 'active' : '' }}">
                                <i class="bi bi-clock-history me-2"></i> Data Keterlambatan
                            </a>
                            <a href="{{ route('student_permits.index') }}" class="submenu-link {{ request()->routeIs('student_permits.*') ? 'active' : '' }}">
                                <i class="bi bi-door-closed me-2"></i> Riwayat Izin Keluar
                            </a>
                            <a href="{{ route('reports.index') }}" class="submenu-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                                <i class="bi bi-file-earmark-pdf me-2"></i> Laporan Rekap
                            </a>
                            <a href="{{ route('broadcast.index') }}" class="submenu-link text-success {{ request()->routeIs('broadcast.*') ? 'active' : '' }}">
                                <i class="bi bi-whatsapp me-2"></i> Broadcast WA
                            </a>
                        @endif

                        <a href="{{ route('teacher_attendances.index') }}" class="submenu-link {{ request()->routeIs('teacher_attendances.index') ? 'active' : '' }}">
                            <i class="bi bi-person-lines-fill me-2"></i>
                            {{ auth()->user()?->role === 'admin' ? 'Rekap Absen Guru' : 'Riwayat Absen Saya' }}
                        </a>

                        @if (!empty($waliKelasMenu))
                            <a href="{{ route('walikelas.index') }}" class="submenu-link text-info fw-bold {{ request()->routeIs('walikelas.*') ? 'active' : '' }}">
                                <i class="bi bi-graph-up me-2"></i> Laporan Kelasku ({{ $waliKelasMenu->name }})
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Menu Pengaturan Sistem (HANYA ADMIN) -->
                @if (auth()->check() && auth()->user()->role === 'admin')
                    <a class="sidebar-link" data-bs-toggle="collapse" href="#menuPengaturan" role="button" aria-expanded="{{ $isPengaturanOpen ? 'true' : 'false' }}">
                        <div><i class="bi bi-gear-fill sidebar-icon me-2"></i> Pengaturan Sistem</div>
                        <span class="dropdown-icon"><i class="bi bi-chevron-down"></i></span>
                    </a>
                    <div class="collapse {{ $isPengaturanOpen ? 'show' : '' }}" id="menuPengaturan">
                        <div class="submenu-container">
                            <a href="{{ route('users.index') }}" class="submenu-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                                <i class="bi bi-person-gear me-2"></i> Manajemen User
                            </a>
                            <a href="{{ route('settings.index') }}" class="submenu-link text-warning {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                                <i class="bi bi-geo-alt me-2"></i> Pengaturan GPS
                            </a>
                            <a href="{{ route('activity-logs.index') }}" class="submenu-link {{ request()->routeIs('activity-logs.*') ? 'active' : '' }}">
                                <i class="bi bi-shield-check me-2"></i> Log Aktivitas
                            </a>
                            <form action="{{ route('backup.database') }}" method="POST" class="m-0">
                                @csrf
                                <button type="submit" class="submenu-link text-success fw-bold w-100 border-0 bg-transparent text-start">
                                    <i class="bi bi-database-down me-2"></i> Backup Database
                                </button>
                            </form>
                        </div>
                    </div>
                @endif

            </div>
        </div>
        <!-- ================= END SIDEBAR ================= -->

        <!-- ================= AREA KONTEN UTAMA ================= -->
        <div id="page-content-wrapper" class="flex-grow-1" style="min-height: 100vh; overflow-x: hidden; width: 100%;">

            <!-- TOP NAVBAR -->
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm px-3 py-2 mb-4 sticky-top">
                <div class="d-flex align-items-center justify-content-between w-100">

                    <button class="btn btn-light btn-sm px-3 shadow-sm border-0 text-primary" id="menu-toggle" aria-label="Toggle Menu">
                        <i class="bi bi-list fs-5"></i>
                    </button>

                    <!-- Tombol Aksi Cepat & Profil (Tampil di Tablet md & Desktop lg) -->
                    <div class="d-flex align-items-center gap-2 ms-auto ps-3 flex-wrap justify-content-end">

                        @if (auth()->check())
                            <a href="{{ route('absences.create') }}" class="btn btn-sm btn-success text-white fw-bold d-none d-md-inline-block shadow-sm">
                                <i class="bi bi-check-circle me-1"></i> Input Absen
                            </a>
                            <a href="{{ route('violations.create') }}" class="btn btn-sm btn-danger fw-bold text-white d-none d-md-inline-block shadow-sm">
                                <i class="bi bi-exclamation-triangle me-1"></i> Pelanggaran
                            </a>

                            @if (in_array(auth()->user()->role, ['admin', 'piket']))
                                <a href="{{ route('student_permits.create') }}" class="btn btn-sm btn-info text-white fw-bold d-none d-md-inline-block shadow-sm">
                                    <i class="bi bi-door-open me-1"></i> Buat Izin
                                </a>
                                <a href="{{ route('latenesses.create') }}" class="btn btn-sm btn-warning fw-bold text-dark d-none d-md-inline-block shadow-sm">
                                    <i class="bi bi-clock-history me-1"></i> Keterlambatan
                                </a>
                            @endif
                        @endif

                        <div class="ms-2 ps-2 ms-md-3 ps-md-3 border-start d-flex align-items-center gap-2 gap-md-3">
                            <span class="text-muted text-end d-none d-sm-block" style="line-height: 1.2;">
                                <small class="d-block">Halo,</small>
                                <strong class="text-dark">{{ auth()->user()->name ?? 'Administrator' }}</strong>
                            </span>

                            <a href="{{ route('profile.index') }}" class="btn btn-sm btn-outline-primary fw-bold shadow-sm">
                                <i class="bi bi-person-circle me-1"></i> <span class="d-none d-lg-inline">Profil</span>
                            </a>

                            <form action="{{ route('logout') }}" method="POST" class="m-0">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger fw-bold shadow-sm">
                                    <i class="bi bi-box-arrow-right me-1"></i> <span class="d-none d-lg-inline">Logout</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- KONTEN HALAMAN -->
            <main class="container-fluid px-3 px-md-4 mb-5 pb-5">
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px;">
                        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Periksa kembali isian formulir Anda:</div>
                        <ul class="mb-0 ps-3 small">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @yield('content')
            </main>

        </div>
    </div>

    <!-- === JAVASCRIPT === -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const wrapper = document.getElementById("sidebar-wrapper");
            const overlay = document.getElementById("sidebar-overlay");
            const btnToggle = document.getElementById("menu-toggle");
            const btnClose = document.getElementById("close-sidebar");

            function toggleMenu(e) {
                if (e) e.preventDefault();
                wrapper.classList.toggle("toggled");
                if (window.innerWidth < 768) {
                    overlay.classList.toggle("active");
                }
            }

            if (btnToggle) btnToggle.addEventListener("click", toggleMenu);
            if (btnClose) btnClose.addEventListener("click", function() {
                wrapper.classList.remove("toggled");
                overlay.classList.remove("active");
            });
            if (overlay) overlay.addEventListener("click", function() {
                wrapper.classList.remove("toggled");
                overlay.classList.remove("active");
            });

            if ($('.pencarian-siswa').length > 0) {
                $('.pencarian-siswa').select2({
                    placeholder: "-- Ketik nama atau NIS siswa --",
                    allowClear: true,
                    width: '100%'
                });
            }
        });
    </script>

    @if (session('success'))
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: @json(session('success')),
                    showConfirmButton: false,
                    timer: 2200
                });
            });
        </script>
    @endif
    @if (session('error'))
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: @json(session('error')),
                    confirmButtonColor: '#d33',
                });
            });
        </script>
    @endif

</body>

</html>
