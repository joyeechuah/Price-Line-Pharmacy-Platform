# Figma implementation report

Redesign of the Price Line Pharmacy platform to follow the Figma Make design "Redesign Pharmacy Shopping Experience". Branch `figma-redesign`, started from `main` at `f9414c4`.

The Figma output was used as a visual reference only. The existing PHP, PDO, MySQL, HTML, CSS and JavaScript structure is kept. No framework, CSS library or build step was added, and Bootstrap was removed.

## What was implemented

### Phase 1: design foundation
- Design tokens, type scale, buttons, fields, panels, badges, stock labels, alerts, breadcrumbs, checkout steps, tables, empty states, a confirm dialog and a toast in `CSS/base.css`. See [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md).
- New shop header (`includes/navbar.php`, `CSS/navbar.css`): delivery strip, logo, search, account and cart with item count, and a category row. On phones a menu button folds the category row away, and Escape closes it.
- New footer (`includes/footer.php`, `CSS/footer.css`) with "Shop by category" and "Customer services" columns, plus a compact staff footer.
- New staff workspace shell (`includes/staff-navbar.php`, `CSS/admin.css`): navy sidebar, white top bar with breadcrumb, user and Log out. Links are limited by role, as before.
- Inline SVG icons (`includes/icons.php`) and an icon-only logo mark (`images/logo-mark.png`, cropped from the existing logo).
- `js/site.js` rewritten: phone menu, steppers, password toggle, add to cart without reloading, live filter, filter auto-apply, confirm dialog and carousel. Everything still works without JavaScript.

### Phase 2: storefront
- Homepage: three-slide hero carousel. Slide 1 is the Figma slide (headline, description and "Shop now" beside the pharmacist photo from the Figma file, `images/pharmacy-care.webp`); slides 2 and 3 are the "Quality healthcare" and "Hot items" banners shown in full (they load after the page has finished loading), a trust row, category cards with live product counts, "Everyday essentials" (the first in-stock product from each of four categories), and the pharmacist band.
- Catalogue (`customer/products.php`): breadcrumb, filters for category (with counts), price range and in stock only, a result count, sort (featured, price both ways, name), category banner, empty state. Filters and sort are read from fixed lists and the query uses bound values.
- Product details (`customer/product.php`, new): image, category, name, description, price, stock, quantity and Add to cart, a link to ask a pharmacist, and more products from the same category. Archived or missing products return a 404 page.
- Shared product card (`renderProductCard()` in `includes/catalogue.php`) with stock state and a "Sold out" state.

### Phase 3: customer experience
- Cart: checkout steps, item lines with stepper, Update and Remove, an order summary, "No online payment is collected", and for guests "Log in to check out" with "Your items stay in your cart when you log in".
- Checkout: delivery details and order summary. After a successful order the customer now lands on a new confirmation page (`customer/order-confirmation.php`) that only opens the customer's own orders.
- My account (`customer/orders.php`): account menu and expandable order rows with status badges, items at their purchase price, address and contact number.
- Ask a pharmacist (`customer/consultation.php`): form, a "Before you send a request" panel and the request history.
- Log in and registration: centred cards with a short message that explains why log in is needed (checkout, consultations or another protected page).
- Membership benefits: account panel, three benefit cards, the note "This platform does not track or redeem reward points." and the steps to get started.

### Phase 4: staff
- Admin overview: stat tiles from live counts (pending orders, low or out of stock products, pending consultations, customer accounts), a "Keep orders moving" banner when orders are pending, a recent orders table and quick links.
- Products and inventory: table with search, category, status and stock filters. The add and edit form opens on request. Remove asks for confirmation in a dialog and still archives products that have orders.
- Orders: table with a status filter and an order detail panel with the next status step. A message says whether the status changed.
- Users and access: table with search and role filter; create and edit form; confirmation dialog for removal. The existing rules (only admin, accounts with orders, own role) are unchanged.
- Consultations (admin and pharmacist): one shared table with a status filter. Only the admin can delete. The pharmacist overview shows counts and the next request to contact.

## Deviations from the Figma design

