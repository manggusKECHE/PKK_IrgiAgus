(() => {
    const qs = (selector, root = document) => root.querySelector(selector);
    const qsa = (selector, root = document) => Array.from(root.querySelectorAll(selector));

    const openModal = (modal) => {
        if (!modal) {
            return;
        }

        modal.classList.remove('is-hidden');
        document.body.classList.add('modal-open');
        const focusable = modal.querySelector('input:not([type="hidden"]), select, textarea, button');
        if (focusable) {
            window.setTimeout(() => focusable.focus(), 50);
        }
    };

    const closeModal = (modal) => {
        if (!modal) {
            return;
        }

        modal.classList.add('is-hidden');
        if (!document.querySelector('.modal-overlay:not(.is-hidden)')) {
            document.body.classList.remove('modal-open');
        }
    };

    const initSidebar = () => {
        const toggle = qs('[data-sidebar-toggle]');
        const backdrop = qs('[data-sidebar-close]');

        if (toggle) {
            toggle.addEventListener('click', () => {
                document.body.classList.toggle('sidebar-open');
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', () => {
                document.body.classList.remove('sidebar-open');
            });
        }

        qsa('.sidebar .nav-link').forEach((link) => {
            link.addEventListener('click', () => {
                document.body.classList.remove('sidebar-open');
            });
        });
    };

    const initFlash = () => {
        qsa('.flash').forEach((flash) => {
            const close = qs('[data-flash-close]', flash);

            if (close) {
                close.addEventListener('click', () => flash.remove());
            }

            window.setTimeout(() => {
                flash.classList.add('flash-hiding');
                window.setTimeout(() => flash.remove(), 350);
            }, 6000);
        });
    };

    const initModals = () => {
        qsa('[data-close-modal], [data-close-menu-modal]').forEach((button) => {
            button.addEventListener('click', () => {
                closeModal(button.closest('.modal-overlay'));
            });
        });

        qsa('.modal-overlay').forEach((overlay) => {
            overlay.addEventListener('click', (event) => {
                if (event.target === overlay) {
                    closeModal(overlay);
                }
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                qsa('.modal-overlay:not(.is-hidden)').forEach((overlay) => closeModal(overlay));
            }
        });
    };

    const initSteakModal = () => {
        const modal = qs('#steakModal');

        if (!modal) {
            return;
        }

        const form = qs('#steakForm', modal);
        const nameTarget = qs('#selectedSteakName', modal);
        const idInput = qs('#steakMenuId', modal);
        const qtyInput = qs('#steakQty', modal);

        qsa('[data-open-steak]').forEach((button) => {
            button.addEventListener('click', () => {
                const isSteak = button.dataset.isSteak === '1';

                form.reset();
                idInput.value = button.dataset.menuId || '';
                nameTarget.textContent = button.dataset.menuName || 'Menu';

                qsa('[data-steak-only]', modal).forEach((group) => group.classList.toggle('is-hidden', !isSteak));
                qsa('[data-dessert-only]', modal).forEach((group) => group.classList.toggle('is-hidden', isSteak));

                qtyInput.value = '1';
                qtyInput.max = button.dataset.stock || '99';

                openModal(modal);
            });
        });
    };

    const initMenuFormModal = () => {
        const modal = qs('#menuFormModal');

        if (!modal) {
            return;
        }

        const form = qs('form', modal);
        const idInput = qs('#menuId', modal);
        const nameInput = qs('#menuName', modal);
        const priceInput = qs('#menuPrice', modal);
        const stockInput = qs('#menuStock', modal);
        const imageInput = qs('#menuImageUrl', modal);
        const fileInput = qs('#menuImageFile', modal);
        const preview = qs('#menuImagePreview', modal);
        const title = qs('#menuFormTitle', modal);
        const defaultPreview = preview ? preview.src : '';

        qsa('[data-menu-modal]').forEach((button) => {
            button.addEventListener('click', () => {
                form.reset();
                let menu = null;

                if (button.dataset.menu) {
                    try {
                        menu = JSON.parse(button.dataset.menu);
                    } catch (error) {
                        menu = null;
                    }
                }

                if (menu) {
                    idInput.value = menu.id;
                    nameInput.value = menu.name;
                    priceInput.value = menu.price;
                    stockInput.value = menu.stock;
                    imageInput.value = menu.image || '';
                    preview.src = menu.preview || defaultPreview;
                    title.textContent = 'Edit menu';
                } else {
                    idInput.value = '';
                    nameInput.value = '';
                    priceInput.value = '';
                    stockInput.value = '';
                    imageInput.value = '';
                    preview.src = defaultPreview;
                    title.textContent = 'Tambah menu';
                }

                fileInput.value = '';
                openModal(modal);
            });
        });

        if (fileInput && preview) {
            fileInput.addEventListener('change', () => {
                const file = fileInput.files && fileInput.files[0];

                if (file) {
                    preview.src = URL.createObjectURL(file);
                }
            });
        }
    };

    const initConfirmForms = () => {
        qsa('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                const message = form.dataset.confirm || 'Lanjutkan tindakan ini?';

                if (!window.confirm(message)) {
                    event.preventDefault();
                }
            });
        });
    };

    const initPaymentCards = () => {
        const cards = qsa('.payment-card');

        if (cards.length === 0) {
            return;
        }

        const paint = () => {
            const selected = cards
                .map((card) => qs('input[type="radio"]', card))
                .find((input) => input && input.checked);

            cards.forEach((card) => {
                const input = qs('input[type="radio"]', card);
                card.classList.toggle('is-selected', Boolean(input && input.checked));
            });

            qsa('[data-payment-detail]').forEach((detail) => {
                detail.classList.toggle('is-visible', Boolean(selected && detail.dataset.paymentDetail === selected.value));
            });
        };

        cards.forEach((card) => {
            const input = qs('input[type="radio"]', card);

            if (input) {
                input.addEventListener('change', paint);
            }
        });

        paint();
    };

    const initStarPickers = () => {
        qsa('[data-star-picker]').forEach((picker) => {
            const inputs = qsa('input[type="radio"]', picker);

            const paint = () => {
                const selected = inputs.find((input) => input.checked);
                const value = selected ? Number(selected.value) : 0;

                inputs.forEach((input) => {
                    const option = input.closest('.star-option');

                    if (option) {
                        option.classList.toggle('is-filled', Number(input.value) <= value);
                    }
                });
            };

            inputs.forEach((input) => input.addEventListener('change', paint));
            paint();
        });
    };

    const initSearch = () => {
        const input = qs('[data-menu-search]');

        if (!input) {
            return;
        }

        const cards = qsa('[data-menu-card]');

        input.addEventListener('input', () => {
            const query = input.value.trim().toLowerCase();

            cards.forEach((card) => {
                const name = (card.dataset.name || '').toLowerCase();
                card.classList.toggle('is-filtered', query !== '' && !name.includes(query));
            });
        });
    };

    const initOnceButtons = () => {
        qsa('[data-once]').forEach((button) => {
            const form = button.closest('form');

            if (!form) {
                return;
            }

            form.addEventListener('submit', () => {
                window.setTimeout(() => {
                    button.disabled = true;
                    button.textContent = 'Memproses...';
                }, 0);
            });
        });
    };

    const initPrint = () => {
        qsa('[data-print]').forEach((button) => {
            button.addEventListener('click', () => window.print());
        });
    };

    const initLandingNav = () => {
        const toggle = qs('[data-landing-toggle]');
        const header = qs('[data-landing-header]');

        if (!toggle || !header) {
            return;
        }

        const close = () => {
            header.classList.remove('nav-open');
            toggle.setAttribute('aria-expanded', 'false');
        };

        toggle.addEventListener('click', () => {
            const isOpen = header.classList.toggle('nav-open');
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        qsa('.landing-links a', header).forEach((link) => {
            link.addEventListener('click', close);
        });

        document.addEventListener('click', (event) => {
            if (!header.contains(event.target)) {
                close();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                close();
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 900) {
                close();
            }
        });
    };

    document.addEventListener('DOMContentLoaded', () => {
        initLandingNav();
        initSidebar();
        initFlash();
        initModals();
        initSteakModal();
        initMenuFormModal();
        initConfirmForms();
        initPaymentCards();
        initStarPickers();
        initSearch();
        initOnceButtons();
        initPrint();
    });
})();
