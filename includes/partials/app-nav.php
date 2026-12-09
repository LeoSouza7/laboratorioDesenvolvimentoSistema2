<?php
/**
 * Desktop Sidebar (DESIGN.md §8) + Mobile/Tablet top bar (DESIGN.md §9.1),
 * including the logged-in user block and the real POST logout (DESIGN.md §8.5 / §9.6).
 *
 * Expects: array $user (current_user()), string $activePage (dashboard | products | settings)
 */
declare(strict_types=1);

$navItems     = nav_items($user);
$homeHref     = home_path_for_role($user['user_role']);
$homeLabel    = $homeHref === 'dashboard.php' ? 'Dashboard' : 'Estoque';
$roleLabel    = role_label($user['user_role']);
$userInitials = user_initials($user['user_name']);
?>
  <!-- ===================================================== -->
  <!-- DESKTOP SIDEBAR (>= 1024px)                           -->
  <!-- ===================================================== -->
  <aside id="app-sidebar"
         class="hidden lg:flex fixed inset-y-0 left-0 z-40 w-[240px] flex-col border-r border-slate-200 bg-white"
         aria-label="Menu lateral">
    <div class="px-6 pt-8 pb-6">
      <a href="<?= e($homeHref) ?>"
         class="inline-block rounded-md outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2"
         aria-label="KLOP — ir para o <?= e($homeLabel) ?>">
        <span class="block text-4xl font-extrabold tracking-tight text-[#00ABE4]" aria-hidden="true">KLOP</span>
      </a>
      <p class="mt-1 text-sm text-[#64748B]"><?= e($user['store_name']) ?></p>
    </div>

    <nav class="flex-1 px-4" aria-label="Navegação principal">
      <ul class="flex flex-col gap-1">
<?php foreach ($navItems as $item): ?>
<?php if ($item['key'] === $activePage): ?>
        <li>
          <a href="<?= e($item['href']) ?>" aria-current="page"
             class="relative flex min-h-11 items-center gap-3 rounded-lg bg-[#E0F4FC] px-3 py-2.5 font-semibold text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] before:absolute before:-left-4 before:top-1 before:bottom-1 before:w-1 before:rounded-r before:bg-[#00ABE4]">
            <?= nav_icon($item['key'], 'size-5 shrink-0 text-[#0F172A]') ?>

            <?= e($item['label']) ?>

          </a>
        </li>
<?php else: ?>
        <li>
          <a href="<?= e($item['href']) ?>"
             class="flex min-h-11 items-center gap-3 rounded-lg px-3 py-2.5 font-medium text-[#334155] transition-colors hover:bg-slate-100 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">
            <?= nav_icon($item['key'], 'size-5 shrink-0') ?>

            <?= e($item['label']) ?>

          </a>
        </li>
<?php endif; ?>
<?php endforeach; ?>
      </ul>
    </nav>

    <div class="border-t border-slate-200 p-4">
      <!-- Logged-in user block (DESIGN.md §8.5) -->
      <div id="sidebar-user" class="mb-2 flex items-center gap-3 px-3 py-2">
        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#E0F4FC] text-sm font-bold text-[#0F172A]" aria-hidden="true"><?= e($userInitials) ?></span>
        <div class="min-w-0">
          <p class="truncate text-sm font-semibold text-[#0F172A]" title="<?= e($user['user_name']) ?>"><span class="sr-only">Usuário conectado: </span><?= e($user['user_name']) ?></p>
          <p class="truncate text-xs text-[#64748B]"><span class="sr-only">Perfil: </span><?= e($roleLabel) ?></p>
        </div>
      </div>

      <form method="post" action="logout.php">
        <?= csrf_field() ?>

        <button type="submit" data-logout
                class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 py-2.5 font-medium text-[#334155] transition-colors hover:bg-slate-100 hover:text-[#0F172A] outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] cursor-pointer">
          <!-- Icon: logout -->
          <?= nav_icon('logout', 'size-5 shrink-0') ?>

          Sair
        </button>
      </form>
    </div>
  </aside>

  <!-- ===================================================== -->
  <!-- MOBILE / TABLET TOP BAR (< 1024px)                    -->
  <!-- ===================================================== -->
  <header id="mobile-topbar"
          class="lg:hidden sticky top-0 z-30 flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3">
    <a href="<?= e($homeHref) ?>"
       class="flex min-h-11 min-w-0 items-center gap-2 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4] focus-visible:ring-offset-2"
       aria-label="KLOP, <?= e($user['store_name']) ?> — ir para o <?= e($homeLabel) ?>">
      <span class="text-2xl font-extrabold tracking-tight text-[#00ABE4]" aria-hidden="true">KLOP</span>
      <span class="h-5 w-px shrink-0 bg-slate-300" aria-hidden="true"></span>
      <span class="truncate text-sm font-medium text-[#64748B]" aria-hidden="true"><?= e($user['store_name']) ?></span>
    </a>

    <!-- Logged-in user chip (DESIGN.md §9.6) -->
    <div id="mobile-user" class="flex shrink-0 items-center gap-2">
      <p class="sr-only">Usuário conectado: <?= e($user['user_name']) ?>, perfil <?= e($roleLabel) ?></p>
      <div class="hidden text-right min-[400px]:block" aria-hidden="true">
        <p class="max-w-[8rem] truncate text-sm font-semibold leading-tight text-[#0F172A]"><?= e($user['user_name']) ?></p>
        <p class="text-xs leading-tight text-[#64748B]"><?= e($roleLabel) ?></p>
      </div>
      <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#E0F4FC] text-sm font-bold text-[#0F172A]"
            title="<?= e($user['user_name'] . ' — ' . $roleLabel) ?>" aria-hidden="true"><?= e($userInitials) ?></span>
    </div>
  </header>
