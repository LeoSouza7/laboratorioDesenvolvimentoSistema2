<?php
/**
 * KLOP — Cadastro de Produto (owner / manager).
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_role(['owner', 'manager']);
$activePage = 'products';
$pageTitle = 'Cadastro de Produto';
$pageDescription = 'KLOP — Cadastre um novo produto no estoque da ' . $user['store_name'] . '.';
$flashMessages = get_flash_messages();

require __DIR__ . '/includes/partials/head.php';
require __DIR__ . '/includes/partials/app-nav.php';
?>
  <!-- ===================================================== -->
  <!-- MAIN CONTENT                                          -->
  <!-- ===================================================== -->
  <main id="main-content" tabindex="-1"
        class="outline-none lg:ml-[240px] px-4 pt-6 pb-28 sm:px-6 lg:px-10 lg:pt-10 lg:pb-10">
    <div class="mx-auto max-w-[480px]">

      <!-- Page header -->
      <header class="mb-6 lg:mb-8">
        <h1 class="text-2xl font-bold leading-tight tracking-tight text-[#0F172A]">Cadastro de Produto</h1>
        <p class="mt-1 text-sm text-[#64748B]">Preencha os 3 campos obrigatórios para adicionar um produto ao estoque</p>
      </header>

      <!-- Centered form card -->
      <section aria-labelledby="product-form-title"
               class="card rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="card-body p-5 sm:p-6">
          <h2 id="product-form-title" class="sr-only">Dados do novo produto</h2>

          <!-- Error alert area, announced by screen readers -->
          <div id="form-feedback" aria-live="polite" aria-atomic="true" class="empty:hidden mb-5"></div>

          <form id="product-form" action="products.php" method="post" novalidate class="flex flex-col gap-5">
            <?= csrf_field() ?>

            <!-- Field 1: Product name -->
            <div>
              <label for="product-name" class="mb-1.5 block text-sm font-semibold text-[#0F172A]">
                Nome do Produto
              </label>
              <input id="product-name" name="name" type="text" required
                     autocomplete="off"
                     placeholder="Ex: Arroz Tipo 1 - 5kg"
                     aria-describedby="product-name-help product-name-error"
                     class="block min-h-11 h-12 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-base text-[#0F172A] placeholder:text-slate-400 transition-colors hover:border-slate-400 outline-none focus-visible:border-[#00ABE4] focus-visible:ring-2 focus-visible:ring-[#00ABE4] aria-invalid:border-[#DC2626]" />
              <p id="product-name-help" class="mt-1.5 text-xs text-[#64748B]">
                Não é permitido cadastrar dois produtos com o mesmo nome na loja.
              </p>
              <p id="product-name-error" class="mt-1.5 hidden text-sm text-[#B91C1C]"></p>
            </div>

            <!-- Field 2: Initial quantity -->
            <div>
              <div class="mb-1.5 flex items-center justify-between gap-2">
                <label for="product-quantity" class="block text-sm font-semibold text-[#0F172A]">
                  Quantidade Inicial
                </label>
                <div id="quantity-status-preview" aria-live="polite" aria-atomic="true" class="flex items-center"></div>
              </div>
              <input id="product-quantity" name="quantity" type="number" min="0" step="1"
                     inputmode="numeric" required
                     value="0" placeholder="10"
                     aria-describedby="product-quantity-error"
                     class="block min-h-11 h-12 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-base tabular-nums text-[#0F172A] placeholder:text-slate-400 transition-colors hover:border-slate-400 outline-none focus-visible:border-[#00ABE4] focus-visible:ring-2 focus-visible:ring-[#00ABE4] aria-invalid:border-[#DC2626]" />
              <p id="product-quantity-error" class="mt-1.5 hidden text-sm text-[#B91C1C]"></p>
            </div>

            <!-- Field 3: Category -->
            <div>
              <label for="product-category" class="mb-1.5 block text-sm font-semibold text-[#0F172A]">
                Categoria
              </label>
              <div class="relative">
                <select id="product-category" name="category" required
                        aria-describedby="product-category-error"
                        class="block min-h-11 h-12 w-full appearance-none rounded-lg border border-slate-300 bg-white pl-3.5 pr-10 text-base text-[#0F172A] transition-colors hover:border-slate-400 outline-none focus-visible:border-[#00ABE4] focus-visible:ring-2 focus-visible:ring-[#00ABE4] aria-invalid:border-[#DC2626] cursor-pointer">
                  <option value="Mercearia">Mercearia</option>
                  <option value="Bebidas">Bebidas</option>
                  <option value="Limpeza">Limpeza</option>
                  <option value="Higiene">Higiene</option>
                  <option value="Hortifruti">Hortifruti</option>
                </select>
                <!-- Icon: chevron down -->
                <svg class="pointer-events-none absolute right-3 top-1/2 size-5 -translate-y-1/2 text-[#64748B]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6l6-6"/></svg>
              </div>
              <p id="product-category-error" class="mt-1.5 hidden text-sm text-[#B91C1C]"></p>
            </div>

            <!-- Action buttons -->
            <div class="mt-2 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
              <a href="products.php"
                 class="btn btn-outline min-h-11 h-auto rounded-lg border-slate-300 bg-white px-5 text-base font-medium text-[#0F172A] hover:border-slate-400 hover:bg-slate-50 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
                Cancelar
              </a>
              <button type="submit" id="product-submit"
                      class="btn btn-primary min-h-11 h-auto rounded-lg border-[#00ABE4] bg-[#00ABE4] px-5 text-base font-semibold text-[#0F172A] shadow-sm hover:border-[#0098CC] hover:bg-[#0098CC] disabled:cursor-wait disabled:border-[#00ABE4] disabled:bg-[#00ABE4] disabled:text-[#0F172A] disabled:opacity-80 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
                <span id="product-submit-spinner" class="loading loading-spinner loading-sm hidden" aria-hidden="true"></span>
                <span id="product-submit-plus" aria-hidden="true" class="text-lg leading-none">+</span>
                <span id="product-submit-label">Salvar Produto</span>
              </button>
            </div>
          </form>
        </div>
      </section>
    </div>
  </main>

  <!-- Toast feedback region (top-right on desktop, above bottom bar on mobile) -->
  <div id="toast-region"
       aria-live="polite" aria-atomic="true"
       class="pointer-events-none fixed inset-x-4 bottom-20 z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end lg:top-6 lg:bottom-auto"><?= render_flash_toasts($flashMessages) ?></div>


<?php
require __DIR__ . '/includes/partials/bottom-nav.php';
require __DIR__ . '/includes/partials/footer-scripts.php';
?>

  <script>
    // Product creation prototype: client-side validation + simulated save (no back-end yet)
    (function () {
      var EXISTING_PRODUCTS = [
        'Arroz Tipo 1 - 5kg',
        'Feijão Carioca - 1kg',
        'Café Moído - 500g',
        'Azeite de Oliva - 500ml',
        'Leite Integral - 1L',
        'Açúcar Refinado - 1kg',
        'Fermento Químico - 100g',
        'Detergente Neutro - 500ml'
      ];

      var STATUS_PREVIEW_CONFIG = {
        out: {
          label: 'Zerado',
          srPrefix: 'Status inicial: ',
          badgeClass: 'badge h-auto gap-1.5 rounded-md border-0 bg-[#FEE2E2] px-2.5 py-0.5 text-xs font-semibold text-[#B91C1C]',
          iconSvg: '<svg class="size-3.5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>'
        },
        low: {
          label: 'Baixo',
          srPrefix: 'Status inicial: ',
          badgeClass: 'badge h-auto gap-1.5 rounded-md border-0 bg-[#FEF3C7] px-2.5 py-0.5 text-xs font-semibold text-[#92400E]',
          iconSvg: '<svg class="size-3.5 shrink-0 text-[#D97706]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1.67c.955 0 1.845.467 2.39 1.247l.105.16 8.114 13.548a2.914 2.914 0 0 1-2.307 4.363l-.195.008H3.882a2.914 2.914 0 0 1-2.582-4.2l.099-.185 8.11-13.538A2.91 2.91 0 0 1 12 1.67M12.01 15l-.127.007a1 1 0 0 0 0 1.986L12 17l.127-.007a1 1 0 0 0 0-1.986zM12 8a1 1 0 0 0-.993.883L11 9v4l.007.117a1 1 0 0 0 1.986 0L13 13V9l-.007-.117A1 1 0 0 0 12 8"/></svg>'
        },
        normal: {
          label: 'Normal',
          srPrefix: 'Status inicial: ',
          badgeClass: 'badge h-auto gap-1.5 rounded-md border-0 bg-[#DCFCE7] px-2.5 py-0.5 text-xs font-semibold text-[#166534]',
          iconSvg: '<svg class="size-3.5 shrink-0 text-[#16A34A]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3.34a10 10 0 1 1-14.995 8.984L2 12l.005-.324A10 10 0 0 1 17 3.34m-1.293 5.953a1 1 0 0 0-1.32-.083l-.094.083L11 12.585l-1.293-1.292-.094-.083a1 1 0 0 0-1.403 1.403l.083.094 2 2 .094.083a1 1 0 0 0 1.226 0l.094-.083 4-4 .083-.094a1 1 0 0 0-.083-1.32"/></svg>'
        }
      };

      var BLOCKED_QUANTITY_KEYS = ['-', '+', 'e', 'E', '.', ','];

      var form = document.getElementById('product-form');
      var nameInput = document.getElementById('product-name');
      var quantityInput = document.getElementById('product-quantity');
      var quantityPreview = document.getElementById('quantity-status-preview');
      var categorySelect = document.getElementById('product-category');
      var submitButton = document.getElementById('product-submit');
      var submitSpinner = document.getElementById('product-submit-spinner');
      var submitPlus = document.getElementById('product-submit-plus');
      var submitLabel = document.getElementById('product-submit-label');
      var feedback = document.getElementById('form-feedback');
      var toastRegion = document.getElementById('toast-region');

      var NAME_DEBOUNCE_MS = 250;
      var SAVE_DELAY_MS = 800;
      var REDIRECT_DELAY_MS = 1200;
      var isSubmitting = false;
      var nameDebounceTimer = null;
      var lastPreviewStatus = null;

      var ICON_ERROR = '<svg class="mt-0.5 size-5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>';
      var ICON_SUCCESS = '<svg class="size-5 shrink-0 text-[#16A34A]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3.34a10 10 0 1 1-14.995 8.984L2 12l.005-.324A10 10 0 0 1 17 3.34m-1.293 5.953a1 1 0 0 0-1.32-.083l-.094.083L11 12.585l-1.293-1.292-.094-.083a1 1 0 0 0-1.403 1.403l.083.094 2 2 .094.083a1 1 0 0 0 1.226 0l.094-.083 4-4 .083-.094a1 1 0 0 0-.083-1.32"/></svg>';

      function normalizeName(text) {
        return text
          .trim()
          .toLowerCase()
          .replace(/[—–]/g, '-')
          .replace(/\s+/g, ' ');
      }

      var existingNormalized = EXISTING_PRODUCTS.map(normalizeName);

      function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
      }

      function showErrorAlert(messages) {
        var body = messages.length === 1
          ? '<p class="font-medium">' + escapeHtml(messages[0]) + '</p>'
          : '<div><p class="font-semibold">Corrija os campos abaixo antes de salvar:</p>' +
            '<ul class="mt-1 list-disc pl-4">' +
            messages.map(function (msg) { return '<li>' + escapeHtml(msg) + '</li>'; }).join('') +
            '</ul></div>';

        feedback.innerHTML =
          '<div class="flex items-start gap-3 rounded-lg border border-[#DC2626]/30 bg-[#FEE2E2] px-4 py-3 text-sm text-[#B91C1C]">' +
            ICON_ERROR + body +
          '</div>';
      }

      function clearFeedback() {
        feedback.innerHTML = '';
      }

      function showSuccessToast(productName) {
        toastRegion.innerHTML =
          '<div class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border border-[#16A34A]/30 bg-[#DCFCE7] px-4 py-3 text-[#166534] shadow-lg">' +
            ICON_SUCCESS +
            '<div class="min-w-0 flex-1">' +
              '<p class="text-sm font-semibold">Produto cadastrado com sucesso!</p>' +
              '<p class="truncate text-xs text-[#166534]/90">' + escapeHtml(productName) + ' — redirecionando para o estoque...</p>' +
            '</div>' +
          '</div>';
      }

      function setFieldError(input, errorId, message) {
        var errorEl = document.getElementById(errorId);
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
      function isDuplicateName(raw) {
        return existingNormalized.indexOf(normalizeName(raw)) !== -1;
      }

      function validateName() {
        var raw = nameInput.value.trim();
        if (!raw) return 'Informe o nome do produto.';
        if (isDuplicateName(raw)) {
          return 'Já existe um produto com este nome na sua loja. Atualize a quantidade dele na lista de estoque.';
        }
        return '';
      }

      function validateQuantity() {
        var raw = quantityInput.value.trim();
        if (raw === '') return 'A quantidade inicial deve ser igual ou maior que zero.';
        var num = Number(raw);
        if (!Number.isFinite(num) || num < 0 || !Number.isInteger(num)) {
          return 'A quantidade inicial deve ser igual ou maior que zero.';
        }
        return '';
      }

      function validateCategory() {
        return categorySelect.value ? '' : 'Selecione uma categoria.';
      }

      function clearGeneralFeedbackIfValid() {
        if (!isSubmitting && feedback.innerHTML && !validateName() && !validateQuantity() && !validateCategory()) {
          clearFeedback();
        }
      }

      // ---------- 6. Live traffic light preview ----------
      function updateQuantityPreview() {
        var raw = quantityInput.value.trim();
        var statusKey = null;

        if (raw !== '') {
          var num = Number(raw);
          if (Number.isFinite(num) && num >= 0 && Number.isInteger(num)) {
            if (num === 0) statusKey = 'out';
            else if (num <= 5) statusKey = 'low';
            else statusKey = 'normal';
          }
        }

        if (statusKey === lastPreviewStatus) return;
        lastPreviewStatus = statusKey;

        if (!statusKey) {
          quantityPreview.innerHTML = '';
          return;
        }

        var cfg = STATUS_PREVIEW_CONFIG[statusKey];
        quantityPreview.innerHTML =
          '<span class="' + cfg.badgeClass + '">' +
            cfg.iconSvg +
            '<span class="sr-only">' + cfg.srPrefix + '</span>' +
            escapeHtml(cfg.label) +
          '</span>';
      }

      // ---------- 1. Blur validation (with .trim() on name) ----------
      nameInput.addEventListener('blur', function () {
        if (nameDebounceTimer) window.clearTimeout(nameDebounceTimer);
        nameInput.value = nameInput.value.trim();
        setFieldError(nameInput, 'product-name-error', validateName());
        clearGeneralFeedbackIfValid();
      });

      quantityInput.addEventListener('blur', function () {
        setFieldError(quantityInput, 'product-quantity-error', validateQuantity());
        clearGeneralFeedbackIfValid();
      });

      // ---------- 2. Proactive debounced duplicate check + clearing general alert ----------
      nameInput.addEventListener('input', function () {
        if (nameDebounceTimer) window.clearTimeout(nameDebounceTimer);

        if (nameInput.hasAttribute('aria-invalid') && !validateName()) {
          setFieldError(nameInput, 'product-name-error', '');
        }
        clearGeneralFeedbackIfValid();

        nameDebounceTimer = window.setTimeout(function () {
          var raw = nameInput.value.trim();
          if (raw && isDuplicateName(raw)) {
            setFieldError(nameInput, 'product-name-error', validateName());
          } else if (nameInput.hasAttribute('aria-invalid')) {
            setFieldError(nameInput, 'product-name-error', validateName());
          }
          clearGeneralFeedbackIfValid();
        }, NAME_DEBOUNCE_MS);
      });

      quantityInput.addEventListener('input', function () {
        updateQuantityPreview();
        if (quantityInput.hasAttribute('aria-invalid')) {
          setFieldError(quantityInput, 'product-quantity-error', validateQuantity());
        }
        clearGeneralFeedbackIfValid();
      });

      categorySelect.addEventListener('change', function () {
        if (categorySelect.hasAttribute('aria-invalid') && !validateCategory()) {
          setFieldError(categorySelect, 'product-category-error', '');
        }
        clearGeneralFeedbackIfValid();
      });

      // ---------- 3. Block invalid characters on keydown and paste ----------
      quantityInput.addEventListener('keydown', function (event) {
        if (event.ctrlKey || event.metaKey || event.altKey) return;
        if (BLOCKED_QUANTITY_KEYS.indexOf(event.key) !== -1) {
          event.preventDefault();
        }
      });

      quantityInput.addEventListener('paste', function (event) {
        event.preventDefault();
        var clipboardData = event.clipboardData || window.clipboardData;
        var pasted = clipboardData ? clipboardData.getData('text').trim() : '';

        if (/^\d+$/.test(pasted)) {
          quantityInput.value = String(parseInt(pasted, 10));
          updateQuantityPreview();
          setFieldError(quantityInput, 'product-quantity-error', '');
          clearGeneralFeedbackIfValid();
        } else {
          setFieldError(quantityInput, 'product-quantity-error', 'A quantidade inicial deve ser igual ou maior que zero.');
        }
      });

      // ---------- 4. Prevent accidental mouse wheel change on desktop ----------
      quantityInput.addEventListener('wheel', function (event) {
        if (document.activeElement === quantityInput) {
          event.preventDefault();
          quantityInput.blur();
        }
      }, { passive: false });

      // ---------- 5. Select initial "0" automatically on focus ----------
      quantityInput.addEventListener('focus', function () {
        quantityInput.select();
      });

      // ---------- Loading state ----------
      function setLoading(isLoading) {
        submitButton.disabled = isLoading;
        submitButton.setAttribute('aria-busy', String(isLoading));
        submitSpinner.classList.toggle('hidden', !isLoading);
        submitPlus.classList.toggle('hidden', isLoading);
        submitLabel.textContent = isLoading ? 'Salvando...' : 'Salvar Produto';
      }

      // ---------- Submit ----------
      form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (isSubmitting) return;
        if (nameDebounceTimer) window.clearTimeout(nameDebounceTimer);

        nameInput.value = nameInput.value.trim();
        var nameError = validateName();
        var quantityError = validateQuantity();
        var categoryError = validateCategory();

        setFieldError(nameInput, 'product-name-error', nameError);
        setFieldError(quantityInput, 'product-quantity-error', quantityError);
        setFieldError(categorySelect, 'product-category-error', categoryError);

        var errors = [nameError, quantityError, categoryError].filter(Boolean);
        if (errors.length) {
          showErrorAlert(errors);
          if (nameError) nameInput.focus();
          else if (quantityError) quantityInput.focus();
          else categorySelect.focus();
          return;
        }

        // Simulated save
        isSubmitting = true;
        clearFeedback();
        setLoading(true);

        var savedName = nameInput.value.trim();

        window.setTimeout(function () {
          showSuccessToast(savedName);
          window.setTimeout(function () {
            window.location.href = 'products.php';
          }, REDIRECT_DELAY_MS);
        }, SAVE_DELAY_MS);
      });

      // Initial traffic light badge for default value "0"
      updateQuantityPreview();
    })();
  </script>
</body>
</html>
