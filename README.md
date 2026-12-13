# Mini Project Journal

- **Student Name:** Chuah Jo Yee
- **Project Title:** Price Line Pharmacy Platform
- **Start Date:** 24/9/2026
- **End Date:** 14/10/2026

---

## Project Overview

> Briefly describe your project idea, what problem it solves, and what you aim to build.

A web application where customers browse, search and order pharmacy products online, with a cart, checkout and pharmacist consultation requests.

Customers often need to visit a pharmacy in person to buy everyday medicines and health products, check whether an item is in stock, or ask a pharmacist a question. This platform is for pharmacy customers who want to shop from home, and for pharmacy staff who need one place to manage products, stock and customer enquiries. Customers can search products by category, order online and request a call from a pharmacist. Staff get separate, role-limited tools, so each person only handles the work they are responsible for.

---

## Tech Stack

> List the technologies, frameworks, and tools you plan to use.

- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP with PDO
- **Database:** MySQL
- **Other:** XAMPP, MySQL Workbench, Git and GitHub (the homepage carousel used Bootstrap 5 until the December 2026 redesign, which replaced it with a small script in `js/site.js`)

---

## Day 1 — Date: 30/9/2026

### What I planned to do today
- Complete `homepage.php` and `membership-benefits.php`.

### What I actually did
- Refined the homepage header, logo, title, slogan and navigation.
- Positioned Log In and Register at the top-right corner.
- Added a Bootstrap carousel to the hero banner area.
- Styled the product search area and category sections.
- Built "Hot Items" product cards with images, names, prices and Browse Products buttons.
- Adjusted the cards so their prices and buttons aligned.
- Started planning the `membership-benefits.php` page.
- Reviewed my HTML and CSS for errors.

### Blockers / Challenges
- Repeated CSS rules caused conflicting styles, affecting the title's position and background colour.
- Missing commas between selectors prevented styles from applying to both category sections.
- Different product-name lengths caused uneven price and button positions.
- The skincare banner had different proportions from the vitamins banner, making it difficult to match their sizes without cropping or stretching.
- Incorrect HTML closing-tag order and image paths needed correction.
- Some skincare product details were still unfinished.

### What I learned
- A comma groups CSS selectors, while `>` selects direct children.
- Later CSS rules can override earlier rules with equal specificity.
- CSS Grid helps organise layouts, while Flexbox and `margin-top: auto` can align content within product cards.
- `object-fit: contain`, `cover` and `fill` handle images differently: preserving the whole image, cropping it, or stretching it.
- HTML elements must close in the correct nesting order, and image URLs should use forward slashes.
- Responsive styles are needed to keep navigation and product cards usable on smaller screens.

---

## Day 2 — Date: 1/10/2026

### What I planned to do today
- Complete `homepage.php` today and start working on `register.php` and `login.php`.

### What I actually did
- Planned the registration and login features for my pharmacy website.
- Reviewed the proposal's ER diagram and drafted SQL for the `price_line_pharmacy` database and `users` table.
- Reviewed changes needed to match the ERD, including `user_id`, `name` and the missing `role` column.
- Worked on making the navigation bar sticky.
- Improved the appearance of the top-right Log In and Register links with button styling and blue-and-green colours.

### Blockers / Challenges
- My initial SQL used different column names from the ERD and did not include user roles.
- I needed guidance on connecting the database structure to registration and login.
- Some CSS properties, such as `box-shadow`, were unfamiliar, so I chose simpler styling.
- The account links needed more visual emphasis against the header background.

### What I learned
- User roles distinguish customers from admins, pharmacists and storekeepers.
- Passwords should be stored as hashes, and email addresses should be unique.
- `CREATE TABLE` creates a table, while `ALTER TABLE` updates an existing structure.
- `position: sticky`, `top: 0` and `z-index` work together to keep navigation visible above other content.
- Padding, borders, background colours and hover styles can make links more noticeable and easier to click.

---

## Day 3 — Date: 4/10/2026

### What I planned to do today
- Continue developing the pharmacy homepage.
- Improve the layout and styling of product sections.
- Set up the database and begin the admin consultation page.

### What I actually did
- Developed the homepage with navigation, promotional banners, a search bar and "Hot Items" product cards.
- Added a Bootstrap carousel for the main banners.
- Adjusted the heading, account links, product prices and buttons to improve alignment.
- Worked on consistent styling for the vitamins and skincare sections.
- Organised project files into customer, admin, pharmacist and storekeeper folders.
- Worked on the database connection and the `users` and `consultations` tables.
- Built the consultation page layout and worked on displaying requests and handling action buttons.

