'use strict';

// Script van het beheer (CMS). Wat hoort waarbij?
//   data-menu                 knop die op de telefoon het menu opent
//   data-lang                 tabje Nederlands / English
//   data-warn                 formulier dat waarschuwt als je weggaat zonder op te slaan
//   data-list, data-item      lijst met onderdelen die je kunt verplaatsen of verwijderen
//   data-add, data-to         knop die een nieuw onderdeel (uit een <template>) in een lijst zet
//   data-move, data-remove    knopjes omhoog, omlaag en verwijderen
//   data-grip                 het stukje waaraan je een regel of foto versleept

const find = (selector, root = document) => root.querySelector(selector);
const findAll = (selector, root = document) => [...root.querySelectorAll(selector)];

// ---------- Menu op de telefoon ----------

find('[data-menu]')?.addEventListener('click', (event) => {
    const open = document.body.classList.toggle('menu-open');
    event.currentTarget.setAttribute('aria-expanded', String(open));
});

// ---------- Nederlands / English ----------

function showLang(lang) {
    document.body.dataset.lang = lang;
    findAll('.tab').forEach((tab) => tab.setAttribute('aria-selected', String(tab.dataset.lang === lang)));
    findAll('input[name="lang"]').forEach((input) => { input.value = lang; });
}

findAll('.tab').forEach((tab) => tab.addEventListener('click', () => showLang(tab.dataset.lang)));

// Een verplicht veld dat op het andere tabje staat: eerst dat tabje openen, anders zie je de melding niet.
document.addEventListener('invalid', (event) => {
    const field = event.target.closest('.only-nl, .only-en');
    if (field) {
        showLang(field.classList.contains('only-nl') ? 'nl' : 'en');
    }
}, true);

// ---------- Wijzigingen die nog niet zijn opgeslagen ----------

const form = find('form[data-warn]');
let changed = false;

function markChanged() {
    if (!form) return;
    changed = true;
    findAll('[data-changed]').forEach((note) => { note.hidden = false; });
    findAll('[data-saved]').forEach((note) => { note.hidden = true; });
    updatePriceSelect();
}

form?.addEventListener('input', markChanged);
if (form?.hasAttribute('data-dirty')) {
    markChanged();
}

// Enter in een invoerveld mag niet per ongeluk opslaan of publiceren.
form?.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && event.target.matches('input')) {
        event.preventDefault();
    }
});

window.addEventListener('beforeunload', (event) => {
    if (changed) event.preventDefault();
});

// "Voorbeeld" bij de prijzen en diensten laat zien wat al is opgeslagen.
document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-saved-only]');
    if (link && changed && !confirm('Je hebt nog niet opgeslagen. Het voorbeeld laat de laatst opgeslagen versie zien. Toch openen?')) {
        event.preventDefault();
    }
});

document.addEventListener('submit', (event) => {
    const question = event.submitter?.dataset.confirm;
    if (question && !confirm(question)) {
        event.preventDefault();
        return;
    }
    if (event.target === form) {
        // Een regel die naar een andere prijsgroep is gesleept, hoort nu bij die groep.
        findAll('[data-group]', form).forEach((input) => { input.value = input.closest('[data-item="group"]').dataset.key; });
        changed = false;
    }
});

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-autosubmit]')) {
        event.target.form.requestSubmit();
    }
});

// ---------- Onderdelen toevoegen, verplaatsen en verwijderen ----------

let newCount = 0;

// Maakt een kopie van een <template> en vult de woorden __KEY__, __NAME__ enzovoort in.
function fromTemplate(id, words) {
    const copy = find(`template#${id}`).content.firstElementChild.cloneNode(true);
    let html = copy.outerHTML;
    for (const [word, value] of Object.entries(words)) {
        html = html.replaceAll(word, value);
    }
    const holder = document.createElement('div');
    holder.innerHTML = html;
    return holder.firstElementChild;
}

function addItem(button) {
    const parent = button.closest('[data-item]');
    const list = find(`[data-list="${button.dataset.to}"]`, parent ?? document);
    newCount += 1;
    const item = fromTemplate(button.dataset.add, { __KEY__: `n${Date.now()}${newCount}`, __PARENT__: parent?.dataset.key ?? '' });
    list.append(item);

    button.closest('details')?.removeAttribute('open');
    if (item.dataset.item === 'group') {
        addItem(find('[data-add]', item)); // een nieuwe prijsgroep begint met één lege regel
    }
    const field = findAll('input, textarea, select, [data-pick-photo]', item).find((el) => el.offsetParent !== null && el.type !== 'hidden');
    field?.focus();
    markChanged();
}

