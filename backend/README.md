# SecureVault Laravel API

This Laravel API replaces the previous `backend_old` implementation and keeps the React frontend's existing endpoint and JSON contract.

## Configure and run

Set the MySQL connection and mail settings in `.env` (keep credentials private), and set `FRONTEND_URL` to the React app origin. Then, from this directory:

```powershell
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

The frontend should use `VITE_API_BASE_URL=http://localhost:8000` and continue sending requests with `credentials: "include"`.

Run the release worker once with `php artisan vaults:process`. For continuous local processing, run `php artisan schedule:work` in another terminal. The scheduler checks overdue vaults every 10 seconds. Durations are in minutes and support tenths, so `0.5` means 30 seconds. The grace period can also be `0`.

## API

- `POST /api/auth/register`, `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/auth/me`
- `GET /api/vault`, `POST /api/vault/create`, `GET /api/vault/{id}`
- `PUT /api/vault/update/{id}`, `DELETE /api/vault/delete/{id}`, `POST /api/vault/{id}/checkin`
- `POST /api/vault/{id}/item/create`, `PUT|DELETE /api/vault/{id}/item/{itemId}`
- `GET /access/{id}?token=...` for recipient access after release

Authentication uses the existing HTTP-only `token` cookie. Vault releases store only a password hash of the emailed access token. Laravel mail settings use the standard `MAIL_*` variables.
