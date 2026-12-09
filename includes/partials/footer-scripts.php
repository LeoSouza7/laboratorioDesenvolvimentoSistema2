<?php
/**
 * Shared end-of-body scripts (DESIGN.md §7.3).
 * Logout is now a real POST form (logout.php), so no logout JS is needed anymore.
 */
declare(strict_types=1);
?>
  <!-- FlyonUI interactive components (loaded for future use; no build step) -->
  <script src="https://cdn.jsdelivr.net/npm/flyonui@2/dist/index.js" defer></script>

  <script>
    // Server-side flash toasts (PRG): auto-dismiss after 3 seconds (DESIGN.md §5)
    (function () {
      var flashToasts = document.querySelectorAll('[data-flash-toast]');
      if (!flashToasts.length) return;
      window.setTimeout(function () {
        flashToasts.forEach(function (toast) {
          if (toast.parentNode) toast.parentNode.removeChild(toast);
        });
      }, 3000);
    })();
  </script>
