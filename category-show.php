<?php
/**
 * KLOP — CRUD de Categorias: Detalhes da Categoria (owner / manager).
 * Exibe os atributos da categoria (`id`, `store_id`, `nome`, `quantidade_produtos_vinculados`, `criado_em`)
 * e a lista de produtos vinculados na loja.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$user       = require_role(['owner', 'manager']);
$categoryId = (int) ($_GET['id'] ?? 0);

if ($categoryId <= 0) {
    flash('error', 'Categoria não encontrada.');
    redirect('categories-index.php');
}

$catStmt = db()->prepare(
    'SELECT c.id,
            c.store_id,
            c.name,
            c.created_at,
            COUNT(p.id) AS product_count
       FROM categories c
       LEFT JOIN products p
         ON p.category_id = c.id
        AND p.store_id = c.store_id
      WHERE c.id = :id
        AND c.store_id = :store_id
      GROUP BY c.id, c.store_id, c.name, c.created_at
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

$prodStmt = db()->prepare(
    'SELECT id, name, quantity, updated_at
       FROM products
      WHERE category_id = :category_id
        AND store_id = :store_id
      ORDER BY name ASC'
);
$prodStmt->execute([
    ':category_id' => $categoryId,
    ':store_id'    => $user['store_id'],
]);
$linkedProducts = $prodStmt->fetchAll();

$catName      = (string) $category['name'];
$productCount = (int) $category['product_count'];
$createdAt    = date('d/m/Y \à\s H:i', strtotime((string) $category['created_at']));

function render_stock_badge(int $quantity): string
{
    if ($quantity <= 0) {
        return '<span class="badge h-auto gap-1.5 rounded-md border-0 bg-[#FEE2E2] px-2.5 py-1 text-xs font-semibold text-[#B91C1C]">'
            . '<svg class="size-3.5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>'
            . 'Zerado</span>';
    }
    if ($quantity <= 5) {
        return '<span class="badge h-auto gap-1.5 rounded-md border-0 bg-[#FEF3C7] px-2.5 py-1 text-xs font-semibold text-[#92400E]">'
            . '<svg class="size-3.5 shrink-0 text-[#D97706]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1.67c.955 0 1.845.467 2.39 1.247l.105.16 8.114 13.548a2.914 2.914 0 0 1-2.307 4.363l-.195.008H3.882a2.914 2.914 0 0 1-2.582-4.2l.099-.185 8.11-13.538A2.91 2.91 0 0 1 12 1.67M12.01 15l-.127.007a1 1 0 0 0 0 1.986L12 17l.127-.007a1 1 0 0 0 0-1.986zM12 8a1 1 0 0 0-.993.883L11 9v4l.007.117a1 1 0 0 0 1.986 0L13 13V9l-.007-.117A1 1 0 0 0 12 8"/></svg>'
            . 'Baixo</span>';
    }

    return '<span class="badge h-auto gap-1.5 rounded-md border-0 bg-[#DCFCE7] px-2.5 py-1 text-xs font-semibold text-[#166534]">'
        . '<svg class="size-3.5 shrink-0 text-[#16A34A]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3.34a10 10 0 1 1-14.995 8.984L2 12l.005-.324A10 10 0 0 1 17 3.34m-1.293 5.953a1 1 0 0 0-1.32-.083l-.094.083L11 12.585l-1.293-1.292-.094-.083a1 1 0 0 0-1.403 1.403l.083.094 2 2 .094.083a1 1 0 0 0 1.226 0l.094-.083 4-4 .083-.094a1 1 0 0 0-.083-1.32"/></svg>'
        . 'Normal</span>';
}

$activePage      = 'categories';
$pageTitle       = $catName . ' — Detalhes da Categoria';
$pageDescription = 'KLOP — Detalhes e produtos vinculados da categoria ' . $catName . '.';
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
          <a href="categories-index.php"
             class="mb-2 inline-flex min-h-11 items-center gap-1.5 rounded-lg text-sm font-medium text-[#475569] transition-colors hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">
            <svg class="size-4" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 6l-6 6l6 6"/></svg>
            Voltar para Categorias
          </a>
          <h1 class="text-2xl font-bold leading-tight tracking-tight text-[#0F172A]"><?= e($catName) ?></h1>
          <p class="mt-1 text-sm text-[#64748B]">Detalhes da categoria e produtos vinculados na loja</p>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row">
          <a href="category-edit.php?id=<?= (int) $category['id'] ?>"
             class="btn btn-primary min-h-11 h-auto rounded-lg border-[#00ABE4] bg-[#00ABE4] px-5 text-base font-semibold text-[#0F172A] shadow-sm hover:border-[#0098CC] hover:bg-[#0098CC] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2">
            Editar Categoria
          </a>
        </div>
      </header>

      <div class="grid grid-cols-1 gap-4 lg:grid-cols-3 lg:gap-5">
        <!-- Category attributes card -->
        <section aria-labelledby="category-details-title"
                 class="card rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-1">
          <div class="card-body p-5 sm:p-6">
            <h2 id="category-details-title" class="card-title mb-4 text-lg font-bold text-[#0F172A]">Informações</h2>

            <dl class="divide-y divide-slate-200 text-sm">
              <div class="flex items-center justify-between gap-3 py-3">
                <dt class="text-[#64748B]">ID</dt>
                <dd class="font-semibold tabular-nums text-[#0F172A]">#<?= (int) $category['id'] ?></dd>
              </div>
              <div class="flex items-center justify-between gap-3 py-3">
                <dt class="text-[#64748B]">Loja</dt>
                <dd class="truncate font-semibold text-[#0F172A]" title="store_id: <?= (int) $category['store_id'] ?>">
                  <?= e($user['store_name']) ?> <span class="font-normal text-[#64748B]">(#<?= (int) $category['store_id'] ?>)</span>
                </dd>
              </div>
              <div class="flex items-center justify-between gap-3 py-3">
                <dt class="text-[#64748B]">Nome</dt>
                <dd class="truncate font-semibold text-[#0F172A]"><?= e($catName) ?></dd>
              </div>
              <div class="flex items-center justify-between gap-3 py-3">
                <dt class="text-[#64748B]">Produtos vinculados</dt>
                <dd class="font-bold tabular-nums text-[#0F172A]"><?= $productCount ?></dd>
              </div>
              <div class="flex items-center justify-between gap-3 py-3">
                <dt class="text-[#64748B]">Criado em</dt>
                <dd class="font-medium tabular-nums text-[#0F172A]"><?= e($createdAt) ?></dd>
              </div>
            </dl>

<?php if ($productCount === 0): ?>
            <div class="mt-5 border-t border-slate-100 pt-4">
              <form action="categories-index.php" method="post" onsubmit="return confirm('Tem certeza que deseja excluir esta categoria?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete" />
                <input type="hidden" name="category_id" value="<?= (int) $category['id'] ?>" />
                <button type="submit"
                        class="btn btn-outline min-h-11 h-auto w-full rounded-lg border-[#DC2626]/40 bg-white px-4 text-sm font-semibold text-[#B91C1C] hover:border-[#DC2626] hover:bg-[#FEE2E2] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">
                  Excluir Categoria
                </button>
              </form>
            </div>
<?php else: ?>
            <p class="mt-5 border-t border-slate-100 pt-4 text-xs text-[#64748B]">
              Esta categoria possui <?= $productCount ?> <?= $productCount === 1 ? 'produto vinculado' : 'produtos vinculados' ?> e está protegida contra exclusão.
            </p>
<?php endif; ?>
          </div>
        </section>

        <!-- Linked products card -->
        <section aria-labelledby="linked-products-title"
                 class="card rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
          <div class="card-body p-5 sm:p-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
              <h2 id="linked-products-title" class="card-title text-lg font-bold text-[#0F172A]">
                Produtos Vinculados (<?= $productCount ?>)
              </h2>
              <a href="products.php"
                 class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-[#0F172A] underline decoration-[#00ABE4] decoration-2 underline-offset-4 hover:bg-slate-100 outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">
                Ir para Estoque
              </a>
            </div>

<?php if (!$linkedProducts): ?>
            <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/50 px-5 py-8 text-center">
              <p class="text-sm font-medium text-[#334155]">Nenhum produto vinculado a esta categoria.</p>
              <a href="product-new.php"
                 class="mt-3 inline-flex min-h-11 items-center rounded-lg px-4 text-sm font-semibold text-[#0F172A] underline decoration-[#00ABE4] decoration-2 underline-offset-4 hover:bg-white outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">
                + Cadastrar novo produto
              </a>
            </div>
<?php else: ?>
            <ul class="divide-y divide-slate-200">
<?php foreach ($linkedProducts as $prod):
    $qty = (int) $prod['quantity'];
?>
              <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                <a href="product-show.php?id=<?= (int) $prod['id'] ?>"
                   class="group min-w-0 flex-1 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">
                  <p class="truncate text-base font-semibold text-[#0F172A] transition-colors group-hover:text-[#0098CC]"><?= e($prod['name']) ?></p>
                  <div class="mt-1"><?= render_stock_badge($qty) ?></div>
                </a>
                <span class="shrink-0 text-lg font-bold tabular-nums <?= $qty === 0 ? 'text-[#B91C1C]' : 'text-[#0F172A]' ?>">
                  <?= $qty ?> <span class="text-sm font-normal text-[#64748B]">un</span>
                </span>
              </li>
<?php endforeach; ?>
            </ul>
<?php endif; ?>
          </div>
        </section>
      </div>
    </div>
  </main>

  <!-- Toast feedback region -->
  <div id="toast-region"
       aria-live="polite" aria-atomic="true"
       class="pointer-events-none fixed inset-x-4 bottom-20 z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end lg:top-6 lg:bottom-auto"><?= render_flash_toasts($flashMessages) ?></div>

<?php
require __DIR__ . '/includes/partials/bottom-nav.php';
require __DIR__ . '/includes/partials/footer-scripts.php';
?>
</body>
</html>
