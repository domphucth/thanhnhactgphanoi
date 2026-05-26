/* =========================
   STATE
========================= */
let xsearchData = [];
let xsearchLoaded = false;
let xsearchIndex = -1;

/* =========================
   LOAD DATA
========================= */
async function xsearchLoadData() {
    if (xsearchLoaded) return;

    try {
        let res = await fetch('/wp-json/tn/v1/search-data');
        xsearchData = await res.json();
        xsearchLoaded = true;
    } catch (e) {
        console.log('Search load error', e);
    }
}

window.addEventListener('load', xsearchLoadData);

/* =========================
   UTIL
========================= */
function xsearchNormalize(str) {
    return (str || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd');
}

function xsearchEscape(str) {
    return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function xsearchSafeUrl(url) {
    const value = String(url || '');

    if (value.startsWith('http://') || value.startsWith('https://') || value.startsWith('/')) {
        return value;
    }

    return '#';
}

function xsearchHighlight(text, keyword) {
    if (!text) return '';

    const escapedText = xsearchEscape(text);
    const safe = xsearchEscape(keyword).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

    return escapedText.replace(new RegExp(`(${safe})`, 'gi'), '<mark>$1</mark>');
}

/* =========================
   SEARCH
========================= */
function xsearchSearch(keyword) {
    keyword = xsearchNormalize(keyword);

    let results = xsearchData.map(item => {
        let title = xsearchNormalize(item.title);
        let lyric = xsearchNormalize(item.lyric);
        let author = xsearchNormalize(item.author);

        let score = 0;

        if (title.startsWith(keyword)) score += 200;
        else if (title.includes(keyword)) score += 100;

        if (author.includes(keyword)) score += 50;
        if (lyric.includes(keyword)) score += 20;

        return score > 0 ? { ...item, score } : null;
    }).filter(Boolean);

    return results.sort((a, b) => b.score - a.score).slice(0, 10);
}

/* =========================
   RENDER
========================= */
function xsearchRender(results, keyword, input) {
    let box = document.getElementById('xsearch-floating');

    if (!box) {
        box = document.createElement('div');
        box.id = 'xsearch-floating';
        document.body.appendChild(box);
    }

    if (!results.length) {
        box.style.display = 'none';
        xsearchIndex = -1;
        return;
    }

    let rect = input.getBoundingClientRect();

    Object.assign(box.style, {
        position: 'fixed',
        top: (rect.bottom + 8) + 'px',
        left: rect.left + 'px',
        width: rect.width + 'px',
        display: 'block'
    });

    box.innerHTML = results.map(r => `
        <a href="${xsearchEscape(xsearchSafeUrl(r.url))}" class="xsearch-item">
            <div class="xsearch-title">${xsearchHighlight(r.title, keyword)}</div>
            ${r.author ? `<div class="xsearch-author">${xsearchEscape(r.author)}</div>` : ''}
            ${r.lyric ? `<small>${xsearchHighlight(r.lyric, keyword)}</small>` : ''}
        </a>
    `).join('');

    xsearchIndex = -1;
}

/* =========================
   KEYBOARD
========================= */
function xsearchKeyboard(e, input) {
    let box = document.getElementById('xsearch-floating');
    let items = box ? box.querySelectorAll('.xsearch-item') : [];

    if (e.key === 'Enter') {
        e.preventDefault();

        if (xsearchIndex >= 0 && items[xsearchIndex]) {
            window.location.href = items[xsearchIndex].href;
        } else {
            let val = input.value.trim();

            if (val) {
                window.location.href = '/?s=' + encodeURIComponent(val);
            }
        }
    }

    if (!box || box.style.display === 'none') return;

    if (e.key === 'Escape') {
        input.value = '';
        box.style.display = 'none';
    }

    if (e.key === 'ArrowDown') {
        e.preventDefault();

        xsearchIndex = (xsearchIndex + 1) % items.length;
        xsearchUpdateActive(items);
    }

    if (e.key === 'ArrowUp') {
        e.preventDefault();

        xsearchIndex = (xsearchIndex - 1 + items.length) % items.length;
        xsearchUpdateActive(items);
    }
}

function xsearchUpdateActive(items) {
    items.forEach((el, i) => {
        el.classList.toggle('active', i === xsearchIndex);
    });
}

/* =========================
   INIT
========================= */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.xsearch-input').forEach(input => {
        let box = input.closest('.xsearch-box');
        let clear = box.querySelector('.xsearch-clear');

        input.addEventListener('focus', xsearchLoadData);

        input.addEventListener('input', function () {
            let val = this.value.trim();

            clear.style.display = val ? 'block' : 'none';

            if (val.length < 2) {
                let box = document.getElementById('xsearch-floating');

                if (box) box.style.display = 'none';

                return;
            }

            xsearchRender(xsearchSearch(val), val, this);
        });

        input.addEventListener('keydown', e => xsearchKeyboard(e, input));

        clear.addEventListener('click', function (e) {
            e.preventDefault();

            input.value = '';
            input.focus();
            this.style.display = 'none';

            let box = document.getElementById('xsearch-floating');

            if (box) box.style.display = 'none';
        });
    });

    document.querySelectorAll('.xsearch-global').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();

            let input = this.querySelector('.xsearch-input');
            let val = input?.value.trim();

            if (val) {
                window.location.href = '/?s=' + encodeURIComponent(val);
            }
        });
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.xsearch-global') && !e.target.closest('#xsearch-floating')) {
            let box = document.getElementById('xsearch-floating');

            if (box) box.style.display = 'none';
        }
    });
});