function removeItem(item) {
    if (item.dataset.item === 'group' && findAll('[data-item="row"]', item).length > 0
        && !confirm('Deze groep met alle regels verwijderen?')) {
        return;
    }
    // Staat het onderdeel al in de database, dan moet de server weten dat het weg mag.
    if (item.dataset.deleted) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = item.dataset.deleted;
        input.value = item.dataset.id;
        form.append(input);
    }
    item.remove();
    markChanged();
}

function moveItem(item, direction) {
    const type = `[data-item="${item.dataset.item}"]`;
    const neighbour = direction === 'up' ? item.previousElementSibling : item.nextElementSibling;
    if (neighbour?.matches(type)) {
        direction === 'up' ? neighbour.before(item) : neighbour.after(item);
        markChanged();
        return;
    }
    // Aan het begin of eind van een prijsgroep: door naar de vorige of volgende groep.
    const group = item.closest('[data-item="group"]');
    if (item.dataset.item === 'row' && group) {
        const next = direction === 'up' ? group.previousElementSibling : group.nextElementSibling;
        const list = next && find('[data-list="row"]', next);
        if (list) {
            direction === 'up' ? list.append(item) : list.prepend(item);
            markChanged();
        }
    }
}

document.addEventListener('click', (event) => {
    const button = event.target.closest('button');
    if (!button) return;

    if (button.dataset.add) {
        addItem(button);
    } else if (button.dataset.move) {
        moveItem(button.closest('[data-item]'), button.dataset.move);
        button.focus();
    } else if (button.hasAttribute('data-remove')) {
        removeItem(button.closest('[data-item]'));
    } else if (button.hasAttribute('data-close')) {
        button.closest('dialog').close();
    }
});

// De pijltjestoetsen doen hetzelfde als slepen.
document.addEventListener('keydown', (event) => {
    const grip = event.target.closest('[data-grip]');
    const direction = { ArrowUp: 'up', ArrowLeft: 'up', ArrowDown: 'down', ArrowRight: 'down' }[event.key];
    if (grip && direction) {
        event.preventDefault();
        moveItem(grip.closest('[data-item]'), direction);
        grip.focus();
    }
});

// ---------- Slepen (met de muis of met je vinger) ----------

let dragged = null; // de regel of foto die je vasthebt
let drop = null;    // waar hij terechtkomt: { target, place }

function clearDrop() {
    findAll('.drop-before, .drop-after, .drop-inside').forEach((el) => el.classList.remove('drop-before', 'drop-after', 'drop-inside'));
    drop = null;
}

document.addEventListener('pointerdown', (event) => {
    const grip = event.target.closest('[data-grip]');
    if (!grip || event.button !== 0 || grip.closest('.photos-single')) return;
    dragged = grip.closest('[data-item]');
    dragged.classList.add('dragging');
});

document.addEventListener('pointermove', (event) => {
    if (!dragged) return;
    clearDrop();

    // Bij de rand van het scherm scrolt de pagina mee.
    if (event.clientY < 120) window.scrollBy(0, -12);
    if (event.clientY > window.innerHeight - 100) window.scrollBy(0, 12);

    const type = dragged.dataset.item;
    const under = document.elementFromPoint(event.clientX, event.clientY);
    const target = under?.closest(`[data-item="${type}"]`);
    const list = under?.closest(`[data-list="${type}"]`);

    if (target && target !== dragged) {
        // Een foto blijft in zijn eigen collage, een prijsregel mag naar een andere groep.
        if (type === 'photo' && target.parentElement !== dragged.parentElement) return;
        const box = target.getBoundingClientRect();
        const before = type === 'photo' ? event.clientX < box.left + box.width / 2 : event.clientY < box.top + box.height / 2;
        drop = { target, place: before ? 'before' : 'after' };
    } else if (list && type === 'row' && !find('[data-item="row"]', list)) {
        drop = { target: list, place: 'inside' };
    }
    drop?.target.classList.add(`drop-${drop.place}`);
});

