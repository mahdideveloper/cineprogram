# Cineprogram — notes for Claude

Film-production SaaS. Persian (fa) UI, RTL. Full design doc: https://claude.ai/artifact/URLYAZkEFQasESt8QR3nxY

## Layout
- `backend/` Laravel 13 + Inertia/Vue 3 + Tailwind 4. Pages in `resources/js/Pages`, shared components in `resources/js/Components` (3D: `Components/three`).
- `mobile/` Expo SDK 58 + Expo Router (`src/app`). Install packages with `EXPO_OFFLINE=1 npx expo install <pkg>`; typecheck `npx tsc --noEmit`.
- `deploy/` Docker production stack + Ubuntu scripts. `docs/` deploy + phases.

## Rules that must hold
- Tenancy: single DB, `BelongsToTenant` global scope; `ResolveTenant` runs before route-model binding. Never query across tenants without `withoutGlobalScopes()` + explicit `tenant_id`.
- Project access goes through `ProjectGate` (scoped service). Controllers extend `ProjectScopedController` (`view`, `manage`, `viewUnit`, `me`, `writable`, `render`).
- Privacy: other users' phone/email are never sent to the client. Use `ProjectMember::card()` / `UserPublicResource`. Only `MeResource` and the viewer's own `auth.user` carry a phone.
- Approval chain: `ApprovalService::submit()`; subjects mirror the outcome via `onApprovalResolved()` or a `status` column.
- Call times: `CallTimeService` only stores GPS inside the window and with consent (`Consent` type `location_tracking`).
- Plans/prices are data (admin-editable); never hardcode prices. With no plans, `FeatureGate` allows everything.
- Gateways are swappable by env: `SMS_DRIVER` (log|smsir), `PAYMENT_DRIVER` (fake|zibal), `PUSH_DRIVER` (log|expo).
- Times: app timezone `Asia/Tehran`.

## Commands
```
cd backend && php artisan test          # feature tests (seeded demo workspace "noor")
cd backend && vendor/bin/pint           # code style
cd backend && npx vite build
cd backend && php artisan migrate:fresh --seed   # demo data; OTP shown on screen locally
```
Git: work on `claude/project-thread-fcbfxh`.
