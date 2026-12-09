<?php
/**
 * KLOP — CRUD de Categorias: Edição de Categoria (owner / manager).
 * Mantém isolamento por `store_id`, normaliza espaços, valida unicidade (excluindo o próprio `id`)
 * e aplica CSRF + padrão PRG.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user       = require_role(['owner', 'manager']);
$categoryId = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);

if ($categoryId <= 0) {
    flash('error', 'Categoria não encontrada.');
    redirect('categories-index.php');
}

$catStmt = db()->prepare(
    'SELECT id, store_id, name
       FROM categories
      WHERE id = :id AND store_id = :store_id
      LIMIT 1'
);
$catStmt->execute([
    ':id'       => $categoryId,
    ':store_id' => $user['store_id'],
]);
$category = $catStmt->fetch();

if ($category === false) {
    flash('error', 'Categoria não encontrada nesta loja.');
    redirect('categories-index.php');
}

function normalize_edit_category_name(string $raw): string
{
    return preg_replace('/\s+/u', ' ', trim($raw)) ?? '';
}

if (is_post()) {
    $newName = normalize_edit_category_name((string) ($_POST['name'] ?? ''));

    if (!verify_csrf()) {
        flash_set('category_edit_old', $newName);
        flash_set('category_edit_error', 'Sessão do formulário expirada. Tente salvar novamente.');
        redirect('category-edit.php?id=' . $categoryId);
    }

    $error = '';
    if ($newName === '') {
        $error = 'Informe o nome da categoria.';
    } elseif (mb_strlen($newName, 'UTF-8') > 80) {
        $error = 'O nome da categoria deve ter no máximo 80 caracteres.';
    } else {
        $dupStmt = db()->prepare(
            'SELECT id
               FROM categories
              WHERE store_id = :store_id
                AND name = :name
                AND id <> :id
              LIMIT 1'
        );
        $dupStmt->execute([
            ':store_id' => $user['store_id'],
            ':name'     => $newName,
            ':id'       => $categoryId,
        ]);
        if ($dupStmt->fetchColumn() !== false) {
            $error = 'Já existe outra categoria com este nome na sua loja.';
        }
    }

    if ($error !== '') {
        flash_set('category_edit_old', $newName);
        flash_set('category_edit_error', $error);
        redirect('category-edit.php?id=' . $categoryId);
    }

    try {
        db()->prepare(
            'UPDATE categories
                SET name = :name
              WHERE id = :id AND store_id = :store_id
              LIMIT 1'
        )->execute([
            ':name'     => $newName,
            ':id'       => $categoryId,
            ':store_id' => $user['store_id'],
        ]);

        flash('success', 'Categoria atualizada com sucesso!');
        redirect('categories-index.php');
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            flash_set('category_edit_old', $newName);
            flash_set('category_edit_error', 'Já existe outra categoria com este nome na sua loja.');
            redirect('category-edit.php?id=' . $categoryId);
        }

        error_log('[KLOP] Failed to update category: ' . $exception->getMessage());
        flash_set('category_edit_old', $newName);
        flash_set('category_edit_error', 'Não foi possível atualizar a categoria. Tente novamente.');
        redirect('category-edit.php?id=' . $categoryId);
    }
}

$otherStmt = db()->prepare(
    'SELECT name FROM categories WHERE store_id = :store_id AND id <> :id ORDER BY name ASC'
);
$otherStmt->execute([
    ':store_id' => $user['store_id'],
    ':id'       => $categoryId,
]);
$otherCategoryNames = array_map(
    static fn (array $row): string => (string) $row['name'],
    $otherStmt->fetchAll()
);

$oldName         = flash_get('category_edit_old', null);
$inputValue      = is_string($oldName) ? $oldName : (string) $category['name'];
$formError       = (string) flash_get('category_edit_error', '');
$activePage      = 'categories';
$pageTitle       = 'Editar Categoria';
$pageDescription = 'KLOP — Edite o nome da categoria de produtos da sua loja.';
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
        <a href="categories-index.php"
           class="mb-2 inline-flex min-h-11 items-center gap-1.5 rounded-lg text-sm font-medium text-[#475569] transition-colors hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">
          <svg class="size-4" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 6l-6 6l6 6"/></svg>
          Voltar para Categorias
        </a>
        <h1 class="text-2xl font-bold leading-tight tracking-tight text-[#0F172A]">Editar Categoria</h1>
        <p class="mt-1 text-sm text-[#64748B]">Atualize o nome da categoria <strong class="font-semibold text-[#0F172A]"><?= e($category['name']) ?></strong></p>
      </header>

      <!-- Centered form card -->
      <section aria-labelledby="category-edit-title"
               class="card rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="card-body p-5 sm:p-6">
          <h2 id="category-edit-title" class="sr-only">Editar dados da categoria</h2>

          <div id="form-feedback" aria-live="polite" aria-atomic="true" class="empty:hidden mb-5"><?php if ($formError !== ''): ?>
            <div class="flex items-start gap-3 rounded-lg border border-[#DC2626]/30 bg-[#FEE2E2] px-4 py-3 text-sm font-medium text-[#B91C1C]">
              <svg class="mt-0.5 size-5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>
              <p><?= e($formError) ?></p>
            </div>
<?php endif; ?></div>

          <form id="category-edit-form" action="category-edit.php?id=<?= $categoryId ?>" method="post" novalidate class="flex flex-col gap-5">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $categoryId ?>" />

            <div>
              <label for="category-name" class="mb-1.5 block text-sm font-semibold text-[#0F172A]">
                Nome da Categoria
              </label>
              <input id="category-name" name="name" type="text" maxlength="80" required
                     autocomplete="off" autofocus
                     value="<?= e($inputValue) ?>"
                     aria-describedby="category-name-help category-name-error"<?= $formError !== '' ? ' aria-invalid="true"' : '' ?>
                     class="block min-h-11 h-12 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-base text-[#0F172A] placeholder:text-slate-400 transition-colors hover:border-slate-400 outline-none focus-visible:border-[#00ABE4] focus-visible:ring-2 focus-visible:ring-[#00ABE4] aria-invalid:border-[#DC2626]" />
              <p id="category-name-help" class="mt-1.5 text-xs text-[#64748B]">
                Todos os produtos vinculados passam a exibir o novo nome automaticamente.
              </p>
              <p id="category-name-error" class="mt-1.5 <?= $formError !== '' ? '' : 'hidden ' ?>text-sm text-[#B91C1C]"><?= e($formError) ?></p>
            </div>

            <div class="mt-2 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
              <a href="categories-index.php"
                 class="btn btn-outline min-h-11 h-auto rounded-lg border-slate-300 bg-white px-5 text-base font-medium text-[#0F172A] hover:border-slate-400 hover:bg-slate-50 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
                Cancelar
              </a>
              <button type="submit" id="category-submit"
                      class="btn btn-primary min-h-11 h-auto rounded-lg border-[#00ABE4] bg-[#00ABE4] px-5 text-base font-semibold text-[#0F172A] shadow-sm hover:border-[#0098CC] hover:bg-[#0098CC] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2 cursor-pointer">
                Salvar Alterações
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
      var OTHER_CATEGORIES = <?= json_encode($otherCategoryNames, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
      var form = document.getElementById('category-edit-form');
      var input = document.getElementById('category-name');
      var errorEl = document.getElementById('category-name-error');
      var feedback = document.getElementById('form-feedback');
      var debounceTimer = null;

      function clean(text) {
        return text.trim().replace(/\s+/g, ' ');
      }

      var otherLower = OTHER_CATEGORIES.map(function (item) { return clean(item).toLowerCase(); });

      function validate() {
        var value = clean(input.value);
        if (!value) return 'Informe o nome da categoria.';
        if (value.length > 80) return 'O nome da categoria deve ter no máximo 80 caracteres.';
        if (otherLower.indexOf(value.toLowerCase()) !== -1) {
          return 'Já existe outra categoria com este nome na sua loja.';
        }
        return '';
      }

      function setError(message) {
        if (message) {
          input.setAttribute('aria-invalid', 'true');
          errorEl.textContent = message;
          errorEl.classList.remove('hidden');
        } else {
          input.removeAttribute('aria-invalid');
          errorEl.textContent = '';
          errorEl.classList.add('hidden');
          feedback.innerHTML = '';
        }
      }

      input.addEventListener('blur', function () {
        if (debounceTimer) window.clearTimeout(debounceTimer);
        input.value = clean(input.value);
        setError(validate());
      });

      input.addEventListener('input', function () {
        if (debounceTimer) window.clearTimeout(debounceTimer);
        if (input.hasAttribute('aria-invalid') && !validate()) {
          setError('');
        }
        debounceTimer = window.setTimeout(function () {
          var val = clean(input.value);
          if (val && otherLower.indexOf(val.toLowerCase()) !== -1) {
            setError('Já existe outra categoria com este nome na sua loja.');
          }
        }, 250);
      });

      form.addEventListener('submit', function (event) {
        if (debounceTimer) window.clearTimeout(debounceTimer);
        input.value = clean(input.value);
        var err = validate();
        if (err) {
          event.preventDefault();
          setError(err);
          input.focus();
        }
      });
    })();
  </script>
</body>
</html>
