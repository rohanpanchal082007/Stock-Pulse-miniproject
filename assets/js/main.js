/**
 * StockPulse IMS - Client-Side Validation & DOM Interactions
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Navigation Toggle (DOM Event)
    const navToggle = document.getElementById('navToggle');
    const mainNav = document.getElementById('mainNav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', () => {
            const isOpen = mainNav.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // 2. Compact Table Mode Toggle saved via Cookie (DOM Event + Cookie)
    const compactBtn = document.getElementById('compactToggleBtn');
    if (compactBtn) {
        compactBtn.addEventListener('click', () => {
            const isCompact = document.body.classList.toggle('compact-mode');
            document.cookie = `compact_mode=${isCompact ? '1' : '0'}; path=/; max-age=${86400 * 30}`;
            compactBtn.textContent = isCompact ? 'Standard View' : 'Compact View';
        });
    }

    // 3. Dismissible Flash Alerts (DOM Event)
    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alertBox = btn.closest('.alert');
            if (alertBox) {
                alertBox.remove();
            }
        });
    });

    setTimeout(() => {
        document.querySelectorAll('.alert.auto-dismiss').forEach((el) => {
            el.style.transition = 'opacity 0.4s ease';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 400);
        });
    }, 5500);

    // 4. Delete Confirmation Prompts (DOM Event)
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // 5. Live Table Search & Category Filter (DOM Event)
    const liveSearch = document.getElementById('liveTableSearch');
    const liveCategory = document.getElementById('liveCategoryFilter');
    const filterableTable = document.querySelector('table[data-filterable="true"]');

    function filterTableRows() {
        if (!filterableTable) return;
        const query = (liveSearch ? liveSearch.value : '').trim().toLowerCase();
        const category = (liveCategory ? liveCategory.value : '').trim().toLowerCase();
        const rows = filterableTable.querySelectorAll('tbody tr[data-row]');
        let visibleCount = 0;

        rows.forEach((row) => {
            const rowText = row.textContent.toLowerCase();
            const rowCategory = (row.getAttribute('data-category') || '').toLowerCase();
            const matchesQuery = !query || rowText.includes(query);
            const matchesCat = !category || rowCategory === category;

            if (matchesQuery && matchesCat) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const countLabel = document.getElementById('visibleRowCount');
        if (countLabel) {
            countLabel.textContent = `${visibleCount} record(s) shown`;
        }
    }

    if (liveSearch) liveSearch.addEventListener('input', filterTableRows);
    if (liveCategory) liveCategory.addEventListener('change', filterTableRows);

    // 6. Dynamic Stock Preview on Add Stock / Stock Out Pages (DOM Event)
    const stockItemSelect = document.getElementById('stockItemSelect');
    const stockQtyInput = document.getElementById('stockQuantityInput');
    const stockPreview = document.getElementById('stockPreview');

    function updateStockPreview() {
        if (!stockItemSelect || !stockPreview) return;
        const option = stockItemSelect.options[stockItemSelect.selectedIndex];
        if (!option || !option.value) {
            stockPreview.innerHTML = '<span class="text-muted">Select an item to preview current stock level.</span>';
            return;
        }

        const currentQty = parseInt(option.getAttribute('data-qty') || '0', 10);
        const unitPrice = parseFloat(option.getAttribute('data-price') || '0');
        const mode = stockPreview.getAttribute('data-mode') || 'in';
        const delta = parseInt((stockQtyInput ? stockQtyInput.value : '0') || '0', 10);

        let projected = currentQty;
        let warningHtml = '';
        if (!isNaN(delta) && delta > 0) {
            projected = mode === 'out' ? currentQty - delta : currentQty + delta;
            if (mode === 'out' && delta > currentQty) {
                warningHtml = `<div style="color:#dc2626;font-weight:600;margin-top:4px;">Warning: Requested quantity (${delta}) exceeds available stock (${currentQty})!</div>`;
            }
        }

        const priceInput = document.getElementById('stockUnitPrice');
        if (priceInput && !priceInput.dataset.userEdited && !isNaN(unitPrice)) {
            priceInput.value = unitPrice.toFixed(2);
        }

        stockPreview.innerHTML = `
            <div><strong>Current Stock:</strong> ${currentQty} units &nbsp;|&nbsp; <strong>Projected Stock:</strong> ${projected} units</div>
            ${warningHtml}
        `;
    }

    if (stockItemSelect) {
        stockItemSelect.addEventListener('change', () => {
            const priceInput = document.getElementById('stockUnitPrice');
            if (priceInput) delete priceInput.dataset.userEdited;
            updateStockPreview();
        });
        updateStockPreview();
    }
    if (stockQtyInput) {
        stockQtyInput.addEventListener('input', updateStockPreview);
    }
    const stockUnitPrice = document.getElementById('stockUnitPrice');
    if (stockUnitPrice) {
        stockUnitPrice.addEventListener('input', () => {
            stockUnitPrice.dataset.userEdited = '1';
        });
    }

    // 7. Client-Side Form Validation
    function showFieldError(field, message) {
        field.classList.add('is-invalid');
        let errEl = field.parentElement.querySelector('.field-error');
        if (!errEl) {
            errEl = document.createElement('div');
            errEl.className = 'field-error';
            field.parentElement.appendChild(errEl);
        }
        errEl.textContent = message;
    }

    function clearFieldErrors(form) {
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        form.querySelectorAll('.field-error').forEach((el) => {
            el.textContent = '';
        });
    }

    document.querySelectorAll('form[data-validate]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            clearFieldErrors(form);
            let isValid = true;
            const formType = form.getAttribute('data-validate');

            // Required fields check
            form.querySelectorAll('[data-required="true"]').forEach((field) => {
                if (!field.value.trim()) {
                    showFieldError(field, 'This field is required.');
                    isValid = false;
                }
            });

            // Email validation
            form.querySelectorAll('input[type="email"]').forEach((emailField) => {
                const val = emailField.value.trim();
                if (val && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
                    showFieldError(emailField, 'Please enter a valid email address.');
                    isValid = false;
                }
            });

            // Positive integer / number rules
            form.querySelectorAll('[data-min]').forEach((numField) => {
                const minVal = parseFloat(numField.getAttribute('data-min'));
                const val = parseFloat(numField.value);
                if (numField.value !== '' && (isNaN(val) || val < minVal)) {
                    showFieldError(numField, `Value must be at least ${minVal}.`);
                    isValid = false;
                }
            });

            // Registration-specific validation
            if (formType === 'register') {
                const username = form.querySelector('#username');
                const password = form.querySelector('#password');
                const confirmPassword = form.querySelector('#confirm_password');

                if (username && username.value.trim() && !/^[a-zA-Z0-9_]{3,30}$/.test(username.value.trim())) {
                    showFieldError(username, 'Username must be 3-30 characters (letters, numbers, underscore).');
                    isValid = false;
                }
                if (password && password.value.length < 6) {
                    showFieldError(password, 'Password must be at least 6 characters long.');
                    isValid = false;
                }
                if (password && confirmPassword && password.value !== confirmPassword.value) {
                    showFieldError(confirmPassword, 'Passwords do not match.');
                    isValid = false;
                }
            }

            // Stock Out availability check
            if (formType === 'stock-out') {
                const itemSelect = form.querySelector('#stockItemSelect');
                const qtyInput = form.querySelector('#stockQuantityInput');
                if (itemSelect && itemSelect.value && qtyInput) {
                    const selected = itemSelect.options[itemSelect.selectedIndex];
                    const available = parseInt(selected.getAttribute('data-qty') || '0', 10);
                    const requested = parseInt(qtyInput.value || '0', 10);
                    if (requested > available) {
                        showFieldError(qtyInput, `Cannot stock out ${requested}; only ${available} available.`);
                        isValid = false;
                    }
                }
            }

            if (!isValid) {
                event.preventDefault();
            }
        });
    });
});

