<?php
/**
 * Mobile/Tablet Bottom Navigation (DESIGN.md §9.2–§9.5).
 * The number of columns follows the visible items + "Sair" (4 for owner/manager, 2 for attendant).
 *
 * Expects: array $user (current_user()), string $activePage
 */
declare(strict_types=1);

$bottomItems   = nav_items($user);
$bottomColumns = count($bottomItems) + 1;
$gridColsClass = match ($bottomColumns) {
    5 => 'grid-cols-5',
    4 => 'grid-cols-4',
    3 => 'grid-cols-3',
    default => 'grid-cols-2',
};
$pillWidthClass = $bottomColumns >= 5 ? 'w-12' : 'w-14';
?>
  <!-- ===================================================== -->
  <!-- MOBILE / TABLET BOTTOM NAVIGATION (< 1024px)          -->
  <!-- Placed after <main> so Tab order stays logical        -->
  <!-- ===================================================== -->
  <nav id="bottom-nav"
       class="lg:hidden fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] shadow-[0_-2px_8px_rgba(15,23,42,0.06)]"
       aria-label="Navegação principal">
    <ul class="mx-auto grid max-w-lg <?= $gridColsClass ?>">
<?php foreach ($bottomItems as $item): ?>
<?php if ($item['key'] === $activePage): ?>
      <li>
        <a href="<?= e($item['href']) ?>" aria-current="page"<?= $item['aria_label'] ? ' aria-label="' . e($item['aria_label']) . '"' : '' ?>

           class="flex min-h-16 flex-col items-center justify-center gap-1 px-0.5 py-2 text-[11px] sm:text-xs font-semibold text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#00ABE4]">
          <span class="flex h-8 <?= $pillWidthClass ?> items-center justify-center rounded-full bg-[#E0F4FC]">
            <?= nav_icon($item['key'], 'size-5 sm:size-6') ?>

          </span>
          <span class="truncate max-w-full"><?= e($item['mobile_label']) ?></span>

        </a>
      </li>
<?php else: ?>
      <li>
        <a href="<?= e($item['href']) ?>"<?= $item['aria_label'] ? ' aria-label="' . e($item['aria_label']) . '"' : '' ?>

           class="flex min-h-16 flex-col items-center justify-center gap-1 px-0.5 py-2 text-[11px] sm:text-xs font-medium text-[#475569] hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#00ABE4]">
          <span class="flex h-8 <?= $pillWidthClass ?> items-center justify-center rounded-full">
            <?= nav_icon($item['key'], 'size-5 sm:size-6') ?>

          </span>
          <span class="truncate max-w-full"><?= e($item['mobile_label']) ?></span>

        </a>
      </li>
<?php endif; ?>
<?php endforeach; ?>
      <li>
        <form method="post" action="logout.php" class="h-full">
          <?= csrf_field() ?>

          <button type="submit" data-logout
                  class="flex min-h-16 w-full flex-col items-center justify-center gap-1 px-0.5 py-2 text-[11px] sm:text-xs font-medium text-[#475569] hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#00ABE4] cursor-pointer">
            <span class="flex h-8 <?= $pillWidthClass ?> items-center justify-center rounded-full">
              <?= nav_icon('logout', 'size-5 sm:size-6') ?>

            </span>
            Sair
          </button>
        </form>
      </li>
    </ul>
  </nav>
