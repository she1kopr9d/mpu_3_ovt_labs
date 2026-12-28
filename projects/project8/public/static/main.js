'use strict';

const input = document.querySelector('input');
const size = document.querySelector('select');
const list = document.querySelector('section');
const pages = document.querySelector('nav');
const statusLine = document.querySelector('[role=status]');
const suggestions = document.querySelector('.suggestions');
const notice = document.querySelector('.notice');
let query = '';
let demo = false;
let factsRequest;
let hintRequest;
let timer;

function request(action, params, success, failure) {
    const url = new URL('api.php', document.baseURI);
    url.search = new URLSearchParams({action, ...params, demo: demo ? 1 : 0});
    const xhr = new XMLHttpRequest();
    xhr.open('GET', url);
    xhr.responseType = 'json';
    xhr.timeout = 8000;
    xhr.onload = () => {
        if (xhr.status === 200 && xhr.response?.data) {
            success(xhr.response);
        } else {
            failure();
        }
    };
    xhr.onerror = xhr.ontimeout = failure;
    xhr.send();
    return xhr;
}

function element(tag, text) {
    const node = document.createElement(tag);
    node.textContent = text;
    return node;
}

function renderFacts(records, info) {
    list.replaceChildren();
    for (const record of records) {
        const card = element('article', record.text);
        const name = record.user?.name;
        const author = [name?.first, name?.last].filter(Boolean).join(' ');
        if (author || record.upvotes != null) {
            const footer = element('footer', author || 'Автор неизвестен');
            footer.append(element('span', '▲ ' + (record.upvotes ?? 0)));
            card.append(footer);
        }
        list.append(card);
    }

    const page = Number(info.current_page);
    const last = Number(info.total_pages);
    const start = (page - 1) * info.per_page + 1;
    statusLine.textContent = records.length
        ? `${start}–${start + records.length - 1} из ${info.total_count}`
        : 'Ничего не найдено';
    pages.replaceChildren();
    if (last <= 1) return;

    function addPage(number, label) {
        const button = element('button', label);
        button.disabled = number === page;
        button.onclick = () => {
            downloadData(number);
            window.scrollTo(0, 0);
        };
        pages.append(button);
    }
    addPage(1, 'Первая');
    for (let i = Math.max(1, page - 2); i <= Math.min(last, page + 2); i++) {
        addPage(i, i);
    }
    addPage(last, 'Последняя');
}

function showNotice(message) {
    notice.hidden = !message;
    notice.querySelector('span').textContent = message;
}

function downloadData(page = 1) {
    factsRequest?.abort();
    statusLine.textContent = 'Загрузка…';
    list.replaceChildren();
    pages.replaceChildren();
    factsRequest = request('facts', {page, 'per-page': size.value, q: query}, response => {
        demo = response.source === 'demo';
        showNotice(demo ? 'API Политеха недоступен. Поиск работает на учебных данных.' : '');
        renderFacts(response.data.records, response.data._pagination);
    }, () => {
        statusLine.textContent = 'Нет ответа';
        showNotice('Не удалось загрузить данные. Проверь запуск PHP.');
    });
}

function closeHints() {
    clearTimeout(timer);
    hintRequest?.abort();
    suggestions.replaceChildren();
}

function search() {
    closeHints();
    query = input.value.trim();
    downloadData();
}

function autocomplete() {
    const q = input.value.trim();
    hintRequest = request('autocomplete', {q}, response => {
        if (input.value.trim() !== q) return;
        if (response.source === 'demo' && !demo) {
            suggestions.append(element('small', 'Учебные подсказки'));
        }
        for (const item of response.data) {
            const value = typeof item === 'string' ? item : item?.text || item?.value;
            if (!value) continue;
            const button = element('button', value);
            button.type = 'button';
            button.onclick = () => {
                input.value = value;
                search();
                input.focus();
            };
            suggestions.append(button);
        }
    }, closeHints);
}

input.addEventListener('input', () => {
    closeHints();
    if (input.value.trim()) timer = setTimeout(autocomplete, 200);
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') closeHints();
});
document.addEventListener('click', event => {
    if (!event.target.closest('.field')) closeHints();
});
document.querySelector('form').onsubmit = event => {
    event.preventDefault();
    search();
};
size.onchange = () => downloadData();
notice.querySelector('button').onclick = () => {
    demo = false;
    showNotice('');
    search();
};
downloadData();
