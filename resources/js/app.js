document.addEventListener('DOMContentLoaded', () => {
    const navToggle = document.querySelector('[data-nav-toggle]');
    const nav = document.querySelector('[data-main-nav]');
    if (navToggle && nav) {
        navToggle.addEventListener('click', () => {
            const isOpen = nav.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', String(isOpen));
            navToggle.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
        });
        nav.addEventListener('click', (event) => {
            if (event.target.closest('a')) {
                nav.classList.remove('is-open');
                navToggle.setAttribute('aria-expanded', 'false');
                navToggle.setAttribute('aria-label', 'Buka navigasi');
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && nav.classList.contains('is-open')) {
                nav.classList.remove('is-open');
                navToggle.setAttribute('aria-expanded', 'false');
                navToggle.setAttribute('aria-label', 'Buka navigasi');
                navToggle.focus();
            }
        });
        window.addEventListener('resize', () => {
            if (window.innerWidth > 720) {
                nav.classList.remove('is-open');
                navToggle.setAttribute('aria-expanded', 'false');
                navToggle.setAttribute('aria-label', 'Buka navigasi');
            }
        });
    }

    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const field = toggle.closest('.password-field');
            const input = field ? field.querySelector('input') : null;
            if (!input) return;

            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(show));

            const currentLabel = toggle.getAttribute('aria-label') || 'kata sandi';
            const subject = currentLabel.replace(/^(tampilkan|sembunyikan)\s+/i, '');
            toggle.setAttribute('aria-label', (show ? 'Sembunyikan ' : 'Tampilkan ') + subject);
        });
    });

    document.querySelectorAll('[data-chat-sidebar-toggle]').forEach((toggle) => {
        const shell = toggle.closest('[data-chat-shell]');
        const sidebar = shell ? shell.querySelector('[data-chat-sidebar]') : null;
        if (!sidebar) return;

        const setOpen = (open) => {
            sidebar.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', String(open));
        };

        toggle.addEventListener('click', () => {
            setOpen(!sidebar.classList.contains('is-open'));
        });
        sidebar.addEventListener('click', (event) => {
            if (event.target.closest('a')) setOpen(false);
        });
    });

    document.querySelectorAll('[data-photo-slideshow]').forEach((slideshow) => {
        const slides = Array.from(slideshow.querySelectorAll('[data-photo-slide]'));
        const dots = Array.from(slideshow.querySelectorAll('[data-photo-to]'));
        if (slides.length < 2) return;

        let activeIndex = Math.max(0, slides.findIndex((slide) => slide.classList.contains('is-active')));
        let timer = null;
        const interval = Math.max(5000, Number(slideshow.dataset.interval) || 7000);
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const showSlide = (index) => {
            activeIndex = (index + slides.length) % slides.length;
            slides.forEach((slide, slideIndex) => {
                const isActive = slideIndex === activeIndex;
                slide.classList.toggle('is-active', isActive);
                slide.setAttribute('aria-hidden', String(!isActive));
            });
            dots.forEach((dot, dotIndex) => {
                dot.setAttribute('aria-pressed', String(dotIndex === activeIndex));
            });
        };

        const pause = () => {
            if (timer !== null) {
                window.clearInterval(timer);
                timer = null;
            }
        };

        const start = () => {
            if (
                timer !== null
                || reduceMotion
                || document.hidden
                || slideshow.matches(':hover')
                || slideshow.contains(document.activeElement)
            ) {
                return;
            }

            timer = window.setInterval(() => showSlide(activeIndex + 1), interval);
        };

        slideshow.querySelector('[data-photo-prev]')?.addEventListener('click', () => {
            showSlide(activeIndex - 1);
        });
        slideshow.querySelector('[data-photo-next]')?.addEventListener('click', () => {
            showSlide(activeIndex + 1);
        });
        dots.forEach((dot) => {
            dot.addEventListener('click', () => {
                const index = Number(dot.dataset.photoTo);
                if (Number.isInteger(index) && index >= 0 && index < slides.length) {
                    showSlide(index);
                }
            });
        });

        slideshow.addEventListener('pointerenter', pause);
        slideshow.addEventListener('pointerleave', start);
        slideshow.addEventListener('focusin', pause);
        slideshow.addEventListener('focusout', (event) => {
            if (!slideshow.contains(event.relatedTarget)) start();
        });
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) pause();
            else start();
        });
        start();
    });

    const galleryMain = document.querySelector('[data-gallery-main]');
    const galleryThumbs = document.querySelectorAll('[data-gallery-thumb]');
    galleryThumbs.forEach((thumb) => {
        thumb.addEventListener('click', () => {
            if (!galleryMain) return;
            galleryThumbs.forEach((item) => item.setAttribute('aria-pressed', 'false'));
            thumb.setAttribute('aria-pressed', 'true');
            galleryMain.classList.add('is-changing');
            window.setTimeout(() => {
                galleryMain.src = thumb.dataset.imageSrc;
                galleryMain.alt = thumb.dataset.imageAlt || 'Galeri produk';
                galleryMain.classList.remove('is-changing');
            }, 120);
        });
    });

    const revealItems = document.querySelectorAll('.hero-copy, .hero-feature, .section-heading, .category-card, .product-card');
    if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-revealed');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        revealItems.forEach((item) => observer.observe(item));
    } else {
        revealItems.forEach((item) => item.classList.add('is-revealed'));
    }

    document.querySelectorAll('[data-chat-shell]').forEach((shell) => {
        const messagesElement = shell.querySelector('[data-chat-messages]');
        if (!messagesElement) return;

        const messagesUrl = shell.dataset.messagesUrl;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const pollInterval = Math.max(2000, Number(shell.dataset.pollInterval) || 4000);
        let lastId = Number(shell.dataset.lastId) || 0;
        let pollTimer = null;
        let requestInFlight = false;

        const nearBottom = (threshold = 120) => (
            messagesElement.scrollHeight - messagesElement.scrollTop - messagesElement.clientHeight < threshold
        );

        const scrollToBottom = () => {
            messagesElement.scrollTop = messagesElement.scrollHeight;
        };

        const watchImages = (root, keepPinned) => {
            root.querySelectorAll('img').forEach((image) => {
                if (image.complete) return;
                image.addEventListener('load', () => {
                    if (keepPinned && nearBottom(320)) scrollToBottom();
                }, { once: true });
            });
        };

        const updateConversationStatus = (conversation) => {
            if (!conversation || !conversation.status) return;
            const statusElement = shell.querySelector('[data-chat-status]');
            if (!statusElement) return;
            statusElement.textContent = conversation.status_label || conversation.status;
            statusElement.className = 'status status--' + conversation.status;
        };

        const appendMessages = (messages, options = {}) => {
            if (!Array.isArray(messages) || messages.length === 0) return;
            const forceScroll = options.forceScroll === true;
            const shouldScroll = forceScroll || nearBottom();
            messages.forEach((message) => {
                const messageId = Number(message.id) || 0;
                if (!message.html || messagesElement.querySelector('[data-message-id="' + messageId + '"]')) {
                    return;
                }
                const wrapper = document.createElement('div');
                wrapper.innerHTML = message.html.trim();
                const element = wrapper.firstElementChild;
                if (!element) return;
                messagesElement.appendChild(element);
                lastId = Math.max(lastId, messageId);
            });
            shell.dataset.lastId = String(lastId);
            if (shouldScroll) scrollToBottom();
            watchImages(messagesElement, shouldScroll);
        };

        const poll = async () => {
            if (!messagesUrl || requestInFlight || document.hidden) return;
            requestInFlight = true;
            try {
                const response = await fetch(messagesUrl + '?after_id=' + encodeURIComponent(lastId), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (!response.ok) return;
                const payload = await response.json().catch(() => null);
                if (!payload) return;
                appendMessages(payload.messages || []);
                updateConversationStatus(payload.conversation);
            } catch (error) {
                // Jaringan sementara terputus: polling berikutnya akan mencoba lagi.
            } finally {
                requestInFlight = false;
            }
        };

        const startPolling = () => {
            if (pollTimer !== null || document.hidden) return;
            pollTimer = window.setInterval(() => { void poll(); }, pollInterval);
        };

        const stopPolling = () => {
            if (pollTimer === null) return;
            window.clearInterval(pollTimer);
            pollTimer = null;
        };

        const resetImagePreview = (form) => {
            if (!form) return;
            const input = form.querySelector('[data-image-input]');
            const wrap = form.querySelector('[data-image-preview-wrap]');
            const image = wrap ? wrap.querySelector('[data-image-preview]') : null;
            const name = wrap ? wrap.querySelector('[data-image-name]') : null;

            if (input && input.dataset.previewUrl) {
                URL.revokeObjectURL(input.dataset.previewUrl);
                delete input.dataset.previewUrl;
            }
            if (image) {
                image.removeAttribute('src');
                image.alt = 'Pratinjau foto yang akan dikirim';
            }
            if (name) name.textContent = '';
            if (wrap) wrap.hidden = true;
        };

        const updateImagePreview = (input) => {
            const form = input.closest('form');
            if (!form) return;
            resetImagePreview(form);

            const file = input.files && input.files[0];
            if (!file || !file.type.startsWith('image/')) return;

            const wrap = form.querySelector('[data-image-preview-wrap]');
            const image = wrap ? wrap.querySelector('[data-image-preview]') : null;
            if (!wrap || !image) return;

            const previewUrl = URL.createObjectURL(file);
            input.dataset.previewUrl = previewUrl;
            image.src = previewUrl;
            image.alt = 'Pratinjau ' + file.name;

            const name = wrap.querySelector('[data-image-name]');
            if (name) {
                const size = file.size >= 1024 * 1024
                    ? (file.size / (1024 * 1024)).toFixed(1) + ' MB'
                    : Math.max(1, Math.round(file.size / 1024)) + ' KB';
                name.textContent = file.name + ' · ' + size;
            }
            wrap.hidden = false;
        };

        shell.querySelectorAll('[data-image-input]').forEach((input) => {
            input.addEventListener('change', () => updateImagePreview(input));
        });

        shell.addEventListener('click', (event) => {
            const clearButton = event.target.closest('[data-image-clear]');
            if (!clearButton) return;
            const form = clearButton.closest('form');
            const input = form ? form.querySelector('[data-image-input]') : null;
            if (input) input.value = '';
            resetImagePreview(form);
        });

        shell.addEventListener('submit', async (event) => {
            const form = event.target.closest('form[data-chat-ajax]');
            if (!form || !shell.contains(form)) return;
            event.preventDefault();

            const submitButton = form.querySelector('button[type="submit"]');
            const previousLabel = submitButton ? submitButton.textContent : '';
            const existingError = form.querySelector('.chat-inline-error');
            if (existingError) existingError.remove();

            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = 'Mengirim...';
            }

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });
                const payload = await response.json().catch(() => null);

                if (response.status === 422) {
                    const errors = payload && payload.errors && typeof payload.errors === 'object'
                        ? Object.values(payload.errors).flatMap((value) => Array.isArray(value) ? value : [value])
                        : [];
                    const error = document.createElement('div');
                    error.className = 'alert alert-error chat-inline-error';
                    error.textContent = errors.filter((message) => typeof message === 'string').join(' ')
                        || 'Periksa kembali isian lalu coba lagi.';
                    form.prepend(error);
                    return;
                }

                if (!response.ok || !payload) {
                    const error = document.createElement('div');
                    error.className = 'alert alert-error chat-inline-error';
                    error.textContent = 'Pesan belum dapat dikirim. Periksa koneksi lalu coba lagi.';
                    form.prepend(error);
                    return;
                }

                appendMessages(payload.messages || [], { forceScroll: true });
                updateConversationStatus(payload.conversation);

                const textField = form.querySelector('textarea[name="body"], input[name="caption"], textarea[name="caption"]');
                if (textField) textField.value = '';
                const fileField = form.querySelector('input[type="file"]');
                if (fileField) {
                    fileField.value = '';
                    resetImagePreview(form);
                }
                const addressField = form.querySelector('textarea[name="address"]');
                if (addressField) addressField.value = '';
                const mapsField = form.querySelector('input[name="maps_url"]');
                if (mapsField) mapsField.value = '';
                const details = form.closest('details');
                if (details && form.classList.contains('chat-location-form')) details.removeAttribute('open');
            } catch (error) {
                const inlineError = document.createElement('div');
                inlineError.className = 'alert alert-error chat-inline-error';
                inlineError.textContent = 'Pesan belum dapat dikirim. Periksa koneksi lalu coba lagi.';
                form.prepend(inlineError);
            } finally {
                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.textContent = previousLabel;
                }
            }
        });

        watchImages(messagesElement, true);
        window.requestAnimationFrame(scrollToBottom);
        window.addEventListener('load', () => {
            if (nearBottom(320)) scrollToBottom();
        }, { once: true });
        startPolling();
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) stopPolling();
            else {
                void poll();
                startPolling();
            }
        });
    });

    const form = document.querySelector('[data-estimator-form]');
    if (!form) return;

    const output = document.querySelector('[data-estimated-total]');
    const chatOrderLink = document.querySelector('[data-chat-order-link]');
    const estimatorMessage = document.querySelector('[data-estimator-message]');
    const retryButton = document.querySelector('[data-estimator-retry]');
    let activeRequestController = null;
    let latestRequest = 0;

    const disableChatOrderLink = () => {
        if (!chatOrderLink) return;
        chatOrderLink.href = '#';
        chatOrderLink.setAttribute('aria-disabled', 'true');
    };

    const showFailure = (message) => {
        if (output) output.textContent = '—';
        disableChatOrderLink();
        if (estimatorMessage) estimatorMessage.textContent = message;
        if (retryButton) retryButton.hidden = false;
        const estimatePrice = document.querySelector('.estimate-price');
        if (estimatePrice) estimatePrice.classList.remove('is-updating');
    };

    if (chatOrderLink) {
        chatOrderLink.addEventListener('click', (event) => {
            if (chatOrderLink.getAttribute('aria-disabled') === 'true') {
                event.preventDefault();
            }
        });
    }

    const submit = async () => {
        const requestId = ++latestRequest;
        if (activeRequestController) activeRequestController.abort();
        const requestController = new AbortController();
        activeRequestController = requestController;
        const estimatePrice = document.querySelector('.estimate-price');
        if (estimatePrice) estimatePrice.classList.add('is-updating');

        if (chatOrderLink) {
            chatOrderLink.setAttribute('aria-busy', 'true');
        }
        disableChatOrderLink();
        if (output) output.textContent = '—';
        if (estimatorMessage) estimatorMessage.textContent = 'Menghitung estimasi...';
        if (retryButton) retryButton.hidden = true;

        const formData = new FormData(form);
        const optionValueIds = [];
        for (const [name, value] of formData.entries()) {
            if (name.startsWith('option_value_ids') && Number(value)) {
                optionValueIds.push(Number(value));
            }
        }
        const data = {
            option_value_ids: optionValueIds,
            add_on_ids: formData.getAll('add_on_ids').map(Number),
            quantity: Math.max(1, Math.min(50, Number(formData.get('quantity')) || 1)),
            note: formData.get('note') || null,
        };

        let response;
        try {
            response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify(data),
                signal: requestController.signal,
            });
            const result = await response.json().catch(() => null);

            if (requestId !== latestRequest) return;

            if (response.status === 422) {
                const errors = result
                    && typeof result === 'object'
                    && result.errors
                    && typeof result.errors === 'object'
                    ? Object.values(result.errors).flatMap((messages) => Array.isArray(messages) ? messages : [messages])
                    : [];
                const messages = errors.filter((message) => typeof message === 'string');
                showFailure(messages.join(' ') || 'Periksa pilihan personalisasi dan add-on, lalu coba lagi.');
                return;
            }

            if (!response.ok) {
                showFailure('Estimasi tidak dapat dihitung saat ini. Silakan coba lagi.');
                return;
            }

            if (
                !result
                || typeof result !== 'object'
                || !Number.isFinite(result.estimated_total)
                || !Object.prototype.hasOwnProperty.call(result, 'chat_order_url')
                || (result.chat_order_url !== null && typeof result.chat_order_url !== 'string')
                || (typeof result.chat_order_url === 'string' && result.chat_order_url.trim() === '')
            ) {
                showFailure('Respons estimasi tidak valid. Silakan coba lagi.');
                return;
            }

            if (output) {
                output.textContent = new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    maximumFractionDigits: 0,
                }).format(result.estimated_total);
                if (estimatePrice) estimatePrice.classList.remove('is-updating');
            }

            if (result.chat_order_url) {
                if (chatOrderLink) {
                    chatOrderLink.href = result.chat_order_url;
                    chatOrderLink.removeAttribute('aria-disabled');
                }
                if (estimatorMessage) estimatorMessage.textContent = '';
            } else {
                disableChatOrderLink();
                if (estimatorMessage) estimatorMessage.textContent = 'Pilihan belum lengkap untuk melanjutkan ke chat pemesanan.';
            }
        } catch (error) {
            if (requestId !== latestRequest || (error && error.name === 'AbortError')) return;
            showFailure('Estimasi sementara tidak dapat dihitung. Periksa koneksi lalu coba lagi.');
        } finally {
            if (requestId === latestRequest) {
                if (chatOrderLink) chatOrderLink.removeAttribute('aria-busy');
                activeRequestController = null;
            }
        }
    };

    if (retryButton) {
        retryButton.addEventListener('click', () => {
            void submit();
        });
    }
    form.addEventListener('change', () => {
        void submit();
    });
    let inputTimer;
    form.addEventListener('input', () => {
        window.clearTimeout(inputTimer);
        inputTimer = window.setTimeout(() => {
            void submit();
        }, 180);
    });
});
