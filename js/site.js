// Small interactive touches for every page.
// Each part only runs if its elements are on the page. Without JavaScript the
// site still works: forms submit normally, links stay visible and every
// carousel slide can be reached with its own link.

document.addEventListener('DOMContentLoaded', function () {
    setUpMenuButton();
    setUpHeaderHeight();
    setUpQuantitySteppers();
    setUpPasswordToggles();
    setUpAddToCart();
    setUpLiveFilter();
    setUpAutoSubmit();
    setUpConfirmButtons();
    setUpCarousel();
});

// Remember how tall the sticky header is, so other sticky parts can sit below it.
function setUpHeaderHeight() {
    var header = document.querySelector('.site-header');
    if (!header) {
        return;
    }
    function update() {
        document.documentElement.style.setProperty('--nav-h', header.offsetHeight + 'px');
    }
    update();
    if (window.ResizeObserver) {
        new ResizeObserver(update).observe(header);
    } else {
        window.addEventListener('resize', update);
    }
}

// On phones, fold the category links behind the menu button.
function setUpMenuButton() {
    var header = document.querySelector('.site-header');
    var button = header && header.querySelector('.menu-button');
    if (!button) {
        return;
    }
    var label = button.querySelector('.visually-hidden');
    button.hidden = false;
    header.classList.add('has-menu');

    function setOpen(open) {
        header.classList.toggle('menu-open', open);
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        label.textContent = open ? 'Close menu' : 'Menu';
    }

    button.addEventListener('click', function () {
        setOpen(!header.classList.contains('menu-open'));
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && header.classList.contains('menu-open')) {
            setOpen(false);
            button.focus();
        }
    });
}

// Add minus and plus buttons around every quantity box.
function setUpQuantitySteppers() {
    document.querySelectorAll('input.quantity-input').forEach(function (input) {
        if (input.disabled) {
            return;
        }
        var wrapper = document.createElement('span');
        wrapper.className = 'stepper';
        input.parentNode.insertBefore(wrapper, input);

        var minus = makeStepperButton('−', 'Decrease quantity');
        var plus = makeStepperButton('+', 'Increase quantity');
        wrapper.appendChild(minus);
        wrapper.appendChild(input);
        wrapper.appendChild(plus);

        function updateButtons() {
            var value = Number(input.value);
            minus.disabled = input.min !== '' && value <= Number(input.min);
            plus.disabled = input.max !== '' && value >= Number(input.max);
        }

        minus.addEventListener('click', function () {
            input.stepDown();
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });
        plus.addEventListener('click', function () {
            input.stepUp();
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });
        input.addEventListener('input', updateButtons);
        updateButtons();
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

// Add to cart without reloading the page. The server does exactly the same
// checks as before; this only reads its answer and updates the cart count.
function setUpAddToCart() {
    document.querySelectorAll('form.customer-cart-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.fetch || !window.DOMParser) {
                return; // Old browser: submit the normal way.
            }
            event.preventDefault();

            var button = form.querySelector('button[type="submit"]');
            var text = button.querySelector('span') || button;
            var buttonText = text.textContent;
            button.disabled = true;
            text.textContent = 'Adding';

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
                        showToast(success.textContent.trim(), false);
                        text.textContent = 'Added';
                        var quantity = form.querySelector('input.quantity-input');
                        if (quantity) {
                            quantity.value = 1;
                            quantity.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    } else {
                        showToast(error ? error.textContent.trim() : 'The cart could not be updated. Please try again.', true);
                        text.textContent = buttonText;
                    }
                })
                .catch(function () {
                    form.submit(); // Network problem: fall back to a normal submit.
                })
                .finally(function () {
                    button.disabled = false;
                    setTimeout(function () {
                        text.textContent = buttonText;
                    }, 1500);
                });
        });
    });
}

// Briefly enlarge the cart count so the change is noticed.
function bumpCart() {
    var cart = document.querySelector('.navbar-cart');
    if (!cart) {
        return;
    }
    cart.classList.remove('cart-bump');
    void cart.offsetWidth;
    cart.classList.add('cart-bump');
}

// Filter the product cards on the catalogue page while the customer types.
// Pressing Search still asks the server, exactly as before.
function setUpLiveFilter() {
    var input = document.querySelector('input[data-live-filter]');
    var cards = document.querySelectorAll('.catalogue-grid .product-card');
    if (!input || cards.length === 0) {
        return;
    }
    var status = document.querySelector('.live-filter-status');
    var count = document.querySelector('.catalogue-count');
    var startText = count ? count.textContent : '';

    input.addEventListener('input', function () {
        var term = input.value.trim().toLowerCase();
        var shown = 0;

        cards.forEach(function (card) {
            var name = card.querySelector('.product-card-name');
            var category = card.querySelector('.product-card-category');
            var text = (name ? name.textContent : '') + ' ' + (category ? category.textContent : '');
            var match = term === '' || text.toLowerCase().indexOf(term) !== -1;
            card.hidden = !match;
            if (match) {
                shown++;
            }
        });

        if (count) {
            count.textContent = term === '' ? startText : (shown === 1 ? '1 product' : shown + ' products');
        }
        if (status) {
            if (term === '') {
                status.textContent = '';
            } else if (shown === 0) {
                status.textContent = 'No products on this page match "' + input.value.trim() + '". Press Search to check the whole shop.';
            } else {
                status.textContent = 'Showing ' + shown + (shown === 1 ? ' product' : ' products') + ' for "' + input.value.trim() + '".';
            }
        }
    });
}

