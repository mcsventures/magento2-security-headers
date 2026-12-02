# Changelog

## 1.0.0 (2026-12-07)
- First release.
- Strict-Transport-Security on HTTPS requests, with max-age, includeSubDomains and preload settings. Off by default.
- Referrer-Policy, default `strict-origin-when-cross-origin`.
- Permissions-Policy, default `camera=(), microphone=(), geolocation=()`.
- X-Content-Type-Options `nosniff` (fallback where Magento does not already send it, for example REST responses).
- Cross-Origin-Opener-Policy, off by default, `same-origin-allow-popups` when on.
- Separate switches for storefront and admin. GraphQL, REST and SOAP responses follow the store view settings.
- Never replaces a header already on the response. Header names and values are validated before sending.
- `bin/magento mconnect:headers:check <url>` lists which security headers a URL sends.
