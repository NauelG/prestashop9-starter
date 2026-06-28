/**
 * acmetheme — TypeScript entry point (strict mode, no jQuery)
 *
 * Import SCSS first so webpack bundles it via MiniCssExtractPlugin.
 */
import '../scss/theme.scss';

// Theme bootstrap — add feature modules here as development progresses.
(function bootstrap(): void {
  document.addEventListener('DOMContentLoaded', () => {
    // Theme initialised. No jQuery; vanilla DOM only.
  });
})();
