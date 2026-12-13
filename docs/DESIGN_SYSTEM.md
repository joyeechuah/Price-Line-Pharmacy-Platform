# Price Line Pharmacy design system

This is the design system behind the December 2026 redesign. It follows the Figma Make design "Redesign Pharmacy Shopping Experience" and is built with plain CSS, PHP includes and a small vanilla JavaScript file. There are no frameworks and no build step.

## Files

| File | What it holds |
| --- | --- |
| `CSS/base.css` | Design tokens, reset, typography, buttons, forms, panels, badges, stock labels, alerts, breadcrumbs, checkout steps, tables, empty states, the confirm dialog and toast. Every page loads it first. |
| `CSS/navbar.css` | Shop header: delivery strip, logo, search, account and cart, category row and the phone menu. |
| `CSS/footer.css` | Shop footer and the compact staff footer. |
| `CSS/homepage.css` | Hero carousel, trust row, category cards, everyday essentials and the pharmacist band. |
| `CSS/customer.css` | Product cards, catalogue and filters, product details, cart, checkout, confirmation, My account, consultations, and the log in and registration cards. |
| `CSS/membership-benefits.css` | Membership benefits page. |
| `CSS/admin.css` | Staff workspace (admin, storekeeper and pharmacist): sidebar, top bar, stat tiles, filter bar, tables, forms and detail panels. |
| `includes/icons.php` | `icon($name, $size)` returns an inline SVG icon (Lucide style, 2px stroke). Icons are decorative (`aria-hidden`), so every control also has visible or screen-reader text. |
| `includes/catalogue.php` | Shared shop helpers: category list and display names, `stockStatus()`, `formatPrice()`, `formatDate()`, `statusBadge()` and `renderProductCard()`. |
| `includes/consultation-table.php` | The consultation request table shared by the admin and pharmacist pages. |
| `js/site.js` | Phone menu, quantity steppers, password show and hide, add to cart without reloading, live catalogue filter, filter auto-apply, confirm dialog and the hero carousel. |

Load order on every page: `base.css`, then `navbar.css` and `footer.css` where used, then the area file (`customer.css`, `homepage.css`, `membership-benefits.css` or `admin.css`).

## Tokens

All colours are hex values, defined once in `:root` in `CSS/base.css`.

### Colour

| Token | Hex | Use |
| --- | --- | --- |
| `--c-navy` | `#092E48` | Headings, prices, staff sidebar |
| `--c-ink` | `#132D3E` | Body text |
| `--c-muted` | `#4C6070` | Secondary text |
| `--c-field` | `#708697` | Input and secondary button borders |
| `--c-rule` | `#D9E2E8` | Card borders and dividers |
| `--c-surface` | `#F5F8FA` | Page bands, table heads, footer |
| `--c-white` | `#FFFFFF` | Cards and inputs |
| `--c-blue` | `#07549A` | Links, search, staff primary actions |
| `--c-blue-dark` | `#063F73` | Hero heading, secondary button text |
| `--c-blue-soft` | `#EAF4FC` | Top strip, information notes |
| `--c-green` | `#146344` | Main shop action, in stock, eyebrows |
| `--c-green-dark` | `#0E4A33` | Green button hover |
| `--c-green-soft` | `#EAF4EF` | Success notes, pharmacist band |
| `--c-teal` / `--c-teal-soft` | `#15596C` / `#E8F3F6` | Category icon tiles |
| `--c-amber` / `--c-amber-soft` | `#7A4B00` / `#FFF3DC` | Low stock, pending status |
| `--c-danger` / `--c-danger-soft` | `#A52F2F` / `#FBEDEC` | Errors, remove and delete |
| `--c-focus` | `#0668B7` | Keyboard focus outline |
| `--c-brand-blue` / `--c-brand-green` | `#012D76` / `#2AB706` | Logo colours, used in the wordmark |

Text colour pairs were checked for WCAG 2.2 AA contrast (4.5:1 for text) by the automated audit on every page.

### Type