### Blockers / Challenges
- Different product-name lengths caused prices and buttons to appear uneven.
- Banner images had different proportions, making their displayed sizes inconsistent.
- Some CSS rules overlapped or did not apply to the intended section.
- A MariaDB tablespace error interrupted database setup.
- Undefined variables and a duplicated `escape()` function caused PHP errors.
- Connecting forms to database actions was more challenging than creating the page layout.

### What I learned
- How CSS spacing, image sizing and layout rules affect page consistency.
- How the `>` selector targets direct child elements.
- How PHP and HTML work together to display database records.
- Why variables must be initialised before use and functions should not be declared twice.
- How prepared statements pass form values to database queries.
- Why output should be escaped with `htmlspecialchars()`.
- How breaking a page into small steps makes debugging easier.

---

## Day 4 — Date: 5/10/2026

### What I planned to do today
- Complete and test registration and login.
- Set up logout and admin access checks.
- Continue developing the admin pages.
- Upload the updated admin files to GitHub.

### What I actually did
- Connected registration and login to the database and confirmed that the password process worked.
- Styled the registration page to match the login page.
- Worked on redirecting users to the appropriate page after login.
- Added shared authentication checks through `includes/auth.php` and admin role checks.
- Prepared initial versions of the admin orders, users and products pages.

### Blockers / Challenges
- Login initially redirected to the homepage instead of the intended page.

### What I learned
- Login, logout and access checks must use consistent session variables.
- Authentication checks whether someone is logged in, while role checks control access to admin pages.

---

## Day 5 — Date: 6/10/2026

### What I planned to do today
- Reorganise the single `style.css` file into separate CSS files and start working on `products.php`.

### What I actually did
- Separated the CSS into files for different parts of the website.
- Updated the stylesheet links so the pages could load the correct CSS.

### Blockers / Challenges
- Some styles overlapped, making it difficult to decide which file they belonged in.
- I also needed to check the stylesheet paths because pages inside folders use different relative paths.

### What I learned
- I learned how separating CSS makes a project easier to organise and maintain.
- I also learned that incorrect stylesheet paths can cause a page to appear unstyled.

---

## Day 6 — Date: 7/10/2026

### What I planned to do today
- Work on the admin pages, especially `admin/products.php`.

### What I actually did
- Completed the product management page with functions to add, view, edit and delete products.
- Connected the forms to the database using PDO and improved the form layout.

### Blockers / Challenges
- I encountered a duplicate `escape()` function error and problems with the product form's styling.
- I also needed to handle products that could not be deleted because they were referenced by carts or orders.

### What I learned
- I learned how the four CRUD operations work using `INSERT`, `SELECT`, `UPDATE` and `DELETE`.
- I also learned that shared functions should not be declared twice and that foreign keys protect related database records.

---

## Day 7 — Date: 8/10/2026

### What I planned to do today
- Continue the admin pages and begin developing the customer and pharmacist pages.

### What I actually did
- Added sample staff accounts and products to the database.
- Worked on the admin Users and Orders pages.
- Updated storekeeper access to use the shared product-management page.
- Moved the homepage logo into the navbar and adjusted the spacing.
- Adjusted the hero banners and checked the search-bar connection.

### Blockers / Challenges
- Getting the logo size and navbar spacing right took several attempts.
- Different banner sizes caused unwanted gaps.
- Product search could not work yet because the customer products page was unfinished.

### What I learned
- Login redirects and access checks must match each user's role.
- Padding, margins and gaps affect page spacing.
- Incorrect image paths can cause broken images.

---

## Day 8 — Date: 9/10/2026

### What I planned to do today
- Start working on customer-access pages, including product browsing and shopping features.

### What I actually did
- Worked on the customer product page with five product categories, search and Add to Cart buttons.
- Used image placeholders while preparing the actual product pictures.
- Continued developing the cart, checkout, order history and consultation pages.

### Blockers / Challenges
- Connecting the pages required careful checking of product IDs, customer IDs, quantities and prices.
- I also found some PHP and CSS unfamiliar and needed simpler explanations suitable for my current level.

### What I learned
- I learned how forms pass information between pages and how related tables support a shopping cart and orders.
- I also learned why customers should only be able to view their own records and why stock must be checked before placing an order.

---

## Day 9 — Date: 10/10/2026

### What I planned to do today
- Test the existing pages, correct errors, improve the layout and make the product information consistent across the website.

### What I actually did
- Worked on fixing navigation links, displaying login errors and improving form validation.
- Updated the product prices to match the homepage and adjusted the Cart, Log In and Register buttons.
- Started working on allowing visitors to add products to a cart before logging in.

