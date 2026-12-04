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

    const form = document.querySelector('[data-estimator-form]');
    if (!form) return;

    const output = document.querySelector('[data-estimated-total]');
    const whatsappLink = document.querySelector('[data-whatsapp-link]');
    const whatsappMessage = document.querySelector('[data-whatsapp-message]');
    const retryButton = document.querySelector('[data-estimator-retry]');
    let activeRequestController = null;
    let latestRequest = 0;

    const disableWhatsAppLink = () => {
        if (!whatsappLink) return;
        whatsappLink.href = '#';
        whatsappLink.setAttribute('aria-disabled', 'true');
    };

    const showFailure = (message) => {
        if (output) output.textContent = '—';
        disableWhatsAppLink();
        if (whatsappMessage) whatsappMessage.textContent = message;
        if (retryButton) retryButton.hidden = false;
        const estimatePrice = document.querySelector('.estimate-price');
        if (estimatePrice) estimatePrice.classList.remove('is-updating');
    };

    if (whatsappLink) {
        whatsappLink.addEventListener('click', (event) => {
            if (whatsappLink.getAttribute('aria-disabled') === 'true') {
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

        if (whatsappLink) {
            whatsappLink.setAttribute('aria-busy', 'true');
        }
        disableWhatsAppLink();
        if (output) output.textContent = '—';
        if (whatsappMessage) whatsappMessage.textContent = 'Menghitung estimasi...';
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
                || !Object.prototype.hasOwnProperty.call(result, 'whatsapp_url')
                || (result.whatsapp_url !== null && typeof result.whatsapp_url !== 'string')
                || (typeof result.whatsapp_url === 'string' && result.whatsapp_url.trim() === '')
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

            if (result.whatsapp_url) {
                if (whatsappLink) {
                    whatsappLink.href = result.whatsapp_url;
                    whatsappLink.removeAttribute('aria-disabled');
                }
                if (whatsappMessage) whatsappMessage.textContent = '';
            } else {
                disableWhatsAppLink();
                if (whatsappMessage) whatsappMessage.textContent = 'Nomor WhatsApp bisnis belum dikonfigurasi.';
            }
        } catch (error) {
            if (requestId !== latestRequest || (error && error.name === 'AbortError')) return;
            showFailure('Estimasi sementara tidak dapat dihitung. Periksa koneksi lalu coba lagi.');
        } finally {
            if (requestId === latestRequest) {
                if (whatsappLink) whatsappLink.removeAttribute('aria-busy');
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
