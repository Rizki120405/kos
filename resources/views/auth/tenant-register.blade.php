<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Penyewa - KosKu</title>
    <link rel="icon" href="{{ asset('kosku-mark.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    @if (config('services.turnstile.enabled', true) && !empty(config('services.turnstile.site_key')))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; color: #142451; font-family: 'Plus Jakarta Sans', sans-serif; }
        .auth-layout { min-height: 100vh; display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
        .auth-form-side {
            position: relative; display: flex; align-items: center; justify-content: center; min-width: 0;
            padding: 5rem 2rem 2rem;
            background: linear-gradient(rgba(241,246,255,.78), rgba(241,246,255,.84)), url("{{ asset('images/kamar-besar.jpg') }}") center / cover no-repeat;
        }
        .auth-brand {
            position: absolute; top: 1.5rem; left: clamp(1.5rem,5vw,4rem); display: inline-flex; align-items: center; gap: .65rem;
            color: #142451; text-decoration: none; font-size: 1.15rem; font-weight: 800;
        }
        .auth-brand img { width: 2.5rem; height: 2.5rem; padding: .35rem; border: 1px solid #dbe4fb; border-radius: .8rem; background: #fff; }
        .register-card {
            width: min(100%, 540px); margin: auto; padding: 1.8rem clamp(1.25rem,3.5vw,2.3rem);
            border: 1px solid rgba(255,255,255,.9); border-radius: 1.4rem; background: rgba(255,255,255,.95);
            box-shadow: 0 22px 60px rgba(31,49,97,.14); backdrop-filter: blur(12px);
        }
        .back-link { display: inline-flex; align-items: center; gap: .35rem; color: #3157e7; font-size: .8rem; font-weight: 700; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
        .eyebrow { margin: 1rem 0 .35rem; color: #d8438a; font-size: .68rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; }
        h1 { margin: 0; color: #3157e7; font-size: clamp(1.8rem,3.2vw,2.25rem); font-weight: 800; letter-spacing: -.04em; line-height: 1.15; }
        .intro { margin: .5rem 0 1.2rem; color: #64708a; font-size: .86rem; line-height: 1.5; }
        .error-box { margin-bottom: 1rem; padding: .75rem .9rem; border: 1px solid #fecdd3; border-radius: .8rem; background: #fff1f2; color: #be123c; font-size: .8rem; }
        .error-box ul { margin: 0; padding-left: 1.1rem; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .8rem 1rem; }
        .field { min-width: 0; }
        .field.full { grid-column: 1 / -1; }
        label.field-label { display: block; margin-bottom: .38rem; color: #26385f; font-size: .76rem; font-weight: 700; }
        .input-wrap { position: relative; }
        .input-wrap i { position: absolute; top: 50%; left: .85rem; transform: translateY(-50%); color: #8290ad; pointer-events: none; }
        .field-input {
            width: 100%; min-height: 2.8rem; padding: .68rem .8rem .68rem 2.35rem; border: 1px solid #d7def0; border-radius: .75rem;
            outline: 0; background: #fff; color: #142451; font: inherit; font-size: .84rem; transition: border-color .15s, box-shadow .15s;
        }
        .field-input:focus { border-color: #3157e7; box-shadow: 0 0 0 3px rgba(49,87,231,.13); }
        .field-input::placeholder { color: #9aa4b9; }
        .terms { display: flex; align-items: flex-start; gap: .55rem; margin: .95rem 0; color: #5f6c86; font-size: .76rem; line-height: 1.5; }
        .terms input { width: 1rem; height: 1rem; margin: .1rem 0 0; accent-color: #3157e7; flex: 0 0 auto; }
        .captcha { display: flex; justify-content: center; margin: .5rem 0 1rem; }
        .submit-button { width: 100%; min-height: 2.9rem; border: 0; border-radius: .75rem; background: #3157e7; color: #fff; font: inherit; font-size: .88rem; font-weight: 800; cursor: pointer; transition: background .15s, transform .1s; }
        .submit-button:hover { background: #2445c8; }
        .submit-button:active { transform: scale(.99); }
        .signin { margin: 1rem 0 0; color: #64708a; text-align: center; font-size: .8rem; }
        .signin a { color: #3157e7; font-weight: 800; text-decoration: none; }
        .signin a:hover { text-decoration: underline; }
        .auth-art-side {
            position: relative; display: flex; align-items: flex-end; min-width: 0; overflow: hidden; padding: clamp(2rem,6vw,5rem);
            background: linear-gradient(145deg,#3157e7 0%,#284bd1 100%); color: #fff;
        }
        .auth-art-side::before,.auth-art-side::after { position: absolute; content: ''; border-radius: 9999px; pointer-events: none; }
        .auth-art-side::before { top: -8rem; right: -5rem; width: min(29vw,25rem); aspect-ratio: 1; background: #ef5aa3; }
        .auth-art-side::after { top: 25%; left: -8rem; width: min(25vw,21rem); aspect-ratio: 1; background: rgba(255,255,255,.1); }
        .art-copy { position: relative; z-index: 1; max-width: 30rem; }
        .art-copy h2 { margin: 0; font-size: clamp(2.2rem,4vw,3.6rem); font-weight: 800; line-height: 1.08; letter-spacing: -.04em; }
        .art-copy p { margin-top: 1rem; color: rgba(255,255,255,.84); font-size: .96rem; line-height: 1.65; }
        @media (max-width: 760px) {
            .auth-layout { grid-template-columns: 1fr; }
            .auth-form-side { min-height: 100vh; padding: 5rem 1rem 1.5rem; background: linear-gradient(rgba(242,246,255,.86),rgba(242,246,255,.9)),url("{{ asset('images/kamar-besar.jpg') }}") center/cover no-repeat; }
            .auth-brand { top: 1rem; left: 1rem; }
            .auth-art-side { display: none; }
            .register-card { padding: 1.5rem 1.15rem; }
            .form-grid { grid-template-columns: 1fr; gap: .75rem; }
            .field.full { grid-column: auto; }
        }
    </style>
</head>
<body>
    <main class="auth-layout">
        <section class="auth-form-side" aria-label="Form pendaftaran penyewa">
            <a class="auth-brand" href="{{ route('home') }}">
                <img src="{{ asset('kosku-mark.svg') }}" alt="">
                <span>KosKu</span>
            </a>

            <div class="register-card">
                <a href="{{ route('home') }}" class="back-link"><i class="bi bi-arrow-left"></i> Kembali ke kost</a>
                <p class="eyebrow">Akun penyewa</p>
                <h1>Buat akun KosKu</h1>
                <p class="intro">Daftar sekali untuk memesan kamar di kost ini.</p>

                @if ($errors->any())
                    <div role="alert" class="error-box">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('tenant.register.post') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="field full">
                            <label for="name" class="field-label">Nama lengkap</label>
                            <div class="input-wrap">
                                <i class="bi bi-person"></i>
                                <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name" placeholder="Nama sesuai identitas" class="field-input">
                            </div>
                        </div>
                        <div class="field full">
                            <label for="telp" class="field-label">Nomor WhatsApp</label>
                            <div class="input-wrap">
                                <i class="bi bi-whatsapp"></i>
                                <input id="telp" name="telp" type="tel" value="{{ old('telp') }}" required autocomplete="tel" placeholder="08xxxxxxxxxx" class="field-input">
                            </div>
                        </div>
                        <div class="field full">
                            <label for="email" class="field-label">Email</label>
                            <div class="input-wrap">
                                <i class="bi bi-envelope"></i>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@email.com" class="field-input">
                            </div>
                        </div>
                        <div class="field">
                            <label for="password" class="field-label">Kata sandi</label>
                            <div class="input-wrap">
                                <i class="bi bi-lock"></i>
                                <input id="password" name="password" type="password" required minlength="6" autocomplete="new-password" placeholder="Minimal 6 karakter" class="field-input">
                            </div>
                        </div>
                        <div class="field">
                            <label for="password_confirmation" class="field-label">Ulangi kata sandi</label>
                            <div class="input-wrap">
                                <i class="bi bi-lock-fill"></i>
                                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="6" autocomplete="new-password" placeholder="Ulangi kata sandi" class="field-input">
                            </div>
                        </div>
                    </div>

                    <label class="terms">
                        <input type="checkbox" name="terms" value="1" required>
                        <span>Saya menyetujui syarat dan ketentuan pemesanan kamar.</span>
                    </label>

                    @if (config('services.turnstile.enabled', true) && !empty(config('services.turnstile.site_key')))
                        <div class="captcha"><div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="light"></div></div>
                    @endif

                    <button type="submit" class="submit-button">Daftar dan lanjutkan <i class="bi bi-arrow-right"></i></button>
                </form>

                <p class="signin">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
            </div>
        </section>

        <aside class="auth-art-side" aria-label="Informasi KosKu">
            <div class="art-copy">
                <h2>Satu akun,<br>satu kamar untukmu.</h2>
                <p>Buat akun untuk melihat pilihan kamar, mengecek harga paket, dan mengajukan pemesanan dengan mudah.</p>
            </div>
        </aside>
    </main>
</body>
</html>
