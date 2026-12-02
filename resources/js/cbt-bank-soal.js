(function () {
    'use strict';

    const config = window.CBT_BANK_SOAL || {};
    const form = document.getElementById('questionForm');
    if (!form) {
        return;
    }

    const modal = document.getElementById('questionModal');
    const typeSelect = document.getElementById('questionType');
    const methodInput = document.getElementById('questionMethod');
    const title = document.getElementById('questionModalTitle');
    const lockedNote = document.getElementById('questionTypeLockedNote');
    const questionHtml = document.getElementById('questionHtml');
    const preview = document.getElementById('questionPreview');
    const existingAttachments = document.getElementById('existingAttachments');
    const timerEnabled = document.getElementById('timerEnabled');
    const timerMinutes = document.getElementById('timerMinutes');
    const fieldIds = {
        1: 'singleChoiceFields',
        2: 'complexChoiceFields',
        3: 'matchingFields',
        4: 'shortAnswerFields',
        5: 'essayFields',
    };

    let currentQuestion = null;
    let complexOptions = [];
    let matchState = { rows: [], cols: [], pairs: {} };

    function byId(id) {
        return document.getElementById(id);
    }

    function letter(index) {
        return String.fromCharCode(97 + index);
    }

    function uniqueKey(prefix, usedKeys) {
        let index = 1;
        while (usedKeys.indexOf(prefix + index) !== -1) {
            index += 1;
        }
        return prefix + index;
    }

    function setActiveFields(type) {
        Object.keys(fieldIds).forEach(function (key) {
            const container = byId(fieldIds[key]);
            if (!container) {
                return;
            }

            const isActive = String(type) === key;
            container.classList.toggle('hidden', !isActive);
            container.querySelectorAll('input, select, textarea').forEach(function (field) {
                field.disabled = !isActive;
            });
        });
    }

    function sanitizeHtml(html) {
        const doc = new DOMParser().parseFromString(html || '', 'text/html');
        doc.querySelectorAll('script, iframe, object, embed, link, style, meta, form, input, button').forEach(function (node) {
            node.remove();
        });
        doc.body.querySelectorAll('*').forEach(function (element) {
            Array.from(element.attributes).forEach(function (attribute) {
                const name = attribute.name.toLowerCase();
                const value = String(attribute.value || '').trim().toLowerCase();
                if (name.indexOf('on') === 0 || ((name === 'href' || name === 'src' || name === 'xlink:href') && value.indexOf('javascript:') === 0)) {
                    element.removeAttribute(attribute.name);
                }
            });
        });
        return doc.body.innerHTML;
    }

    function updatePreview() {
        if (!preview) {
            return;
        }
        preview.innerHTML = sanitizeHtml(questionHtml.value);
        if (typeof window.renderCbtMath === 'function') {
            window.renderCbtMath(preview);
        }
    }

    let previewTimer = null;
    questionHtml.addEventListener('input', function () {
        clearTimeout(previewTimer);
        previewTimer = setTimeout(updatePreview, 250);
    });

    function buildSingleOptions(options, correct) {
        const editor = byId('singleOptionEditor');
        editor.innerHTML = '';
        options = options || {};
        const count = Math.max(2, Math.min(5, Number(config.optionCount) || 4));

        for (let index = 0; index < count; index += 1) {
            const key = letter(index);
            const row = document.createElement('div');
            row.className = 'flex items-center gap-2';

            const badge = document.createElement('span');
            badge.className = 'w-7 h-7 rounded-md border-2 border-black bg-slate-100 text-xs font-black flex items-center justify-center shrink-0';
            badge.textContent = key.toUpperCase();

            const input = document.createElement('input');
            input.type = 'text';
            input.name = 'options[' + key + ']';
            input.value = options[key] || options[index] || '';
            input.required = true;
            input.className = 'neo-input w-full text-sm';
            input.placeholder = 'Teks opsi ' + key.toUpperCase();

            const radioLabel = document.createElement('label');
            radioLabel.className = 'flex items-center gap-1 text-[10px] font-black uppercase text-slate-600 shrink-0';
            const radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = 'answer_key[correct]';
            radio.value = key.toUpperCase();
            radio.className = 'w-4 h-4 accent-emerald-600';
            radio.checked = String(correct || '').toUpperCase() === key.toUpperCase();
            radioLabel.appendChild(radio);
            radioLabel.appendChild(document.createTextNode('Kunci'));

            row.appendChild(badge);
            row.appendChild(input);
            row.appendChild(radioLabel);
            editor.appendChild(row);
        }
    }

    function syncComplexFromDom() {
        const rows = Array.from(byId('complexOptionEditor').querySelectorAll('.complex-option-row'));
        complexOptions = rows.map(function (row) {
            return {
                html: row.querySelector('input[type="text"]').value,
                checked: row.querySelector('input[type="checkbox"]').checked,
            };
        });
    }

    function renderComplexOptions() {
        const editor = byId('complexOptionEditor');
        editor.innerHTML = '';

        complexOptions.forEach(function (option, index) {
            const key = letter(index);
            const row = document.createElement('div');
            row.className = 'complex-option-row flex items-center gap-2';
            row.dataset.index = String(index);

            const badge = document.createElement('span');
            badge.className = 'w-7 h-7 rounded-md border-2 border-black bg-slate-100 text-xs font-black flex items-center justify-center shrink-0';
            badge.textContent = key.toUpperCase();

            const input = document.createElement('input');
            input.type = 'text';
            input.name = 'options[' + key + ']';
            input.value = option.html || '';
            input.required = true;
            input.className = 'neo-input w-full text-sm';
            input.placeholder = 'Teks opsi ' + key.toUpperCase();
            input.addEventListener('input', function () {
                option.html = input.value;
            });

            const checkLabel = document.createElement('label');
            checkLabel.className = 'flex items-center gap-1 text-[10px] font-black uppercase text-slate-600 shrink-0';
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = 'answer_key[correct][]';
            checkbox.value = key;
            checkbox.className = 'w-4 h-4 accent-emerald-600';
            checkbox.checked = !!option.checked;
            checkbox.addEventListener('change', function () {
                option.checked = checkbox.checked;
            });
            checkLabel.appendChild(checkbox);
            checkLabel.appendChild(document.createTextNode('Benar'));

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'neo-btn bg-[#FFE3E3] px-2 py-1 text-[11px] shrink-0';
            remove.textContent = 'Hapus';
            remove.disabled = complexOptions.length <= 2;
            remove.addEventListener('click', function () {
                syncComplexFromDom();
                complexOptions.splice(index, 1);
                renderComplexOptions();
            });

            row.appendChild(badge);
            row.appendChild(input);
            row.appendChild(checkLabel);
            row.appendChild(remove);
            editor.appendChild(row);
        });
    }

    function buildComplexOptions(options, correct) {
        options = options || {};
        const correctKeys = (Array.isArray(correct) ? correct : []).map(function (key) {
            return String(key).toLowerCase();
        });
        const entries = Object.keys(options).length > 0
            ? Object.keys(options).map(function (key) { return { html: options[key], checked: correctKeys.indexOf(String(key).toLowerCase()) !== -1 }; })
            : [];

        if (entries.length < 2) {
            const count = Math.max(2, Math.min(5, Number(config.optionCount) || 4));
            while (entries.length < count) {
                entries.push({ html: '', checked: false });
            }
        }

        complexOptions = entries;
        renderComplexOptions();
    }

    function syncMatchHtmlFromDom() {
        matchState.rows.forEach(function (row, index) {
            const input = byId('matchRowEditor').querySelector('[data-row-index="' + index + '"]');
            if (input) {
                row.html = input.value;
            }
        });
        matchState.cols.forEach(function (col, index) {
            const input = byId('matchColEditor').querySelector('[data-col-index="' + index + '"]');
            if (input) {
                col.html = input.value;
            }
        });
    }

    function renderMatchRows() {
        const editor = byId('matchRowEditor');
        editor.innerHTML = '';
        matchState.rows.forEach(function (row, index) {
            const wrapper = document.createElement('div');
            wrapper.className = 'flex items-center gap-2';

            const badge = document.createElement('span');
            badge.className = 'text-[10px] font-black uppercase text-slate-500 w-7 shrink-0';
            badge.textContent = row.key.toUpperCase();

            const input = document.createElement('input');
            input.type = 'text';
            input.className = 'neo-input w-full text-sm';
            input.name = 'options[rows][' + index + '][html]';
            input.value = row.html || '';
            input.required = true;
            input.placeholder = 'Isi baris';
            input.dataset.rowIndex = String(index);
            input.addEventListener('input', function () {
                row.html = input.value;
            });

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'options[rows][' + index + '][key]';
            hidden.value = row.key;

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'neo-btn bg-[#FFE3E3] px-2 py-1 text-[11px] shrink-0';
            remove.textContent = 'X';
            remove.disabled = matchState.rows.length <= 2;
            remove.addEventListener('click', function () {
                syncMatchHtmlFromDom();
                const removed = matchState.rows.splice(index, 1)[0];
                delete matchState.pairs[removed.key];
                renderMatchRows();
                renderMatchColumns();
                renderMatchPairs();
            });

            wrapper.appendChild(badge);
            wrapper.appendChild(input);
            wrapper.appendChild(hidden);
            wrapper.appendChild(remove);
            editor.appendChild(wrapper);
        });
    }

    function renderMatchColumns() {
        const editor = byId('matchColEditor');
        editor.innerHTML = '';
        matchState.cols.forEach(function (col, index) {
            const wrapper = document.createElement('div');
            wrapper.className = 'flex items-center gap-2';

            const badge = document.createElement('span');
            badge.className = 'text-[10px] font-black uppercase text-slate-500 w-7 shrink-0';
            badge.textContent = col.key.toUpperCase();

            const input = document.createElement('input');
            input.type = 'text';
            input.className = 'neo-input w-full text-sm';
            input.name = 'options[cols][' + index + '][html]';
            input.value = col.html || '';
            input.required = true;
            input.placeholder = 'Isi kolom';
            input.dataset.colIndex = String(index);
            input.addEventListener('input', function () {
                col.html = input.value;
            });

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'options[cols][' + index + '][key]';
            hidden.value = col.key;

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'neo-btn bg-[#FFE3E3] px-2 py-1 text-[11px] shrink-0';
            remove.textContent = 'X';
            remove.disabled = matchState.cols.length <= 2;
            remove.addEventListener('click', function () {
                syncMatchHtmlFromDom();
                const removed = matchState.cols.splice(index, 1)[0];
                Object.keys(matchState.pairs).forEach(function (rowKey) {
                    matchState.pairs[rowKey] = (matchState.pairs[rowKey] || []).filter(function (key) {
                        return key !== removed.key;
                    });
                });
                renderMatchColumns();
                renderMatchPairs();
            });

            wrapper.appendChild(badge);
            wrapper.appendChild(input);
            wrapper.appendChild(hidden);
            wrapper.appendChild(remove);
            editor.appendChild(wrapper);
        });
    }

    function renderMatchPairs() {
        const editor = byId('matchPairsEditor');
        editor.innerHTML = '';
        const type = byId('matchingType').value;

        matchState.rows.forEach(function (row) {
            const wrapper = document.createElement('div');
            wrapper.className = 'flex flex-wrap items-center gap-2 border-2 border-slate-300 rounded-md px-3 py-2';

            const label = document.createElement('span');
            label.className = 'text-[10px] font-black uppercase text-slate-600 w-7';
            label.textContent = row.key.toUpperCase();
            wrapper.appendChild(label);

            matchState.cols.forEach(function (col) {
                const option = document.createElement('label');
                option.className = 'flex items-center gap-1 text-[11px] font-bold text-slate-700';
                const input = document.createElement(type === '2' ? 'radio' : 'checkbox');
                input.name = 'answer_key[pairs][' + row.key + '][]';
                input.value = col.key;
                input.className = 'w-3.5 h-3.5 accent-emerald-600';
                input.checked = (matchState.pairs[row.key] || []).indexOf(col.key) !== -1;
                input.addEventListener('change', function () {
                    const selected = matchState.pairs[row.key] || [];
                    if (type === '2') {
                        matchState.pairs[row.key] = [col.key];
                        wrapper.querySelectorAll('input[type="radio"]').forEach(function (radio) {
                            radio.checked = radio === input;
                        });
                    } else if (input.checked) {
                        matchState.pairs[row.key] = selected.concat(col.key).filter(function (value, position, list) {
                            return list.indexOf(value) === position;
                        });
                    } else {
                        matchState.pairs[row.key] = selected.filter(function (value) {
                            return value !== col.key;
                        });
                    }
                });
                option.appendChild(input);
                option.appendChild(document.createTextNode(col.key.toUpperCase()));
                wrapper.appendChild(option);
            });

            editor.appendChild(wrapper);
        });
    }

    function buildMatching(options, answerKey) {
        options = options || {};
        const rows = Array.isArray(options.rows) ? options.rows : [];
        const cols = Array.isArray(options.cols) ? options.cols : [];
        const usedRows = rows.map(function (row) { return row.key; });
        const usedCols = cols.map(function (col) { return col.key; });

        matchState = {
            rows: rows.map(function (row) {
                return { key: (row.key || '').toLowerCase(), html: row.html || '' };
            }),
            cols: cols.map(function (col) {
                return { key: (col.key || '').toLowerCase(), html: col.html || '' };
            }),
            pairs: {},
        };

        while (matchState.rows.length < 2) {
            const key = uniqueKey('r', usedRows);
            usedRows.push(key);
            matchState.rows.push({ key: key, html: '' });
        }

        while (matchState.cols.length < 2) {
            const key = uniqueKey('c', usedCols);
            usedCols.push(key);
            matchState.cols.push({ key: key, html: '' });
        }

        const pairs = (answerKey && answerKey.pairs) || {};
        Object.keys(pairs).forEach(function (rowKey) {
            matchState.pairs[String(rowKey).toLowerCase()] = (Array.isArray(pairs[rowKey]) ? pairs[rowKey] : []).map(function (key) {
                return String(key).toLowerCase();
            });
        });

        byId('matchingModel').value = String(options.model || '2');
        byId('matchingType').value = String(options.type || '2');

        renderMatchRows();
        renderMatchColumns();
        renderMatchPairs();
    }

    function populateTypeFields(type, question) {
        const options = (question && question.options) || {};
        const answerKey = (question && question.answer_key) || {};

        if (type === 1) {
            buildSingleOptions(options, answerKey.correct || '');
        } else if (type === 2) {
            buildComplexOptions(options, answerKey.correct || []);
        } else if (type === 3) {
            buildMatching(options, answerKey);
        } else if (type === 4) {
            byId('shortAnswerExact').value = answerKey.exact || '';
            byId('shortAnswerAlternatives').value = Array.isArray(answerKey.alternatives) ? answerKey.alternatives.join(', ') : '';
            byId('shortAnswerCaseSensitive').checked = !!answerKey.case_sensitive;
        } else if (type === 5) {
            byId('essayRubric').value = answerKey.rubric_html || '';
        }

        setActiveFields(type);
    }

    function renderExistingAttachments(attachments) {
        existingAttachments.innerHTML = '';
        const list = Array.isArray(attachments) ? attachments : [];

        if (list.length === 0) {
            return;
        }

        const note = document.createElement('div');
        note.className = 'text-[10px] font-bold text-slate-500 mt-1';
        note.textContent = 'Hilangkan centang untuk menghapus lampiran lama.';
        existingAttachments.appendChild(note);

        list.forEach(function (attachment) {
            if (!attachment || !attachment.path) {
                return;
            }

            const label = document.createElement('label');
            label.className = 'flex items-center gap-2 text-[11px] font-semibold text-slate-700';

            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = 'existing_attachments[]';
            checkbox.value = attachment.path;
            checkbox.checked = true;
            checkbox.className = 'w-3.5 h-3.5 accent-blue-600';

            const name = document.createElement('span');
            name.textContent = attachment.name || 'Lampiran';

            label.appendChild(checkbox);
            label.appendChild(name);
            existingAttachments.appendChild(label);
        });
    }

    function openModal(question) {
        currentQuestion = question || null;
        form.reset();
        existingAttachments.innerHTML = '';

        if (currentQuestion) {
            title.textContent = 'Edit Soal #' + currentQuestion.number;
            methodInput.value = 'PUT';
            form.action = currentQuestion.update_url;
            typeSelect.value = String(currentQuestion.type);
            typeSelect.disabled = true;
            lockedNote.classList.remove('hidden');
            questionHtml.value = currentQuestion.question_html || '';
            byId('questionDifficulty').value = currentQuestion.difficulty || 5;
            byId('questionDisplayed').checked = !!currentQuestion.is_displayed;
            timerEnabled.checked = !!currentQuestion.timer_enabled;
            timerMinutes.value = currentQuestion.timer_minutes || '';
            renderExistingAttachments(currentQuestion.attachments);
            populateTypeFields(currentQuestion.type, currentQuestion);
        } else {
            title.textContent = 'Tambah Soal';
            methodInput.value = 'POST';
            form.action = config.storeUrl;
            typeSelect.disabled = false;
            lockedNote.classList.add('hidden');
            typeSelect.value = '1';
            byId('questionDifficulty').value = 5;
            byId('questionDisplayed').checked = true;
            timerEnabled.checked = false;
            timerMinutes.value = '';
            populateTypeFields(1, null);
        }

        updatePreview();
        syncTimerState();
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        setTimeout(function () { questionHtml.focus(); }, 50);
    }

    function closeModal() {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function syncTimerState() {
        timerMinutes.disabled = !timerEnabled.checked;
        if (timerEnabled.checked) {
            timerMinutes.required = true;
        } else {
            timerMinutes.required = false;
        }
    }

    document.querySelectorAll('[data-close-question-modal]').forEach(function (button) {
        button.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    const addButton = byId('addQuestionButton');
    if (addButton) {
        addButton.addEventListener('click', function () {
            openModal(null);
        });
    }

    document.querySelectorAll('.edit-question-button').forEach(function (button) {
        button.addEventListener('click', function () {
            const id = Number(button.dataset.questionId);
            const question = (config.questions || []).find(function (item) {
                return Number(item.id) === id;
            });
            if (question) {
                openModal(question);
            }
        });
    });

    typeSelect.addEventListener('change', function () {
        if (!typeSelect.disabled) {
            populateTypeFields(Number(typeSelect.value), null);
        }
    });

    timerEnabled.addEventListener('change', syncTimerState);

    byId('addComplexOption').addEventListener('click', function () {
        if (complexOptions.length >= 26) {
            return;
        }
        syncComplexFromDom();
        complexOptions.push({ html: '', checked: false });
        renderComplexOptions();
    });

    byId('addMatchRow').addEventListener('click', function () {
        if (matchState.rows.length >= 26) {
            return;
        }
        syncMatchHtmlFromDom();
        const usedKeys = matchState.rows.map(function (row) { return row.key; });
        matchState.rows.push({ key: uniqueKey('r', usedKeys), html: '' });
        renderMatchRows();
        renderMatchPairs();
    });

    byId('addMatchCol').addEventListener('click', function () {
        if (matchState.cols.length >= 26) {
            return;
        }
        syncMatchHtmlFromDom();
        const usedKeys = matchState.cols.map(function (col) { return col.key; });
        matchState.cols.push({ key: uniqueKey('c', usedKeys), html: '' });
        renderMatchColumns();
        renderMatchPairs();
    });

    byId('matchingType').addEventListener('change', function () {
        if (byId('matchingType').value === '2') {
            Object.keys(matchState.pairs).forEach(function (rowKey) {
                matchState.pairs[rowKey] = (matchState.pairs[rowKey] || []).slice(0, 1);
            });
        }
        renderMatchPairs();
    });

    const cards = Array.from(document.querySelectorAll('.question-card'));
    const filterEmpty = byId('filterEmpty');

    function applyFilter(type) {
        let visible = 0;
        cards.forEach(function (card) {
            const matches = type === 'all' || card.dataset.questionType === String(type);
            card.classList.toggle('hidden', !matches);
            if (matches) {
                visible += 1;
            }
        });
        filterEmpty.classList.toggle('hidden', visible !== 0 || cards.length === 0);
    }

    document.querySelectorAll('.filter-chip, .type-stat-card').forEach(function (button) {
        button.addEventListener('click', function () {
            applyFilter(button.dataset.filterType || 'all');
        });
    });

    updatePreview();
    syncTimerState();
})();
