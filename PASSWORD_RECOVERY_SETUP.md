# VETCARE password recovery

VETCARE supports email-based password recovery using a single-use reset token. Existing PHP password hashing, login throttling, sessions, and roles are retained.

## Vercel environment variables

Configure these values for Production, Preview, and Development as needed:

- `RESEND_API_KEY`: Resend API key (keep secret; never add to frontend code).
- `PASSWORD_RESET_FROM`: verified sender email address, e.g. `VETCARE <no-reply@your-verified-domain.example>`. The endpoint accepts a sender string; verify the sender/domain in Resend.
- `APP_URL`: absolute HTTPS origin of this deployment, e.g. `https://vet-clinic-main.vercel.app` (no path).

After adding variables, redeploy so the PHP runtime receives them.

## Flow and safeguards

- The login page has a Forgot password link.
- Recovery email responses do not disclose whether an email belongs to an active account.
- Reset tokens are generated using cryptographically secure randomness; only SHA-256 hashes are stored.
- Links expire after 30 minutes and are single-use.
- Request and completion endpoints are rate-limited.
- Completing a reset updates the password using `password_hash()`, clears the token, increments `auth_version` to invalidate existing sessions, and leaves the user signed out.
- Reset links are delivered through Resend. The clinic must use a verified sender address and correctly configured environment variables.

If email recovery is not configured or delivery fails, users should contact the clinic administrator. Never ask users to send passwords, and never store plaintext passwords.
