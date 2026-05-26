(function () {
    'use strict';

    document.documentElement.classList.add('tn-ready');

    const TN = {
        delay: null,

        init() {
            document.querySelectorAll('.tn-table-wrap').forEach((wrap) => {
                this.bindTable(wrap);
            });

            document.querySelectorAll('.tn-author-page').forEach((page) => {
                this.bindAuthorPage(page);
            });

            document.querySelectorAll('.tn-author-grid-wrap').forEach((wrap) => {
                this.bindAuthorGrid(wrap);
            });
        },

        bindTable(wrap) {
            const form = wrap.querySelector('.tn-table-filter');
            const search = wrap.querySelector('.tn-search-input');
            const clear = wrap.querySelector('.tn-search-clear');

            if (form) {
                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    this.loadTable(wrap, 1, true);
                });

                form.querySelectorAll('select').forEach((select) => {
                    select.addEventListener('change', () => {
                        this.loadTable(wrap, 1, true);
                    });
                });
            }

            if (search) {
                search.addEventListener('input', () => {
                    clearTimeout(this.delay);

                    if (clear) {
                        clear.hidden = search.value.trim().length === 0;
                    }

                    this.delay = setTimeout(() => {
                        const value = search.value.trim();

                        if (value.length === 0 || value.length >= 2) {
                            this.loadTable(wrap, 1, true);
                        }
                    }, 350);
                });

                search.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        e.preventDefault();

                        if (search.value.trim() !== '') {
                            search.value = '';

                            if (clear) {
                                clear.hidden = true;
                            }

                            this.loadTable(wrap, 1, true);
                        }
                    }

                    if (e.key === 'Enter') {
                        e.preventDefault();
                        this.loadTable(wrap, 1, true);
                    }
                });
            }

            if (clear && search) {
                clear.addEventListener('click', (e) => {
                    e.preventDefault();

                    search.value = '';
                    clear.hidden = true;
                    search.focus();

                    this.loadTable(wrap, 1, true);
                });
            }

            wrap.addEventListener('click', (e) => {
                const pageLink = e.target.closest('.tn-page-link');

                if (!pageLink || pageLink.classList.contains('is-active')) return;

                e.preventDefault();

                const page = parseInt(pageLink.dataset.page || '1', 10);

                this.loadTable(wrap, page, true, true);
            });
        },

        bindAuthorPage(page) {
            const tabs = page.querySelectorAll('.tn-author-tab');
            const wrap = page.querySelector('.tn-table-wrap');
            const countNumber = page.querySelector('.tn-author-count-number');
            const countType = page.querySelector('.tn-author-count-type');

            if (!tabs.length || !wrap) return;

            tabs.forEach((tab) => {
                tab.addEventListener('click', () => {
                    if (tab.classList.contains('is-active')) return;

                    tabs.forEach((item) => item.classList.remove('is-active'));
                    tab.classList.add('is-active');

                    const type = tab.dataset.type || 'thanhca';
                    const count = tab.dataset.count || '0';

                    wrap.dataset.type = type;

                    if (countNumber) {
                        countNumber.textContent = Number(count).toLocaleString('vi-VN');
                    }

                    if (countType) {
                        countType.textContent = tab.textContent.trim();
                    }

                    const form = wrap.querySelector('.tn-table-filter');

                    if (form) {
                        form.querySelectorAll('select').forEach((select) => {
                            select.value = '';
                        });

                        const search = form.querySelector('.tn-search-input');
                        const clear = form.querySelector('.tn-search-clear');

                        if (search) search.value = '';
                        if (clear) clear.hidden = true;
                    }

                    this.loadAuthorFilters(wrap, type).then(() => {
                        this.loadTable(wrap, 1, true);
                    });
                });
            });
        },

        bindAuthorGrid(wrap) {
            const input = wrap.querySelector('.tn-author-search-input');
            const clear = wrap.querySelector('.tn-author-search-clear');
            const groups = wrap.querySelectorAll('.tn-author-group');

            if (!input) return;

            const normalize = (str) => {
                return (str || '')
                    .toLowerCase()
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .replace(/đ/g, 'd')
                    .replace(/\s+/g, ' ')
                    .trim();
            };

            const filter = () => {
                const keyword = normalize(input.value);
                const tokens = keyword.split(' ').filter(Boolean);

                if (clear) clear.hidden = keyword.length === 0;

                groups.forEach((group) => {
                    let hasVisible = false;

                    group.querySelectorAll('.tn-author-card').forEach((card) => {
                        const name = normalize(card.textContent);
                        const matched = !tokens.length || tokens.every((token) => name.includes(token));

                        card.hidden = !matched;

                        if (matched) hasVisible = true;
                    });

                    group.hidden = !hasVisible;
                });
            };

            input.addEventListener('input', filter);

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    input.value = '';
                    filter();
                }
            });

            if (clear) {
                clear.addEventListener('click', (e) => {
                    e.preventDefault();
                    input.value = '';
                    input.focus();
                    filter();
                });
            }
        },

        loadAuthorFilters(wrap, type) {
            const form = wrap.querySelector('.tn-table-filter');
            if (!form) return Promise.resolve();

            const data = new FormData();

            data.append('action', 'tn_load_table_filters');
            data.append('nonce', window.tnData?.nonce || '');
            data.append('post_type', type || wrap.dataset.type || 'thanhca');
            data.append('context', 'author');

            return fetch(window.tnData.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                body: data,
            })
                .then((res) => res.json())
                .then((res) => {
                    if (res.success && res.data?.html) {
                        form.outerHTML = res.data.html;

                        this.bindTable(wrap);
                    }
                })
                .catch(() => {});
        },
        
        getFormData(wrap, page) {
            const form = wrap.querySelector('.tn-table-filter');
            const data = new FormData(form || undefined);

            data.append('action', 'tn_load_table');
            data.append('nonce', window.tnData?.nonce || '');
            data.append('post_type', wrap.dataset.type || 'thanhca');
            data.append('paged', page || 1);

            if (wrap.dataset.author) {
                data.append('author', wrap.dataset.author);
            }

            if (wrap.dataset.context) {
                data.append('context', wrap.dataset.context);
            }
            
            if (wrap.dataset.taxonomy) {
                data.append('taxonomy', wrap.dataset.taxonomy);
            }

            if (wrap.dataset.term) {
                data.append('term', wrap.dataset.term);
            }

            return data;
        },

        loadTable(wrap, page = 1, updateUrl = true, scroll = false) {
            if (wrap.classList.contains('is-loading')) return;

            const content = wrap.querySelector('.tn-table-content');
            if (!content) return;

            wrap.classList.add('is-loading');

            fetch(window.tnData.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                body: this.getFormData(wrap, page),
            })
                .then((res) => res.json())
                .then((res) => {
                    if (!res.success || !res.data?.html) {
                        throw new Error('Không tải được dữ liệu.');
                    }

                    content.innerHTML = res.data.html;

                    if (updateUrl) {
                        this.updateUrl(wrap, page);
                    }

                    if (scroll) {
                        this.scrollToTable(wrap);
                    }
                })
                .catch(() => {
                    content.innerHTML = '<p class="tn-error">Lỗi tải dữ liệu. Vui lòng thử lại.</p>';
                })
                .finally(() => {
                    wrap.classList.remove('is-loading');
                });
        },

        updateUrl(wrap, page = 1) {
            const form = wrap.querySelector('.tn-table-filter');
            const params = new URLSearchParams();

            if (form) {
                new FormData(form).forEach((value, key) => {
                    if (value) {
                        params.set(key, value);
                    }
                });
            }

            if (wrap.dataset.context === 'author') {
                params.set('tn_type', wrap.dataset.type || 'thanhca');
            }

            if (page > 1) {
                params.set('tn_paged', page);
            }

            const base = window.location.origin + window.location.pathname;
            const query = params.toString();

            window.history.replaceState({}, '', query ? `${base}?${query}` : base);
        },

        scrollToTable(wrap) {
            const headerOffset = this.getHeaderOffset();
            const top = wrap.getBoundingClientRect().top + window.scrollY - headerOffset - 12;

            window.scrollTo({
                top,
                behavior: 'smooth',
            });
        },

        getHeaderOffset() {
            let offset = 0;

            document
                .querySelectorAll('.site-header, .ast-sticky-header, .elementor-sticky--active')
                .forEach((el) => {
                    offset = Math.max(offset, el.offsetHeight || 0);
                });

            return offset;
        },
    };
    
    document.querySelectorAll('.tn-goiytc-single').forEach((wrap) => {

        const tabs = wrap.querySelectorAll('.tn-goiytc-tab');

        tabs.forEach((tab) => {

            tab.addEventListener('click', () => {

                if (tab.classList.contains('is-active')) {
                return;
                }

                tabs.forEach((item) => {
                    item.classList.remove('is-active');
                });

                wrap.querySelectorAll('.tn-goiytc-panel').forEach((panel) => {
                    panel.classList.remove('is-active');
                });

                tab.classList.add('is-active');

                const target = tab.dataset.tab;

                const panel = wrap.querySelector(`[data-panel="${target}"]`);

                if (panel) {
                    panel.classList.add('is-active');
                }
            });

        });

    });

    document.addEventListener('DOMContentLoaded', () => TN.init());
})();