| Figma | Implemented | Reason |
| --- | --- | --- |
| Three hero slides in the Figma split style | Slide 1 follows Figma, using its pharmacist photo. Slides 2 and 3 are the existing "Quality healthcare" and "Hot items" banners, shown whole and full width, each one a link whose alt text repeats the words printed on it. The vitamins banner is no longer in the hero (it is still the catalogue's vitamins banner). | Figma only supplied one hero photo. The banners already carry their own headline and "Shop Now" button, so showing them whole avoids repeating that text. Slide order and content chosen by the owner after review. |
| Brand name above each product name | Category name | The database has no brand column. Adding one would change the schema. |
| "Personal information" item in the account menu | Not added | There is no profile editing feature. Adding a non-working link would mislead customers. |
| Pack size choices on product details | Not added | Products have no size variants in the database. |
| Ask a pharmacist form for guests | Guests are sent to log in first, with a message saying why | Consultations belong to customer accounts. This keeps the existing behaviour and access control. |
| "Order #1049 received" style numbers | Real order numbers | Order IDs come from the database. |
| Add button 44px high on product cards | 40px small button | It fits two cards per row on phones. It is still well above the 24px minimum. |
| British spelling in every product name | Product names as stored | Names such as "CeraVe Moisturizing Cream" are real product names in the database and were not edited. |
| Category labels | "Mum & baby" and "Healthy food & drinks" are display names | The database values ("Mom and Baby", "Healthy Food and Beverages") are unchanged so existing data and orders still match. |
| Staff top bar "Exit preview" | Log out button | "Exit preview" is part of the Figma prototype, not a site feature. |
| Not in Figma | Emergency note on Ask a pharmacist ("not for emergencies, call 999") | A safety note for a non-urgent service. It makes no medical claim. |

## Behaviour changes (all intended)
- After checkout the customer sees the confirmation page instead of going straight to My orders. The order is already saved before this page loads.
- Admin product saving now also checks that the category is one of the five categories. Before, any non-empty value was accepted.
- Admin order status changes and consultation actions now show a success or "not changed" message, and keep the selected order or filter open.
- Bootstrap (CSS and JavaScript from a CDN) is no longer loaded.
- `CSS/pharmacist.css` was removed. The pharmacist pages use `CSS/admin.css` like the other staff pages.

## Testing

All tests ran against a copy of the site and the throwaway database `price_line_pharmacy_tmptest`, built from `pharmacy.sql` plus synthetic records (customers "Aina Test" and "Daniel Test" with `example.test` addresses, three orders, two consultations, one product out of stock, one with 3 left and one archived product that appears in an order). The development database was not changed.

### Static checks
- `php -l` on every PHP file: no syntax errors.
- `node --check js/site.js`: no errors.

### Responsive and accessibility audit (Playwright, Chromium)
30 page and role combinations (guest, customer, admin, pharmacist, storekeeper) at 320, 390, 768, 1024, 1440 and 1920px: 180 page views.

| Check | Result |
| --- | --- |
| Horizontal page overflow | None |
| PHP warnings or errors in pages or the server log | None |
| JavaScript errors | None |
| Broken images, images without alt | None |
| Unlabelled form fields, duplicate IDs | None |
| One `h1` and one `main` per page, `lang` set | All pages |
| Text contrast below 4.5:1 | Only the disabled "−" stepper button (disabled controls are exempt) |
| Failed requests | Only `product.php?id=999`, which is meant to return 404 |
| Controls without a name | Only "Apply filters" and "Clear filters" while the filter panel is folded on phones. Folded content is not shown to anyone. |
| Targets under 24px | Only product name links, whose click area is the whole product card |

Before the redesign the same audit found footer and "Back to Home" links under 24px high and a homepage without a `main` landmark. Both are fixed.

Keyboard: the skip link is the first tab stop and moves focus to the main content. Every focused element shows a 3px outline. The confirm dialog takes focus, closes with Escape and returns focus to the button.

### Functional regression tests (Playwright): 77 passed, 0 failed
- Catalogue: 14 active products listed, archived product hidden, sold-out product shows a disabled button.
- Guest cart: add without reload, toast, stock limit on the product page and in the cart, quantity update.
- Guest checkout asks for log in; after log in the guest cart is merged into the account and the customer returns to checkout.
- Checkout: confirmation page, stock reduced, cart emptied, order total equals the sum of its items. A customer cannot open another customer's confirmation.
- Order history opens the new order and still shows the archived product in an old order.
- Consultation: valid request saved and listed; past date rejected.
- Log out; registration creates a customer account and logs in.
- Search, category links, price filter auto-apply, sort by price, in stock filter, hostile query values.
- Carousel next button; phone menu opens and closes with Escape.
- Role access: 14 checks across guest, customer, pharmacist, storekeeper and admin.
- Staff products: missing image rejected with the form kept, add, edit, cancel in the dialog keeps the product, delete an unordered product, archive an ordered product with its order items kept, archived filter, restore, low stock filter.
- Staff orders: status filter, pending to shipped to delivered with messages.
- Staff users: create a storekeeper, role filter, account with orders cannot be removed, staff account removed.
- Consultations: admin marks contacted and deletes after confirming; pharmacist filter keeps its selection, pharmacist has no delete button; pharmacist and storekeeper see only their own links.

### Screenshots
Before and after screenshots of the main pages at 1440px and 390px are in [screenshots](screenshots). They show only synthetic test data. They were compared by eye with the Figma preview; no pixel comparison was made.

## Files

New: `customer/product.php`, `customer/order-confirmation.php`, `includes/icons.php`, `includes/catalogue.php`, `includes/consultation-table.php`, `images/logo-mark.png`, `docs/DESIGN_SYSTEM.md`, this report and `docs/screenshots/`.

Changed: all page files (`homepage.php`, `login.php`, `register.php`, `membership-benefits.php`, `customer/*.php`, `admin/*.php`, `pharmacist/*.php`), `includes/navbar.php`, `includes/footer.php`, `includes/staff-navbar.php`, `includes/cart.php` (shared add-to-cart check), every CSS file, `js/site.js` and `README.md`.

Removed: `CSS/pharmacist.css`.

## Known limitations
- Only Chromium was tested automatically. Firefox and Safari were not run.
- Screen reader testing was not done with a real screen reader. Names, roles and landmarks were checked with scripts.
- The live filter on the catalogue only filters the products already on the page. Pressing Search asks the server, as before.
- Product and banner images are the existing files. Some are large PNGs, and there is no image resizing.
- The Inter font loads from Google Fonts. Without a connection the system font is used.
- Phone screenshots of staff tables need sideways scrolling inside the table box.
