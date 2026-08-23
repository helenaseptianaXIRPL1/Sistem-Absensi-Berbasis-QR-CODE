// DOM Elements
  const loginForm = document.getElementById("loginForm");
  const usernameInput = document.getElementById("username");
  const passwordInput = document.getElementById("password");
  const errorBox = document.getElementById("errorBox");
  const errorTextSpan = document.getElementById("errorText");
  const successBox = document.getElementById("successDemoBox");
  const forgotLink = document.getElementById("forgotPwLink");
  const signupLink = document.getElementById("signupLink");
  const googleBtn = document.getElementById("googleBtn");
  const microsoftBtn = document.getElementById("microsoftBtn");
  const usernameErrorSpan = document.getElementById("usernameError");
  const passwordErrorSpan = document.getElementById("passwordError");

  // Fungsi helper untuk menampilkan error pada field tertentu (di bawah input)
  function showFieldError(input, span, message) {
    input.classList.add("is-invalid");
    span.innerText = message;
    span.style.display = "block";
  }

  // Fungsi helper untuk menghapus error pada field tertentu
  function clearFieldError(input, span) {
    input.classList.remove("is-invalid");
    span.innerText = "";
    span.style.display = "none";
  }

  function clearAllFieldErrors() {
    clearFieldError(usernameInput, usernameErrorSpan);
    clearFieldError(passwordInput, passwordErrorSpan);
  }

  // Fungsi helper untuk menampilkan error umum (bukan spesifik field, mis. lupa password)
  function showError(message) {
    errorTextSpan.innerText = message;
    errorBox.style.display = "flex";
    successBox.style.display = "none";
    // auto disappear setelah 5 detik
    setTimeout(() => {
      if (errorBox.style.display === "flex") {
        errorBox.style.display = "none";
      }
    }, 5000);
  }

  function showSuccessMessage(message) {
    successBox.querySelector("#successText").innerText = message;
    successBox.style.display = "flex";
    errorBox.style.display = "none";
    setTimeout(() => {
      successBox.style.display = "none";
    }, 3000);
  }

  // validasi name sederhana dan password tidak kosong (simulasi endpoint)
  function validateCredentials(username, password) {
    const isValidUsername =
      username.length >= 4 &&
      /^[a-zA-Z0-9._-]+$/.test(username);

    if (!isValidUsername) {
      return {
        valid: false,
        field: "username",
        message: "Username salah, minimal 4 karakter dan hanya boleh huruf, angka, titik, garis bawah, atau strip.",
      };
    }
    if (!password || password.trim().length < 4) {
      return {
        valid: false,
        field: "password",
        message: "Kata sandi harus memiliki minimal 4 karakter.",
      };
    }
    return { valid: true, message: "Autentikasi berhasil" };
  }

  // Proses submit login:
  // validasi ringan di client, lalu biarkan form submit ke backend Laravel.
  function handleLogin(event) {
    const username = usernameInput.value.trim();
    const password = passwordInput.value.trim();

    clearAllFieldErrors();

    const validation = validateCredentials(username, password);
    if (!validation.valid) {
      event.preventDefault();
      if (validation.field === "username") {
        showFieldError(usernameInput, usernameErrorSpan, validation.message);
        usernameInput.focus();
      } else if (validation.field === "password") {
        showFieldError(passwordInput, passwordErrorSpan, validation.message);
        passwordInput.focus();
      }
      return;
    }

    // Beri feedback visual singkat saat submit benar.
    const loginBtn = document.getElementById("loginBtn");
    if (loginBtn) {
      loginBtn.innerHTML = '<i class="fas fa-spinner fa-pulse"></i> Memproses...';
      loginBtn.disabled = true;
    }
  }

  // Event listener form
  loginForm.addEventListener("submit", handleLogin);

  // Forgot password smart handling simulasi
  forgotLink.addEventListener("click", (e) => {
    e.preventDefault();
    showError(
      "Fitur reset password terhubung ke SSO perusahaan. Hubungi admin IT Anda."
    );
  });

  // Signup link handling
  if (signupLink) {
    signupLink.addEventListener("click", (e) => {
      e.preventDefault();
      showSuccessMessage(
        "Pendaftaran akun workspace tersedia untuk domain korporat. Silakan hubungi tim HR/IT untuk invite."
      );
    });
  }


  // clear error field masing-masing saat user mulai mengetik ulang
  usernameInput.addEventListener("input", () => {
    clearFieldError(usernameInput, usernameErrorSpan);
  });
  passwordInput.addEventListener("input", () => {
    clearFieldError(passwordInput, passwordErrorSpan);
  });

  // memberikan tooltip / info tambahan
  const style = document.createElement("style");
  style.textContent = `
.input-icon input:-webkit-autofill,
.input-icon input:-webkit-autofill:focus {
  transition: background-color 600000s 0s, color 600000s 0s;
}
button, .social-btn, .btn-login {
  cursor: pointer;
}
`;
  document.head.appendChild(style);