function endDrag(save) {
    if (!dragged) return;
    if (save && drop) {
        const { target, place } = drop;
        if (place === 'inside') target.append(dragged);
        if (place === 'before') target.before(dragged);
        if (place === 'after') target.after(dragged);
        markChanged();
    }
    dragged.classList.remove('dragging');
    dragged = null;
    clearDrop();
}

document.addEventListener('pointerup', () => endDrag(true));
document.addEventListener('pointercancel', () => endDrag(false));

// ---------- Prijzen: keuzelijst "Prijs op de homepage" gelijk houden met de regels ----------

function updatePriceSelect() {
    const select = find('[data-price-select]');
    if (!select) return;
    const chosen = select.value;
    const options = findAll('[data-item="row"]')
        .map((row) => new Option(find('.row-title.only-nl', row).value, row.dataset.key))
        .filter((option) => option.text.trim() !== '');
    select.replaceChildren(...options, new Option('Niet tonen', ''));
    select.value = chosen;
    if (select.selectedIndex === -1) select.value = '';
}

// ---------- Openingstijden ----------

document.addEventListener('change', (event) => {
    if (!event.target.matches('[data-day-status]')) return;
    const day = event.target.closest('.day');
    day.dataset.status = event.target.value;
    if (event.target.value !== 'closed') {
        findAll('input', day).forEach((input) => { input.value ||= input.dataset.default; });
    }
});

// ---------- Teller bij de omschrijving voor Google ----------

findAll('[data-counter]').forEach((counter) => {
    const field = find('textarea', counter.parentElement);
    const update = () => { counter.textContent = `${field.value.length} van ${field.maxLength} tekens`; };
    field.addEventListener('input', update);
    update();
});

// ---------- Tekstblok: vet, schuin, link, lijst en kop ----------

// Vervangt een stuk tekst zo dat ongedaan maken (Ctrl+Z) blijft werken.
function replaceText(area, start, end, text) {
    area.focus();
    area.setSelectionRange(start, end);
    if (!document.execCommand('insertText', false, text)) {
        area.setRangeText(text, start, end, 'end');
        area.dispatchEvent(new Event('input', { bubbles: true }));
    }
}

// Zet tekens om de selectie heen, bijvoorbeeld **vet**.
function wrapText(area, before, after, example) {
    const { selectionStart: start, selectionEnd: end } = area;
    const text = area.value.slice(start, end) || example;
    replaceText(area, start, end, before + text + after);
    area.setSelectionRange(start + before.length, start + before.length + text.length);
}

