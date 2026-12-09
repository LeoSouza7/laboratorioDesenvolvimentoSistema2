<?php
/**
 * KLOP — Tela de Login (única página pública).
 * Autentica via PDO + password_verify() com proteção CSRF e padrão PRG.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

redirect_if_authenticated();

if (is_post()) {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf()) {
        flash_set('login_email', $email);
        flash_set('login_errors', ['Sessão do formulário expirada. Tente entrar novamente.']);
        redirect('login.php');
    }

    $errors = [];
    if ($email === '') {
        $errors[] = 'Informe o seu e-mail.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Informe um e-mail válido (ex.: dono@merceariasaojose.com.br).';
    }

    if ($password === '') {
        $errors[] = 'Informe a sua senha.';
    }

    if (!$errors) {
        $stmt = db()->prepare(
            'SELECT u.id, u.store_id, u.name, u.email, u.password_hash, u.role, s.name AS store_name
               FROM users u
               INNER JOIN stores s ON s.id = u.store_id
              WHERE u.email = :email
              LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $userRow = $stmt->fetch();

        if ($userRow !== false && password_verify($password, (string) $userRow['password_hash'])) {
            if (password_needs_rehash((string) $userRow['password_hash'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')
                    ->execute([
                        ':hash' => password_hash($password, PASSWORD_DEFAULT),
                        ':id'   => (int) $userRow['id'],
                    ]);
            }

            login_user($userRow);
            redirect(home_path_for_role((string) $userRow['role']));
        }

        $errors[] = 'E-mail ou senha incorretos.';
    }

    flash_set('login_email', $email);
    flash_set('login_errors', $errors);
    redirect('login.php');
}

$oldEmail = (string) flash_get('login_email', '');
$loginErrors = (array) flash_get('login_errors', []);
$flashMessages = get_flash_messages();

$pageTitle = 'Entrar';
$pageDescription = 'KLOP — Acesse o painel da sua loja para controlar o estoque.';

require __DIR__ . '/includes/partials/head.php';
?>

  <!-- Public page: no sidebar and no bottom navigation -->
  <main id="main-content" tabindex="-1"
        class="outline-none flex min-h-screen items-center justify-center px-4 py-10 sm:px-6">

    <section aria-labelledby="login-title"
             class="card w-full max-w-[420px] rounded-xl border border-slate-200 bg-white shadow-sm">
      <div class="card-body p-6 sm:p-10">

        <!-- Brand + subtitle -->
        <header class="mb-6 text-center">
          <h1 id="login-title">
            <span class="block text-5xl font-extrabold tracking-tight text-[#00ABE4]" aria-hidden="true">KLOP</span>
            <span class="sr-only">KLOP — Entrar no painel</span>
          </h1>
          <p class="mx-auto mt-3 max-w-[18rem] text-base text-[#64748B]">
            Acesse o painel da sua loja para controlar o estoque.
          </p>
        </header>

        <!-- Feedback area (error / success / info), announced by screen readers -->
        <div id="form-feedback" aria-live="polite" aria-atomic="true" class="empty:hidden mb-5"><?php
if ($loginErrors): ?>
          <div class="flex items-start gap-3 rounded-lg border border-[#DC2626]/30 bg-[#FEE2E2] px-4 py-3 text-sm text-[#B91C1C]">
            <svg class="mt-0.5 size-5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>
            <div>
              <p class="font-semibold">Não foi possível entrar.</p>
              <ul class="mt-1 list-disc pl-4">
<?php foreach ($loginErrors as $errorMsg): ?>
                <li><?= e($errorMsg) ?></li>
<?php endforeach; ?>
              </ul>
            </div>
          </div>
<?php elseif ($flashMessages): ?>
<?php foreach ($flashMessages as $flash):
        $flashType = $flash['type'] ?? 'info';
        if ($flashType === 'error'): ?>
          <div class="flex items-start gap-3 rounded-lg border border-[#DC2626]/30 bg-[#FEE2E2] px-4 py-3 text-sm font-semibold text-[#B91C1C]">
            <svg class="mt-0.5 size-5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>
            <p><?= e($flash['message'] ?? '') ?></p>
          </div>
<?php elseif ($flashType === 'success'): ?>
          <div class="flex items-start gap-3 rounded-lg border border-[#16A34A]/30 bg-[#DCFCE7] px-4 py-3 text-sm font-semibold text-[#166534]">
            <svg class="mt-0.5 size-5 shrink-0 text-[#16A34A]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3.34a10 10 0 1 1-14.995 8.984L2 12l.005-.324A10 10 0 0 1 17 3.34m-1.293 5.953a1 1 0 0 0-1.32-.083l-.094.083L11 12.585l-1.293-1.292-.094-.083a1 1 0 0 0-1.403 1.403l.083.094 2 2 .094.083a1 1 0 0 0 1.226 0l.094-.083 4-4 .083-.094a1 1 0 0 0-.083-1.32"/></svg>
            <p><?= e($flash['message'] ?? '') ?></p>
          </div>
<?php else: ?>
          <div class="flex items-start gap-3 rounded-lg border border-[#00ABE4]/30 bg-[#E0F4FC] px-4 py-3 text-sm font-semibold text-[#0F172A]">
            <svg class="mt-0.5 size-5 shrink-0 text-[#00ABE4]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 9h-1a1 1 0 0 0 0 2v3a1 1 0 0 0 1 1h1a1 1 0 1 0 0-2v-3a1 1 0 0 0-1-1m.01-3h-.01a1 1 0 0 0 0 2h.01a1 1 0 0 0 0-2"/></svg>
            <p><?= e($flash['message'] ?? '') ?></p>
          </div>
<?php endif; ?>
<?php endforeach; ?>
<?php endif; ?></div>

        <form id="login-form" action="login.php" method="post" novalidate class="flex flex-col gap-5">
          <?= csrf_field() ?>

          <!-- Email field -->
          <div>
            <label for="login-email" class="mb-1.5 block text-sm font-medium text-[#0F172A]">E-mail</label>
            <input id="login-email" name="email" type="email" required
                   autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false"
                   value="<?= e($oldEmail) ?>"
                   placeholder="dono@merceariasaojose.com.br"
                   aria-describedby="login-email-error"
                   class="block min-h-11 h-12 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-base text-[#0F172A] placeholder:text-slate-400 transition-colors hover:border-slate-400 outline-none focus-visible:border-[#00ABE4] focus-visible:ring-2 focus-visible:ring-[#00ABE4] aria-invalid:border-[#DC2626]" />
            <p id="login-email-error" class="mt-1.5 hidden text-sm text-[#B91C1C]"></p>
          </div>

          <!-- Password field with show/hide toggle -->
          <div>
            <label for="login-password" class="mb-1.5 block text-sm font-medium text-[#0F172A]">Senha</label>
            <div class="relative">
              <input id="login-password" name="password" type="password" required
                     autocomplete="current-password"
                     placeholder="Digite sua senha"
                     aria-describedby="login-password-error"
                     class="block min-h-11 h-12 w-full rounded-lg border border-slate-300 bg-white pl-3.5 pr-14 text-base text-[#0F172A] placeholder:text-slate-400 transition-colors hover:border-slate-400 outline-none focus-visible:border-[#00ABE4] focus-visible:ring-2 focus-visible:ring-[#00ABE4] aria-invalid:border-[#DC2626]" />
              <button type="button" id="toggle-password"
                      aria-controls="login-password" aria-pressed="false" aria-label="Mostrar senha"
                      class="absolute right-1 top-1/2 flex size-11 -translate-y-1/2 items-center justify-center rounded-lg text-[#64748B] transition-colors hover:bg-slate-100 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">
                <!-- Icon: eye (password hidden) -->
                <svg data-icon="show" class="size-5" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0-4 0"/><path d="M21 12c-2.4 4-5.4 6-9 6c-3.6 0-6.6-2-9-6c2.4-4 5.4-6 9-6c3.6 0 6.6 2 9 6"/></svg>
                <!-- Icon: eye-off (password visible) -->
                <svg data-icon="hide" class="hidden size-5" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.585 10.587a2 2 0 0 0 2.829 2.828"/><path d="M16.681 16.673A8.717 8.717 0 0 1 12 18c-3.6 0-6.6-2-9-6c1.272-2.12 2.712-3.678 4.32-4.674m2.86-1.146A9.055 9.055 0 0 1 12 6c3.6 0 6.6 2 9 6c-.666 1.11-1.379 2.067-2.138 2.87"/><path d="M3 3l18 18"/></svg>
              </button>
            </div>
            <div id="caps-lock-warning" aria-live="polite" aria-atomic="true" class="empty:hidden mt-1.5"></div>
            <p id="login-password-error" class="mt-1.5 hidden text-sm text-[#B91C1C]"></p>
          </div>

          <!-- Primary action -->
          <button type="submit" id="login-submit"
                  class="btn btn-primary mt-1 min-h-11 h-12 w-full rounded-lg border-[#00ABE4] bg-[#00ABE4] px-5 text-base font-semibold text-[#0F172A] shadow-sm hover:border-[#0098CC] hover:bg-[#0098CC] disabled:cursor-wait disabled:border-[#00ABE4] disabled:bg-[#00ABE4] disabled:text-[#0F172A] disabled:opacity-80 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
            <span id="login-submit-spinner" class="loading loading-spinner loading-sm hidden" aria-hidden="true"></span>
            <span id="login-submit-label">Entrar</span>
          </button>
        </form>
      </div>
    </section>
  </main>

  <!-- FlyonUI interactive components (loaded for future use; no build step) -->
  <script src="https://cdn.jsdelivr.net/npm/flyonui@2/dist/index.js" defer></script>

  <script>
    // Login: client-side validation + real POST submission to PHP
    (function () {
      var form = document.getElementById('login-form');
      var emailInput = document.getElementById('login-email');
      var passwordInput = document.getElementById('login-password');
      var toggleButton = document.getElementById('toggle-password');
      var capsLockWarning = document.getElementById('caps-lock-warning');
      var submitButton = document.getElementById('login-submit');
      var submitLabel = document.getElementById('login-submit-label');
      var submitSpinner = document.getElementById('login-submit-spinner');
      var feedback = document.getElementById('form-feedback');

      var EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
      var isSubmitting = false;
      var isCapsLockVisible = false;

      var ICON_ERROR = '<svg class="mt-0.5 size-5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>';
      var ICON_WARNING = '<svg class="size-4 shrink-0 text-[#D97706]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1.67c.955 0 1.845.467 2.39 1.247l.105.16 8.114 13.548a2.914 2.914 0 0 1-2.307 4.363l-.195.008H3.882a2.914 2.914 0 0 1-2.582-4.2l.099-.185 8.11-13.538A2.91 2.91 0 0 1 12 1.67M12.01 15l-.127.007a1 1 0 0 0 0 1.986L12 17l.127-.007a1 1 0 0 0 0-1.986zM12 8a1 1 0 0 0-.993.883L11 9v4l.007.117a1 1 0 0 0 1.986 0L13 13V9l-.007-.117A1 1 0 0 0 12 8"/></svg>';

      // ---------- Password visibility toggle ----------
      function setPasswordVisibility(show) {
        passwordInput.type = show ? 'text' : 'password';
        toggleButton.setAttribute('aria-pressed', String(show));
        toggleButton.setAttribute('aria-label', show ? 'Ocultar senha' : 'Mostrar senha');
        toggleButton.querySelector('[data-icon="show"]').classList.toggle('hidden', show);
        toggleButton.querySelector('[data-icon="hide"]').classList.toggle('hidden', !show);
      }

      // Prevent the toggle button from stealing focus or closing the virtual keyboard on mobile
      toggleButton.addEventListener('mousedown', function (event) {
        event.preventDefault();
      });

      toggleButton.addEventListener('click', function () {
        setPasswordVisibility(passwordInput.type === 'password');
      });

      // Hide password automatically when the user switches tabs or minimizes the browser
      document.addEventListener('visibilitychange', function () {
        if (document.hidden && passwordInput.type === 'text') {
          setPasswordVisibility(false);
        }
      });

      // ---------- Caps Lock indicator ----------
      function setCapsLockWarning(isActive) {
        if (isActive === isCapsLockVisible) return;
        isCapsLockVisible = isActive;
        capsLockWarning.innerHTML = isActive
          ? '<p class="inline-flex items-center gap-1.5 text-sm font-medium text-[#92400E]">' +
              ICON_WARNING + '<span>Caps Lock ativado</span></p>'
          : '';
      }

      function handleCapsLockCheck(event) {
        if (typeof event.getModifierState === 'function') {
          setCapsLockWarning(event.getModifierState('CapsLock'));
        }
      }

      passwordInput.addEventListener('keydown', handleCapsLockCheck);
      passwordInput.addEventListener('keyup', handleCapsLockCheck);

      // ---------- Feedback helpers ----------
      function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
      }

      function showError(messages) {
        var items = messages.map(function (msg) { return '<li>' + escapeHtml(msg) + '</li>'; }).join('');
        feedback.innerHTML =
          '<div class="flex items-start gap-3 rounded-lg border border-[#DC2626]/30 bg-[#FEE2E2] px-4 py-3 text-sm text-[#B91C1C]">' +
            ICON_ERROR +
            '<div><p class="font-semibold">Não foi possível entrar.</p>' +
            '<ul class="mt-1 list-disc pl-4">' + items + '</ul></div>' +
          '</div>';
      }

      function clearFeedback() {
        feedback.innerHTML = '';
      }

      function setFieldError(input, message) {
        var errorEl = document.getElementById(input.getAttribute('aria-describedby'));
        if (message) {
          input.setAttribute('aria-invalid', 'true');
          errorEl.textContent = message;
          errorEl.classList.remove('hidden');
        } else {
          input.removeAttribute('aria-invalid');
          errorEl.textContent = '';
          errorEl.classList.add('hidden');
        }
      }

      // ---------- Validation ----------
      function validateEmail() {
        var value = emailInput.value.trim();
        if (!value) return 'Informe o seu e-mail.';
        if (!EMAIL_PATTERN.test(value)) return 'Informe um e-mail válido (ex.: dono@merceariasaojose.com.br).';
        return '';
      }

      function validatePassword() {
        return passwordInput.value ? '' : 'Informe a sua senha.';
      }

      function clearGeneralErrorIfValid() {
        if (!isSubmitting && feedback.innerHTML && !validateEmail() && !validatePassword()) {
          clearFeedback();
        }
      }

      // Validate fields on blur (trimming email whitespace)
      emailInput.addEventListener('blur', function () {
        emailInput.value = emailInput.value.trim();
        setFieldError(emailInput, validateEmail());
        clearGeneralErrorIfValid();
      });

      passwordInput.addEventListener('blur', function () {
        setCapsLockWarning(false);
        setFieldError(passwordInput, validatePassword());
        clearGeneralErrorIfValid();
      });

      // Revalidate invalid fields in real time and clear the general alert once both are valid
      emailInput.addEventListener('input', function () {
        if (emailInput.hasAttribute('aria-invalid')) {
          setFieldError(emailInput, validateEmail());
        }
        clearGeneralErrorIfValid();
      });

      passwordInput.addEventListener('input', function () {
        if (passwordInput.hasAttribute('aria-invalid')) {
          setFieldError(passwordInput, validatePassword());
        }
        clearGeneralErrorIfValid();
      });

      // ---------- Loading state ----------
      function setLoading(isLoading) {
        submitButton.disabled = isLoading;
        submitButton.setAttribute('aria-busy', String(isLoading));
        submitSpinner.classList.toggle('hidden', !isLoading);
        submitLabel.textContent = isLoading ? 'Entrando...' : 'Entrar';
      }

      // ---------- Submit ----------
      form.addEventListener('submit', function (event) {
        if (isSubmitting) {
          event.preventDefault();
          return;
        }

        emailInput.value = emailInput.value.trim();
        var emailError = validateEmail();
        var passwordError = validatePassword();
        setFieldError(emailInput, emailError);
        setFieldError(passwordInput, passwordError);

        var errors = [emailError, passwordError].filter(Boolean);
        if (errors.length) {
          event.preventDefault();
          showError(errors);
          // Move focus to the first invalid field
          (emailError ? emailInput : passwordInput).focus();
          return;
        }

        // Valid: hide password & secondary warnings, show loading and let the real POST submit
        isSubmitting = true;
        setPasswordVisibility(false);
        setCapsLockWarning(false);
        clearFeedback();
        setLoading(true);
      });
    })();
  </script>
</body>
</html>
