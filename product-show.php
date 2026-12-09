<?php
/**
 * KLOP — CRUD de Produtos: Detalhes do Produto (todos os perfis autenticados).
 *
 * - Exibe todos os atributos: id, store_id (loja), category_id + nome_categoria,
 *   nome, quantidade, status_semaforo, criado_em e atualizado_em.
 * - Exibe o histórico recente de movimentações (LEFT JOIN users; "Usuário removido" se NULL).
 * - Ações Editar e Excluir visíveis apenas para owner e manager.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user              = require_auth();
$canManageProducts = user_can('create_product', $user);
$canViewCategories = user_can('manage_category', $user);

$productId = (int) ($_GET['id'] ?? 0);
if ($productId <= 0) {
    flash('error', 'Produto não encontrado.');
    redirect('products.php');
}

$prodStmt = db()->prepare(
    'SELECT p.id,
            p.store_id,
            p.category_id,
            c.name AS category_name,
            p.name,
            p.quantity,
            p.created_at,
            p.updated_at
       FROM products p
       INNER JOIN categories c
         ON c.id = p.category_id
        AND c.store_id = p.store_id
      WHERE p.id = :id
        AND p.store_id = :store_id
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

// Total movements count (for delete warning) + latest 20 movements
$countStmt = db()->prepare(
    'SELECT COUNT(*) FROM stock_movements WHERE product_id = :product_id AND store_id = :store_id'
);
$countStmt->execute([
    ':product_id' => $productId,
    ':store_id'   => $user['store_id'],
]);
$totalMovements = (int) $countStmt->fetchColumn();

$moveStmt = db()->prepare(
    'SELECT sm.id,
            sm.type,
            sm.quantity,
            sm.created_at,
            sm.user_id,
            u.name AS user_name
       FROM stock_movements sm
       LEFT JOIN users u
         ON u.id = sm.user_id
      WHERE sm.product_id = :product_id
        AND sm.store_id = :store_id
      ORDER BY sm.created_at DESC, sm.id DESC
      LIMIT 20'
);
$moveStmt->execute([
    ':product_id' => $productId,
    ':store_id'   => $user['store_id'],
]);
$movements = $moveStmt->fetchAll();

$productName  = (string) $product['name'];
$categoryName = (string) $product['category_name'];
$categoryId   = (int) $product['category_id'];
$quantity     = (int) $product['quantity'];
$createdAt    = date('d/m/Y \à\s H:i', strtotime((string) $product['created_at']));
$updatedAt    = date('d/m/Y \à\s H:i', strtotime((string) $product['updated_at']));

function render_product_status_badge(int $qty): string
{
    if ($qty <= 0) {
        return '<span class="badge h-auto shrink-0 whitespace-nowrap gap-1.5 rounded-md border-0 bg-[#FEE2E2] px-2.5 py-1 text-xs font-semibold text-[#B91C1C]">'
            . '<svg class="size-3.5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>'
            . 'Zerado</span>';
    }
    if ($qty <= 5) {
        return '<span class="badge h-auto shrink-0 whitespace-nowrap gap-1.5 rounded-md border-0 bg-[#FEF3C7] px-2.5 py-1 text-xs font-semibold text-[#92400E]">'
            . '<svg class="size-3.5 shrink-0 text-[#D97706]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1.67c.955 0 1.845.467 2.39 1.247l.105.16 8.114 13.548a2.914 2.914 0 0 1-2.307 4.363l-.195.008H3.882a2.914 2.914 0 0 1-2.582-4.2l.099-.185 8.11-13.538A2.91 2.91 0 0 1 12 1.67M12.01 15l-.127.007a1 1 0 0 0 0 1.986L12 17l.127-.007a1 1 0 0 0 0-1.986zM12 8a1 1 0 0 0-.993.883L11 9v4l.007.117a1 1 0 0 0 1.986 0L13 13V9l-.007-.117A1 1 0 0 0 12 8"/></svg>'
            . 'Estoque Baixo</span>';
    }

    return '<span class="badge h-auto shrink-0 whitespace-nowrap gap-1.5 rounded-md border-0 bg-[#DCFCE7] px-2.5 py-1 text-xs font-semibold text-[#166534]">'
        . '<svg class="size-3.5 shrink-0 text-[#16A34A]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3.34a10 10 0 1 1-14.995 8.984L2 12l.005-.324A10 10 0 0 1 17 3.34m-1.293 5.953a1 1 0 0 0-1.32-.083l-.094.083L11 12.585l-1.293-1.292-.094-.083a1 1 0 0 0-1.403 1.403l.083.094 2 2 .094.083a1 1 0 0 0 1.226 0l.094-.083 4-4 .083-.094a1 1 0 0 0-.083-1.32"/></svg>'
        . 'Estoque Normal</span>';
}

$activePage      = 'products';
$pageTitle       = $productName . ' — Detalhes do Produto';
$pageDescription = 'KLOP — Detalhes e histórico de movimentações de ' . $productName . '.';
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

      <!-- Page header -->
      <header class="mb-6 flex flex-col gap-4 md:flex-row md:items-start md:justify-between lg:mb-8">
        <div>
          <a href="products.php"
             class="mb-2 inline-flex min-h-11 items-center gap-1.5 rounded-lg text-sm font-medium text-[#475569] transition-colors hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">
            <svg class="size-4" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 6l-6 6l6 6"/></svg>
            Voltar para Estoque
          </a>
          <h1 class="text-2xl font-bold leading-tight tracking-tight text-[#0F172A]"><?= e($productName) ?></h1>
          <p class="mt-1 text-sm text-[#64748B]">Detalhes completos e histórico recente de movimentações</p>
        </div>

<?php if ($canManageProducts): ?>
        <div class="flex flex-col gap-3 sm:flex-row">
          <button type="button" id="open-delete-dialog"
                  class="btn btn-outline min-h-11 h-auto rounded-lg border-[#DC2626]/40 bg-white px-5 text-base font-medium text-[#B91C1C] hover:border-[#DC2626] hover:bg-[#FEE2E2] hover:text-[#B91C1C] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2 cursor-pointer">
            Excluir
          </button>
          <a href="product-edit.php?id=<?= $productId ?>"
             class="btn btn-primary min-h-11 h-auto rounded-lg border-[#00ABE4] bg-[#00ABE4] px-5 text-base font-semibold text-[#0F172A] shadow-sm hover:border-[#0098CC] hover:bg-[#0098CC] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
            Editar Produto
          </a>
        </div>
<?php endif; ?>
      </header>

      <div class="grid grid-cols-1 gap-4 lg:grid-cols-3 lg:gap-5">
        <!-- Product attributes card -->
        <section aria-labelledby="product-details-title"
                 class="card rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-1">
          <div class="card-body p-5 sm:p-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
              <h2 id="product-details-title" class="card-title text-lg font-bold text-[#0F172A]">Informações</h2>
              <?= render_product_status_badge($quantity) ?>
            </div>

            <dl class="divide-y divide-slate-200 text-sm">
              <div class="flex items-center justify-between gap-3 py-3">
                <dt class="text-[#64748B]">ID</dt>
                <dd class="font-semibold tabular-nums text-[#0F172A]">#<?= (int) $product['id'] ?></dd>
              </div>
              <div class="flex items-center justify-between gap-3 py-3">
                <dt class="text-[#64748B]">Loja</dt>
                <dd class="truncate font-semibold text-[#0F172A]" title="store_id: <?= (int) $product['store_id'] ?>">
                  <?= e($user['store_name']) ?> <span class="font-normal text-[#64748B]">(#<?= (int) $product['store_id'] ?>)</span>
                </dd>
              </div>
              <div class="flex items-center justify-between gap-3 py-3">
                <dt class="text-[#64748B]">Categoria</dt>
                <dd class="truncate font-semibold text-[#0F172A]">
<?php if ($canViewCategories): ?>
                  <a href="category-show.php?id=<?= $categoryId ?>"
                     class="underline decoration-[#00ABE4] decoration-2 underline-offset-4 hover:text-[#0098CC] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] rounded">
                    <?= e($categoryName) ?>
                  </a>
<?php else: ?>
                  <?= e($categoryName) ?>
<?php endif; ?>
                  <span class="font-normal text-[#64748B]">(#<?= $categoryId ?>)</span>
                </dd>
              </div>
              <div class="flex items-center justify-between gap-3 py-3">
                <dt class="text-[#64748B]">Nome</dt>
                <dd class="truncate text-right font-semibold text-[#0F172A]"><?= e($productName) ?></dd>
              </div>
              <div class="flex items-center justify-between gap-3 py-3">
                <dt class="text-[#64748B]">Quantidade atual</dt>
                <dd class="text-lg font-bold tabular-nums <?= $quantity === 0 ? 'text-[#B91C1C]' : 'text-[#0F172A]' ?>">
                  <?= $quantity ?> <span class="text-sm font-normal text-[#64748B]">un</span>
                </dd>
              </div>
              <div class="flex items-center justify-between gap-3 py-3">
                <dt class="text-[#64748B]">Criado em</dt>
                <dd class="font-medium tabular-nums text-[#0F172A]"><?= e($createdAt) ?></dd>
              </div>
              <div class="flex items-center justify-between gap-3 py-3">
                <dt class="text-[#64748B]">Atualizado em</dt>
                <dd class="font-medium tabular-nums text-[#0F172A]"><?= e($updatedAt) ?></dd>
              </div>
            </dl>
          </div>
        </section>

        <!-- Recent stock movements history -->
        <section aria-labelledby="movements-history-title"
                 class="card rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
          <div class="card-body p-5 sm:p-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
              <div>
                <h2 id="movements-history-title" class="card-title text-lg font-bold text-[#0F172A]">
                  Histórico de Movimentações
                </h2>
                <span class="text-xs font-medium text-[#64748B]">
                  <?= $totalMovements === 0
                      ? 'Nenhum registro ainda'
                      : 'Mostrando as últimas ' . count($movements) . ' de ' . $totalMovements . ' movimentações' ?>
                </span>
              </div>
              <a href="products.php"
                 class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-[#0F172A] underline decoration-[#00ABE4] decoration-2 underline-offset-4 hover:bg-slate-100 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">
                Movimentar no Estoque
              </a>
            </div>

<?php if (!$movements): ?>
            <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/50 px-5 py-8 text-center">
              <p class="text-sm font-medium text-[#334155]">Nenhuma movimentação registrada para este produto ainda.</p>
              <p class="mt-1 text-xs text-[#64748B]">As entradas (+) e saídas (-) feitas no balcão aparecerão aqui.</p>
            </div>
<?php else: ?>
            <ul class="divide-y divide-slate-200">
<?php foreach ($movements as $move):
    $isEntry   = (string) $move['type'] === 'in';
    $moveQty   = (int) $move['quantity'];
    $moveDate  = date('d/m/Y \à\s H:i', strtotime((string) $move['created_at']));
    $author    = $move['user_id'] !== null && $move['user_name'] !== null
        ? (string) $move['user_name']
        : null;
?>
              <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                <div class="flex min-w-0 items-center gap-3">
<?php if ($isEntry): ?>
                  <span class="badge h-auto rounded-md border-0 bg-[#DCFCE7] px-2.5 py-1 text-xs font-semibold text-[#166534]">
                    Entrada +<?= $moveQty ?>
                  </span>
<?php else: ?>
                  <span class="badge h-auto rounded-md border-0 bg-[#FEF3C7] px-2.5 py-1 text-xs font-semibold text-[#92400E]">
                    Saída -<?= $moveQty ?>
                  </span>
<?php endif; ?>
                  <div class="min-w-0">
                    <p class="truncate text-sm font-medium <?= $author === null ? 'italic text-[#64748B]' : 'text-[#0F172A]' ?>">
                      <?= $author !== null ? e($author) : 'Usuário removido' ?>
                    </p>
                  </div>
                </div>
                <span class="shrink-0 text-xs font-medium tabular-nums text-[#64748B]"><?= e($moveDate) ?></span>
              </li>
<?php endforeach; ?>
            </ul>
<?php endif; ?>
          </div>
        </section>
      </div>
    </div>
  </main>

<?php if ($canManageProducts): ?>
  <!-- Accessible delete confirmation modal -->
  <dialog id="delete-product-dialog"
          aria-labelledby="delete-product-title"
          class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-slate-200 bg-white p-0 text-[#0F172A] shadow-xl backdrop:bg-slate-900/40">
    <div class="p-6">
      <h2 id="delete-product-title" class="text-lg font-bold text-[#0F172A]">Excluir produto</h2>
      <p class="mt-2 text-sm text-[#64748B]">
        Tem certeza que deseja excluir <strong class="font-semibold text-[#0F172A]"><?= e($productName) ?></strong>? Esta ação não pode ser desfeita.
      </p>
<?php if ($totalMovements > 0): ?>
      <p class="mt-3 rounded-lg border border-[#D97706]/30 bg-[#FEF3C7] px-3.5 py-2.5 text-xs font-medium text-[#92400E]">
        Atenção: este produto possui <?= $totalMovements ?> <?= $totalMovements === 1 ? 'movimentação registrada' : 'movimentações registradas' ?> no histórico, que também serão removidas.
      </p>
<?php endif; ?>

      <form action="products.php" method="post" class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete" />
        <input type="hidden" name="product_id" value="<?= $productId ?>" />

        <button type="button" id="cancel-delete-dialog"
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
<?php endif; ?>

  <div id="toast-region"
       aria-live="polite" aria-atomic="true"
       class="pointer-events-none fixed inset-x-4 bottom-20 z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end lg:top-6 lg:bottom-auto"><?= render_flash_toasts($flashMessages) ?></div>

<?php
require __DIR__ . '/includes/partials/bottom-nav.php';
require __DIR__ . '/includes/partials/footer-scripts.php';
?>

<?php if ($canManageProducts): ?>
  <script>
    (function () {
      var openBtn = document.getElementById('open-delete-dialog');
      var dialog = document.getElementById('delete-product-dialog');
      var cancelBtn = document.getElementById('cancel-delete-dialog');
      if (!openBtn || !dialog || !cancelBtn) return;

      openBtn.addEventListener('click', function () {
        dialog.showModal();
      });
      cancelBtn.addEventListener('click', function () {
        dialog.close();
      });
      dialog.addEventListener('click', function (event) {
        if (event.target === dialog) dialog.close();
      });
      dialog.addEventListener('close', function () {
        openBtn.focus();
      });
    })();
  </script>
<?php endif; ?>
</body>
</html>
