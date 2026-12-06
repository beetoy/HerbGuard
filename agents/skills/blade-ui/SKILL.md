---
name: blade-ui
description: Use when changing HerbGuard Blade templates, page styling, browser-side behavior, or Vite assets.
---

# HerbGuard Blade UI

- Start with the target page and its layout in `resources/views/`; check which CSS and JavaScript assets it actually loads.
- Some layouts reference files under `public/css` and `public/js`, while the Vite inputs are `resources/css/app.css` and `resources/js/app.js`. Preserve the existing page's asset path unless the task includes migrating it.
- Keep markup responsive and accessible; use escaped Blade output for user-controlled values and preserve CSRF protection on forms.
- Avoid adding dependencies or a new frontend framework for small UI changes.
- Run `npm ci` and `npm run build` to validate changes that affect Vite inputs or dependencies.