### Blockers / Challenges
- The homepage and product page stored their prices differently, so changes were not automatically reflected on both pages.
- Another challenge was keeping guest-cart items after login while ensuring that checkout required a customer account.

### What I learned
- I learned that information written directly in HTML does not automatically update when database records change.
- I also learned how PHP sessions can retain cart information between pages and why testing the complete shopping process is important.

---

## Day 10 — Date: 11/10/2026

### What I planned to do today
- Test registration, login, logout and access for each user role.
- Check product management, guest carts, checkout, orders and consultations.
- Check navigation links, images and page layouts.
- Fix any problems found and prepare the project for submission.

### What I actually did
- Tested the main website functions, including guest carts, checkout, order history and staff access.
- Connected the homepage product information to the database so names and prices stay consistent with the products page.
- Fixed login redirects, product images in the cart, search behaviour and consultation filters.
- Added product archiving so purchased products can be hidden without removing their order history.
- Made the navbars and main logo styling more consistent across pages.

### Blockers / Challenges
- The homepage and products page previously used different sources for product information.
- Some pages still displayed Log In and Register after a user had logged in.
- Products linked to carts or orders could not be deleted directly because of database relationships.
- Checkout and guest-cart merging contained unfamiliar code that required more explanation.

### What I learned
- Reading product information from one database helps prevent inconsistent prices.
- Sessions help pages recognise logged-in users and remember where they wanted to go.
- Archiving products keeps previous orders available.
- A shared CSS file makes navbar styling easier to maintain.
- Testing different user roles and complete workflows helps find problems that are easy to miss when checking individual pages.

---

## Day 11 — Date: 12/10/2026

### What I planned to do today
- Add the remaining products and update the database file.
- Check the project against my proposal and the marking scheme.
- Tidy the code so it is simple enough for me to explain during the code review and presentation.

### What I actually did
- Added new products and product images, and re-created the products table so the shop has five categories.
- Combined the product archiving column into `pharmacy.sql` so only one database file is needed.
- Compared my proposal with the finished project and updated the proposal to match, including the guest cart, the `is_active` column and the user account features.
- Moved the repeated navbar into two shared files, one for the shop pages and one for the staff panels, the same way the footer is shared.
- Rewrote shorthand code as normal `if` and `else` blocks so it is easier to read.
- Tested every role again, including registration, login, cart, checkout, consultations and product management.
- Removed two unnecessary help messages from the product management page.

### Blockers / Challenges
- MySQL Workbench only showed 10 product rows at first because of the row limit, not because products were missing.

### What I learned
- Debugging skills: testing one role and one feature at a time makes problems easier to find.
- The proposal and the finished project must describe the same features.
- A shared include file lets me change the navbar in one place instead of many pages (DRY: Don't Repeat Yourself).
- Simple code that I can explain is better than advanced code that I cannot explain.
- A use case diagram shows what each role can do, while a flowchart shows the steps and decisions in a process.

---

## Final Reflection

### What went well?
- I built a working online pharmacy with four roles: admin, pharmacist, storekeeper and customer, plus guests who can browse and use a cart.
- The main shopping flow works from start to finish: browse and search, add to cart, check out, and view orders with their status.
- The database has six linked tables, and features such as product archiving and saving the price at purchase keep the order history correct.
- Each role only sees its own pages, and every protected page checks the role before it loads.
- I tested every role many times, which helped me find and fix problems before submission.

### What would I do differently?
- Plan the database tables and the proposal more carefully at the start, so I would not need to change column names and features later.
- Write the journal every day instead of catching up afterwards.
- Keep the CSS in separate files from the beginning instead of splitting one large file later.
- Test each page with every role as soon as it is built, not only near the end.
- Leave more time for the presentation, so I can practise explaining my code.

### Key takeaways from this project
- How HTML forms, PHP and MySQL work together: the form sends data, PHP checks and saves it, and pages read it back to display.
- Why security basics matter: hashing passwords, prepared statements, `htmlspecialchars()` and role checks.
- How foreign keys link tables, and why some records should be archived instead of deleted.
- How sessions remember who is logged in and what is in a guest's cart.
- Keeping code simple and consistent makes it easier to debug, maintain and explain.

---

## UI redesign (December 2026)

After marking, the interface was redesigned to follow a Figma design, keeping the same PHP, PDO and MySQL code underneath.

- Design tokens and shared components: [docs/DESIGN_SYSTEM.md](docs/DESIGN_SYSTEM.md)
- What changed, deviations from Figma and test results: [docs/FIGMA_IMPLEMENTATION_REPORT.md](docs/FIGMA_IMPLEMENTATION_REPORT.md)
- Before and after screenshots: [docs/screenshots](docs/screenshots)
