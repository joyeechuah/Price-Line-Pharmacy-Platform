// Small interactive touches for every page.
// Each part only runs if its elements are on the page. Without JavaScript the
// site still works: forms submit normally and every link stays visible.

document.addEventListener('DOMContentLoaded', function () {
    setUpMenuButton();
    setUpNavbarHeight();
    setUpQuantitySteppers();
    setUpPasswordToggles();
    setUpAddToCart();
    setUpCategoryChips();
    setUpLiveFilter();
});

// Remember how tall the sticky navbar is, so other sticky parts can sit below it.
function setUpNavbarHeight() {
    var navbar = document.querySelector('.headbar');
    if (!navbar) {
        return;
    }
    function update() {
        document.documentElement.style.setProperty('--nav-h', navbar.offsetHeight + 'px');
    }
    update();
    // Measure again whenever the navbar changes size (window resized, menu opened).
    if (window.ResizeObserver) {
        new ResizeObserver(update).observe(navbar);
    } else {
        window.addEventListener('resize', update);
    }
}

// On small screens, fold the navbar links behind a Menu button.
function setUpMenuButton() {
    var navbar = document.querySelector('.pharmacy-navbar');
    if (!navbar) {
        return;
    }
    navbar.id = navbar.id || 'site-menu';

    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'menu-toggle';
    button.textContent = 'Menu';
    button.setAttribute('aria-expanded', 'false');
    button.setAttribute('aria-controls', navbar.id);
    navbar.appendChild(button);
    navbar.classList.add('has-menu');

    button.addEventListener('click', function () {
        var open = navbar.classList.toggle('menu-open');
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        button.textContent = open ? 'Close' : 'Menu';
    });
}

// Add minus and plus buttons around every quantity box.
function setUpQuantitySteppers() {
    document.querySelectorAll('input.quantity-input').forEach(function (input) {
        var wrapper = document.createElement('span');
        wrapper.className = 'stepper';
        input.parentNode.insertBefore(wrapper, input);

        var minus = makeStepperButton('−', 'Decrease quantity');
        var plus = makeStepperButton('+', 'Increase quantity');
        wrapper.appendChild(minus);
        wrapper.appendChild(input);
        wrapper.appendChild(plus);

        minus.addEventListener('click', function () {
            input.stepDown();
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });
        plus.addEventListener('click', function () {
            input.stepUp();
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });
}

function makeStepperButton(text, label) {
    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'stepper-button';
    button.textContent = text;
    button.setAttribute('aria-label', label);
    return button;
}

// Add a Show / Hide button to every password box.
function setUpPasswordToggles() {
    document.querySelectorAll('input[type="password"]').forEach(function (input) {
        var wrapper = document.createElement('span');
        wrapper.className = 'password-field';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);
        // Move the box's bottom space onto the wrapper, so the button centres on the box.
        wrapper.style.marginBottom = getComputedStyle(input).marginBottom;
        input.style.marginBottom = '0';

        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'password-toggle';
        button.textContent = 'Show';
        button.setAttribute('aria-label', 'Show password');
        button.setAttribute('aria-pressed', 'false');
        wrapper.appendChild(button);

        button.addEventListener('click', function () {
            var showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.textContent = showing ? 'Show' : 'Hide';
            button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
            button.setAttribute('aria-pressed', showing ? 'false' : 'true');
        });
    });
}

// A small message box at the bottom of the screen.
function showToast(text, isError) {
    var toast = document.querySelector('.toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.className = 'toast';
        toast.setAttribute('role', 'status');
        toast.setAttribute('aria-live', 'polite');
        document.body.appendChild(toast);
    }
    toast.textContent = text;
    toast.classList.toggle('toast-error', Boolean(isError));
    toast.classList.remove('toast-show');
    void toast.offsetWidth; // Restart the slide-in when two messages come quickly.
    toast.classList.add('toast-show');
    clearTimeout(showToast.timer);
    showToast.timer = setTimeout(function () {
        toast.classList.remove('toast-show');
    }, 3500);
}

// Add to Cart without reloading the page. The server does exactly the same
// checks as before; this only reads its answer and updates the cart count.
function setUpAddToCart() {
    document.querySelectorAll('form.customer-cart-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.fetch || !window.DOMParser) {
                return; // Old browser: submit the normal way.
            }
            event.preventDefault();

            var button = form.querySelector('button[type="submit"]');
            var buttonText = button.textContent;
            button.disabled = true;
            button.textContent = 'Adding...';

            fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
                .then(function (response) {
                    return response.text();
                })
                .then(function (html) {
                    var page = new DOMParser().parseFromString(html, 'text/html');
                    var success = page.querySelector('.customer-success');
                    var error = page.querySelector('.customer-error');
                    var newCount = page.querySelector('[data-cart-count]');

                    if (newCount) {
                        document.querySelectorAll('[data-cart-count]').forEach(function (count) {
                            count.textContent = newCount.textContent;
                        });
                        bumpCart();
                    }

                    if (success) {
                        showToast(success.textContent, false);
                        button.textContent = 'Added';
                        form.querySelector('input.quantity-input').value = 1;
                    } else {
                        showToast(error ? error.textContent : 'The cart could not be updated. Please try again.', true);
                        button.textContent = buttonText;
                    }
                })
                .catch(function () {
                    form.submit(); // Network problem: fall back to a normal submit.
                })
                .finally(function () {
                    button.disabled = false;
                    setTimeout(function () {
                        button.textContent = buttonText;
                    }, 1500);
                });
        });
    });
}

