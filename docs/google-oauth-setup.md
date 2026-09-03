# Google OAuth 2.0 Setup Guide

This document explains how to set up and configure **Sign in & Sign up with Google** for **xLocal** using Laravel Socialite and Google Cloud Console.

---

## 1. Overview

The Google OAuth authentication feature allows users to:

- **Sign In / Sign Up with one click** via their Google account.
- **Automatically link existing accounts**: If a user previously registered with email/password using the same email address, their Google account will automatically be linked on their first Google login without duplicate accounts being created.
- **Automatic Email Verification**: Google accounts are pre-verified, marking `email_verified_at` automatically.
- **Seamless Password Management**: New Google accounts do not require an initial password and bypass password change enforcement (`EnsurePasswordIsChanged`). Users can still optionally set a password later from their account settings.

---

## 2. Google Cloud Console Configuration

To enable Google sign-in, you must obtain OAuth 2.0 client credentials from Google Cloud.

### Step 1: Create or Select a Project

1. Navigate to the [Google Cloud Console](https://console.cloud.google.com/).
2. Click the project dropdown in the top bar and click **New Project** (or select an existing project).
3. Name your project (e.g., `xLocal Radio`) and click **Create**.

### Step 2: Configure the OAuth Consent Screen

1. In the left navigation menu, go to **APIs & Services** → **OAuth consent screen**.
2. Select **External** user type and click **Create**.
3. Fill in the required **App Information**:
    - **App name**: `xLocal` (or your station/site name)
    - **User support email**: Your email address
    - **App domain**:
        - **Application home page**: `https://xlocal.id`
        - **Application privacy policy link**: `https://xlocal.id/privacy` (or `http://localhost:8000/privacy` for local test)
        - **Application terms of service link**: `https://xlocal.id/terms` (or `http://localhost:8000/terms` for local test)
    - **Developer contact information**: Your email address
4. Click **Save and Continue**.
5. In the **Scopes** step, click **Add or Remove Scopes** and select:
    - `.../auth/userinfo.email`
    - `.../auth/userinfo.profile`
    - `openid`
6. Click **Update** then **Save and Continue**.
7. If your app is in _Testing_ status, add test user emails under **Test users** (or see [Production Publishing](#production-publishing) below).
8. Click **Save and Continue** to finish.

### Step 3: Create OAuth 2.0 Client ID Credentials

1. Go to **APIs & Services** → **Credentials**.
2. Click **+ Create Credentials** at the top and choose **OAuth client ID**.
3. Select **Application type**: **Web application**.
4. Set **Name**: `xLocal Web App`.
5. Under **Authorized JavaScript origins**, add your app's base URL:
    - **Local Development**:
        - `http://localhost:8000` (or `http://localhost` depending on your local dev server port)
        - `http://127.0.0.1:8000`
    - **Production**:
        - `https://xlocal.id` (or your production domain)
6. Under **Authorized redirect URIs**, add the exact callback URL:
    - **Local Development**:
        - `http://localhost:8000/auth/google/callback` (or `http://localhost/auth/google/callback`)
        - `http://127.0.0.1:8000/auth/google/callback`
    - **Production**:
        - `https://xlocal.id/auth/google/callback` (or `https://your-domain.com/auth/google/callback`)
7. Click **Create**.
8. A modal will display your **Client ID** and **Client Secret**. Copy both values.

---

## 3. Environment Variables (.env)

Add the copied credentials to your `.env` file:

```env
# Google OAuth Credentials
GOOGLE_CLIENT_ID=your-client-id-here.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=GOCSPX-your-client-secret-here
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
```

> **Note:** Ensure `APP_URL` in your `.env` matches the scheme and host configured in your Google Cloud Console (e.g. `APP_URL=http://localhost:8000` locally or `APP_URL=https://xlocal.id` in production).

---

## 4. Architecture & Implementation

### Routes

| Method | URI                     | Route Name             | Description                                      |
| :----- | :---------------------- | :--------------------- | :----------------------------------------------- |
| `GET`  | `/auth/google/redirect` | `auth.google.redirect` | Redirects user to Google OAuth consent prompt    |
| `GET`  | `/auth/google/callback` | `auth.google.callback` | Handles OAuth response, validates token, logs in |

Both routes are registered with the `guest` and `throttle:20,1` middleware so authenticated users are redirected to the dashboard and OAuth endpoints are protected against rate abuse.

### Authentication Flow (`GoogleAuthController.php`)

1. User clicks **"Continue with Google"** on the Login or Register page.
2. The browser is redirected to Google's OAuth consent screen.
3. Upon approval, Google redirects back to `/auth/google/callback`.
4. The controller extracts the user details:
    - **Validate `google_id`**: Verifies that Google returned a valid, non-empty account ID. If absent or invalid, redirects back to login with an error to prevent matching null identifier records.
    - **Lookup by `google_id`**: If found, immediately authenticate and log in.
    - **Lookup by `email`**: If an existing account matches the Google email, link the `google_id` and avatar to that account, mark email as verified, and log in.
    - **New User**: If no match exists, create a new record in `users` with `google_id`, `avatar`, default role from application settings, `email_verified_at = Carbon::now()`, `password_changed_at = Carbon::now()`, and fire the `Registered` event.
5. Session is regenerated and the user is redirected to their intended destination or `/dashboard`.
6. If the user cancels the Google prompt or an error occurs, they are redirected back to `/login` with an error alert.

### Database Schema

The migration `database/migrations/2026_09_03_100000_add_google_id_to_users_table.php` added:

- `google_id`: `string`, nullable, unique.
- `avatar`: `text`, nullable (to support long profile image URLs from Google).
- `password`: made nullable to support passwordless OAuth accounts.

---

## 5. Verification & Testing

### Automated Feature Tests

Run the Google OAuth test suite:

```bash
php artisan test tests/Feature/Auth/GoogleAuthTest.php
```

All 5 test cases cover:

1. Redirection to Google's OAuth endpoint.
2. Existing user authentication via `google_id`.
3. Automatic account linking for existing email accounts.
4. New user registration and role assignment.
5. Error handling and cancellation redirect.

### Manual Verification

1. Start your local server (`php artisan serve` or Docker/Sail).
2. Visit `http://localhost:8000/login` or `http://localhost:8000/register`.
3. Verify that the **Continue with Google** button displays properly with the Google icon.
4. Click the button and log in with your Google account.
5. Verify that you are redirected to the dashboard as a logged-in user.

---

## 6. Production Publishing

While an OAuth project is in **Testing** status:

- Only Google accounts explicitly added to the **Test users** list in Google Cloud Console can sign in.
- Attempting to log in with an unlisted account will trigger Google error `403: access_denied (User is not a test user)`.

### When ready to launch to all users:

1. In [Google Cloud Console](https://console.cloud.google.com/), go to **APIs & Services** → **OAuth consent screen**.
2. Click **Publish App** under **Publishing status**.
3. Confirm the prompt.
4. Because this integration only requests non-sensitive scopes (`email`, `profile`, `openid`), full Google verification/review is **not required** and the app will immediately become available to all Google users.

---

## 7. Troubleshooting

| Symptom                                     | Cause                                                                | Solution                                                                                                                                                                                       |
| :------------------------------------------ | :------------------------------------------------------------------- | :--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `redirect_uri_mismatch`                     | The callback URI sent by the app doesn't match Google Cloud Console. | Check that `GOOGLE_REDIRECT_URI` or `APP_URL/auth/google/callback` exactly matches the URI under **Authorized redirect URIs** in Google Console (including `http` vs `https` and port number). |
| `Access blocked: authorization error (403)` | Project is in _Testing_ status and the account is not a Test User.   | Add the user's email to **Test users** in the OAuth consent screen, or click **Publish App**.                                                                                                  |
| `Invalid client secret` or `Unauthorized`   | `GOOGLE_CLIENT_SECRET` or `GOOGLE_CLIENT_ID` in `.env` is incorrect. | Re-copy credentials from Google Cloud Console into `.env` and run `php artisan config:clear`.                                                                                                  |
| `cURL error 60: SSL certificate problem`    | Local environment lacks updated CA certs bundle for outbound HTTPS.  | In `php.ini`, configure `curl.cainfo` and `openssl.cafile` pointing to a valid `cacert.pem`.                                                                                                   |
