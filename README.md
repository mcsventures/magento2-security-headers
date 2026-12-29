# Magento 2 Security Headers

Free Magento 2 module from M-Connect Media. It adds HTTP security headers to your store's responses from admin settings, and gives you a CLI command that shows which security headers any URL sends.

- Product page: [mconnectmedia.com/magento-2-security-headers.html](https://www.mconnectmedia.com/magento-2-security-headers.html)
- Blog post: [Magento security headers](https://www.mconnectmedia.com/blog/magento-security-headers/)

## The problem

Security scanners and PCI checks often flag a Magento store for missing headers such as Strict-Transport-Security, Referrer-Policy and Permissions-Policy. Magento sends a few security headers by default (X-Frame-Options, X-Content-Type-Options, and HSTS if you turn it on), but it has no setting for the others. The usual fix is to edit the nginx or Apache config, which many store owners cannot do on their hosting, and which is easy to get wrong.

## What this module does

It adds these headers, each with its own on/off switch in **Stores > Configuration > M-Connect Media > Security Headers**:

| Header | What it does | Default |
|---|---|---|
| Strict-Transport-Security (HSTS) | Tells the browser to use HTTPS for your domain for the next `max-age` seconds, even if someone types http://. Sent only on HTTPS requests. | Off |
| Referrer-Policy | Controls how much of the page URL the browser passes to other sites when a visitor clicks a link or loads a file from them. | On, `strict-origin-when-cross-origin` |
| Permissions-Policy | Turns off browser features your store does not use, such as the camera, microphone and location, for your pages and anything embedded in them. | On, `camera=(), microphone=(), geolocation=()` |
| X-Content-Type-Options | `nosniff` stops the browser from guessing a file type and running, for example, an uploaded text file as a script. | On |
| Cross-Origin-Opener-Policy | Separates your pages from windows opened by other sites, which blocks a class of cross-window attacks. | Off, `same-origin-allow-popups` when on |

How it behaves:

- **It never replaces a header that is already on the response.** If Magento or another module has set the header, that value stays.
- Every header name and value is checked before it is set. Values with line breaks or other control characters are skipped, so a bad setting cannot break the response or inject extra headers.
- You can switch the headers on or off for the storefront and the admin separately. GraphQL and REST API responses get the headers whenever the module is enabled, using the store view settings.
- With the main **Enabled** switch set to No, the module adds nothing.
- `bin/magento mconnect:headers:check <url>` fetches one URL and prints a table of the security headers it sends: Strict-Transport-Security, Content-Security-Policy (or Content-Security-Policy-Report-Only), X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy and Cross-Origin-Opener-Policy. This is the only outbound request the module makes, and it goes only to the URL you type.

The headers are added with a plugin on the response's `sendResponse()` method, the same place Magento's own header providers run. No core files are changed.

## What it does not do

- **It does not set Content-Security-Policy.** CSP is managed by Magento's own `Magento_Csp` module. Configure it there (see Adobe's [Content Security Policies guide](https://developer.adobe.com/commerce/php/development/security/content-security-policies)). The check command still reports whether CSP is present.
- **It does not change X-Frame-Options.** Magento sets it from `app/etc/env.php` (`x-frame-options`, default `SAMEORIGIN`) on the storefront and always sends `SAMEORIGIN` in the admin.
- **It cannot see headers added by nginx, Apache, Varnish or a CDN.** Those are added after Magento has finished, so if your server config also adds, say, Referrer-Policy, the browser receives it twice. Pick one place for each header: either turn the header off here or remove it from the server config.
- X-Content-Type-Options: Magento already sends `nosniff` on storefront, admin and GraphQL responses. There, our setting is only a fallback. Magento does not send it on REST API responses, and this module adds it there.
- If you already turned on Magento's own HSTS setting (**Stores > Configuration > General > Web > Base URLs (Secure) > Enable HTTP Strict Transport Security (HSTS)**, path `web/secure/enable_hsts`), Magento's header is kept and ours is skipped. Magento only sends its HSTS header when secure URLs are on for both the storefront and the admin. Ours only needs the request itself to be HTTPS.
- Static files under `pub/static` and `pub/media` are usually served directly by the web server, so they do not pass through Magento and do not get these headers.

### Notes on the defaults

- **Permissions-Policy and payments.** `payment=(self)` is a common suggestion, but it blocks the Payment Request API inside cross-origin iframes. Apple Pay and Google Pay buttons from some payment providers run in such iframes. We could not confirm that every PayPal button setup works with it, so the default leaves `payment` out. If you add it, test checkout with every payment method you offer.
- **HSTS is off by default.** Once a browser has seen the header, it refuses plain http for your domain until `max-age` runs out. Turn it on only when the whole domain works over HTTPS. `includeSubDomains` applies the same rule to every subdomain.
- **HSTS preload** is for submitting your domain to [hstspreload.org](https://hstspreload.org/), which builds the rule into browsers. Getting removed from that list takes months. Leave it off unless you plan to submit the domain.
- **Cross-Origin-Opener-Policy** with `same-origin` breaks payment popups such as PayPal. Use `same-origin-allow-popups` if you take PayPal.

## Settings

All settings are under **Stores > Configuration > M-Connect Media > Security Headers**. Most can be set per website or store view. Apply on Admin is global.

| Config path | Default | Meaning |
|---|---|---|
| `mconnect_security_headers/general/enabled` | 1 | Main switch |
| `mconnect_security_headers/general/frontend` | 1 | Add headers on the storefront |
| `mconnect_security_headers/general/adminhtml` | 1 | Add headers in the admin |
| `mconnect_security_headers/hsts/enabled` | 0 | Send Strict-Transport-Security on HTTPS requests |
| `mconnect_security_headers/hsts/max_age` | 31536000 | Seconds (one year) |
| `mconnect_security_headers/hsts/include_subdomains` | 0 | Add `includeSubDomains` |
| `mconnect_security_headers/hsts/preload` | 0 | Add `preload` |
| `mconnect_security_headers/referrer/enabled` | 1 | Send Referrer-Policy |
| `mconnect_security_headers/referrer/value` | strict-origin-when-cross-origin | One of the eight standard values |
| `mconnect_security_headers/permissions/enabled` | 1 | Send Permissions-Policy |
| `mconnect_security_headers/permissions/value` | `camera=(), microphone=(), geolocation=()` | Free text |
| `mconnect_security_headers/nosniff/enabled` | 1 | Send `X-Content-Type-Options: nosniff` |
| `mconnect_security_headers/coop/enabled` | 0 | Send Cross-Origin-Opener-Policy |
| `mconnect_security_headers/coop/value` | same-origin-allow-popups | `same-origin-allow-popups`, `same-origin` or `unsafe-none` |

You can also set them from the command line, for example:

```bash
bin/magento config:set mconnect_security_headers/hsts/enabled 1
bin/magento cache:flush
```

## Requirements

| | |
|---|---|
| Magento | Open Source or Adobe Commerce 2.4.4 or later |
| Tested on | 2.4.8 and 2.4.9 |
| PHP | 7.4 or later (any version your Magento release supports) |

<!-- mcm-screenshots:start -->
## Video guide

[![Security Headers for Magento 2 video guide](docs/guide-poster.jpg)](docs/guide.mp4)

Click the image to watch the video guide (MP4).

## Screenshots

![Security Headers for Magento 2: One settings page for five headers](docs/security-headers-settings.png)
*One settings page for five headers* Turn on HSTS, Referrer-Policy, Permissions-Policy, X-Content-Type-Options and Cross-Origin-Opener-Policy, pick their values, and choose storefront, admin or both. Each group explains what can break.

![Security Headers for Magento 2: Headers with the module off](docs/headers-before.png)
*Headers with the module off* With the module set to Enabled = No, the storefront sends only X-Frame-Options and X-Content-Type-Options, and the REST API does not send nosniff at all.

![Security Headers for Magento 2: Headers with the module on](docs/headers-after.png)
*Headers with the module on* With the module on, the same two requests also return Referrer-Policy, Permissions-Policy and Cross-Origin-Opener-Policy, and REST responses get nosniff. Headers Magento already sends are left alone.

![Security Headers for Magento 2: Check any URL from the command line](docs/headers-check-command.png)
*Check any URL from the command line* bin/magento mconnect:headers:check lists seven security headers for a URL and says which are missing. Here only HSTS is missing, because this local store runs on plain http.

![Security Headers for Magento 2, step by step](docs/flow.gif)

<!-- mcm-screenshots:end -->

## Install with Composer

```bash
composer config repositories.magento2-security-headers vcs https://github.com/mcsventures/magento2-security-headers
composer require mconnect/module-security-headers:^1.0
bin/magento module:enable Mconnect_SecurityHeaders
bin/magento setup:upgrade
bin/magento setup:di:compile        # production mode only
bin/magento cache:flush
```

## Install manually

Copy the repository contents to `app/code/Mconnect/SecurityHeaders`, then run the same `bin/magento` commands as above.

## Check that it works

Run the check command against your store. Replace the domain with yours:

```bash
bin/magento mconnect:headers:check https://your-store.com/
```

With the defaults you should see Referrer-Policy, Permissions-Policy, X-Content-Type-Options and X-Frame-Options as present. The command does not follow redirects. If it reports a redirect, run it again with the URL it shows.

Then check a CSS file and a product photo, because Magento doesn't send those itself. This is what we got for a CSS file on our Magento 2.4.8 test store on Apache, with this module on (table borders left out):

```console
$ bin/magento mconnect:headers:check http://localhost/magentoextension/static/version1797655249/frontend/Magento/luma/en_US/mage/calendar.css
HTTP status: 200
Strict-Transport-Security    missing
Content-Security-Policy      missing
X-Frame-Options              missing
X-Content-Type-Options       missing
Referrer-Policy              missing
Permissions-Policy           missing
Cross-Origin-Opener-Policy   missing
7 of 7 missing.
```

To cover those files, set the header in the web server or the CDN. On nginx, Magento's `nginx.conf.sample` has its own `add_header` lines inside the blocks for `/static/` and `/media/` files, and nginx ignores headers from the level above when a block has its own. So the new line has to go inside those blocks, next to the `X-Frame-Options` line:

```nginx
add_header X-Content-Type-Options "nosniff" always;
```

Reload nginx and run the command on the same file again to see that it arrives.

You can also look at the raw headers with curl. This also shows a header that arrives twice:

```bash
curl -sI https://your-store.com/ | grep -iE "strict-transport|referrer-policy|permissions-policy|x-content-type|cross-origin-opener"
```

If you use Varnish, flush it after changing settings, since cached pages keep the headers they were stored with. With the built-in full page cache the module adds the headers each time a page is sent, so a config cache flush is enough.

## Uninstall

```bash
bin/magento module:disable Mconnect_SecurityHeaders
composer remove mconnect/module-security-headers
bin/magento setup:upgrade
bin/magento cache:flush
```

To remove the saved settings as well:

```sql
DELETE FROM core_config_data WHERE path LIKE 'mconnect_security_headers/%';
```

## Need help with your store?

This module is free under the MIT license and comes without warranty. Report problems in [GitHub issues](https://github.com/mcsventures/magento2-security-headers/issues).

M-Connect Media builds and maintains Magento 2 stores and extensions. If you want someone to check your headers, CSP and server setup together, see our [Magento security audit](https://www.mconnectmedia.com/magento-security-audit) and [Magento support plans](https://www.mconnectmedia.com/magento-support-services), or [contact us](https://www.mconnectmedia.com/contact).

Our [Magento support plans](https://www.mconnectmedia.com/magento-support-services) include header and CSP changes after each Magento release, and our [Magento module development](https://www.mconnectmedia.com/magento-module-development) team writes CSP whitelist modules for your own scripts.

## More free extensions from M-Connect Media

- Payflow Guard: [GitHub](https://github.com/mcsventures/magento2-payflow-guard), [product page](https://www.mconnectmedia.com/magento-2-payflow-guard.html)
- Store Health Check: [GitHub](https://github.com/mcsventures/magento2-store-health-check), [product page](https://www.mconnectmedia.com/magento-2-store-health-check.html)
- Spam Registration Blocker: [GitHub](https://github.com/mcsventures/magento2-spam-registration-blocker), [product page](https://www.mconnectmedia.com/magento-2-spam-registration-blocker.html)
- Admin Login Alert: [GitHub](https://github.com/mcsventures/magento2-admin-login-alert), [product page](https://www.mconnectmedia.com/magento-2-admin-login-alert.html)
- Cron Watchdog: [GitHub](https://github.com/mcsventures/magento2-cron-watchdog), [product page](https://www.mconnectmedia.com/magento-2-cron-watchdog.html)

- Log and DB Cleaner: [GitHub](https://github.com/mcsventures/magento2-log-db-cleaner) | [Product page](https://www.mconnectmedia.com/magento-2-log-db-cleaner.html)

- Layered Navigation Noindex: [GitHub](https://github.com/mcsventures/magento2-layered-nav-noindex) | [Product page](https://www.mconnectmedia.com/magento-2-layered-nav-noindex.html)

- CMS Script Watch: [GitHub](https://github.com/mcsventures/magento2-cms-script-watch) | [Product page](https://www.mconnectmedia.com/magento-2-cms-script-watch.html)

- Admin Account Alert: [GitHub](https://github.com/mcsventures/magento2-admin-account-alert) | [Product page](https://www.mconnectmedia.com/magento-2-admin-account-alert.html)

- CSP Report Collector: [GitHub](https://github.com/mcsventures/magento2-csp-report-collector) | [Product page](https://www.mconnectmedia.com/magento-2-csp-report-collector.html)

- Failed Payment Log: [GitHub](https://github.com/mcsventures/magento2-failed-payment-log) | [Product page](https://www.mconnectmedia.com/magento-2-failed-payment-log.html)

- Pending Order Cancel: [GitHub](https://github.com/mcsventures/magento2-pending-order-cancel) | [Product page](https://www.mconnectmedia.com/magento-2-pending-order-cancel.html)

- Email Log: [GitHub](https://github.com/mcsventures/magento2-email-log) | [Product page](https://www.mconnectmedia.com/magento-2-email-log.html)

- CMS Revision History: [GitHub](https://github.com/mcsventures/magento2-cms-revision-history) | [Product page](https://www.mconnectmedia.com/magento-2-cms-revision-history.html)

- Low Stock Digest: [GitHub](https://github.com/mcsventures/magento2-low-stock-digest) | [Product page](https://www.mconnectmedia.com/magento-2-low-stock-digest.html)

- Guest Cart Guard: [GitHub](https://github.com/mcsventures/magento2-guest-cart-guard) | [Product page](https://www.mconnectmedia.com/magento-2-guest-cart-guard.html)

- Admin Action Log: [GitHub](https://github.com/mcsventures/magento2-admin-action-log) | [Product page](https://www.mconnectmedia.com/magento-2-admin-action-log.html)

- Admin Session Manager: [GitHub](https://github.com/mcsventures/magento2-admin-session-manager) | [Product page](https://www.mconnectmedia.com/magento-2-admin-session-manager.html)

- Category Mass Assign: [GitHub](https://github.com/mcsventures/magento2-category-mass-assign) | [Product page](https://www.mconnectmedia.com/magento-2-category-mass-assign.html)

- Order Fraud Hold: [GitHub](https://github.com/mcsventures/magento2-order-fraud-hold) | [Product page](https://www.mconnectmedia.com/magento-2-order-fraud-hold.html)

- Guest Coupon Limit: [GitHub](https://github.com/mcsventures/magento2-guest-coupon-limit) | [Product page](https://www.mconnectmedia.com/magento-2-guest-coupon-limit.html)

- Order Comment Author: [GitHub](https://github.com/mcsventures/magento2-order-comment-author) | [Product page](https://www.mconnectmedia.com/magento-2-order-comment-author.html)

- Group Minimum Order: [GitHub](https://github.com/mcsventures/magento2-group-minimum-order) | [Product page](https://www.mconnectmedia.com/magento-2-group-minimum-order.html)

- Salable Qty Fixer: [GitHub](https://github.com/mcsventures/magento2-salable-qty-fixer) | [Product page](https://www.mconnectmedia.com/magento-2-salable-qty-fixer.html)

- Promo Mass Actions: [GitHub](https://github.com/mcsventures/magento2-promo-mass-actions) | [Product page](https://www.mconnectmedia.com/magento-2-promo-mass-actions.html)

All our Magento 2 extensions: https://www.mconnectmedia.com/magento-2-extensions.html

## License

MIT. See [LICENSE](LICENSE).
