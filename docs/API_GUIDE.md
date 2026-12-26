# Ridematez Auth API Guide

Base URL (live): `https://ridematez-api.onrender.com/api/v1` *(local: `http://127.0.0.1:8000/api/v1`)*

Send these headers on every request:
```http
Accept: application/json
Content-Type: application/json
```

---

## 1. Health Check
`GET /api/v1/health`

```json
{
  "success": true,
  "message": "Ridematez API is running.",
  "data": {
    "app": "Ridematez",
    "status": "ok",
    "version": "v1",
    "timestamp": "..."
  }
}
```

---

## 2. Generate OTP (`signin=true` or `signin=false`)

`POST /api/v1/auth/otp/send`

You can pass `signin` either in the **query string** (`?signin=true` / `?signin=false`) or in the **JSON body**.

### Sign In (`signin=true`)
Only `phone` is required. Returns `404` if the phone is not registered.

```json
POST /api/v1/auth/otp/send?signin=true
{
  "phone": "+919876543210"
}
```

Response (`200 OK`):
```json
{
  "success": true,
  "message": "OTP sent for sign in.",
  "data": {
    "signin": true,
    "expires_in_seconds": 300,
    "resend_after_seconds": 60,
    "debug_otp": "482910"
  }
}
```

### Sign Up (`signin=false`)
Required: `first_name`, `last_name`, `phone`. Optional: `email`.
Returns `422` if `phone` or `email` is already registered.

```json
POST /api/v1/auth/otp/send?signin=false
{
  "first_name": "Priya",
  "last_name": "Nair",
  "phone": "+919123456789",
  "email": "priya@example.com"
}
```

Response (`200 OK`):
```json
{
  "success": true,
  "message": "OTP sent for sign up.",
  "data": {
    "signin": false,
    "expires_in_seconds": 300,
    "resend_after_seconds": 60,
    "debug_otp": "739204"
  }
}
```

> Note: For `signin=false`, the user is saved in `users_information_table` with `is_verified: false` and a hashed `otp` until verified. If they retry signup before verifying, the same row is updated cleanly.

---

## 3. Verify OTP

`POST /api/v1/auth/otp/verify`

```json
{
  "phone": "+919123456789",
  "otp": "739204"
}
```

- For Sign Up: creates the user and returns `201 Created` (`is_new_user: true`).
- For Sign In: updates `phone_verified_at` and returns `200 OK` (`is_new_user: false`).

```json
{
  "success": true,
  "message": "Account created and verified.",
  "data": {
    "token": "1|abc123...",
    "token_type": "Bearer",
    "expires_at": "2027-01-01T06:05:38+00:00",
    "is_new_user": true,
    "user": {
      "id": "4829103847",
      "first_name": "Priya",
      "last_name": "Nair",
      "phone": "+919123456789",
      "email": "priya@example.com",
      "is_verified": true,
      "phone_verified_at": "2026-12-19T00:36:00+05:30",
      "created_at": "2026-12-19T00:36:00+05:30"
    }
  }
}
```

---

## 4. Logout

`POST /api/v1/auth/logout`

Header:
```http
Authorization: Bearer YOUR_TOKEN_HERE
```

Response (`200 OK`):
```json
{
  "success": true,
  "message": "Logged out successfully.",
  "data": null
}
```

---

## 5. India Locations (Offline-First Sync)

### List All States / UTs
`GET /api/v1/locations/states`

Response (`200 OK`):
```json
{
  "success": true,
  "message": "States fetched successfully.",
  "data": {
    "version": 1,
    "total_states": 36,
    "total_locations": 314805,
    "states": [
      { "state_name": "Gujarat", "count": 3829 }
    ]
  }
}
```

### Fetch All Locations for One State
`GET /api/v1/locations?state=Gujarat`

- Case-insensitive (`gujarat` or `Gujarat` both work).
- Optional filter: `&type=city` or `&type=city,town`.

Response (`200 OK`):
```json
{
  "success": true,
  "message": "Locations fetched successfully.",
  "data": {
    "version": 1,
    "state_name": "Gujarat",
    "total": 3829,
    "locations": [
      {
        "id": 2149,
        "name": "Unjha",
        "state_name": "Gujarat",
        "district_name": "Mahesana",
        "location_type": "town",
        "latitude": 23.8042717,
        "longitude": 72.3912763
      }
    ]
  }
}
```

---

## Error Responses

| Status | Meaning |
|--------|---------|
| `401` | Missing or invalid Bearer token |
| `404` | Phone number not registered (when `signin=true`) |
| `422` | Validation error, duplicate phone/email, or invalid/expired OTP |
