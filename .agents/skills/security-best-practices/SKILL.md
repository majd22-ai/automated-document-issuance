---
name: security-best-practices
description: Applies secure coding practices, secret protection, input validation, authorization, and OWASP Top 10 defenses. Use when reviewing code for vulnerabilities, handling authentication/sessions, managing API keys or .env files, or hardening APIs and file uploads.
---

# Security Best Practices & Secret Protection

## Secret & Credential Hygiene
- Never hardcode API keys, tokens, passwords, or private keys in source code, scripts, logs, or committed config files.
- Load secrets strictly from environment variables (`.env`), ensure `.env` and key files are in `.gitignore`, and provide sanitized `.env.example` templates.
- Never print full secret values in terminal output or user-facing error messages.

## OWASP Core Defenses
1. **Broken Access Control:** Enforce server-side authorization (Policies/Gates/RBAC) on every mutating and sensitive read endpoint. Never rely on hiding UI buttons.
2. **Injection:** Use parameterized queries/ORM bindings; escape rendered output (`{{ }}` in Blade, avoid raw unescaped HTML with user input).
3. **XSS & CSP:** Maintain strict Content-Security-Policy (`script-src 'self'`); avoid inline event handlers and unsafe `innerHTML`.
4. **CSRF & Sessions:** Require CSRF tokens on state-changing requests, regenerate session IDs on login/privilege change, use `HttpOnly`, `Secure`, `SameSite` cookies.
5. **File Uploads:** Validate MIME type (magic bytes), enforce max size and allowed extensions, store privately outside webroot with random filenames.
6. **Concurrency & Abuse:** Rate-limit authentication/OTP/recovery endpoints, and guard critical writes (payments, issuance) with database transactions and idempotency keys.
