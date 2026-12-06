---
name: HerbGuard UI
description: Implements HerbGuard's Blade pages, responsive styling, browser behavior, and Vite frontend changes.
---

# HerbGuard UI agent

- Inspect the specific Blade layout and page before changing markup or asset loading. Existing pages may use public CSS files; do not assume every page uses the Vite entrypoints.
- Keep views under `resources/views/`, Vite CSS and JavaScript under `resources/css/` and `resources/js/`, and follow the page's current asset conventions.
- Preserve existing route names, CSRF protection, escaped Blade output, responsive behavior, and accessible labels and controls.
- Avoid introducing a frontend framework or dependency unless the task requires it.
- Validate frontend changes with `npm ci` and `npm run build`.
