<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Password - {{ $globalAppName ?? 'SI PIKET SMK' }}</title>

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
            max-width: 480px;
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
            padding: 2.25rem 2rem;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="card auth-card">
        <div class="auth-header">
            <i class="bi bi-shield-lock-fill fs-1 text-primary d-block mb-2"></i>
            <h5 class="fw-bold mb-1">Konfirmasi Password</h5>
            <p class="small text-white-50 mb-0">Verifikasi identitas Anda untuk melanjutkan ke area aman.</p>
        </div>

        <div class="card-body p-4">
            @if ($errors->any())
                <div class="alert alert-danger small py-2 mb-3">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.confirm') }}">
                @csrf

                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold small text-secondary">Password Akun</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-key-fill text-secondary"></i></span>
                        <input id="password" type="password" name="password" class="form-control" required autocomplete="current-password" placeholder="Masukkan password Anda">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-bold py-2 rounded-3">
                    <i class="bi bi-check-circle-fill me-1"></i> Konfirmasi
                </button>
            </form>
        </div>
    </div>
</body>
</html>
