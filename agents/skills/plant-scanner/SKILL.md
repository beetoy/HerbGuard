---
name: plant-scanner
description: Use when changing image uploads, plant identification, Plant.id or Gemini API calls, scan history, or fallback guidance.
---

# Plant scanner and provider integrations

## Existing flow

- Authenticated scanner routes and upload throttling are in `routes/web.php`.
- `HerbalScannerController` stores scan images on the private local disk, calls providers, matches identifications to `Plant` records, and manages scan history.
- Provider settings are in `config/services.php`: `plant_id.api_key`, `plant_id.api_url`, and `gemini.api_key`.

## Change checklist

- Preserve validation for image type and size, private storage, and cleanup of temporary images on provider or database failures.
- Keep provider access behind Laravel's HTTP client so tests can fake responses.
- Never add real API keys to code, test fixtures, logs, or documentation. Do not make live provider calls in automated tests.
- Treat provider identifications as uncertain. Keep fallback text cautious and do not turn it into medical advice.
- Preserve the route throttle and authenticated access to scan images and history.

Add focused tests for successful responses, provider failures, and cleanup when changing this flow.