// Filter forms apply as soon as a choice changes. Their Apply button stays for
// keyboard users who prefer it and for browsers without JavaScript.
function setUpAutoSubmit() {
    // Listen on the document, so controls placed outside their form (form="...") also work.
    document.addEventListener('change', function (event) {
        var form = event.target.form;
        if (form && form.hasAttribute('data-auto-submit') &&
            event.target.matches('select, input[type="checkbox"], input[type="radio"]')) {
            form.requestSubmit ? form.requestSubmit() : form.submit();
        }
    });

    // On phones, start with the catalogue filters folded away.
    var filters = document.querySelector('details.filters');
    if (filters && window.matchMedia('(max-width: 860px)').matches) {
        filters.open = false;
    }
}

// Ask before a button removes or deletes something.
// Buttons carry data-confirm="Question" and optionally data-confirm-action="Remove".
function setUpConfirmButtons() {
    var buttons = document.querySelectorAll('button[data-confirm]');
    if (buttons.length === 0) {
        return;
    }

    var dialog = null;
    if (window.HTMLDialogElement) {
        dialog = document.createElement('dialog');
        dialog.className = 'confirm-dialog';
        dialog.setAttribute('aria-labelledby', 'confirm-title');
        dialog.innerHTML = '<h2 id="confirm-title">Please confirm</h2><p id="confirm-text"></p>' +
            '<form method="dialog" class="dialog-actions">' +
            '<button type="submit" value="cancel" class="btn btn-secondary">Cancel</button>' +
            '<button type="submit" value="confirm" class="btn btn-danger" id="confirm-ok">Confirm</button></form>';
        document.body.appendChild(dialog);
    }

    buttons.forEach(function (button) {
        button.addEventListener('click', function (event) {
            if (button.dataset.confirmed === 'yes') {
                button.dataset.confirmed = '';
                return; // Second click after confirming: let the form submit.
            }
            event.preventDefault();

            if (!dialog) {
                if (window.confirm(button.dataset.confirm)) {
                    button.dataset.confirmed = 'yes';
                    button.click();
                }
                return;
            }

            dialog.querySelector('#confirm-text').textContent = button.dataset.confirm;
            dialog.querySelector('#confirm-ok').textContent = button.dataset.confirmAction || 'Confirm';
            dialog.returnValue = '';
            dialog.showModal();
            dialog.addEventListener('close', function onClose() {
                dialog.removeEventListener('close', onClose);
                if (dialog.returnValue === 'confirm') {
                    button.dataset.confirmed = 'yes';
                    button.click(); // Submits the form with this button's name and value.
                } else {
                    button.focus();
                }
            });
        });
    });
}

// Homepage hero: show one slide at a time with previous and next buttons.
function setUpCarousel() {
    var carousel = document.querySelector('[data-carousel]');
    if (!carousel) {
        return;
    }
    var slides = carousel.querySelectorAll('.hero-slide');
    var current = carousel.querySelector('[data-carousel-current]');
    var dots = carousel.querySelectorAll('.hero-dot');
    var index = 0;

    function show(next) {
        index = (next + slides.length) % slides.length;
        slides.forEach(function (slide, i) {
            slide.hidden = i !== index;
        });
        dots.forEach(function (dot, i) {
            if (i === index) {
                dot.setAttribute('aria-current', 'true');
            } else {
                dot.removeAttribute('aria-current');
            }
        });
        if (current) {
            current.textContent = String(index + 1).padStart(2, '0');
        }
    }

    // The controls are hidden in the HTML, so without JavaScript only the first slide shows.
    carousel.querySelector('[data-carousel-controls]').hidden = false;

    // The other banners are large, so fetch them only after the page has loaded,
    // but before anyone moves to them, so a slide is never shown empty.
    function loadOtherSlides() {
        carousel.querySelectorAll('img[loading="lazy"]').forEach(function (img) {
            img.loading = 'eager';
        });
    }
    if (document.readyState === 'complete') {
        loadOtherSlides();
    } else {
        window.addEventListener('load', loadOtherSlides);
    }
    carousel.querySelector('[data-carousel-prev]').addEventListener('click', function () {
        show(index - 1);
    });
    carousel.querySelector('[data-carousel-next]').addEventListener('click', function () {
        show(index + 1);
    });
    dots.forEach(function (dot, i) {
        dot.addEventListener('click', function (event) {
            event.preventDefault();
            show(i);
        });
    });
    show(0);
}
