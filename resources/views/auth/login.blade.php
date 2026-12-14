<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SI PIKET SMK</title>
    
    <!-- CSS & Framework -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f1f5f9; /* Warna background lebih lembut/modern */
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-wrapper {
            max-width: 1000px;
            width: 100%;
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        
        /* === BAGIAN KIRI: BRANDING APLIKASI === */
        .brand-section {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); /* Warna gelap enterprise */
            color: white;
            padding: 4rem 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            height: 100%;
            position: relative;
            overflow: hidden;
        }
        /* Ornamen Lingkaran Enterprise */
        .brand-section::before {
            content: ''; position: absolute; top: -20%; left: -10%; width: 300px; height: 300px; background: rgba(255, 255, 255, 0.05); border-radius: 50%;
        }
        .brand-section::after {
            content: ''; position: absolute; bottom: -10%; right: -10%; width: 250px; height: 250px; background: rgba(13, 110, 253, 0.1); border-radius: 50%;
        }
        .brand-icon {
            width: 90px;
            height: 90px;
            margin-bottom: 1.5rem;
            background: rgba(255, 255, 255, 0.1);
            padding: 20px;
            border-radius: 50%;
            backdrop-filter: blur(10px);
            z-index: 1;
        }
        .brand-content {
            z-index: 1; /* Memastikan teks berada di atas ornamen lingkaran */
        }

        /* === BAGIAN KANAN: FORM === */
        .form-section {
            padding: 4rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            height: 100%;
        }

        /* Input Group Enterprise Style */
        .input-group-text {
            border-radius: 12px 0 0 12px;
            border: 1.5px solid #e2e8f0;
            border-right: none;
            background-color: #f8fafc;
            color: #94a3b8;
            padding-left: 1.2rem;
            transition: all 0.3s ease;
        }
        .form-control {
            border-radius: 0 12px 12px 0;
            padding: 0.8rem 1.2rem;
            border: 1.5px solid #e2e8f0;
            border-left: none;
            background-color: #f8fafc;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        /* Efek nyala saat diklik */
        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: none;
            background-color: #ffffff;
        }
        .input-group:focus-within .input-group-text,
        .input-group:focus-within .form-control {
            border-color: #0d6efd;
            background-color: #ffffff;
        }
        .input-group:focus-within .input-group-text {
            color: #0d6efd;
        }
        
        /* Tombol Toggle Mata Password */
        #togglePassword {
            border-radius: 0 12px 12px 0;
            border-left: none;
            border-right: 1.5px solid #e2e8f0;
            cursor: pointer;
        }
        .input-group:focus-within #togglePassword {
            border-color: #0d6efd;
        }
        
        .btn-login {
            padding: 0.9rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
            letter-spacing: 0.5px;
            transition: all 0.3s;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(13, 110, 253, 0.2);
        }
        
        /* === RESPONSIVE LAYOUT === */
        @media (max-width: 991px) {
            .form-section { padding: 3rem 2rem; }
            .brand-section { padding: 3rem 2rem; }
        }
        @media (max-width: 768px) {
            body { align-items: flex-start; padding-top: 30px; }
            .login-wrapper { border-radius: 20px; }
            .brand-section { border-radius: 20px 20px 0 0; }
        }
    </style>
</head>
<body>

<div class="login-wrapper">
    <div class="row g-0">
        
        <!-- SISI KIRI (BRANDING) -->
        <div class="col-md-5">
            <div class="brand-section">
                <div class="brand-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M4 1.5H3a2 2 0 0 0-2 2V14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V3.5a2 2 0 0 0-2-2h-1v1h1a1 1 0 0 1 1 1V14a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V3.5a1 1 0 0 1 1-1h1v-1z"/>
                        <path d="M9.5 1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-3a.5.5 0 0 1-.5-.5v-1a.5.5 0 0 1 .5-.5h3zm-3-1A1.5 1.5 0 0 0 5 1.5v1A1.5 1.5 0 0 0 6.5 4h3A1.5 1.5 0 0 0 11 2.5v-1A1.5 1.5 0 0 0 9.5 0h-3z"/>
                        <path d="M10.854 7.854a.5.5 0 0 0-.708-.708L7.5 9.793 6.354 8.646a.5.5 0 1 0-.708.708l1.5 1.5a.5.5 0 0 0 .708 0l3-3z"/>
                    </svg>
                </div>
                <div class="brand-content w-100 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <h2 class="fw-bold mb-2">SI PIKET</h2>
                        <p class="mb-0" style="font-size: 14px; color: #94a3b8; font-weight: 300;">Sistem Informasi Kedisiplinan Siswa & Pencatatan Guru Piket</p>
                    </div>
                    
                    <div class="mt-5 pt-4 border-top border-secondary" style="opacity: 0.8;">
                        <span class="fw-bold d-block" style="letter-spacing: 1px;">SMK CANDRA NAYA</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- SISI KANAN (FORM LOGIN) -->
        <div class="col-md-7">
            <div class="form-section">
                <div class="mb-5 text-center text-md-start">
                    <h3 class="fw-bold text-dark mb-2">Selamat Datang! <i class="bi bi-emoji-smile-fill text-warning fs-4"></i></h3>
                    <p class="text-muted small">Silakan masuk menggunakan akun yang telah terdaftar.</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger py-2 px-3 rounded-3 border-0 bg-danger bg-opacity-10 text-danger d-flex align-items-center small mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-2 fs-6"></i>
                        <ul class="mb-0 ps-3 m-0" style="list-style-type: disc;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    
                    <!-- Input Email -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold text-secondary small mb-2">Email / Username</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope-at-fill"></i></span>
                            <input type="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus placeholder="Masukkan email Anda...">
                        </div>
                    </div>

                    <!-- Input Password -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-semibold text-secondary small mb-0">Password</label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="text-decoration-none fw-semibold small text-primary" style="transition: 0.3s;">Lupa Password?</a>
                            @endif
                        </div>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password" name="password" id="password" class="form-control" required placeholder="••••••••">
                            <span class="input-group-text bg-transparent" id="togglePassword">
                                <i class="bi bi-eye-slash-fill" id="eyeIcon"></i>
                            </span>
                        </div>
                    </div>

                    <!-- Remember Me -->
                    <div class="form-check mb-5">
                        <input class="form-check-input shadow-none" type="checkbox" name="remember" id="remember" style="cursor: pointer;">
                        <label class="form-check-label text-muted small fw-medium" for="remember" style="cursor: pointer; user-select: none;">
                            Ingat sesi saya
                        </label>
                    </div>

                    <!-- Tombol Submit -->
                    <button type="submit" class="btn btn-primary btn-login w-100 d-flex justify-content-center align-items-center gap-2">
                        Masuk ke Dashboard <i class="bi bi-arrow-right-circle-fill"></i>
                    </button>
                </form>
            </div>
        </div>

    </div>
</div>

<!-- SCRIPT UNTUK FUNGSI MATA PASSWORD -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');
        const eyeIcon = document.querySelector('#eyeIcon');

        togglePassword.addEventListener('click', function (e) {
            // Ubah tipe input dari password ke text atau sebaliknya
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            
            // Ubah kelas ikon mata Bootstrap
            if (type === 'password') {
                eyeIcon.classList.remove('bi-eye-fill');
                eyeIcon.classList.add('bi-eye-slash-fill');
            } else {
                eyeIcon.classList.remove('bi-eye-slash-fill');
                eyeIcon.classList.add('bi-eye-fill');
            }
        });
    });
</script>

</body>
</html>