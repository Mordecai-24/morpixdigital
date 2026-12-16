/**
 * Morpix Digital: blog article editor.
 * 1. Character counters for fields with data-count-for.
 * 2. A web address (slug) suggestion from the title, until the author types their own.
 * 3. A formatting toolbar and a server-rendered Preview tab for the article editor.
 */
(function () {
    'use strict';

    // ----- Character counters -----
    document.querySelectorAll('[data-count-for]').forEach(function (counter) {
        var field = document.getElementById(counter.getAttribute('data-count-for'));

        if (!field) {
            return;
        }

        var max = counter.getAttribute('data-max');

        function update() {
            counter.textContent = field.value.length + ' / ' + max;
        }

        field.addEventListener('input', update);
        update();
    });

    // ----- Web address suggestion -----
    var title = document.getElementById('title');
    var slug = document.getElementById('slug');

    function slugify(text) {
        return text
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 150)
            .replace(/-+$/g, '');
    }

    if (title && slug && slug.hasAttribute('data-slug-auto')) {
        var typedByAuthor = slug.value !== '';

        slug.addEventListener('input', function () {
            typedByAuthor = true;
        });

        title.addEventListener('input', function () {
            if (!typedByAuthor) {
                slug.value = slugify(title.value);
            }
        });
    }

    // ----- Article editor -----
    var editor = document.querySelector('[data-editor]');

    if (!editor) {
        return;
    }

    var textarea = editor.querySelector('[data-editor-input]');
    var toolbar = editor.querySelector('[data-editor-toolbar]');
    var writePane = editor.querySelector('[data-editor-write]');
    var previewPane = editor.querySelector('[data-editor-preview]');
    var previewBody = editor.querySelector('[data-editor-preview-body]');
    var tabs = editor.querySelectorAll('[data-editor-tab]');
    var form = textarea.form;

    function selection() {
        return {
            start: textarea.selectionStart,
            end: textarea.selectionEnd,
            text: textarea.value.slice(textarea.selectionStart, textarea.selectionEnd)
        };
    }

    // Insert text in place of the selection. execCommand keeps the browser's Undo working.
    function replaceSelection(text) {
        textarea.focus();

        var inserted = false;

        try {
            inserted = document.execCommand('insertText', false, text);
        } catch (error) {
            inserted = false;
        }

        if (!inserted) {
            textarea.setRangeText(text, textarea.selectionStart, textarea.selectionEnd, 'end');
            textarea.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }

    // Blocks (headings, lists, quotes) need a blank line before them.
    function leadingBreak(position) {
        if (position === 0) {
            return '';
        }

        var before = textarea.value.slice(Math.max(0, position - 2), position);

        if (before === '\n\n') {
            return '';
        }

        return before.slice(-1) === '\n' ? '\n' : '\n\n';
    }

    function wrapInline(open, close, placeholder) {
        var sel = selection();
        var inner = sel.text || placeholder;

        replaceSelection(open + inner + close);

        var from = sel.start + open.length;
        textarea.setSelectionRange(from, from + inner.length);
    }

    function wrapBlock(tag, placeholder) {
        var sel = selection();
        var inner = (sel.text || placeholder).trim();

        replaceSelection(leadingBreak(sel.start) + '<' + tag + '>' + inner + '</' + tag + '>\n\n');
    }

    function makeList(tag) {
        var sel = selection();
        var lines = (sel.text || 'First item\nSecond item')
            .split('\n')
            .map(function (line) { return line.trim(); })
            .filter(function (line) { return line !== ''; });

        var items = lines.map(function (line) { return '<li>' + line + '</li>'; }).join('\n');

        replaceSelection(leadingBreak(sel.start) + '<' + tag + '>\n' + items + '\n</' + tag + '>\n\n');
    }

    function makeLink() {
        var address = window.prompt('Link address (starting with https://)', 'https://');

        if (!address || address === 'https://') {
            return;
        }

        wrapInline('<a href="' + address.replace(/"/g, '&quot;') + '">', '</a>', 'link text');
    }

    var commands = {
        bold: function () { wrapInline('<strong>', '</strong>', 'bold text'); },
        italic: function () { wrapInline('<em>', '</em>', 'italic text'); },
        h2: function () { wrapBlock('h2', 'Heading'); },
        h3: function () { wrapBlock('h3', 'Smaller heading'); },
        quote: function () { wrapBlock('blockquote', 'Quotation'); },
        ul: function () { makeList('ul'); },
        ol: function () { makeList('ol'); },
        link: makeLink
    };

    toolbar.addEventListener('click', function (event) {
        var button = event.target.closest('[data-command]');

        if (button && commands[button.getAttribute('data-command')]) {
            commands[button.getAttribute('data-command')]();
        }
    });

    // ----- Write / Preview tabs -----
    function setTab(name) {
        var isPreview = name === 'preview';

        writePane.hidden = isPreview;
        previewPane.hidden = !isPreview;
        toolbar.hidden = isPreview;

        tabs.forEach(function (tab) {
            var active = tab.getAttribute('data-editor-tab') === name;

            tab.setAttribute('aria-selected', String(active));
            tab.className = 'border px-3 py-1 text-sm font-medium ' + (active
                ? 'border-line bg-white text-ink'
                : 'border-transparent text-muted hover:text-ink');
        });

        if (isPreview) {
            loadPreview();
        }
    }

    // The preview is produced by the server with the same cleaning that runs when the article is saved.
    function loadPreview() {
        previewBody.textContent = 'Loading preview...';

        var data = new FormData();
        data.append('csrf_token', form.querySelector('[name="csrf_token"]').value);
        data.append('content', textarea.value);

        fetch(editor.getAttribute('data-preview-url'), {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
            .then(function (response) { return response.json(); })
            .then(function (body) {
                if (body && body.ok) {
                    if (body.html) {
                        previewBody.innerHTML = body.html; // already cleaned by the server
                    } else {
                        previewBody.textContent = 'Nothing to preview yet.';
                    }
                } else {
                    previewBody.textContent = (body && body.message) || 'The preview is not available.';
                }
            })
            .catch(function () {
                previewBody.textContent = 'The preview could not be loaded. Please check that you are still signed in.';
            });
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            setTab(tab.getAttribute('data-editor-tab'));
        });
    });
})();