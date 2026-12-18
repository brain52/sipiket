<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email - {{ $globalAppName ?? 'SI PIKET SMK' }}</title>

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
            padding: 2.25rem 2rem;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="card auth-card">
        <div class="auth-header">
            <i class="bi bi-envelope-check-fill fs-1 text-info d-block mb-2"></i>
            <h5 class="fw-bold mb-1">Verifikasi Alamat Email</h5>
            <p class="small text-white-50 mb-0">{{ $globalAppName ?? 'SI PIKET SMK' }}</p>
        </div>

        <div class="card-body p-4">
            <p class="text-secondary small mb-3">
                Silakan verifikasi alamat email Anda dengan mengeklik tautan yang telah dikirimkan ke email Anda. Jika belum menerima email, Anda dapat meminta pengiriman ulang di bawah ini.
            </p>

            @if (session('status') == 'verification-link-sent')
                <div class="alert alert-success small py-2 mb-3">
                    <i class="bi bi-check-circle-fill me-1"></i> Tautan verifikasi baru telah dikirimkan ke alamat email akun Anda.
                </div>
            @endif

            <div class="d-flex justify-content-between align-items-center gap-2 mt-4">
                <form method="POST" action="{{ route('verification.send') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-primary fw-bold px-3 py-2 rounded-3">
                        <i class="bi bi-send-fill me-1"></i> Kirim Ulang Verifikasi
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary fw-semibold px-3 py-2 rounded-3">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
