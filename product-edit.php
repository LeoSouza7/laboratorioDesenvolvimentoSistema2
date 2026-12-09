<?php
/**
 * KLOP — CRUD de Produtos: Edição de Produto (owner / manager).
 * Permite editar nome, categoria (da mesma loja) e quantidade (>= 0),
 * validando unicidade de nome excluindo o próprio `id`, com CSRF + PRG.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user      = require_role(['owner', 'manager']);
$productId = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);

if ($productId <= 0) {
    flash('error', 'Produto não encontrado.');
    redirect('products.php');
}

$prodStmt = db()->prepare(
    'SELECT id, store_id, category_id, name, quantity
       FROM products
      WHERE id = :id AND store_id = :store_id
      LIMIT 1'
);
$prodStmt->execute([
    ':id'       => $productId,
    ':store_id' => $user['store_id'],
]);
$product = $prodStmt->fetch();

if ($product === false) {
    flash('error', 'Produto não encontrado nesta loja.');
    redirect('products.php');
}

function normalize_edit_product_name(string $raw): string
{
    return preg_replace('/\s+/u', ' ', trim($raw)) ?? '';
}

if (is_post()) {
    $productName = normalize_edit_product_name((string) ($_POST['name'] ?? ''));
    $rawQuantity = trim((string) ($_POST['quantity'] ?? ''));
    $categoryId  = (int) ($_POST['category_id'] ?? 0);

    if (!verify_csrf()) {
        flash_set('product_edit_old', [
            'name'        => $productName,
            'quantity'    => $rawQuantity,
            'category_id' => $categoryId,
        ]);
        flash_set('product_edit_general_error', 'Sessão do formulário expirada. Tente salvar novamente.');
        redirect('product-edit.php?id=' . $productId);
    }

    $fieldErrors = [];

    // 1. Product name + uniqueness inside the store (excluding current id)
    if ($productName === '') {
        $fieldErrors['name'] = 'Informe o nome do produto.';
    } elseif (mb_strlen($productName, 'UTF-8') > 150) {
        $fieldErrors['name'] = 'O nome do produto deve ter no máximo 150 caracteres.';
    } else {
        $dupStmt = db()->prepare(
            "SELECT id
               FROM products
              WHERE store_id = :store_id
                AND id <> :id
                AND (
                      name = :exact_name
                   OR REPLACE(REPLACE(name, '—', '-'), '–', '-') = REPLACE(REPLACE(:dash_name, '—', '-'), '–', '-')
                )
              LIMIT 1"
        );
        $dupStmt->execute([
            ':store_id'   => $user['store_id'],
            ':id'         => $productId,
            ':exact_name' => $productName,
            ':dash_name'  => $productName,
        ]);
        if ($dupStmt->fetchColumn() !== false) {
            $fieldErrors['name'] = 'Já existe outro produto com este nome na sua loja.';
        }
    }

    // 2. Quantity (integer >= 0)
    $quantity = 0;
    if ($rawQuantity === '' || preg_match('/^\d+$/', $rawQuantity) !== 1 || (float) $rawQuantity > 4294967295) {
        $fieldErrors['quantity'] = 'A quantidade deve ser um número inteiro igual ou maior que zero.';
    } else {
        $quantity = (int) $rawQuantity;
    }

    // 3. Category belongs to the same store
    if ($categoryId <= 0) {
        $fieldErrors['category_id'] = 'Selecione uma categoria.';
    } else {
        $catCheck = db()->prepare(
            'SELECT id FROM categories WHERE id = :id AND store_id = :store_id LIMIT 1'
        );
        $catCheck->execute([
            ':id'       => $categoryId,
            ':store_id' => $user['store_id'],
        ]);
        if ($catCheck->fetchColumn() === false) {
            $fieldErrors['category_id'] = 'Selecione uma categoria válida da sua loja.';
        }
    }

    if ($fieldErrors) {
        flash_set('product_edit_old', [
            'name'        => $productName,
            'quantity'    => $rawQuantity,
            'category_id' => $categoryId,
        ]);
        flash_set('product_edit_errors', $fieldErrors);
        redirect('product-edit.php?id=' . $productId);
    }

    try {
        db()->prepare(
            'UPDATE products
                SET name = :name,
                    category_id = :category_id,
                    quantity = :quantity
              WHERE id = :id AND store_id = :store_id
              LIMIT 1'
        )->execute([
            ':name'        => $productName,
            ':category_id' => $categoryId,
            ':quantity'    => $quantity,
            ':id'          => $productId,
            ':store_id'    => $user['store_id'],
        ]);

        flash('success', 'Produto "' . $productName . '" atualizado com sucesso!');
        redirect('products.php');
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            flash_set('product_edit_old', [
                'name'        => $productName,
                'quantity'    => (string) $quantity,
                'category_id' => $categoryId,
            ]);
            flash_set('product_edit_errors', [
                'name' => 'Já existe outro produto com este nome na sua loja.',
            ]);
            redirect('product-edit.php?id=' . $productId);
        }

        error_log('[KLOP] Failed to update product: ' . $exception->getMessage());
        flash_set('product_edit_old', [
            'name'        => $productName,
            'quantity'    => (string) $quantity,
            'category_id' => $categoryId,
        ]);
        flash_set('product_edit_general_error', 'Não foi possível atualizar o produto. Tente novamente.');
        redirect('product-edit.php?id=' . $productId);
    }
}

// Fetch real categories of the logged-in store
$catStmt = db()->prepare(
    'SELECT id, name FROM categories WHERE store_id = :store_id ORDER BY name ASC'
);
$catStmt->execute([':store_id' => $user['store_id']]);
$storeCategories = $catStmt->fetchAll();

// Fetch other product names of the store for real-time JS duplicate validation
$otherStmt = db()->prepare(
    'SELECT name FROM products WHERE store_id = :store_id AND id <> :id ORDER BY name ASC'
);
$otherStmt->execute([
    ':store_id' => $user['store_id'],
    ':id'       => $productId,
]);
$otherProductNames = array_map(
    static fn (array $row): string => (string) $row['name'],
    $otherStmt->fetchAll()
);

$productOld          = (array) flash_get('product_edit_old', []);
$productErrors       = (array) flash_get('product_edit_errors', []);
$productGeneralError = (string) flash_get('product_edit_general_error', '');

$inputName       = array_key_exists('name', $productOld) ? (string) $productOld['name'] : (string) $product['name'];
$inputQuantity   = array_key_exists('quantity', $productOld) ? (string) $productOld['quantity'] : (string) $product['quantity'];
$inputCategoryId = array_key_exists('category_id', $productOld) ? (int) $productOld['category_id'] : (int) $product['category_id'];

$alertMessages = array_values($productErrors);
if ($productGeneralError !== '') {
    array_unshift($alertMessages, $productGeneralError);
}

$activePage      = 'products';
$pageTitle       = 'Editar Produto';
$pageDescription = 'KLOP — Edite os dados do produto no estoque da ' . $user['store_name'] . '.';
$flashMessages   = get_flash_messages();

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
        <a href="products.php"
           class="mb-2 inline-flex min-h-11 items-center gap-1.5 rounded-lg text-sm font-medium text-[#475569] transition-colors hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">
          <svg class="size-4" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 6l-6 6l6 6"/></svg>
          Voltar para Estoque
        </a>
        <h1 class="text-2xl font-bold leading-tight tracking-tight text-[#0F172A]">Editar Produto</h1>
        <p class="mt-1 text-sm text-[#64748B]">Atualize os dados de <strong class="font-semibold text-[#0F172A]"><?= e($product['name']) ?></strong></p>
      </header>

      <!-- Centered form card -->
      <section aria-labelledby="product-edit-title"
               class="card rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="card-body p-5 sm:p-6">
          <h2 id="product-edit-title" class="sr-only">Editar dados do produto</h2>

          <!-- Error alert area -->
          <div id="form-feedback" aria-live="polite" aria-atomic="true" class="empty:hidden mb-5"><?php if ($alertMessages): ?>
            <div class="flex items-start gap-3 rounded-lg border border-[#DC2626]/30 bg-[#FEE2E2] px-4 py-3 text-sm text-[#B91C1C]">
              <svg class="mt-0.5 size-5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>
<?php if (count($alertMessages) === 1): ?>
              <p class="font-medium"><?= e($alertMessages[0]) ?></p>
<?php else: ?>
              <div>
                <p class="font-semibold">Corrija os campos abaixo antes de salvar:</p>
                <ul class="mt-1 list-disc pl-4">
<?php foreach ($alertMessages as $msg): ?>
                  <li><?= e($msg) ?></li>
<?php endforeach; ?>
                </ul>
              </div>
<?php endif; ?>
            </div>
<?php endif; ?></div>

          <form id="product-edit-form" action="product-edit.php?id=<?= $productId ?>" method="post" novalidate class="flex flex-col gap-5">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $productId ?>" />

            <!-- Field 1: Product name -->
            <div>
              <label for="product-name" class="mb-1.5 block text-sm font-semibold text-[#0F172A]">
                Nome do Produto
              </label>
              <input id="product-name" name="name" type="text" maxlength="150" required
                     autocomplete="off"
                     value="<?= e($inputName) ?>"
                     aria-describedby="product-name-help product-name-error"<?= isset($productErrors['name']) ? ' aria-invalid="true"' : '' ?>
                     class="block min-h-11 h-12 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-base text-[#0F172A] placeholder:text-slate-400 transition-colors hover:border-slate-400 outline-none focus-visible:border-[#00ABE4] focus-visible:ring-2 focus-visible:ring-[#00ABE4] aria-invalid:border-[#DC2626]" />
              <p id="product-name-help" class="mt-1.5 text-xs text-[#64748B]">
                Não é permitido ter dois produtos com o mesmo nome na loja.
              </p>
              <p id="product-name-error" class="mt-1.5 <?= isset($productErrors['name']) ? '' : 'hidden ' ?>text-sm text-[#B91C1C]"><?= e($productErrors['name'] ?? '') ?></p>
            </div>

            <!-- Field 2: Quantity with live traffic light preview -->
            <div>
              <div class="mb-1.5 flex items-center justify-between gap-2">
                <label for="product-quantity" class="block text-sm font-semibold text-[#0F172A]">
                  Quantidade em Estoque
                </label>
                <div id="quantity-status-preview" aria-live="polite" aria-atomic="true" class="flex items-center"></div>
              </div>
              <input id="product-quantity" name="quantity" type="number" min="0" step="1"
                     inputmode="numeric" required
                     value="<?= e($inputQuantity) ?>"
                     aria-describedby="product-quantity-error"<?= isset($productErrors['quantity']) ? ' aria-invalid="true"' : '' ?>
                     class="block min-h-11 h-12 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-base tabular-nums text-[#0F172A] placeholder:text-slate-400 transition-colors hover:border-slate-400 outline-none focus-visible:border-[#00ABE4] focus-visible:ring-2 focus-visible:ring-[#00ABE4] aria-invalid:border-[#DC2626]" />
              <p id="product-quantity-error" class="mt-1.5 <?= isset($productErrors['quantity']) ? '' : 'hidden ' ?>text-sm text-[#B91C1C]"><?= e($productErrors['quantity'] ?? '') ?></p>
            </div>

            <!-- Field 3: Category -->
            <div>
              <label for="product-category" class="mb-1.5 block text-sm font-semibold text-[#0F172A]">
                Categoria
              </label>
              <div class="relative">
                <select id="product-category" name="category_id" required
                        aria-describedby="product-category-error"<?= isset($productErrors['category_id']) ? ' aria-invalid="true"' : '' ?>
                        style="-webkit-appearance: none; appearance: none; background-image: none;"
                        class="block min-h-11 h-12 w-full appearance-none rounded-lg border border-slate-300 bg-white pl-3.5 pr-10 text-base text-[#0F172A] transition-colors hover:border-slate-400 outline-none focus-visible:border-[#00ABE4] focus-visible:ring-2 focus-visible:ring-[#00ABE4] aria-invalid:border-[#DC2626] cursor-pointer">
<?php foreach ($storeCategories as $cat):
    $catId = (int) $cat['id'];
?>
                  <option value="<?= $catId ?>"<?= $inputCategoryId === $catId ? ' selected' : '' ?>><?= e($cat['name']) ?></option>
<?php endforeach; ?>
                </select>
                <!-- Icon: chevron down -->
                <svg class="pointer-events-none absolute right-3 top-1/2 size-5 -translate-y-1/2 text-[#64748B]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6l6-6"/></svg>
              </div>
              <p id="product-category-error" class="mt-1.5 <?= isset($productErrors['category_id']) ? '' : 'hidden ' ?>text-sm text-[#B91C1C]"><?= e($productErrors['category_id'] ?? '') ?></p>
            </div>

            <!-- Action buttons -->
            <div class="mt-2 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
              <a href="products.php"
                 class="btn btn-outline min-h-11 h-auto rounded-lg border-slate-300 bg-white px-5 text-base font-medium text-[#0F172A] hover:border-slate-400 hover:bg-slate-50 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
                Cancelar
              </a>
              <button type="submit" id="product-submit"
                      class="btn btn-primary min-h-11 h-auto rounded-lg border-[#00ABE4] bg-[#00ABE4] px-5 text-base font-semibold text-[#0F172A] shadow-sm hover:border-[#0098CC] hover:bg-[#0098CC] disabled:cursor-wait disabled:border-[#00ABE4] disabled:bg-[#00ABE4] disabled:text-[#0F172A] disabled:opacity-80 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2 cursor-pointer">
                <span id="product-submit-spinner" class="loading loading-spinner loading-sm hidden" aria-hidden="true"></span>
                <span id="product-submit-label">Salvar Alterações</span>
              </button>
            </div>
          </form>
        </div>
      </section>
    </div>
  </main>

  <div id="toast-region"
       aria-live="polite" aria-atomic="true"
       class="pointer-events-none fixed inset-x-4 bottom-20 z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end lg:top-6 lg:bottom-auto"><?= render_flash_toasts($flashMessages) ?></div>

<?php
require __DIR__ . '/includes/partials/bottom-nav.php';
require __DIR__ . '/includes/partials/footer-scripts.php';
?>

  <script>
    (function () {
      var OTHER_PRODUCTS = <?= json_encode($otherProductNames, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

      var STATUS_PREVIEW_CONFIG = {
        out: {
          label: 'Zerado',
          srPrefix: 'Status: ',
          badgeClass: 'badge h-auto gap-1.5 rounded-md border-0 bg-[#FEE2E2] px-2.5 py-0.5 text-xs font-semibold text-[#B91C1C]',
          iconSvg: '<svg class="size-3.5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>'
        },
        low: {
          label: 'Baixo',
          srPrefix: 'Status: ',
          badgeClass: 'badge h-auto gap-1.5 rounded-md border-0 bg-[#FEF3C7] px-2.5 py-0.5 text-xs font-semibold text-[#92400E]',
          iconSvg: '<svg class="size-3.5 shrink-0 text-[#D97706]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1.67c.955 0 1.845.467 2.39 1.247l.105.16 8.114 13.548a2.914 2.914 0 0 1-2.307 4.363l-.195.008H3.882a2.914 2.914 0 0 1-2.582-4.2l.099-.185 8.11-13.538A2.91 2.91 0 0 1 12 1.67M12.01 15l-.127.007a1 1 0 0 0 0 1.986L12 17l.127-.007a1 1 0 0 0 0-1.986zM12 8a1 1 0 0 0-.993.883L11 9v4l.007.117a1 1 0 0 0 1.986 0L13 13V9l-.007-.117A1 1 0 0 0 12 8"/></svg>'
        },
        normal: {
          label: 'Normal',
          srPrefix: 'Status: ',
          badgeClass: 'badge h-auto gap-1.5 rounded-md border-0 bg-[#DCFCE7] px-2.5 py-0.5 text-xs font-semibold text-[#166534]',
          iconSvg: '<svg class="size-3.5 shrink-0 text-[#16A34A]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3.34a10 10 0 1 1-14.995 8.984L2 12l.005-.324A10 10 0 0 1 17 3.34m-1.293 5.953a1 1 0 0 0-1.32-.083l-.094.083L11 12.585l-1.293-1.292-.094-.083a1 1 0 0 0-1.403 1.403l.083.094 2 2 .094.083a1 1 0 0 0 1.226 0l.094-.083 4-4 .083-.094a1 1 0 0 0-.083-1.32"/></svg>'
        }
      };

      var BLOCKED_QUANTITY_KEYS = ['-', '+', 'e', 'E', '.', ','];

      var form = document.getElementById('product-edit-form');
      var nameInput = document.getElementById('product-name');
      var quantityInput = document.getElementById('product-quantity');
      var quantityPreview = document.getElementById('quantity-status-preview');
      var categorySelect = document.getElementById('product-category');
      var submitButton = document.getElementById('product-submit');
      var submitSpinner = document.getElementById('product-submit-spinner');
      var submitLabel = document.getElementById('product-submit-label');
      var feedback = document.getElementById('form-feedback');

      var isSubmitting = false;
      var nameDebounceTimer = null;
      var lastPreviewStatus = null;

      var ICON_ERROR = '<svg class="mt-0.5 size-5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>';

      function cleanSpaces(text) {
        return text.trim().replace(/\s+/g, ' ');
      }

      function normalizeName(text) {
        return cleanSpaces(text).toLowerCase().replace(/[—–]/g, '-');
      }

      var otherNormalized = OTHER_PRODUCTS.map(normalizeName);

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

      function isDuplicateName(raw) {
        return otherNormalized.indexOf(normalizeName(raw)) !== -1;
      }

      function validateName() {
        var raw = cleanSpaces(nameInput.value);
        if (!raw) return 'Informe o nome do produto.';
        if (raw.length > 150) return 'O nome do produto deve ter no máximo 150 caracteres.';
        if (isDuplicateName(raw)) return 'Já existe outro produto com este nome na sua loja.';
        return '';
      }

      function validateQuantity() {
        var raw = quantityInput.value.trim();
        if (raw === '') return 'A quantidade deve ser um número inteiro igual ou maior que zero.';
        var num = Number(raw);
        if (!Number.isFinite(num) || num < 0 || !Number.isInteger(num)) {
          return 'A quantidade deve ser um número inteiro igual ou maior que zero.';
        }
        return '';
      }

      function validateCategory() {
        return categorySelect.value ? '' : 'Selecione uma categoria.';
      }

      function clearFeedbackIfValid() {
        if (!isSubmitting && feedback.innerHTML && !validateName() && !validateQuantity() && !validateCategory()) {
          feedback.innerHTML = '';
        }
      }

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

      nameInput.addEventListener('blur', function () {
        if (nameDebounceTimer) window.clearTimeout(nameDebounceTimer);
        nameInput.value = cleanSpaces(nameInput.value);
        setFieldError(nameInput, 'product-name-error', validateName());
        clearFeedbackIfValid();
      });

      nameInput.addEventListener('input', function () {
        if (nameDebounceTimer) window.clearTimeout(nameDebounceTimer);
        if (nameInput.hasAttribute('aria-invalid') && !validateName()) {
          setFieldError(nameInput, 'product-name-error', '');
        }
        clearFeedbackIfValid();
        nameDebounceTimer = window.setTimeout(function () {
          var raw = cleanSpaces(nameInput.value);
          if (raw && isDuplicateName(raw)) {
            setFieldError(nameInput, 'product-name-error', validateName());
          } else if (nameInput.hasAttribute('aria-invalid')) {
            setFieldError(nameInput, 'product-name-error', validateName());
          }
          clearFeedbackIfValid();
        }, 250);
      });

      quantityInput.addEventListener('blur', function () {
        setFieldError(quantityInput, 'product-quantity-error', validateQuantity());
        clearFeedbackIfValid();
      });

      quantityInput.addEventListener('input', function () {
        updateQuantityPreview();
        if (quantityInput.hasAttribute('aria-invalid')) {
          setFieldError(quantityInput, 'product-quantity-error', validateQuantity());
        }
        clearFeedbackIfValid();
      });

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
          clearFeedbackIfValid();
        } else {
          setFieldError(quantityInput, 'product-quantity-error', 'A quantidade deve ser um número inteiro igual ou maior que zero.');
        }
      });

      quantityInput.addEventListener('wheel', function (event) {
        if (document.activeElement === quantityInput) {
          event.preventDefault();
          quantityInput.blur();
        }
      }, { passive: false });

      quantityInput.addEventListener('focus', function () {
        quantityInput.select();
      });

      categorySelect.addEventListener('change', function () {
        if (categorySelect.hasAttribute('aria-invalid') && !validateCategory()) {
          setFieldError(categorySelect, 'product-category-error', '');
        }
        clearFeedbackIfValid();
      });

      form.addEventListener('submit', function (event) {
        if (isSubmitting) {
          event.preventDefault();
          return;
        }
        if (nameDebounceTimer) window.clearTimeout(nameDebounceTimer);

        nameInput.value = cleanSpaces(nameInput.value);
        var nameError = validateName();
        var quantityError = validateQuantity();
        var categoryError = validateCategory();

        setFieldError(nameInput, 'product-name-error', nameError);
        setFieldError(quantityInput, 'product-quantity-error', quantityError);
        setFieldError(categorySelect, 'product-category-error', categoryError);

        var errors = [nameError, quantityError, categoryError].filter(Boolean);
        if (errors.length) {
          event.preventDefault();
          showErrorAlert(errors);
          if (nameError) nameInput.focus();
          else if (quantityError) quantityInput.focus();
          else categorySelect.focus();
          return;
        }

        isSubmitting = true;
        feedback.innerHTML = '';
        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');
        submitSpinner.classList.remove('hidden');
        submitLabel.textContent = 'Salvando...';
      });

      updateQuantityPreview();
    })();
  </script>
</body>
</html>
