<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - SI PIKET</title>
    
    <!-- CSS & Framework -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f1f5f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .auth-card {
            max-width: 500px;
            width: 100%;
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.08);
            overflow: hidden;
            border: none;
        }
        .auth-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: white;
            padding: 2.5rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        /* Ornamen Lingkaran Header */
        .auth-header::before {
            content: ''; position: absolute; top: -50%; left: -20%; width: 200px; height: 200px; background: rgba(255, 255, 255, 0.05); border-radius: 50%;
        }
        .auth-header::after {
            content: ''; position: absolute; bottom: -50%; right: -20%; width: 200px; height: 200px; background: rgba(13, 110, 253, 0.1); border-radius: 50%;
        }
        .auth-body {
            padding: 2.5rem 2rem;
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
        
        .btn-submit {
            padding: 0.9rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
            letter-spacing: 0.5px;
            transition: all 0.3s;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(13, 110, 253, 0.2);
        }
    </style>
</head>
<body>
    
    <div class="auth-card">
        <!-- HEADER BRANDING -->
        <div class="auth-header">
            <i class="bi bi-mortarboard-fill fs-1 text-white mb-2" style="position: relative; z-index: 1;"></i>
            <h3 class="fw-bold mb-1" style="position: relative; z-index: 1; letter-spacing: -0.5px;">SI PIKET</h3>
            <span class="small text-white-50 fw-medium" style="position: relative; z-index: 1; letter-spacing: 1px;">SMK CANDRA NAYA</span>
        </div>
        
        <!-- BODY FORM -->
        <div class="auth-body">
            <div class="text-center mb-4">
                <h5 class="fw-bold text-dark mb-2">
                    <i class="bi bi-shield-lock-fill text-primary me-2"></i>Buat Password Baru
                </h5>
                <p class="text-muted small">Silakan masukkan kombinasi password baru Anda untuk mengamankan akun.</p>
            </div>

            <!-- Tampilkan Error Jika Ada -->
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

            <form method="POST" action="{{ route('password.store') }}">
                @csrf
                <!-- Password Reset Token -->
                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <!-- Input Email (Readonly) -->
                <div class="mb-4">
                    <label class="form-label fw-semibold text-secondary small mb-2">Alamat Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope-at-fill"></i></span>
                        <input type="email" name="email" value="{{ old('email', $request->email) }}" class="form-control text-muted" required readonly style="background-color: #e2e8f0; cursor: not-allowed;">
                    </div>
                </div>

                <!-- Input Password Baru -->
                <div class="mb-4">
                    <label class="form-label fw-semibold text-secondary small mb-2">Password Baru</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-key-fill"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required autofocus>
                    </div>
                </div>

                <!-- Konfirmasi Password -->
                <div class="mb-5">
                    <label class="form-label fw-semibold text-secondary small mb-2">Konfirmasi Password Baru</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-check-circle-fill"></i></span>
                        <input type="password" name="password_confirmation" class="form-control" placeholder="Ketik ulang password baru" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-submit w-100 d-flex justify-content-center align-items-center gap-2">
                    Simpan Password Baru <i class="bi bi-arrow-right-circle-fill"></i>
                </button>
                
                <div class="mt-4 text-center">
                    <a href="{{ route('login') }}" class="text-decoration-none small fw-semibold text-secondary hover-primary" style="transition: 0.3s;">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Halaman Login
                    </a>
                </div>
            </form>
        </div>
    </div>

</body>
</html>