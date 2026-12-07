document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-chat-auto-grow]').forEach((field) => {
        const resize = () => {
            field.style.height = 'auto';
            const maxHeight = Number.parseFloat(window.getComputedStyle(field).maxHeight) || 120;
            field.style.height = `${Math.min(field.scrollHeight, maxHeight)}px`;
            field.style.overflowY = field.scrollHeight > maxHeight ? 'auto' : 'hidden';
        };

        field.addEventListener('input', resize);
        resize();
    });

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

    const customBouquetForm = document.querySelector('[data-custom-bouquet-form]');
    if (customBouquetForm) {
        const fields = customBouquetForm.querySelector('[data-custom-form-fields]');
        const review = customBouquetForm.querySelector('[data-custom-review]');
        const reviewTitle = customBouquetForm.querySelector('[data-custom-review-title]');
        const editButton = customBouquetForm.querySelector('[data-custom-edit]');
        const referenceImageInput = customBouquetForm.querySelector('[data-custom-reference-image]');
        const referenceImagePreviewWrap = customBouquetForm.querySelector('[data-custom-reference-preview]');
        const referenceImagePreviewImage = customBouquetForm.querySelector('[data-custom-reference-preview-image]');
        const referenceImagePreviewName = customBouquetForm.querySelector('[data-custom-reference-preview-name]');
        const referenceImageRemove = customBouquetForm.querySelector('[data-custom-reference-remove]');
        const referenceImageReview = customBouquetForm.querySelector('[data-custom-reference-review]');
        const referenceImageReviewImage = customBouquetForm.querySelector('[data-custom-reference-review-image]');
        const referenceImageReviewName = customBouquetForm.querySelector('[data-custom-reference-review-name]');
        const referenceImageNoImage = customBouquetForm.querySelector('[data-custom-reference-no-image]');
        const catalogData = JSON.parse(document.querySelector('#custom-catalog-data')?.textContent || '[]');
        const oldCatalogOptionIds = new Set(JSON.parse(document.querySelector('#custom-catalog-old-options')?.textContent || '[]').map(String));
        const catalogSelect = customBouquetForm.querySelector('[data-custom-catalog-reference]');
        const initialCatalogReferenceKey = catalogSelect?.value || '';
        const catalogBuilder = customBouquetForm.querySelector('[data-custom-catalog-builder]');
        const catalogTitle = customBouquetForm.querySelector('[data-custom-catalog-title]');
        const catalogGuidance = customBouquetForm.querySelector('[data-custom-catalog-guidance]');
        const catalogOptions = customBouquetForm.querySelector('[data-custom-catalog-options]');
        const catalogEstimatePanel = customBouquetForm.querySelector('[data-custom-catalog-estimate]');
        const catalogPriceNote = customBouquetForm.querySelector('[data-custom-catalog-price-note]');
        const formatRupiah = (value) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(value) || 0);
        let selectedCatalogProduct = null;
        let currentCatalogEstimate = null;
        let catalogEstimatePromise = Promise.resolve();
        let catalogEstimateRequest = 0;
        let referenceImagePreviewUrl = null;

        const clearReferenceImagePreview = () => {
            if (referenceImagePreviewUrl) URL.revokeObjectURL(referenceImagePreviewUrl);
            referenceImagePreviewUrl = null;
            if (referenceImagePreviewWrap) referenceImagePreviewWrap.hidden = true;
            if (referenceImageReview) referenceImageReview.hidden = true;
            if (referenceImageNoImage) referenceImageNoImage.hidden = false;
        };

        referenceImageInput?.addEventListener('change', () => {
            const file = referenceImageInput.files?.[0];
            if (!file) return;

            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            const errorMessage = file.size > 5 * 1024 * 1024
                ? 'Ukuran foto maksimal 5 MB.'
                : (!allowedTypes.includes(file.type) ? 'Pilih foto berformat JPG, PNG, atau WebP.' : '');
            referenceImageInput.setCustomValidity(errorMessage);
            if (errorMessage) {
                referenceImageInput.reportValidity();
                referenceImageInput.value = '';
                clearReferenceImagePreview();
                return;
            }

            referenceImageInput.setCustomValidity('');
            if (referenceImagePreviewUrl) URL.revokeObjectURL(referenceImagePreviewUrl);
            referenceImagePreviewUrl = URL.createObjectURL(file);
            referenceImagePreviewImage.src = referenceImagePreviewUrl;
            referenceImagePreviewName.textContent = `${file.name} · ${(file.size / 1024).toFixed(0)} KB`;
            referenceImagePreviewWrap.hidden = false;
            if (referenceImageNoImage) referenceImageNoImage.hidden = true;
        });

        referenceImageRemove?.addEventListener('click', () => {
            if (referenceImageInput) {
                referenceImageInput.value = '';
                referenceImageInput.setCustomValidity('');
            }
            clearReferenceImagePreview();
        });

        const selectedCatalogOptionIds = () => {
            const checkedValues = Array.from(
                catalogOptions?.querySelectorAll('input[data-catalog-option-value]:checked') || []
            ).map((input) => input.value);
            const selectedValues = Array.from(
                catalogOptions?.querySelectorAll('select[data-catalog-option-value]') || []
            ).map((select) => select.value).filter(Boolean);

            return [...checkedValues, ...selectedValues];
        };
        const selectedCatalogOptionSummaries = () => {
            const checkedValues = Array.from(
                catalogOptions?.querySelectorAll('input[data-catalog-option-value]:checked') || []
            ).map((input) => input.dataset.summary);
            const selectedValues = Array.from(
                catalogOptions?.querySelectorAll('select[data-catalog-option-value]') || []
            ).map((select) => select.selectedOptions[0]?.dataset.summary).filter(Boolean);

            return [...checkedValues, ...selectedValues];
        };
        const setCatalogPriceNote = (message) => {
            if (!catalogPriceNote) return;
            catalogPriceNote.textContent = message;
            catalogPriceNote.hidden = !message;
        };

        const missingRequiredCatalogOption = () => {
            if (!selectedCatalogProduct) return null;
            return selectedCatalogProduct.options.find((option) => {
                if (!option.is_required) return false;
                const control = catalogOptions.querySelector(`[data-catalog-option-id="${option.id}"]`);
                return !control || (control instanceof HTMLSelectElement
                    ? !control.value
                    : !catalogOptions.querySelector(`[data-catalog-option-id="${option.id}"]:checked`));
            }) || null;
        };

        const estimateCatalogSelection = () => {
            const requestId = ++catalogEstimateRequest;
            currentCatalogEstimate = null;
            if (catalogEstimatePanel) catalogEstimatePanel.hidden = true;

            if (!selectedCatalogProduct) {
                catalogEstimatePromise = Promise.resolve();
                return;
            }

            const missingOption = missingRequiredCatalogOption();
            if (missingOption) {
                catalogGuidance.textContent = `Pilih opsi wajib "${missingOption.name}" untuk melihat estimasi katalog.`;
                setCatalogPriceNote('');
                catalogEstimatePromise = Promise.resolve();
                return;
            }

            if (!selectedCatalogProduct.estimate_url) {
                catalogGuidance.textContent = 'Harga katalog belum tersedia untuk referensi ini. Owner akan memberikan quotation.';
                setCatalogPriceNote('');
                catalogEstimatePromise = Promise.resolve();
                return;
            }

            catalogGuidance.textContent = 'Harga katalog dihitung dari pilihan yang tersedia.';
            setCatalogPriceNote('Menghitung estimasi katalog…');
            catalogEstimatePromise = (async () => {
                const formData = new FormData();
                selectedCatalogOptionIds().forEach((id) => formData.append('option_value_ids[]', id));

                try {
                    const response = await fetch(selectedCatalogProduct.estimate_url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: formData,
                    });
                    if (!response.ok) {
                        throw new Error(`Estimator katalog mengembalikan status ${response.status}.`);
                    }

                    const estimate = await response.json();
                    if (requestId !== catalogEstimateRequest) return;
                    currentCatalogEstimate = estimate;
                    catalogEstimatePanel.querySelector('[data-estimate-base]').textContent = formatRupiah(estimate.base_price);
                    catalogEstimatePanel.querySelector('[data-estimate-options]').textContent = formatRupiah(estimate.personalization_total);
                    catalogEstimatePanel.querySelector('[data-estimate-total]').textContent = formatRupiah(estimate.estimated_total);
                    catalogEstimatePanel.hidden = false;
                    setCatalogPriceNote('Harga ini hanya acuan produk katalog; custom design dan pengiriman belum termasuk. Harga final dikonfirmasi owner.');
                } catch (error) {
                    if (requestId !== catalogEstimateRequest) return;
                    setCatalogPriceNote('Estimasi katalog gagal dihitung. Harga belum tersedia; silakan minta quotation owner.');
                }
            })();
        };

        const renderCatalogSelection = () => {
            if (!catalogSelect || !catalogBuilder || !catalogOptions) return;
            const referenceKey = catalogSelect.value;
            selectedCatalogProduct = catalogData.find((product) => product.key === referenceKey) || null;
            catalogOptions.replaceChildren();
            catalogEstimateRequest += 1;
            currentCatalogEstimate = null;
            if (catalogEstimatePanel) catalogEstimatePanel.hidden = true;
            setCatalogPriceNote('');
            catalogBuilder.hidden = !selectedCatalogProduct;
            if (!selectedCatalogProduct) return;

            catalogTitle.textContent = `Opsi katalog · ${selectedCatalogProduct.name}`;
            catalogGuidance.textContent = selectedCatalogProduct.price_confirmed
                ? 'Opsi dan harga mengikuti produk yang tersedia di katalog.'
                : 'Produk dan opsi tersimpan di katalog; harga serta ketersediaan masih menunggu konfirmasi owner.';
            selectedCatalogProduct.options.forEach((option) => {
                const fieldset = document.createElement('fieldset');
                fieldset.className = 'custom-catalog-option';
                const legend = document.createElement('legend');
                legend.textContent = option.name + (option.is_required ? ' (wajib)' : ' (opsional)');
                fieldset.appendChild(legend);

                if (option.type === 'select') {
                    const select = document.createElement('select');
                    select.name = `catalog_option_value_ids[${option.id}]`;
                    select.required = option.is_required;
                    select.dataset.catalogOptionValue = 'true';
                    select.dataset.catalogOptionId = String(option.id);
                    const placeholder = document.createElement('option');
                    placeholder.value = '';
                    placeholder.textContent = `Pilih ${option.name.toLowerCase()}`;
                    select.appendChild(placeholder);

                    option.values.forEach((value) => {
                        const item = document.createElement('option');
                        item.value = String(value.id);
                        item.textContent = Number(value.additional_price) > 0
                            ? `${value.name} (+${formatRupiah(value.additional_price)})`
                            : value.name;
                        item.dataset.summary = `${option.name}: ${value.name}`;
                        item.selected = selectedCatalogProduct.key === initialCatalogReferenceKey
                            && oldCatalogOptionIds.has(item.value);
                        select.appendChild(item);
                    });

                    fieldset.appendChild(select);
                    catalogOptions.appendChild(fieldset);
                    return;
                }

                option.values.forEach((value) => {
                    const label = document.createElement('label');
                    label.className = 'custom-catalog-choice';
                    const input = document.createElement('input');
                    input.type = option.type === 'radio' ? 'radio' : 'checkbox';
                    input.name = input.type === 'radio'
                        ? `catalog_option_value_ids[${option.id}]`
                        : `catalog_option_value_ids[${option.id}][]`;
                    input.value = String(value.id);
                    input.checked = selectedCatalogProduct.key === initialCatalogReferenceKey
                        && oldCatalogOptionIds.has(input.value);
                    input.dataset.catalogOptionValue = 'true';
                    input.dataset.catalogOptionId = String(option.id);
                    input.dataset.summary = `${option.name}: ${value.name}`;

                    const name = document.createElement('span');
                    name.textContent = value.name;
                    if (/^#[0-9a-f]{6}$/i.test(value.color_hex || '')) {
                        const swatch = document.createElement('span');
                        swatch.className = 'custom-catalog-swatch';
                        swatch.style.backgroundColor = value.color_hex;
                        swatch.setAttribute('aria-hidden', 'true');
                        label.append(input, swatch, name);
                    } else {
                        label.append(input, name);
                    }
                    const price = document.createElement('small');
                    price.textContent = Number(value.additional_price) > 0
                        ? `+${formatRupiah(value.additional_price)}`
                        : 'Tanpa biaya tambahan';
                    label.appendChild(price);
                    fieldset.appendChild(label);
                });

                catalogOptions.appendChild(fieldset);
            });

            if (selectedCatalogProduct.options.length) {
                const heading = document.createElement('h4');
                heading.textContent = 'Variasi dan personalisasi';
                catalogOptions.prepend(heading);
            }
            estimateCatalogSelection();
        };

        if (fields && review && reviewTitle && editButton) {
            const renderReview = () => {
                review.querySelectorAll('[data-custom-summary]').forEach((item) => {
                    const key = item.dataset.customSummary;
                    const field = customBouquetForm.elements.namedItem(key);
                    const value = field && typeof field.value === 'string' ? field.value.trim() : '';

                    if (key === 'budget') {
                        item.textContent = value
                            ? formatRupiah(value)
                            : 'Belum ditentukan';
                    } else if (key === 'catalog_reference_key') {
                        item.textContent = selectedCatalogProduct
                            ? selectedCatalogProduct.name
                            : 'Tidak ada referensi katalog';
                    } else if (key === 'catalog_option_values') {
                        const values = selectedCatalogOptionSummaries();
                        item.textContent = values.length ? values.join('; ') : 'Tidak ada opsi katalog dipilih';
                    } else if (key === 'catalog_estimate') {
                        item.textContent = currentCatalogEstimate
                            ? `${formatRupiah(currentCatalogEstimate.estimated_total)} (acuan katalog)`
                            : 'Belum tersedia; quotation owner diperlukan';
                    } else {
                        item.textContent = value || 'Tidak ada';
                    }
                });

                if (referenceImagePreviewUrl) {
                    referenceImageReviewImage.src = referenceImagePreviewUrl;
                    referenceImageReviewName.textContent = referenceImageInput.files[0].name;
                    referenceImageReview.hidden = false;
                    referenceImageNoImage.hidden = true;
                } else {
                    referenceImageReview.hidden = true;
                    referenceImageNoImage.hidden = false;
                }
            };

            customBouquetForm.addEventListener('submit', async (event) => {
                if (!review.hidden) return;
                event.preventDefault();
                if (!customBouquetForm.reportValidity()) return;

                await catalogEstimatePromise;
                renderReview();
                fields.hidden = true;
                review.hidden = false;
                reviewTitle.focus();
            });

            editButton.addEventListener('click', () => {
                review.hidden = true;
                fields.hidden = false;
                customBouquetForm.elements.namedItem('customer_name')?.focus();
            });
        }

        catalogSelect?.addEventListener('change', renderCatalogSelection);
        catalogOptions?.addEventListener('change', estimateCatalogSelection);
        renderCatalogSelection();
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

    document.querySelectorAll('[data-chat-context-toggle]').forEach((button) => {
        const shell = button.closest('[data-chat-shell]');
        const side = shell ? shell.querySelector('.admin-chat-side') : null;
        if (!shell || !side) return;

        button.addEventListener('click', () => {
            const isExpanded = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', String(!isExpanded));
            side.hidden = isExpanded;
            shell.classList.toggle('is-context-collapsed', isExpanded);
        });
    });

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
                showFailure(messages.join(' ') || 'Periksa pilihan personalisasi, lalu coba lagi.');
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