- Font: Inter (Google Fonts, weights 400 to 800), falling back to the system sans-serif.
- Sizes: display `clamp(34px, 4vw, 54px)`, page title `clamp(30px, 3.2vw, 42px)`, section heading `clamp(24px, 2.4vw, 32px)`, subheading 20px, body 16px, small 14px, tiny 13px.
- Eyebrows above headings: 12px, weight 700, uppercase, green.
- Prices use tabular figures and are always shown as `RM 0.00`.

### Space, shape and size

- Spacing steps of 8px: `--space-1` (8) to `--space-8` (64).
- Radius 8px for cards, fields and buttons, 12px for the log in card and dialog, and pill radius for badges.
- Shadow `0 8px 30px #11375414`, used only on hover and for floating parts.
- Controls are 44px high. Links and buttons are at least 24 by 24px; product name links use the whole card as their click area.
- Content width 1280px with a responsive gutter `clamp(16px, 4vw, 40px)`.

## Components

| Component | Classes | Notes |
| --- | --- | --- |
| Buttons | `.btn` (green), `.btn-blue`, `.btn-secondary`, `.btn-danger`, `.btn-link` (`.is-danger`), `.btn-sm`, `.btn-block` | Green is the shop's main action, blue is checkout and staff actions. Disabled buttons are greyed out. |
| Fields | `.field`, `label`, `.hint`, inputs, `select`, `textarea`, `.checkbox` | Hints sit under the label and are linked with `aria-describedby`. |
| Stepper | `.stepper` | Added by `site.js` around `input.quantity-input`. Without JavaScript the number box still works. |
| Panels | `.panel`, `.panel-muted`, `.panel-title`, `.panel-heading`, `.icon-tile` | |
| Badges | `.badge`, `.badge-success`, `.badge-info`, `.badge-warning`, `.badge-danger` | `statusBadge()` maps pending, shipped, delivered and contacted to these. |
| Stock labels | `.stock.stock-in`, `.stock-low`, `.stock-out` | From `stockStatus()`. Five or fewer is "Only N left". |
| Alerts | `.alert` plus `.alert-info`, `.alert-warning`, and the message classes `.customer-success`, `.customer-error`, `.admin-success`, `.admin-error` | The message class names are kept because `site.js` reads them from the server's answer when adding to cart. |
| Product card | `renderProductCard()` | Category, name (the link covers the whole card), stock, price and an Add button. Out of stock shows a disabled "Sold out" button. Staff accounts see no Add button. |
| Breadcrumb | `.breadcrumb` | |
| Checkout steps | `.steps` with `.is-current` and `.is-done` | Cart, Checkout, Confirmation. |
| Tables | `.table-wrap`, `.table`, `.num`, `.actions`, `.cell-title`, `.cell-sub` | Tables scroll sideways inside their box on small screens. |
| Empty state | `.empty-state` | Says what is missing and what to do next. |
| Confirm dialog | `button[data-confirm]` with optional `data-confirm-action` | `site.js` opens a native `<dialog>`. Without `<dialog>` support it falls back to `confirm()`, and without JavaScript the form submits straight away, as before. |
| Toast | `.toast` | Announces add-to-cart results (`role="status"`). |

## Layout

- Shop pages: sticky header, `.page-head` band with breadcrumb and title, then `.container` content and the footer.
- My account: left menu (`.account-nav`) and content. On phones the menu becomes a row you can scroll sideways.
- Staff workspace: `body.staff-page` is a grid with a 248px navy sidebar, a 64px white top bar, the page and a compact footer. At 960px and below the sidebar becomes a top bar with links you can scroll sideways.
- Breakpoints used: 1100px (category row scrolls), 1024px (checkout and consultations stack), 960px (staff sidebar), 860px (catalogue filters, account menu and product details stack; the hero image goes on top), 760px (phone header with menu button), 600px (two product columns, compact cart lines) and 360px (one product column).

## Accessibility rules

- Every page has one `h1`, one `main#main-content` and a skip link.
- Focus is a 3px `--c-focus` outline on every interactive element.
- Icons are hidden from screen readers. Icon-only controls have visually hidden text.
- Repeated buttons (Edit, Remove, Add) include the item name in visually hidden text or `aria-label`.
- Motion respects `prefers-reduced-motion`.
- Language is `en-GB`. Copy uses British English, sentence case, RM prices, and no em dashes.
