<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - SI PIKET SMK</title>
    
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
        .card-forgot {
            max-width: 480px;
            width: 100%;
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.08);
            overflow: hidden;
            border: none;
        }
        .card-header-custom {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: white;
            padding: 2.5rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        /* Ornamen Lingkaran Header */
        .card-header-custom::before {
            content: ''; position: absolute; top: -50%; left: -20%; width: 200px; height: 200px; background: rgba(255, 255, 255, 0.05); border-radius: 50%;
        }
        .card-header-custom::after {
            content: ''; position: absolute; bottom: -50%; right: -20%; width: 200px; height: 200px; background: rgba(13, 110, 253, 0.1); border-radius: 50%;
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
            font-size: 14px;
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

        .btn-reset {
            padding: 0.9rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 15px;
            letter-spacing: 0.5px;
            background-color: #0d6efd;
            color: white;
            border: none;
            transition: all 0.3s;
        }
        .btn-reset:hover {
            background-color: #0b5ed7;
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(13, 110, 253, 0.2);
        }
    </style>
</head>
<body>

    <div class="card-forgot">
        <div class="card-header-custom">
            <i class="bi bi-mortarboard-fill fs-1 text-white mb-2" style="position: relative; z-index: 1;"></i>
            <h4 class="fw-bold mb-1" style="position: relative; z-index: 1; letter-spacing: -0.5px;">SI PIKET</h4>
            <p class="mb-0 small text-white-50 fw-medium" style="position: relative; z-index: 1; letter-spacing: 1px;">SMK CANDRA NAYA</p>
        </div>
        
        <div class="p-4 p-md-5">
            <div class="mb-4">
                <h5 class="fw-bold text-dark mb-2">
                    <i class="bi bi-shield-lock-fill text-primary me-2"></i>Lupa Password?
                </h5>
                <p class="text-muted small mb-0" style="line-height: 1.6;">
                    Jangan khawatir! Masukkan alamat email Anda yang terdaftar, dan sistem kami akan mengirimkan tautan untuk mengatur ulang password Anda.
                </p>
            </div>

            @if (session('status'))
                <div class="alert alert-success small py-2 px-3 rounded-3 border-0 bg-success bg-opacity-10 text-success fw-semibold mb-4 d-flex align-items-center">
                    <i class="bi bi-check-circle-fill me-2 fs-6"></i>
                    <div>{{ session('status') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger small py-2 px-3 rounded-3 border-0 bg-danger bg-opacity-10 text-danger mb-4 d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-6"></i>
                    <ul class="mb-0 ps-3 m-0" style="list-style-type: disc;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="mb-4">
                    <label class="form-label fw-semibold text-secondary small mb-2">Alamat Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope-at-fill"></i></span>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus placeholder="contoh: guru@smkcandranaya.sch.id">
                    </div>
                </div>

                <button type="submit" class="btn btn-reset w-100 mb-4 d-flex justify-content-center align-items-center gap-2">
                    Kirim Link Reset Password <i class="bi bi-send-fill"></i>
                </button>
                
                <div class="text-center">
                    <a href="{{ route('login') }}" class="text-decoration-none fw-semibold small text-secondary" style="transition: 0.3s;">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Halaman Login
                    </a>
                </div>
            </form>
        </div>
    </div>

</body>
</html>