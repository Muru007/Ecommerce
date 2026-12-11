URBAN SOURCE SUPPLIERS - cPanel install (PHP 8+, MySQL)
1. cPanel > MySQL Databases: create a database + user, add user to DB (All Privileges).
2. Edit config.php with the DB name, user, password.
3. Upload the CONTENTS of this folder into public_html (domain root) via File Manager.
4. Visit yourdomain/install.php, create your super-admin login, then DELETE install.php.
5. Log in at yourdomain/admin/ and add products and categories.
Use HTTPS (cPanel > SSL/TLS Status > AutoSSL). Backup: cPanel > Backup + phpMyAdmin Export, plus the uploads/ folder.

ROLES
Customer: no account needed (guest checkout; name + phone required).
Admin roles: Super (everything incl. admins) | Manager (products, categories, banners, orders, enquiries) | Staff (orders, enquiries).

DELIVERABLES: storefront (home slider, Trending/New/Hot Deals, shop filters, product pages, cart, wishlist, checkout: WhatsApp/Delivery/Collection/Cash on collection, contact, about), admin (dashboard, products w/ multi-image WebP upload, categories, banners, orders & payment status, enquiries, admin users), install script, SEO slugs.

ADMIN BACKEND (v2)
Files: admin/index.php (router, login, layout), admin/inc/*.php (one module each), admin/admin.css, admin/admin.js.
New modules: Customers (built from orders, grouped by phone), Reports (sales by product/category, CSV exports), Analytics & Integrations (Super admin only).
Roles: Super = everything | Manager = + products, categories, banners, reports | Staff = dashboard, orders, customers, enquiries.
Settings table is created automatically on first admin load (also added to install.php). Storefront can read the saved GA4/GTM config with analyticsConfig() in lib.php (not output anywhere yet).
Dates use Africa/Nairobi; if order times look shifted, change date_default_timezone_set() in admin/inc/core.php to match your MySQL server timezone.

CUSTOMER ACCOUNTS (v7)
Files: login.php (Login / Create Account), account.php (overview, orders + tracking, order details, wishlist, account details), auth.php (auth helpers, auto-creates tables customers, customer_wishlist, customer_tokens and orders.customer_id on first use).
Sign-up needs only phone + password; email optional. Passwords use password_hash; 5 failed logins lock the account 15 min; 'keep me signed in' uses a hashed rotating token. Wishlist merges into the account on login. Guest checkout still works; logged-in orders are linked to the account.
Homepage Trending / New Arrivals / Hot Deals become 2-up swipe carousels at 768px and below (desktop unchanged).


=====================================================================
UPDATE v8  -  Branding, contact management, Add to Cart reliability
=====================================================================
DEPLOY: upload/overwrite the files from this package. Keep your existing
config.php, uploads/ and assets/img/ folders. No database changes are needed
(the existing `settings` table is used). A /sessions folder is created
automatically (private, 30-day carts); if your host forbids that, PHP falls
back to its default session folder.

NEW ADMIN SCREENS (Super admin only, System menu)
 * Site Settings & Branding  (?p=brand)
     site name / short name / tagline / meta description / footer text,
     primary logo, alternative (dark-background) logo, favicon + app icon,
     social share image, primary & secondary theme colours with live preview
     and contrast check, announcement bar text + on/off.
 * Contact & WhatsApp  (?p=contact)
     WhatsApp number + message templates ({name} {product} {ref}), floating
     help button on/off, two phones, two emails, address, pickup location,
     map text + directions link, opening hours, social links.
 All storefront pages read these through site(), waLink(), telHref(),
 logoTag() and brandCss() in lib.php. Do not hardcode contact details in pages.
 config.php PHONE / WA / EMAIL / ADDR are now only first-run defaults.
 Leaving the WhatsApp number empty hides every WhatsApp button and the
 WhatsApp checkout option.

 To let Managers use these screens too, change ['super'] to $mg for the
 'brand' / 'contact' lines in admin/index.php.

ADD TO CART FIXES (see assets/app.js, lib.php, cart.php)
 1. Sessions expired after ~24 min idle (CSRF failed -> forced page reload,
    cart lost). Cookie/GC lifetime is now 30 days in a private folder, and a
    stale token is silently refreshed and the request retried once.
 2. Quantity box used native validation: an empty/over-max value blocked the
    submit with no message (invisible in in-app browsers). Forms are now
    novalidate; quantity is clamped in JS and on the server.
 3. A hanging request left the button stuck in "loading" forever (and the
    button was restored from the wrong label on quick double taps). Requests
    now time out after 15s, buttons always reset, labels restore correctly.
 4. Back/forward cache could restore the page with a frozen button: reset on pageshow.
 5. Home slider script crashed when no banners were active, which silently
    disabled ALL later JavaScript (AJAX cart, drawer, wishlist, search).
    Fixed, and every script block is now isolated.
 6. Carousel drag detection could swallow a real tap; threshold raised and reset.
 7. Reveal animation could leave very tall product blocks invisible.
 8. Stray PHP notices could corrupt the JSON reply: output is now discarded.
 9. Cart session is pruned of removed/out-of-stock items so counts match.
 Feedback: toast + inline message under the button for success and each error.

OTHER FIXES: contact form (validation, spam honeypot, no re-submit on refresh),
hero hidden when there are no banners, absolute OG image URL, PWA manifest now
generated from branding (manifest.php), service worker cache bumped to v8.

UPDATE v8.1
 * Branding colours: any valid hex colour is accepted. The 4.5:1 / 3:1 contrast rules were removed.
   (Text on the primary colour still switches between dark/white automatically.)
 * Page navigation: the old fade-to-blank + 230 ms delay is gone. Links now navigate immediately, with a slim
   progress bar at the top (plus a small "Still loading..." chip if a page takes over 2.5 s) on the storefront
   and in the admin. Browsers that support it also get a short cross-fade between pages.

UPDATE v8.2
 * Admin > Categories now repairs itself (missing columns, blank names/slugs, orphaned products, crashed table) and has a "Repair table" button. Database errors are shown on the page instead of a blank screen.


=====================================================================
UPDATE v9  -  Mobile menu fix, Product Types & Variations, step-by-step product editor
=====================================================================
DEPLOY: upload/overwrite the files from this package. Keep your existing config.php, uploads/ and assets/img/.
DATABASE: nothing to run by hand. The first page load after upload adds the new columns/tables automatically
(products.type/sku/short_desc/manage_stock/stock_status/low_stock/max_qty/meta_title/meta_desc/price_max,
product_attributes, product_attr_values, product_variations, product_variation_values, order_items.variation_id/sku).
Existing products become "Simple" products and keep working unchanged.

1. MOBILE MENU (assets/app.js)
   The drawer now has ONE controller (window.__ussMenu). It closes only when the visitor closes it: close button,
   tap on the dark backdrop (ignored during the first 400ms of opening), tapping a navigation link, Escape, or the
   screen growing to desktop width. Scrolling, address-bar resizes, timers, carousel/search/widget handlers and
   page-lifecycle events cannot close it, and a guard restores the open state if any other script strips it.
   Also adds aria-expanded/aria-hidden and keyboard focus handling.

2. PRODUCT TYPES & VARIATIONS
   Simple product: one price, one stock count.
   Variable product: attributes (Size, Colour, Material, any custom name) with values; attributes marked
   "Used for variations" generate every combination (max 120 per product). Each variation has its own SKU,
   regular price, sale price, stock (empty = not tracked), image (from the gallery) and an active switch.
   Attributes not used for variations are shown as specifications on the product page.
   Attributes, values, variations, bulk edits and gallery images are all saved by AJAX - no page reloads.
   Store: product page shows option buttons (colour swatches supported); price, stock, SKU and image update as
   options are picked; sold-out and impossible combinations are marked. Shop cards show "From KES x" and a
   "Select options" button. The cart, checkout and orders store the chosen variation (name shows e.g. "Tee (Size: L, Colour: Red)")
   and variation stock is deducted when an order is placed.
   Note: adding/removing/toggling a variation ATTRIBUTE resets existing variations (you are asked to confirm);
   adding a value to an existing attribute keeps them and you just generate the missing ones.

3. ADMIN PRODUCT EDITOR (admin/inc/products.php, admin.js, admin.css)
   Six steps: Basic Information | Images & Gallery | Attributes & Variations | Pricing / Variation Pricing & Stock |
   Inventory & Availability | SEO & Publishing. Per-step validation, "Save draft" at any time, responsive layout.
   SEO step: editable URL, SEO title, meta description with live search preview. Product pages also output a
   canonical link and schema.org Product JSON-LD.
   Inventory: track stock or mark always-available, low-stock threshold, max per order.
   A new product becomes a hidden draft row as soon as you add an image/attribute (needed to store them); empty
   "Untitled product" drafts can be deleted from the product list.