// Briefly enlarge the cart button so the new count is noticed.
function bumpCart() {
    var cart = document.querySelector('.navbar-cart');
    if (!cart) {
        return;
    }
    cart.classList.remove('cart-bump');
    void cart.offsetWidth;
    cart.classList.add('cart-bump');
}

// Highlight the category button for the section on screen.
function setUpCategoryChips() {
    var chips = document.querySelectorAll('.shop-chips a[data-section]');
    if (chips.length === 0 || !window.IntersectionObserver) {
        return;
    }
    var bar = document.querySelector('.shop-chips');

    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) {
                return;
            }
            chips.forEach(function (chip) {
                var active = chip.dataset.section === entry.target.id;
                chip.classList.toggle('chip-active', active);
                if (active) {
                    // Keep the active button visible when the row scrolls sideways.
                    bar.scrollTo({ left: chip.offsetLeft - 16, behavior: 'smooth' });
                }
            });
        });
    }, { rootMargin: '-45% 0px -50% 0px' });

    chips.forEach(function (chip) {
        var section = document.getElementById(chip.dataset.section);
        if (section) {
            observer.observe(section);
        }
    });
}

// Filter the products on the page while the customer types.
// Pressing Search still asks the server, exactly as before.
function setUpLiveFilter() {
    var input = document.querySelector('input[data-live-filter]');
    if (!input) {
        return;
    }
    var status = document.querySelector('.live-filter-status');

    input.addEventListener('input', function () {
        var term = input.value.trim().toLowerCase();
        var shown = 0;

        document.querySelectorAll('.customer-category').forEach(function (section) {
            var cards = section.querySelectorAll('.customer-product-card');
            var visible = 0;
            cards.forEach(function (card) {
                // Only search the product name and description, not the button text.
                var name = card.querySelector('h3');
                var description = card.querySelector('.customer-description');
                var text = (name ? name.textContent : '') + ' ' + (description ? description.textContent : '');
                var match = term === '' || text.toLowerCase().indexOf(term) !== -1;
                card.hidden = !match;
                if (match) {
                    visible++;
                }
            });
            shown += visible;

            var count = section.querySelector('.customer-category-heading p');
            if (count && cards.length > 0) {
                count.textContent = visible === 1 ? '1 product' : visible + ' products';
            }
            // Hide a whole category when nothing in it matches.
            section.hidden = term !== '' && cards.length > 0 && visible === 0;
        });

        if (status) {
            if (term === '') {
                status.textContent = '';
            } else if (shown === 0) {
                status.textContent = 'No products on this page match "' + input.value.trim() + '". Press Search to check again.';
            } else {
                status.textContent = 'Showing ' + shown + (shown === 1 ? ' product' : ' products') + ' for "' + input.value.trim() + '".';
            }
        }
    });
}
