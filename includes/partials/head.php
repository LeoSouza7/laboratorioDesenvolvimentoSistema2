<?php
/**
 * Boilerplate <head> + <body> opening + skip link (DESIGN.md §7.1 and §7.2).
 *
 * Expects: string $pageTitle, string $pageDescription
 */
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title><?= e($pageTitle) ?> | KLOP</title>
  <meta name="description" content="<?= e($pageDescription) ?>" />

  <!-- Font: Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

  <!-- FlyonUI (precompiled component CSS via CDN) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flyonui@2/flyonui.min.css" />

  <!-- Tailwind CSS v4 (browser build, no compilation step required) -->
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

  <style type="text/tailwindcss">
    @theme {
      --font-sans: "Inter", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    }
  </style>

  <style>
    /* Map FlyonUI theme tokens to the KLOP official palette */
    html[data-theme="light"] {
      --color-primary: #00ABE4;
      /* Dark text on the primary color keeps WCAG AA contrast (6.7:1) */
      --color-primary-content: #0F172A;
      --color-base-100: #FFFFFF;
      --color-base-200: #E9F1FA;
      --color-base-content: #0F172A;
    }

    body {
      font-family: "Inter", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    }

    /* Respect users who prefer reduced motion */
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after {
        transition-duration: 0.01ms !important;
        animation-duration: 0.01ms !important;
      }
    }
  </style>
</head>

<body class="min-h-screen bg-[#E9F1FA] text-[#0F172A] antialiased">

  <!-- Skip link: first Tab stop for keyboard users -->
  <a href="#main-content"
     class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:font-semibold focus:text-[#0F172A] focus:shadow-lg outline-none focus-visible:ring-2 focus-visible:ring-[#00ABE4]">
    Pular para o conteúdo principal
  </a>
