<?php
/**
 * KLOP — Shared layout helpers (navigation items, icons and flash toasts).
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/** Tabler outline icons (inner paths only) — DESIGN.md §6. */
const NAV_ICON_PATHS = [
    'dashboard'  => '<path d="M5 4h4a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1"/><path d="M5 16h4a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-2a1 1 0 0 1 1-1"/><path d="M15 12h4a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1v-6a1 1 0 0 1 1-1"/><path d="M15 4h4a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1"/>',
    'products'   => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3"/><path d="M12 12l8-4.5"/><path d="M12 12v9"/><path d="M12 12L4 7.5"/><path d="M16 5.25l-8 4.5"/>',
    'categories' => '<path d="M7.5 7.5m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0"/><path d="M3 6v5.172a2 2 0 0 0 .586 1.414l7.71 7.71a2.41 2.41 0 0 0 3.408 0l5.592 -5.592a2.41 2.41 0 0 0 0 -3.408l-7.71 -7.71a2 2 0 0 0 -1.414 -.586h-5.172a3 3 0 0 0 -3 3z"/>',
    'settings'   => '<path d="M3 21h18"/><path d="M3 7v1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7m0 1a3 3 0 0 0 6 0V7H3l2-4h14l2 4"/><path d="M5 21V10.85"/><path d="M19 21V10.85"/><path d="M9 21v-4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v4"/>',
    'logout'     => '<path d="M14 8V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2-2v-2"/><path d="M9 12h12l-3-3"/><path d="M18 15l3-3"/>',
];

function nav_icon(string $name, string $class): string
{
    return '<svg class="' . e($class) . '" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
        . (NAV_ICON_PATHS[$name] ?? '')
        . '</svg>';
}

/**
 * Menu items visible to the user's role (DESIGN.md §8.4 + NAVEGACAO.md).
 */
function nav_items(array $user): array
{
    $items = [
        [
            'key'          => 'dashboard',
            'label'        => 'Dashboard',
            'mobile_label' => 'Dashboard',
            'href'         => 'dashboard.php',
            'aria_label'   => null,
            'permission'   => 'view_dashboard',
        ],
        [
            'key'          => 'products',
            'label'        => 'Estoque',
            'mobile_label' => 'Estoque',
            'href'         => 'products.php',
            'aria_label'   => null,
            'permission'   => null,
        ],
        [
            'key'          => 'categories',
            'label'        => 'Categorias',
            'mobile_label' => 'Categorias',
            'href'         => 'categories-index.php',
            'aria_label'   => null,
            'permission'   => 'manage_category',
        ],
        [
            'key'          => 'settings',
            'label'        => 'Gestão da Loja',
            'mobile_label' => 'Loja',
            'href'         => 'settings.php',
            'aria_label'   => 'Loja — Gestão da Loja',
            'permission'   => 'view_settings',
        ],
    ];

    return array_values(array_filter(
        $items,
        static fn (array $item): bool => $item['permission'] === null || user_can($item['permission'], $user)
    ));
}

/**
 * Renders queued flash messages as toasts (DESIGN.md §5 — auto-dismiss after 3s).
 * Must be printed inside #toast-region.
 */
function render_flash_toasts(array $messages): string
{
    $html = '';
    foreach ($messages as $flash) {
        $type = $flash['type'] ?? 'info';
        if ($type === 'error') {
            $box = 'border-[#DC2626]/30 bg-[#FEE2E2] text-[#B91C1C]';
            $icon = '<svg class="mt-0.5 size-5 shrink-0 text-[#DC2626]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 13a1 1 0 0 0-.993.883L11 16l.007.127a1 1 0 0 0 1.986 0L13 16.01l-.007-.127A1 1 0 0 0 12 15m0-8a1 1 0 0 0-.993.883L11 8v4l.007.117a1 1 0 0 0 1.986 0L13 12V8l-.007-.117A1 1 0 0 0 12 7"/></svg>';
        } elseif ($type === 'success') {
            $box = 'border-[#16A34A]/30 bg-[#DCFCE7] text-[#166534]';
            $icon = '<svg class="mt-0.5 size-5 shrink-0 text-[#16A34A]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M17 3.34a10 10 0 1 1-14.995 8.984L2 12l.005-.324A10 10 0 0 1 17 3.34m-1.293 5.953a1 1 0 0 0-1.32-.083l-.094.083L11 12.585l-1.293-1.292-.094-.083a1 1 0 0 0-1.403 1.403l.083.094 2 2 .094.083a1 1 0 0 0 1.226 0l.094-.083 4-4 .083-.094a1 1 0 0 0-.083-1.32"/></svg>';
        } else {
            $box = 'border-slate-200 bg-white text-[#0F172A]';
            $icon = '<svg class="mt-0.5 size-5 shrink-0 text-[#00ABE4]" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2c5.523 0 10 4.477 10 10s-4.477 10-10 10S2 17.523 2 12 6.477 2 12 2m0 9h-1a1 1 0 0 0 0 2v3a1 1 0 0 0 1 1h1a1 1 0 1 0 0-2v-3a1 1 0 0 0-1-1m.01-3h-.01a1 1 0 0 0 0 2h.01a1 1 0 0 0 0-2"/></svg>';
        }

        $html .= '<div data-flash-toast class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border px-4 py-3 shadow-lg ' . $box . '">'
            . $icon
            . '<p class="text-sm font-semibold">' . e($flash['message'] ?? '') . '</p>'
            . '</div>';
    }

    return $html;
}