// Zet iets voor elke geselecteerde regel, bijvoorbeeld "- ". Staat het er al, dan gaat het weg.
function prefixLines(area, prefix) {
    const start = area.value.lastIndexOf('\n', area.selectionStart - 1) + 1;
    const lineEnd = area.value.indexOf('\n', area.selectionEnd);
    const end = lineEnd === -1 ? area.value.length : lineEnd;
    const lines = area.value.slice(start, end).split('\n');
    const remove = lines.every((line) => line.startsWith(prefix));
    const text = lines.map((line) => (remove ? line.slice(prefix.length) : prefix + line.replace(/^(- |## )/, ''))).join('\n');
    replaceText(area, start, end, text);
}

let linkArea = null; // het tekstvak waar de link in komt

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-text]');
    if (!button) return;
    const area = find(`textarea.only-${document.body.dataset.lang}`, button.closest('[data-item]'));

    switch (button.dataset.text) {
        case 'bold': wrapText(area, '**', '**', 'vette tekst'); break;
        case 'italic': wrapText(area, '*', '*', 'schuine tekst'); break;
        case 'list': prefixLines(area, '- '); break;
        case 'heading': prefixLines(area, '## '); break;
        case 'link':
            linkArea = area;
            find('#link-dialog').returnValue = '';
            find('#link-dialog').showModal();
            break;
    }
});

find('#link-dialog')?.addEventListener('close', (event) => {
    const dialog = event.currentTarget;
    if (dialog.returnValue !== 'ok' || !linkArea) return;
    const page = find('select', dialog);
    const target = page.value === 'url' ? find('input', dialog).value : page.value;
    wrapText(linkArea, '[', `](${target})`, page.value === 'url' ? 'tekst van de link' : page.selectedOptions[0].text);
});

// Knop of link naar "Een ander webadres": dan verschijnt er een veld voor het adres.
document.addEventListener('change', (event) => {
    const fields = event.target.closest('[data-link]');
    if (!fields || !event.target.matches('select')) return;
    const input = find('input', fields);
    const other = event.target.value === 'url';
    input.closest('.field').hidden = !other;
    input.required = other;
    if (other) input.focus();
    else input.value = '';
});

// ---------- Foto's kiezen ----------

const photoDialog = find('#photo-dialog');
let photoList = null; // de collage of plek waar de gekozen foto in komt

function usePhoto(file, url) {
    const photo = fromTemplate('photo', { __NAME__: photoList.dataset.name, __FILE__: file, __URL__: url });
    if (photoList.classList.contains('photos-single')) {
        find('[data-item="photo"]', photoList)?.remove();
    }
    find('[data-pick-photo]', photoList).before(photo);
    photoDialog.close();
    markChanged();
}

document.addEventListener('click', (event) => {
    const pick = event.target.closest('[data-pick-photo]');
    const choose = event.target.closest('[data-choose]');
    if (pick) {
        photoList = pick.closest('[data-list="photo"]');
        find('[data-upload-status]', photoDialog).textContent = '';
        photoDialog.showModal();
    } else if (choose) {
        usePhoto(choose.dataset.choose, find('img', choose).src);
    }
});

// ---------- Foto's uploaden ----------

// Foto's van een telefoon zijn vaak te groot. De browser maakt ze eerst kleiner (maximaal 2000 pixels).
// Daarmee verdwijnt ook de plek (GPS) waar de foto is gemaakt.
async function shrinkPhoto(file) {
    try {
        const image = await createImageBitmap(file);
        const scale = Math.min(1, 2000 / Math.max(image.width, image.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(image.width * scale);
        canvas.height = Math.round(image.height * scale);
        const context = canvas.getContext('2d');
        // Een kleine PNG is meestal een logo met een doorzichtige achtergrond. Die blijft PNG, de rest wordt JPG.
        const type = file.type === 'image/png' && file.size < 1000000 ? 'image/png' : 'image/jpeg';
        if (type === 'image/jpeg') {
            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
        }
        context.drawImage(image, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise((done) => { canvas.toBlob(done, type, 0.85); });
        return blob ?? file;
    } catch {
        return file; // lukt het verkleinen niet, dan proberen we het met de originele foto
    }
}

async function uploadPhoto(file, input) {
    const data = new FormData();
    data.append('csrf', input.dataset.csrf);
    data.append('photo', await shrinkPhoto(file), 'foto');
    const response = await fetch(input.dataset.upload, { method: 'POST', body: data });
    const result = await response.json().catch(() => ({ error: 'Het uploaden is mislukt. Ververs de pagina en probeer het opnieuw.' }));
    if (result.error) throw new Error(result.error);
    return result;
}

document.addEventListener('change', async (event) => {
    const input = event.target.closest('input[data-upload]');
    if (!input || input.files.length === 0) return;

    const files = [...input.files];
    const inDialog = input.closest('dialog') !== null;
    const status = find('[data-upload-status]', input.closest('dialog') ?? document);
    const label = input.closest('.photo-add');
    const photos = [];
    const errors = [];

    label.classList.add('busy');
    for (const [i, file] of files.entries()) {
        status.textContent = files.length === 1 ? 'De foto wordt geüpload…' : `Foto ${i + 1} van ${files.length} wordt geüpload…`;
        try {
            photos.push(await uploadPhoto(file, input));
        } catch (error) {
            errors.push(`${file.name}: ${error.message}`);
        }
    }
    label.classList.remove('busy');
    input.value = '';
    status.textContent = errors.join(' ');

    if (inDialog) {
        for (const photo of photos) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'photo';
            button.dataset.choose = photo.file;
            button.append(Object.assign(new Image(), { src: photo.url, alt: 'Nieuwe foto' }));
            label.after(button);
        }
        // Meteen gebruiken wat je net hebt geüpload.
        const single = photoList.classList.contains('photos-single');
        (errors.length > 0 ? [] : photos.slice(0, single ? 1 : photos.length)).forEach((photo) => usePhoto(photo.file, photo.url));
    } else if (errors.length === 0) {
        location.href = photos.length === 1 ? `photo.php?id=${photos[0].id}` : 'photos.php';
    }
});
