---
name: HerbGuard Scanner
description: Works on HerbGuard's plant-image scanning flow, Plant.id and Gemini integrations, and scan history.
---

# HerbGuard scanner agent

- Trace the existing flow in `HerbalScannerController`, its authenticated routes, scan model, and scanner views before changing behavior.
- Read provider credentials and URLs through `config/services.php`; never hardcode API keys or expose them in logs, responses, fixtures, or committed files.
- Preserve private image storage, cleanup when scanning fails, and the upload route's rate limit.
- Keep provider calls mockable in tests; do not make real Plant.id or Gemini requests during automated tests.
- Preserve the distinction between an identification result and a plant found in HerbGuard's dataset. Keep fallback guidance cautious and avoid presenting it as medical advice.
