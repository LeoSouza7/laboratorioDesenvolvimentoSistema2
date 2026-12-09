<?php
/**
 * KLOP — CRUD de Categorias: Listagem e Exclusão (owner / manager).
 *
 * - Lista as categorias da loja (`store_id` da sessão) com contagem de produtos vinculados.
 * - Clicar em um item abre os detalhes (`category-show.php?id=...`).
 * - Botão "Nova Categoria" no alto à direita (`category-create.php`).
 * - No final à direita de cada linha: apenas ícones de Editar e Deletar (acessíveis).
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user = require_role(['owner', 'manager']);

// Handle category deletion (POST + CSRF + PRG)
if (is_post()) {
    if (!verify_csrf()) {
        flash('error', 'Sessão do formulário expirada. Tente novamente.');
        redirect('categories-index.php');
    }

    $action     = (string) ($_POST['action'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0);

    if ($action === 'delete' && $categoryId > 0) {
        $targetStmt = db()->prepare(
            'SELECT c.id, c.name, COUNT(p.id) AS product_count
               FROM categories c
               LEFT JOIN products p
                 ON p.category_id = c.id
                AND p.store_id = c.store_id
              WHERE c.id = :id
                AND c.store_id = :store_id
              GROUP BY c.id, c.name
              LIMIT 1'
        );
        $targetStmt->execute([
            ':id'       => $categoryId,
            ':store_id' => $user['store_id'],
        ]);
        $target = $targetStmt->fetch();

        if ($target === false) {
            flash('error', 'Categoria não encontrada nesta loja.');
            redirect('categories-index.php');
        }

        $linkedCount = (int) $target['product_count'];
        $targetName  = (string) $target['name'];

        if ($linkedCount > 0) {
            $unit = $linkedCount === 1 ? 'produto vinculado' : 'produtos vinculados';
            flash(
                'error',
                'Não é possível excluir a categoria "' . $targetName . '" pois ela possui ' . $linkedCount . ' ' . $unit . '.'
            );
            redirect('categories-index.php');
        }

        try {
            db()->prepare(
                'DELETE FROM categories WHERE id = :id AND store_id = :store_id LIMIT 1'
            )->execute([
                ':id'       => $categoryId,
                ':store_id' => $user['store_id'],
            ]);

            flash('success', 'Categoria "' . $targetName . '" excluída com sucesso!');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                flash(
                    'error',
                    'Não é possível excluir a categoria "' . $targetName . '" pois existem produtos vinculados a ela.'
                );
            } else {
                error_log('[KLOP] Failed to delete category: ' . $exception->getMessage());
                flash('error', 'Não foi possível excluir a categoria. Tente novamente.');
            }
        }
    }

    redirect('categories-index.php');
}

// Fetch categories of the logged-in store with linked product counts
$stmt = db()->prepare(
    'SELECT c.id,
            c.store_id,
            c.name,
            c.created_at,
            COUNT(p.id) AS product_count
       FROM categories c
       LEFT JOIN products p
         ON p.category_id = c.id
        AND p.store_id = c.store_id
      WHERE c.store_id = :store_id
      GROUP BY c.id, c.store_id, c.name, c.created_at
      ORDER BY c.name ASC'
);
$stmt->execute([':store_id' => $user['store_id']]);
$categories = $stmt->fetchAll();

$activePage      = 'categories';
$pageTitle       = 'Categorias';
$pageDescription = 'KLOP — Cadastro e gerenciamento de categorias de produtos da loja.';
$flashMessages   = get_flash_messages();

require __DIR__ . '/includes/partials/head.php';
require __DIR__ . '/includes/partials/app-nav.php';
?>
  <!-- ===================================================== -->
  <!-- MAIN CONTENT                                          -->
  <!-- ===================================================== -->
  <main id="main-content" tabindex="-1"
        class="outline-none lg:ml-[240px] px-4 pt-6 pb-28 sm:px-6 lg:px-10 lg:pt-10 lg:pb-10">
    <div class="mx-auto max-w-6xl">

      <!-- Page header with "Nova Categoria" button on the top-right -->
      <header class="mb-6 flex flex-col gap-4 md:flex-row md:items-start md:justify-between lg:mb-8">
        <div>
          <h1 class="text-2xl font-bold leading-tight tracking-tight text-[#0F172A]">Categorias</h1>
          <p class="mt-1 text-sm text-[#64748B]">Clique em uma categoria para ver detalhes e produtos vinculados</p>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row">
          <a href="category-create.php"
             class="btn btn-primary min-h-11 h-auto rounded-lg border-[#00ABE4] bg-[#00ABE4] px-5 text-base font-semibold text-[#0F172A] shadow-sm hover:border-[#0098CC] hover:bg-[#0098CC] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
            <span aria-hidden="true" class="text-lg leading-none">+</span>
            Nova Categoria
          </a>
        </div>
      </header>

      <!-- Categories list card -->
      <section aria-labelledby="categories-list-title"
               class="card overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 bg-slate-50/60 px-5 py-3.5 sm:px-6">
          <h2 id="categories-list-title" class="text-sm font-semibold text-[#334155]">
            Categorias cadastradas (<?= count($categories) ?>)
          </h2>
          <span class="text-xs font-medium text-[#64748B]">Ações</span>
        </div>

<?php if (!$categories): ?>
        <div class="px-5 py-10 text-center sm:px-6">
          <p class="text-base font-semibold text-[#0F172A]">Nenhuma categoria cadastrada ainda.</p>
          <p class="mt-1 text-sm text-[#64748B]">Crie a primeira categoria para organizar os produtos da sua loja.</p>
          <div class="mt-5">
            <a href="category-create.php"
               class="btn btn-primary min-h-11 h-auto rounded-lg border-[#00ABE4] bg-[#00ABE4] px-5 text-base font-semibold text-[#0F172A] shadow-sm hover:border-[#0098CC] hover:bg-[#0098CC] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
              <span aria-hidden="true" class="text-lg leading-none">+</span>
              Nova Categoria
            </a>
          </div>
        </div>
<?php else: ?>
        <ul id="categories-list" class="divide-y divide-slate-200">
<?php foreach ($categories as $cat):
    $catId        = (int) $cat['id'];
    $catName      = (string) $cat['name'];
    $productCount = (int) $cat['product_count'];
    $hasProducts  = $productCount > 0;
    $createdAt    = date('d/m/Y', strtotime((string) $cat['created_at']));
    $countLabel   = $productCount . ' ' . ($productCount === 1 ? 'produto' : 'produtos');
?>
          <li class="flex items-center justify-between gap-2 px-4 py-3 transition-colors hover:bg-slate-50/70 sm:px-6">
            <!-- Clickable item area -> Category details -->
            <a href="category-show.php?id=<?= $catId ?>"
               class="group flex min-h-11 min-w-0 flex-1 items-center justify-between gap-3 rounded-lg pr-2 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">
              <div class="min-w-0">
                <p class="truncate text-base font-semibold text-[#0F172A] group-hover:text-[#0098CC] transition-colors">
                  <?= e($catName) ?>
                </p>
                <div class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-[#64748B]">
                  <span class="tabular-nums"><?= e($countLabel) ?></span>
                  <span aria-hidden="true">•</span>
                  <span>Criada em <?= e($createdAt) ?></span>
                </div>
              </div>
              <span class="hidden sm:inline-flex shrink-0 items-center rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium tabular-nums text-[#334155]">
                <?= e($countLabel) ?>
              </span>
            </a>

            <!-- Right-aligned icon-only actions (Edit + Delete) -->
            <div class="flex shrink-0 items-center gap-1">
              <a href="category-edit.php?id=<?= $catId ?>"
                 aria-label="Editar categoria <?= e($catName) ?>"
                 title="Editar categoria"
                 class="inline-flex size-11 min-h-11 min-w-11 items-center justify-center rounded-lg text-[#334155] transition-colors hover:bg-slate-100 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">
                <!-- Icon: pencil -->
                <svg class="size-5" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4l10.5 -10.5a2.828 2.828 0 1 0 -4 -4l-10.5 10.5v4"/><path d="M13.5 6.5l4 4"/></svg>
              </a>

<?php if ($hasProducts): ?>
              <button type="button"
                      data-protected-delete
                      data-category-name="<?= e($catName) ?>"
                      data-product-count="<?= $productCount ?>"
                      aria-disabled="true"
                      aria-label="Excluir categoria <?= e($catName) ?> (protegida: possui <?= e($countLabel) ?>)"
                      title="Não é possível excluir: possui <?= e($countLabel) ?>"
                      class="inline-flex size-11 min-h-11 min-w-11 items-center justify-center rounded-lg text-[#B91C1C] opacity-40 transition-colors hover:bg-slate-100 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-not-allowed">
                <!-- Icon: trash -->
                <svg class="size-5" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7l16 0"/><path d="M10 11l0 6"/><path d="M14 11l0 6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12"/><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3"/></svg>
              </button>
<?php else: ?>
              <button type="button"
                      data-delete-trigger
                      data-category-id="<?= $catId ?>"
                      data-category-name="<?= e($catName) ?>"
                      aria-label="Excluir categoria <?= e($catName) ?>"
                      title="Excluir categoria"
                      class="inline-flex size-11 min-h-11 min-w-11 items-center justify-center rounded-lg text-[#B91C1C] transition-colors hover:bg-[#FEE2E2] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">
                <!-- Icon: trash -->
                <svg class="size-5" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7l16 0"/><path d="M10 11l0 6"/><path d="M14 11l0 6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12"/><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3"/></svg>
              </button>
<?php endif; ?>
            </div>
          </li>
<?php endforeach; ?>
        </ul>

        <div class="border-t border-slate-100 bg-slate-50/40 px-5 py-3 text-xs text-[#64748B] sm:px-6">
          Categorias com produtos vinculados não podem ser excluídas.
        </div>
<?php endif; ?>
      </section>
    </div>
  </main>

  <!-- Accessible confirmation modal for deleting a category -->
  <dialog id="delete-category-dialog"
          aria-labelledby="delete-dialog-title"
          class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-slate-200 bg-white p-0 text-[#0F172A] shadow-xl backdrop:bg-slate-900/40">
    <div class="p-6">
      <h2 id="delete-dialog-title" class="text-lg font-bold text-[#0F172A]">Excluir categoria</h2>
      <p class="mt-2 text-sm text-[#64748B]">
        Tem certeza que deseja excluir a categoria <strong id="delete-dialog-name" class="font-semibold text-[#0F172A]"></strong>? Esta ação não pode ser desfeita.
      </p>

      <form id="delete-category-form" action="categories-index.php" method="post" class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete" />
        <input type="hidden" name="category_id" id="delete-dialog-id" value="" />

        <button type="button" id="delete-dialog-cancel"
                class="btn btn-outline min-h-11 h-auto rounded-lg border-slate-300 bg-white px-5 text-base font-medium text-[#0F172A] hover:border-slate-400 hover:bg-slate-50 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2 cursor-pointer">
          Cancelar
        </button>
        <button type="submit"
                class="btn min-h-11 h-auto rounded-lg border-[#DC2626] bg-[#DC2626] px-5 text-base font-semibold text-white shadow-sm hover:border-[#B91C1C] hover:bg-[#B91C1C] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2 cursor-pointer">
          Confirmar exclusão
        </button>
      </form>
    </div>
  </dialog>

  <!-- Toast feedback region (top-right on desktop, above bottom bar on mobile) -->
  <div id="toast-region"
       aria-live="polite" aria-atomic="true"
       class="pointer-events-none fixed inset-x-4 bottom-20 z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end lg:top-6 lg:bottom-auto"><?= render_flash_toasts($flashMessages) ?></div>

<?php
require __DIR__ . '/includes/partials/bottom-nav.php';
require __DIR__ . '/includes/partials/footer-scripts.php';
?>

  <script>
    // Categories list: protected category feedback + accessible delete confirmation modal
    (function () {
      var list = document.getElementById('categories-list');
      var dialog = document.getElementById('delete-category-dialog');
      var dialogName = document.getElementById('delete-dialog-name');
      var dialogId = document.getElementById('delete-dialog-id');
      var dialogCancel = document.getElementById('delete-dialog-cancel');
      var toastRegion = document.getElementById('toast-region');
      var toastTimer = null;
      var lastTrigger = null;

      var ICON_ERROR = '<svg class="mt-0.5 size-5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>';

      function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
      }

      function showErrorToast(message) {
        if (toastTimer) window.clearTimeout(toastTimer);
        toastRegion.innerHTML =
          '<div class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border border-[#DC2626]/30 bg-[#FEE2E2] px-4 py-3 text-[#B91C1C] shadow-lg">' +
            ICON_ERROR +
            '<p class="text-sm font-semibold">' + escapeHtml(message) + '</p>' +
          '</div>';
        toastTimer = window.setTimeout(function () {
          toastRegion.innerHTML = '';
        }, 3500);
      }

      if (list) {
        list.addEventListener('click', function (event) {
          var protectedBtn = event.target.closest('button[data-protected-delete]');
          if (protectedBtn) {
            var name = protectedBtn.getAttribute('data-category-name') || '';
            var count = Number(protectedBtn.getAttribute('data-product-count') || 0);
            var unit = count === 1 ? 'produto vinculado' : 'produtos vinculados';
            showErrorToast('Não é possível excluir "' + name + '": possui ' + count + ' ' + unit + '.');
            return;
          }

          var deleteBtn = event.target.closest('button[data-delete-trigger]');
          if (!deleteBtn || !dialog) return;

          lastTrigger = deleteBtn;
          dialogId.value = deleteBtn.getAttribute('data-category-id') || '';
          dialogName.textContent = deleteBtn.getAttribute('data-category-name') || '';
          dialog.showModal();
        });
      }

      if (dialog && dialogCancel) {
        dialogCancel.addEventListener('click', function () {
          dialog.close();
        });
        dialog.addEventListener('click', function (event) {
          if (event.target === dialog) {
            dialog.close();
          }
        });
        dialog.addEventListener('close', function () {
          if (lastTrigger) {
            lastTrigger.focus();
            lastTrigger = null;
          }
        });
      }
    })();
  </script>
</body>
</html>
