<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta
      name="viewport"
      content="width=device-width, initial-scale=1.0, user-scalable=no"
    />
    <title>Login | Absensi</title>
    <!-- Google Fonts: Inter untuk tampilan profesional & mudah dibaca -->
    <link
      href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&display=swap"
      rel="stylesheet"
    />
    <!-- Font Awesome 6 (Free Icons) -->
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"
    />
<!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('css-login/login.css') }}">
  </head>
  <body>
    <div class="login-container">
      <!-- Left side - Branding & Professional vibe -->
      <div class="login-brand">
            <div class="brand-content">
                <div class="logo-area">
                <div class="logo-box"><img src="{{ asset('assets/logo-unbin.png') }}" alt="Unbin Logo"></div>
                <div class="logo-box"><img src="{{ asset('assets/logo-jofer.png') }}" alt="Jofer Logo"></div>
                </div>
                <div class="brand-tagline">
                    <h1>SISTEM PRESENSI PESERTA MAGANG</h1>
                    <p>Berbasis QR Code</p>
                </div>
            <div class="brand-bg-shape"></div>
        </div>
        <div class="brand-bg-shape"></div>
        <div
          style="
            font-size: 0.7rem;
            opacity: 0.4;
            margin-top: 20px;
            z-index: 2;
            position: relative;
          "
        >
          <!-- &copy; Worky — secure login -->
        </div>
      </div>

      <!-- Right side - Login Form -->
      <div class="login-form-side">
        <div class="form-header">
          <h1>Masuk ke akun Anda</h1>
          <p>Silakan masukkan username dan sandi yang sudah terdaftar</p>
        </div>

        <!-- Tempat pesan feedback umum (mis. lupa password, signup) -->
        <div id="errorBox" class="error-message" style="display: none">
          <i class="fas fa-circle-exclamation"></i>
          <span id="errorText"></span>
        </div>
        <div id="successDemoBox" class="success-demo" style="display: none">
          <i class="fas fa-check-circle"></i>
          <span id="successText">Login berhasil.</span>
        </div>

        <form id="loginForm" action="{{ route('login') }}" method="POST">
          @csrf
          <div class="input-group">
            <label for="username">Username</label>
            <div class="input-icon">
              <i class="fas fa-user"></i>
              <input
                type="text"
                id="username"
                name="username"
                value="{{ old('username') }}"
                class="{{ $errors->has('username') ? 'is-invalid' : '' }}"
                autocomplete="username"
                required
              />
            </div>
            <span
              id="usernameError"
              class="field-error"
              style="display: {{ $errors->has('username') ? 'block' : 'none' }}"
              >{{ $errors->first('username') }}</span
            >
          </div>
          <div class="input-group">
            <label for="password">Kata Sandi</label>
            <div class="input-icon">
              <i class="fas fa-lock"></i>
              <input
                type="password"
                id="password"
                name="password"
                class="{{ $errors->has('password') ? 'is-invalid' : '' }}"
                autocomplete="current-password"
                required
              />
            </div>
            <span
              id="passwordError"
              class="field-error"
              style="display: {{ $errors->has('password') ? 'block' : 'none' }}"
              >{{ $errors->first('password') }}</span
            >
          </div>

          <div class="login-options">
            <label class="remember">
              <input type="checkbox" id="rememberCheck" name="remember" />
              <span>Ingat perangkat ini</span>
            </label>
            <a href="#" class="forgot-link" id="forgotPwLink"
              >Lupa kata sandi?</a
            >
          </div>

          <button type="submit" class="btn-login" id="loginBtn">
            <i class="fas fa-arrow-right-to-bracket"></i> Login
          </button>
        </form>
      </div>
    </div>

    <script src="{{ asset('js-login/login.js') }}"></script>
  </body>
</html>
