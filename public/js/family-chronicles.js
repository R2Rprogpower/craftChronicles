(() => {
    const root = document.getElementById('familyChronicles');
    if (!root) return;

    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const urls = {
        state: root.dataset.stateUrl,
        people: root.dataset.peopleUrl,
        personUpdate: root.dataset.personUpdateTemplate,
        biography: root.dataset.biographyTemplate,
        jsonExport: root.dataset.jsonExportTemplate,
        gedcomExport: root.dataset.gedcomExportTemplate,
        relativeStore: root.dataset.relativeStoreTemplate,
        relativeDelete: root.dataset.relativeDeleteTemplate,
        graph: root.dataset.graphUrl,
        relationshipStore: root.dataset.relationshipStoreTemplate,
        relationshipUpdate: root.dataset.relationshipUpdateTemplate,
        relationshipDelete: root.dataset.relationshipDeleteTemplate,
        research: root.dataset.researchUrl,
        eventStore: root.dataset.eventStoreUrl,
        eventDelete: root.dataset.eventDeleteTemplate,
        eventAttachmentStore: root.dataset.eventAttachmentStoreTemplate,
        eventAttachmentDelete: root.dataset.eventAttachmentDeleteTemplate,
        claimStore: root.dataset.claimStoreUrl,
        claimDelete: root.dataset.claimDeleteTemplate,
        answers: root.dataset.answersUrl,
        attachmentStore: root.dataset.attachmentStoreTemplate,
        attachmentUpdate: root.dataset.attachmentUpdateTemplate,
        attachmentDelete: root.dataset.attachmentDeleteTemplate,
    };
    const els = Object.fromEntries([
        'personList', 'personForm', 'addPersonDetails', 'workspace', 'emptyState', 'progressLabel',
        'progressBar', 'categoryFilter', 'stageFilter', 'pickRandom', 'questionCategory',
        'questionStage', 'answerStatus', 'questionText', 'answerText', 'saveState',
        'characterCount', 'attachmentInput', 'attachmentList', 'markAnswered', 'deferQuestion',
        'skipQuestion', 'nextQuestion', 'toast',
        'followUpSection', 'followUpList',
        'audioRecorder', 'recordAudio', 'recordVideo', 'stopRecording', 'recordingState', 'archiveDetails', 'archiveList',
        'profileDetails', 'profileForm', 'relativeList', 'relativeForm', 'relativeRelationship',
        'biographyLink', 'jsonExportLink', 'gedcomExportLink',
        'linkedRelationshipList', 'linkedRelationshipForm', 'linkedPerson', 'linkedRelationshipType',
        'familyTreeDetails', 'familyTree',
        'researchDetails', 'eventList', 'eventForm', 'eventType', 'eventDatePrecision',
        'eventConfidence', 'eventPeople', 'claimList', 'claimForm', 'claimSubject',
        'claimAuthor', 'claimEvent', 'claimSourceType', 'claimConfidence', 'claimStatus',
        'modeHint', 'researchSearch',
    ].map(id => [id, document.getElementById(id)]));

    const state = {
        data: null,
        personId: null,
        mode: 'daily',
        currentKey: null,
        saveTimer: null,
        saveSequence: 0,
        toastTimer: null,
        graph: {nodes: [], edges: []},
        research: {events: [], claims: [], available_attachments: []},
        recorder: null,
        recordingStream: null,
        recordingChunks: [],
        recordingStartedAt: null,
        recordingTimer: null,
        recordingKind: null,
        researchTimer: null,
    };

    async function request(url, options = {}) {
        root.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                ...options,
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    ...(options.headers || {}),
                },
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                const errors = payload.errors ? Object.values(payload.errors).flat().join(' ') : null;
                const error = new Error(errors || payload.message || 'Не удалось выполнить действие.');
                error.status = response.status;
                throw error;
            }
            return payload;
        } finally {
            root.setAttribute('aria-busy', 'false');
        }
    }

    async function load(personId = null) {
        const query = personId ? `?person_id=${encodeURIComponent(personId)}` : '';
        state.data = await request(urls.state + query);
        state.personId = state.data.active_person_id;
        renderPeople();
        renderFilters();
        renderProgress();
        renderProfile();
        renderArchive();
        await loadGraph();
        await loadResearch();
        els.workspace.hidden = !state.personId;
        els.emptyState.hidden = Boolean(state.personId);
        if (state.personId) chooseForMode();
    }

    function renderPeople() {
        els.personList.innerHTML = '';
        state.data.people.forEach(person => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `fc-person${person.id === state.personId ? ' is-active' : ''}`;
            button.setAttribute('role', 'tab');
            button.setAttribute('aria-selected', String(person.id === state.personId));
            button.textContent = person.relationship ? `${person.name} · ${person.relationship}` : person.name;
            button.addEventListener('click', () => load(person.id).catch(showError));
            els.personList.append(button);
        });
    }

    function activePerson() {
        return state.data.people.find(person => person.id === state.personId) || null;
    }

    function renderProfile() {
        const person = activePerson();
        if (!person) return;

        const fields = ['name', 'birth_date', 'relationship', 'gender', 'birth_place', 'residence', 'occupation', 'profile_notes', 'locale'];
        fields.forEach(name => {
            const input = els.profileForm.elements.namedItem(name);
            let value = person[name] ?? '';
            if (name === 'birth_date' && value) value = String(value).slice(0, 10);
            input.value = value;
        });
        els.profileForm.elements.namedItem('relatives_complete').checked = Boolean(person.relatives_complete);
        els.biographyLink.href = urls.biography.replace('__ID__', String(person.id));
        els.jsonExportLink.href = urls.jsonExport.replace('__ID__', String(person.id));
        els.gedcomExportLink.href = urls.gedcomExport.replace('__ID__', String(person.id));

        fillSelect(els.relativeRelationship, state.data.relationship_types || {}, 'Выберите родство');
        renderRelatives(person.relatives || []);
        fillSelect(els.linkedRelationshipType, state.data.linked_relationship_types || {}, 'Выберите родство');
        renderLinkedPersonOptions();
        renderLinkedRelationships(state.data.linked_relationships || []);
    }

    function renderRelatives(relatives) {
        els.relativeList.innerHTML = '';
        if (!relatives.length) {
            const empty = document.createElement('p');
            empty.className = 'fc-relative-empty';
            empty.textContent = 'Пока никого не добавили. До отметки «список заполнен» вопросы не будут скрываться.';
            els.relativeList.append(empty);
            return;
        }

        relatives.forEach(relative => {
            const row = document.createElement('div');
            row.className = 'fc-relative';
            const copy = document.createElement('span');
            const label = state.data.relationship_types?.[relative.relationship] || relative.relationship;
            const details = [relative.name, relative.birth_year].filter(Boolean).join(', ');
            copy.textContent = details ? `${label}: ${details}` : label;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = 'Удалить';
            remove.addEventListener('click', () => removeRelative(relative.id).catch(showError));
            row.append(copy, remove);
            els.relativeList.append(row);
        });
    }

    function renderLinkedPersonOptions() {
        const linkedIds = new Set((state.data.linked_relationships || []).map(item => Number(item.related_person_id)));
        const candidates = state.data.people.filter(person => person.id !== state.personId && !linkedIds.has(Number(person.id)));
        els.linkedPerson.innerHTML = '<option value="">Выберите профиль</option>';
        candidates.forEach(person => {
            const option = document.createElement('option');
            option.value = String(person.id);
            option.textContent = person.birth_year ? `${person.name} (${person.birth_year})` : person.name;
            els.linkedPerson.append(option);
        });
        const submit = els.linkedRelationshipForm.querySelector('button[type="submit"]');
        els.linkedPerson.disabled = candidates.length === 0;
        submit.disabled = candidates.length === 0;
    }

    function renderLinkedRelationships(relationships) {
        els.linkedRelationshipList.innerHTML = '';
        if (!relationships.length) {
            const empty = document.createElement('p');
            empty.className = 'fc-relative-empty';
            empty.textContent = state.data.people.length < 2
                ? 'Сначала добавьте ещё одного человека.'
                : 'Связанных профилей пока нет.';
            els.linkedRelationshipList.append(empty);
            return;
        }

        relationships.forEach(relationship => {
            const row = document.createElement('div');
            row.className = 'fc-relative fc-linked-relative';
            const copy = document.createElement('span');
            const birthYear = relationship.related_person.birth_year ? `, ${relationship.related_person.birth_year}` : '';
            copy.textContent = `${relationship.relationship_label}: ${relationship.related_person.name}${birthYear}`;
            if (relationship.notes) {
                const note = document.createElement('small');
                note.textContent = relationship.notes;
                copy.append(document.createElement('br'), note);
            }
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = 'Удалить связь';
            remove.addEventListener('click', () => removeLinkedRelationship(relationship.id).catch(showError));
            row.append(copy, remove);
            els.linkedRelationshipList.append(row);
        });
    }

    async function loadGraph() {
        state.graph = await request(urls.graph);
        renderTree();
    }

    async function loadResearch() {
        if (!state.personId) {
            state.research = {events: [], claims: [], available_attachments: []};
            renderResearch();
            return;
        }
        const params = new URLSearchParams({person_id: String(state.personId)});
        const query = els.researchSearch.value.trim();
        if (query) params.set('q', query);
        state.research = await request(`${urls.research}?${params.toString()}`);
        renderResearch();
    }

    function renderResearch() {
        const research = state.research || {};
        fillSelect(els.eventType, research.event_types || {}, 'Выберите тип');
        fillSelect(els.eventDatePrecision, research.date_precisions || {}, 'Укажите точность');
        fillSelect(els.eventConfidence, research.confidence_levels || {}, 'Укажите уверенность');
        fillSelect(els.claimSourceType, research.source_types || {}, 'Выберите источник');
        fillSelect(els.claimConfidence, research.confidence_levels || {}, 'Укажите уверенность');
        fillSelect(els.claimStatus, research.claim_statuses || {}, 'Укажите статус');
        renderResearchPeople();
        renderClaimSelectors();
        renderEvents(research.events || []);
        renderClaims(research.claims || []);
    }

    function renderResearchPeople() {
        els.eventPeople.innerHTML = '';
        state.data.people.forEach(person => {
            const label = document.createElement('label');
            label.className = 'fc-person-checkbox';
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = 'people';
            checkbox.value = String(person.id);
            checkbox.checked = Number(person.id) === Number(state.personId);
            const role = document.createElement('input');
            role.type = 'text';
            role.maxLength = 80;
            role.placeholder = 'Роль в событии';
            role.dataset.roleFor = String(person.id);
            role.disabled = !checkbox.checked;
            checkbox.addEventListener('change', () => { role.disabled = !checkbox.checked; });
            const name = document.createElement('span');
            name.textContent = person.name;
            label.append(checkbox, name, role);
            els.eventPeople.append(label);
        });
    }

    function replaceOptions(select, items, placeholder, getValue, getLabel) {
        const current = select.value;
        select.innerHTML = `<option value="">${placeholder}</option>`;
        items.forEach(item => {
            const option = document.createElement('option');
            option.value = String(getValue(item));
            option.textContent = getLabel(item);
            select.append(option);
        });
        if ([...select.options].some(option => option.value === current)) select.value = current;
    }

    function renderClaimSelectors() {
        const people = state.data.people || [];
        replaceOptions(els.claimSubject, people, 'Выберите человека', item => item.id, item => item.name);
        replaceOptions(els.claimAuthor, people, 'Не указан', item => item.id, item => item.name);
        replaceOptions(
            els.claimEvent,
            state.research.events || [],
            'Без привязки к событию',
            item => item.id,
            item => `${eventDateLabel(item)} — ${item.title}`,
        );
        els.claimSubject.value = String(state.personId || '');
    }

    function eventDateLabel(item) {
        if (item.occurred_on) return item.occurred_on.split('-').reverse().join('.');
        if (item.occurred_year) return `${item.date_precision === 'approximate' ? 'ок. ' : ''}${item.occurred_year}`;
        return 'дата неизвестна';
    }

    function renderEvents(events) {
        els.eventList.innerHTML = '';
        if (!events.length) {
            els.eventList.append(emptyResearchMessage('Для выбранного человека событий пока нет.'));
            return;
        }
        events.forEach(item => {
            const card = document.createElement('article');
            card.className = 'fc-research-item';
            const heading = document.createElement('div');
            heading.className = 'fc-research-item-heading';
            const title = document.createElement('h4');
            title.textContent = item.title;
            const meta = document.createElement('span');
            meta.textContent = `${eventDateLabel(item)} · ${item.event_type_label}`;
            heading.append(title, meta);
            const details = document.createElement('p');
            details.textContent = [
                item.place,
                (item.people || []).map(person => person.role ? `${person.name} (${person.role})` : person.name).join(', '),
                item.confidence_label,
            ].filter(Boolean).join(' · ');
            card.append(heading, details);
            if (item.description) {
                const description = document.createElement('p');
                description.className = 'fc-research-description';
                description.textContent = item.description;
                card.append(description);
            }
            card.append(renderEventEvidence(item));
            const actions = document.createElement('div');
            actions.className = 'fc-research-actions';
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'fc-link-danger';
            remove.textContent = 'Удалить событие';
            remove.addEventListener('click', () => deleteEvent(item.id).catch(showError));
            const count = document.createElement('small');
            count.textContent = `Свидетельств: ${item.claim_count || 0}`;
            actions.append(count, remove);
            card.append(actions);
            els.eventList.append(card);
        });
    }

    function renderEventEvidence(item) {
        const section = document.createElement('div');
        section.className = 'fc-event-evidence';
        const list = document.createElement('div');
        list.className = 'fc-evidence-list';
        (item.attachments || []).forEach(attachment => {
            const row = document.createElement('span');
            const link = document.createElement('a');
            link.href = attachment.download_url;
            link.textContent = attachment.name;
            const detach = document.createElement('button');
            detach.type = 'button';
            detach.textContent = '×';
            detach.title = 'Отвязать файл от события';
            detach.addEventListener('click', () => detachEvidence(item.id, attachment.id).catch(showError));
            row.append(link, detach);
            list.append(row);
        });
        section.append(list);
        const linked = new Set((item.attachments || []).map(file => Number(file.id)));
        const available = (state.research.available_attachments || []).filter(file => !linked.has(Number(file.id)));
        if (available.length) {
            const form = document.createElement('form');
            form.className = 'fc-evidence-form';
            const select = document.createElement('select');
            select.setAttribute('aria-label', 'Выберите файл для подтверждения события');
            replaceOptions(select, available, 'Привязать загруженный файл', file => file.id, file => file.name);
            const button = document.createElement('button');
            button.type = 'submit';
            button.className = 'fc-button fc-button-small';
            button.textContent = 'Привязать';
            form.append(select, button);
            form.addEventListener('submit', event => {
                event.preventDefault();
                if (select.value) attachEvidence(item.id, Number(select.value)).catch(showError);
            });
            section.append(form);
        }
        return section;
    }

    function renderClaims(claims) {
        els.claimList.innerHTML = '';
        if (!claims.length) {
            els.claimList.append(emptyResearchMessage('Свидетельств пока нет. Разные версии можно сохранять отдельно.'));
            return;
        }
        claims.forEach(item => {
            const card = document.createElement('article');
            card.className = 'fc-research-item fc-claim-item';
            const title = document.createElement('h4');
            title.textContent = item.topic;
            const meta = document.createElement('p');
            meta.textContent = [
                `о ${item.subject_name}`,
                item.author_name ? `рассказал(а): ${item.author_name}` : null,
                item.source_type_label,
                item.confidence_label,
                item.status_label,
            ].filter(Boolean).join(' · ');
            const statement = document.createElement('blockquote');
            statement.textContent = item.statement;
            card.append(title, meta, statement);
            if (item.source_reference) {
                const source = document.createElement('small');
                source.textContent = `Источник: ${item.source_reference}`;
                card.append(source);
            }
            const actions = document.createElement('div');
            actions.className = 'fc-research-actions';
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'fc-link-danger';
            remove.textContent = 'Удалить свидетельство';
            remove.addEventListener('click', () => deleteClaim(item.id).catch(showError));
            actions.append(remove);
            card.append(actions);
            els.claimList.append(card);
        });
    }

    function emptyResearchMessage(message) {
        const empty = document.createElement('p');
        empty.className = 'fc-relative-empty';
        empty.textContent = message;
        return empty;
    }

    function renderTree() {
        els.familyTree.innerHTML = '';
        if (!state.graph.nodes.length) {
            els.familyTree.textContent = 'Добавьте людей, чтобы построить древо.';
            return;
        }

        const nodeNames = new Map(state.graph.nodes.map(node => [Number(node.id), node]));
        const connected = new Set();
        const list = document.createElement('ul');
        list.className = 'fc-tree-list';

        state.graph.edges.forEach(edge => {
            const from = nodeNames.get(Number(edge.from));
            const to = nodeNames.get(Number(edge.to));
            if (!from || !to) return;
            connected.add(Number(from.id));
            connected.add(Number(to.id));
            const item = document.createElement('li');
            item.className = 'fc-tree-edge';
            const direct = document.createElement('strong');
            direct.textContent = from.name;
            const relation = document.createElement('span');
            relation.textContent = ` → ${edge.relationship_label.toLowerCase()} → `;
            const related = document.createElement('strong');
            related.textContent = to.name;
            item.append(direct, relation, related);
            if (edge.notes) {
                const note = document.createElement('small');
                note.textContent = edge.notes;
                item.append(note);
            }
            list.append(item);
        });

        state.graph.nodes.filter(node => !connected.has(Number(node.id))).forEach(node => {
            const item = document.createElement('li');
            item.className = 'fc-tree-edge fc-tree-unlinked';
            item.textContent = `${node.name} — пока без связей`;
            list.append(item);
        });
        els.familyTree.append(list);
    }

    function fillSelect(select, options, placeholder) {
        const current = select.value;
        select.innerHTML = `<option value="">${placeholder}</option>`;
        Object.entries(options).forEach(([value, label]) => {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = label;
            select.append(option);
        });
        if ([...select.options].some(option => option.value === current)) select.value = current;
    }

    function renderFilters() {
        fillSelect(els.categoryFilter, state.data.categories || {}, 'Все темы');
        fillSelect(els.stageFilter, state.data.stages || {}, 'Все периоды');
    }

    function filteredQuestions() {
        const category = els.categoryFilter.value;
        const stage = els.stageFilter.value;
        const questions = state.data.questions.filter(question =>
            (!category || question.category === category) && (!stage || question.stage === stage)
        );
        if (state.mode === 'story' || state.mode === 'interview') {
            const stageOrder = Object.keys(state.data.stages || {});
            questions.sort((left, right) => {
                const byStage = stageOrder.indexOf(left.stage) - stageOrder.indexOf(right.stage);
                return byStage || left.category.localeCompare(right.category, 'ru') || left.key.localeCompare(right.key, 'ru');
            });
        }
        return questions;
    }

    function chooseForMode() {
        const questions = filteredQuestions();
        if (!questions.length) {
            state.currentKey = null;
            els.questionText.textContent = 'Для этих фильтров пока нет вопросов.';
            els.answerText.value = '';
            disableQuestion(true);
            return;
        }
        disableQuestion(false);
        if (state.mode === 'daily') {
            const daily = questions.find(q => q.key === state.data.daily_question_key);
            state.currentKey = (daily || questions[0]).key;
        } else if (state.mode === 'random' || state.mode === 'explorer') {
            const unanswered = questions.filter(q => state.data.answers[q.key]?.status !== 'answered');
            const pool = unanswered.length ? unanswered : questions;
            const withoutCurrent = pool.filter(q => q.key !== state.currentKey);
            const choices = withoutCurrent.length ? withoutCurrent : pool;
            state.currentKey = choices[Math.floor(Math.random() * choices.length)].key;
        } else {
            const currentVisible = questions.some(q => q.key === state.currentKey);
            if (!currentVisible) {
                state.currentKey = (questions.find(q => state.data.answers[q.key]?.status !== 'answered') || questions[0]).key;
            }
        }
        renderQuestion();
    }

    function currentQuestion() {
        return state.data.questions.find(question => question.key === state.currentKey);
    }

    function renderQuestion() {
        const question = currentQuestion();
        if (!question) return;
        const answer = state.data.answers[question.key] || {status: 'new', text: '', attachments: []};
        const localDraft = localStorage.getItem(draftKey(question.key));
        els.questionCategory.textContent = question.category_label;
        els.questionStage.textContent = question.stage_label;
        els.questionText.textContent = question.text;
        renderFollowUps(question.follow_ups || []);
        els.answerText.value = localDraft ?? answer.text ?? '';
        els.answerStatus.textContent = statusLabel(answer.status);
        els.saveState.textContent = answer.updated_at ? 'Сохранено' : 'Изменений нет';
        updateCharacterCount();
        renderAttachments(answer.attachments || []);
    }

    function renderFollowUps(followUps) {
        els.followUpList.innerHTML = '';
        els.followUpSection.hidden = followUps.length === 0;
        followUps.forEach(followUp => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'fc-follow-up';
            button.textContent = followUp.text;
            button.addEventListener('click', () => insertFollowUp(followUp.text));
            els.followUpList.append(button);
        });
    }

    function insertFollowUp(text) {
        const prefix = els.answerText.value.trim() === '' ? '' : '\n\n';
        els.answerText.value += `${prefix}${text}\n`;
        els.answerText.focus();
        els.answerText.setSelectionRange(els.answerText.value.length, els.answerText.value.length);
        scheduleAutosave();
    }

    function statusLabel(status) {
        return ({new: 'Не начато', draft: 'Черновик', answered: 'Отвечено', skipped: 'Пропущено', deferred: 'Отложено'})[status] || status;
    }

    function disableQuestion(disabled) {
        [els.answerText, els.attachmentInput, els.markAnswered, els.deferQuestion, els.skipQuestion, els.nextQuestion]
            .forEach(element => element.disabled = disabled);
        els.recordAudio.disabled = disabled || !recordingSupported();
        els.recordVideo.disabled = disabled || !recordingSupported();
    }

    async function saveAnswer(status = 'draft', quiet = false) {
        const question = currentQuestion();
        if (!question) return null;
        const sequence = ++state.saveSequence;
        els.saveState.textContent = 'Сохраняем…';
        const payload = await request(urls.answers, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                person_id: state.personId,
                question_key: question.key,
                status,
                text: els.answerText.value,
            }),
        });
        state.data.answers[question.key] = payload.answer;
        localStorage.removeItem(draftKey(question.key));
        if (sequence === state.saveSequence) els.saveState.textContent = payload.message;
        els.answerStatus.textContent = statusLabel(payload.answer.status);
        renderProgress();
        if (!quiet) toast(payload.message);
        return payload.answer;
    }

    function scheduleAutosave() {
        updateCharacterCount();
        localStorage.setItem(draftKey(state.currentKey), els.answerText.value);
        els.saveState.textContent = 'Есть несохранённые изменения';
        clearTimeout(state.saveTimer);
        const currentStatus = state.data.answers[state.currentKey]?.status;
        const autosaveStatus = currentStatus === 'answered' ? 'answered' : 'draft';
        state.saveTimer = setTimeout(() => saveAnswer(autosaveStatus, true).catch(showError), 900);
    }

    function draftKey(questionKey) {
        return `family-chronicles:draft:${state.personId || 'none'}:${questionKey || 'none'}`;
    }

    function updateCharacterCount() {
        els.characterCount.textContent = `${els.answerText.value.length.toLocaleString('ru-RU')} знаков`;
    }

    function nextQuestion() {
        const questions = filteredQuestions();
        if (!questions.length) return;
        if (state.mode === 'random' || state.mode === 'explorer') return chooseForMode();
        const index = Math.max(0, questions.findIndex(q => q.key === state.currentKey));
        state.currentKey = questions[(index + 1) % questions.length].key;
        renderQuestion();
        document.getElementById('questionCard').scrollIntoView({behavior: 'smooth', block: 'start'});
    }

    function renderProgress() {
        const total = state.data.questions.length;
        const answered = Object.values(state.data.answers).filter(answer => answer.status === 'answered').length;
        const percent = total ? Math.round(answered / total * 100) : 0;
        els.progressLabel.textContent = `${answered} из ${total}`;
        els.progressBar.style.width = `${percent}%`;
        els.progressBar.parentElement.setAttribute('aria-valuenow', String(percent));
    }

    function renderAttachments(attachments) {
        els.attachmentList.innerHTML = '';
        attachments.forEach(attachment => {
            const row = document.createElement('div');
            row.className = 'fc-attachment';
            const link = document.createElement('a');
            link.href = attachment.download_url;
            link.textContent = `${attachment.name} · ${formatBytes(attachment.size)}`;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = 'Удалить';
            remove.addEventListener('click', () => removeAttachment(attachment.id).catch(showError));
            row.append(link, remove);
            els.attachmentList.append(row);
        });
    }

    function renderArchive() {
        els.archiveList.innerHTML = '';
        const questions = new Map((state.data?.questions || []).map(question => [question.key, question]));
        const entries = [];
        Object.entries(state.data?.answers || {}).forEach(([questionKey, answer]) => {
            (answer.attachments || []).forEach(attachment => entries.push({
                attachment,
                question: questions.get(questionKey),
            }));
        });
        if (!entries.length) {
            els.archiveList.append(emptyResearchMessage('Материалов пока нет. Добавьте файл или сделайте аудиозапись к любому ответу.'));
            return;
        }
        entries.forEach(({attachment, question}) => {
            const row = document.createElement('article');
            row.className = 'fc-archive-item';
            const link = document.createElement('a');
            link.href = attachment.download_url;
            link.textContent = attachment.name;
            const meta = document.createElement('span');
            meta.textContent = [question?.category_label, formatBytes(attachment.size)].filter(Boolean).join(' · ');
            const prompt = document.createElement('small');
            prompt.textContent = question?.text || 'Вопрос больше не входит в текущий профиль';
            const captionForm = document.createElement('form');
            captionForm.className = 'fc-archive-caption';
            const caption = document.createElement('input');
            caption.name = 'caption';
            caption.maxLength = 500;
            caption.placeholder = 'Описание, источник или подпись';
            caption.value = attachment.caption || '';
            caption.setAttribute('aria-label', `Описание файла ${attachment.name}`);
            const save = document.createElement('button');
            save.type = 'submit';
            save.className = 'fc-button fc-button-small';
            save.textContent = 'Сохранить подпись';
            captionForm.append(caption, save);
            captionForm.addEventListener('submit', event => {
                event.preventDefault();
                updateAttachmentCaption(attachment.id, caption.value).catch(showError);
            });
            row.append(link, meta, prompt, captionForm);
            els.archiveList.append(row);
        });
    }

    function recordingSupported() {
        return Boolean(navigator.mediaDevices?.getUserMedia && window.MediaRecorder);
    }

    function preferredMediaType(kind) {
        const types = kind === 'video'
            ? ['video/webm;codecs=vp9,opus', 'video/webm;codecs=vp8,opus', 'video/webm', 'video/mp4']
            : ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];
        return types
            .find(type => MediaRecorder.isTypeSupported(type)) || '';
    }

    async function startMediaRecording(kind) {
        if (!recordingSupported()) throw new Error('Этот браузер не поддерживает запись с микрофона.');
        const stream = await navigator.mediaDevices.getUserMedia({audio: true, video: kind === 'video'});
        const mimeType = preferredMediaType(kind);
        state.recordingStream = stream;
        state.recordingChunks = [];
        state.recordingKind = kind;
        state.recorder = new MediaRecorder(stream, mimeType ? {mimeType} : undefined);
        state.recorder.addEventListener('dataavailable', event => {
            if (event.data.size > 0) state.recordingChunks.push(event.data);
        });
        state.recorder.addEventListener('stop', finishAudioRecording, {once: true});
        state.recorder.start(1000);
        state.recordingStartedAt = Date.now();
        setRecordingNavigationDisabled(true);
        els.recordAudio.hidden = true;
        els.recordVideo.hidden = true;
        els.stopRecording.hidden = false;
        updateRecordingState();
        state.recordingTimer = setInterval(updateRecordingState, 1000);
    }

    function updateRecordingState() {
        const seconds = Math.floor((Date.now() - state.recordingStartedAt) / 1000);
        const minutes = Math.floor(seconds / 60).toString().padStart(2, '0');
        const rest = (seconds % 60).toString().padStart(2, '0');
        els.recordingState.textContent = `Идёт запись ${minutes}:${rest}`;
    }

    function stopAudioRecording() {
        if (state.recorder?.state === 'recording') state.recorder.stop();
    }

    async function finishAudioRecording() {
        clearInterval(state.recordingTimer);
        state.recordingStream?.getTracks().forEach(track => track.stop());
        const type = state.recorder?.mimeType || state.recordingChunks[0]?.type || 'audio/webm';
        const extension = type.includes('mp4') ? 'm4a' : type.includes('ogg') ? 'ogg' : 'webm';
        const blob = new Blob(state.recordingChunks, {type});
        state.recorder = null;
        state.recordingStream = null;
        state.recordingChunks = [];
        const kind = state.recordingKind || (type.startsWith('video/') ? 'video' : 'audio');
        state.recordingKind = null;
        setRecordingNavigationDisabled(false);
        els.recordAudio.hidden = false;
        els.recordVideo.hidden = false;
        els.stopRecording.hidden = true;
        els.recordingState.textContent = 'Запись завершена, загружаем приватно…';
        if (!blob.size) {
            els.recordingState.textContent = 'Запись оказалась пустой. Попробуйте ещё раз.';
            return;
        }
        const stamp = new Date().toISOString().replaceAll(':', '-');
        const file = new File([blob], `family-${kind}-${stamp}.${extension}`, {type});
        try {
            const result = await uploadAttachment(file);
            els.recordingState.textContent = result.queued
                ? 'Запись сохранена на устройстве и загрузится при восстановлении связи.'
                : `${kind === 'video' ? 'Видеозапись' : 'Аудиозапись'} сохранена в архиве.`;
        } catch (error) {
            els.recordingState.textContent = 'Не удалось загрузить запись.';
            showError(error);
        }
    }

    function setRecordingNavigationDisabled(disabled) {
        document.querySelectorAll('.fc-person, .fc-mode').forEach(button => { button.disabled = disabled; });
        [els.categoryFilter, els.stageFilter, els.pickRandom, els.nextQuestion, els.deferQuestion, els.skipQuestion]
            .forEach(element => { element.disabled = disabled; });
    }

    const uploadQueue = {
        database: 'family-chronicles-uploads',
        store: 'uploads',
        version: 1,
    };

    function uploadId() {
        if (window.crypto?.randomUUID) return window.crypto.randomUUID();

        const bytes = new Uint8Array(16);
        if (window.crypto?.getRandomValues) {
            window.crypto.getRandomValues(bytes);
        } else {
            for (let index = 0; index < bytes.length; index += 1) {
                bytes[index] = Math.floor(Math.random() * 256);
            }
        }
        bytes[6] = (bytes[6] & 0x0f) | 0x40;
        bytes[8] = (bytes[8] & 0x3f) | 0x80;
        const hex = [...bytes].map(value => value.toString(16).padStart(2, '0')).join('');

        return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
    }

    function openUploadDatabase() {
        if (!window.indexedDB) return Promise.resolve(null);
        return new Promise((resolve, reject) => {
            const request = window.indexedDB.open(uploadQueue.database, uploadQueue.version);
            request.addEventListener('upgradeneeded', () => {
                if (!request.result.objectStoreNames.contains(uploadQueue.store)) {
                    request.result.createObjectStore(uploadQueue.store, {keyPath: 'id'});
                }
            });
            request.addEventListener('success', () => resolve(request.result));
            request.addEventListener('error', () => reject(request.error));
        });
    }

    function idbRequest(request) {
        return new Promise((resolve, reject) => {
            request.addEventListener('success', () => resolve(request.result), {once: true});
            request.addEventListener('error', () => reject(request.error), {once: true});
        });
    }

    async function queuedUploadTransaction(mode, action) {
        const database = await openUploadDatabase();
        if (!database) return null;
        try {
            const transaction = database.transaction(uploadQueue.store, mode);
            const result = await action(transaction.objectStore(uploadQueue.store));
            await new Promise((resolve, reject) => {
                transaction.addEventListener('complete', resolve, {once: true});
                transaction.addEventListener('error', () => reject(transaction.error), {once: true});
                transaction.addEventListener('abort', () => reject(transaction.error), {once: true});
            });
            return result;
        } finally {
            database.close();
        }
    }

    async function rememberUpload(record) {
        try {
            await queuedUploadTransaction('readwrite', store => idbRequest(store.put(record)));
            return true;
        } catch {
            return false;
        }
    }

    async function forgetUpload(id) {
        try {
            await queuedUploadTransaction('readwrite', store => idbRequest(store.delete(id)));
        } catch {
            // A completed server upload must not be reported as failed because local cleanup failed.
        }
    }

    async function pendingUploads() {
        try {
            return await queuedUploadTransaction('readonly', store => idbRequest(store.getAll())) || [];
        } catch {
            return [];
        }
    }

    function answerById(id) {
        return Object.values(state.data?.answers || {}).find(answer => Number(answer.id) === Number(id));
    }

    async function submitQueuedUpload(record, recoverable) {
        const file = record.file instanceof File
            ? record.file
            : new File([record.file], record.name, {type: record.type, lastModified: record.lastModified});
        const form = new FormData();
        form.append('file', file);
        form.append('upload_token', record.id);
        els.saveState.textContent = recoverable ? 'Загружаем сохранённый файл…' : 'Загружаем файл…';
        try {
            const payload = await request(urls.attachmentStore.replace('__ID__', record.answerId), {method: 'POST', body: form});
            if (recoverable) await forgetUpload(record.id);
            const answer = answerById(record.answerId);
            if (answer && !(answer.attachments || []).some(item => Number(item.id) === Number(payload.attachment.id))) {
                answer.attachments = [...(answer.attachments || []), payload.attachment];
            }
            if (answer === state.data.answers[state.currentKey]) renderAttachments(answer.attachments || []);
            renderArchive();
            els.saveState.textContent = 'Файл загружен';
            toast(payload.replayed ? 'Загрузка восстановлена без дубликата' : 'Файл добавлен');
            return {queued: false, attachment: payload.attachment};
        } catch (error) {
            const retryable = !error.status || [401, 419].includes(error.status) || error.status >= 500;
            if (recoverable && retryable) {
                els.saveState.textContent = 'Файл сохранён на устройстве и будет загружен позже';
                toast('Связь прервалась. Файл сохранён локально и не потеряется.', true);
                return {queued: true};
            }
            if (recoverable) await forgetUpload(record.id);
            throw error;
        }
    }

    async function uploadAttachment(file) {
        let answer = state.data.answers[state.currentKey];
        if (!answer?.id) answer = await saveAnswer('draft', true);
        const record = {
            id: uploadId(),
            answerId: answer.id,
            personId: state.personId,
            questionKey: state.currentKey,
            name: file.name,
            type: file.type || 'application/octet-stream',
            lastModified: file.lastModified || Date.now(),
            file,
            createdAt: new Date().toISOString(),
        };
        const recoverable = await rememberUpload(record);

        return submitQueuedUpload(record, recoverable);
    }

    async function retryQueuedUploads() {
        if (!navigator.onLine) return;
        const records = await pendingUploads();
        if (!records.length) return;
        els.saveState.textContent = `Восстанавливаем загрузки: ${records.length}`;
        for (const record of records) {
            await submitQueuedUpload(record, true);
        }
    }

    async function removeAttachment(id) {
        await request(urls.attachmentDelete.replace('__ID__', id), {method: 'DELETE'});
        const answer = state.data.answers[state.currentKey];
        answer.attachments = answer.attachments.filter(item => item.id !== id);
        renderAttachments(answer.attachments);
        renderArchive();
        toast('Файл удалён');
    }

    async function updateAttachmentCaption(id, caption) {
        const payload = await request(urls.attachmentUpdate.replace('__ID__', id), {
            method: 'PATCH',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({caption: caption || null}),
        });
        Object.values(state.data.answers || {}).forEach(answer => {
            const index = (answer.attachments || []).findIndex(item => Number(item.id) === Number(id));
            if (index >= 0) answer.attachments[index] = payload.attachment;
        });
        renderArchive();
        if (state.data.answers[state.currentKey]) renderAttachments(state.data.answers[state.currentKey].attachments || []);
        toast(payload.message);
    }

    async function removeRelative(id) {
        await request(urls.relativeDelete.replace('__ID__', id), {method: 'DELETE'});
        await load(state.personId);
        toast('Родственник удалён');
    }

    async function removeLinkedRelationship(id) {
        await request(urls.relationshipDelete.replace('__ID__', id), {method: 'DELETE'});
        await load(state.personId);
        toast('Связь удалена');
    }

    async function deleteEvent(id) {
        if (!window.confirm('Удалить событие? Связанные свидетельства останутся, но потеряют привязку к событию.')) return;
        await request(urls.eventDelete.replace('__ID__', id), {method: 'DELETE'});
        await loadResearch();
        toast('Событие удалено');
    }

    async function deleteClaim(id) {
        if (!window.confirm('Удалить это свидетельство?')) return;
        await request(urls.claimDelete.replace('__ID__', id), {method: 'DELETE'});
        await loadResearch();
        toast('Свидетельство удалено');
    }

    function evidenceUrl(template, eventId, attachmentId) {
        return template
            .replace('__EVENT__', String(eventId))
            .replace('__ATTACHMENT__', String(attachmentId));
    }

    async function attachEvidence(eventId, attachmentId) {
        await request(evidenceUrl(urls.eventAttachmentStore, eventId, attachmentId), {method: 'POST'});
        await loadResearch();
        toast('Файл привязан к событию');
    }

    async function detachEvidence(eventId, attachmentId) {
        await request(evidenceUrl(urls.eventAttachmentDelete, eventId, attachmentId), {method: 'DELETE'});
        await loadResearch();
        toast('Файл отвязан от события');
    }

    function formatBytes(bytes) {
        if (!bytes) return '0 Б';
        const units = ['Б', 'КБ', 'МБ', 'ГБ'];
        const index = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
        return `${(bytes / 1024 ** index).toFixed(index ? 1 : 0)} ${units[index]}`;
    }

    function toast(message, error = false) {
        clearTimeout(state.toastTimer);
        els.toast.textContent = message;
        els.toast.classList.toggle('is-error', error);
        els.toast.classList.add('is-visible');
        state.toastTimer = setTimeout(() => els.toast.classList.remove('is-visible'), 3500);
    }

    function showError(error) {
        toast(error?.message || 'Произошла ошибка.', true);
        els.saveState.textContent = 'Не сохранено — попробуйте ещё раз';
    }

    els.personForm.addEventListener('submit', async event => {
        event.preventDefault();
        const form = new FormData(els.personForm);
        const payload = Object.fromEntries([...form.entries()].filter(([, value]) => value !== ''));
        try {
            const result = await request(urls.people, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload),
            });
            els.personForm.reset();
            els.addPersonDetails.open = false;
            await load(result.person.id);
            toast('Человек добавлен');
        } catch (error) { showError(error); }
    });

    els.profileForm.addEventListener('submit', async event => {
        event.preventDefault();
        const form = new FormData(els.profileForm);
        const payload = Object.fromEntries(form.entries());
        payload.relatives_complete = els.profileForm.elements.namedItem('relatives_complete').checked;

        try {
            await request(urls.personUpdate.replace('__ID__', state.personId), {
                method: 'PATCH',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload),
            });
            await load(state.personId);
            toast('Профиль сохранён, список вопросов обновлён');
        } catch (error) { showError(error); }
    });

    els.relativeForm.addEventListener('submit', async event => {
        event.preventDefault();
        const form = new FormData(els.relativeForm);
        const payload = Object.fromEntries([...form.entries()].filter(([, value]) => value !== ''));

        try {
            await request(urls.relativeStore.replace('__ID__', state.personId), {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload),
            });
            els.relativeForm.reset();
            await load(state.personId);
            els.profileDetails.open = true;
            toast('Родственник добавлен');
        } catch (error) { showError(error); }
    });

    els.linkedRelationshipForm.addEventListener('submit', async event => {
        event.preventDefault();
        const form = new FormData(els.linkedRelationshipForm);

        try {
            await request(urls.relationshipStore.replace('__ID__', state.personId), {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    related_person_id: Number(form.get('related_person_id')),
                    relationship: form.get('relationship'),
                    notes: form.get('notes') || null,
                }),
            });
            els.linkedRelationshipForm.reset();
            await load(state.personId);
            els.profileDetails.open = true;
            toast('Профили связаны');
        } catch (error) { showError(error); }
    });

    els.eventForm.addEventListener('submit', async event => {
        event.preventDefault();
        const form = new FormData(els.eventForm);
        const people = [...els.eventPeople.querySelectorAll('input[type="checkbox"]:checked')].map(checkbox => {
            const role = els.eventPeople.querySelector(`[data-role-for="${checkbox.value}"]`);
            return {id: Number(checkbox.value), role: role?.value || null};
        });
        if (!people.length) {
            toast('Выберите хотя бы одного участника события.', true);
            return;
        }
        const payload = {
            title: form.get('title'),
            event_type: form.get('event_type'),
            occurred_on: form.get('occurred_on') || null,
            occurred_year: form.get('occurred_year') ? Number(form.get('occurred_year')) : null,
            date_precision: form.get('date_precision'),
            place: form.get('place') || null,
            description: form.get('description') || null,
            confidence: form.get('confidence'),
            people,
        };
        try {
            await request(urls.eventStore, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload),
            });
            els.eventForm.reset();
            await loadResearch();
            els.researchDetails.open = true;
            toast('Событие добавлено');
        } catch (error) { showError(error); }
    });

    els.claimForm.addEventListener('submit', async event => {
        event.preventDefault();
        const form = new FormData(els.claimForm);
        const payload = {
            subject_person_id: Number(form.get('subject_person_id')),
            author_person_id: form.get('author_person_id') ? Number(form.get('author_person_id')) : null,
            family_life_event_id: form.get('family_life_event_id') ? Number(form.get('family_life_event_id')) : null,
            topic: form.get('topic'),
            statement: form.get('statement'),
            source_type: form.get('source_type'),
            source_reference: form.get('source_reference') || null,
            confidence: form.get('confidence'),
            status: form.get('status'),
        };
        try {
            await request(urls.claimStore, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload),
            });
            els.claimForm.reset();
            await loadResearch();
            els.researchDetails.open = true;
            toast('Свидетельство сохранено отдельной версией');
        } catch (error) { showError(error); }
    });

    const modeHints = {
        daily: 'Один стабильный вопрос на сегодня.',
        story: 'Вопросы идут по периодам жизни — от детства к наследию.',
        explorer: 'Выберите тему и период, затем исследуйте их в свободном порядке.',
        interview: 'Основной вопрос и готовые уточнения для разговора с родственником.',
        random: 'Случайный вопрос из выбранных фильтров.',
    };

    document.querySelectorAll('.fc-mode').forEach(button => button.addEventListener('click', () => {
        document.querySelectorAll('.fc-mode').forEach(item => {
            item.classList.remove('is-active');
            item.setAttribute('aria-pressed', 'false');
        });
        button.classList.add('is-active');
        button.setAttribute('aria-pressed', 'true');
        state.mode = button.dataset.mode;
        els.modeHint.textContent = modeHints[state.mode] || '';
        els.pickRandom.hidden = !['random', 'explorer'].includes(state.mode);
        chooseForMode();
    }));
    [els.categoryFilter, els.stageFilter].forEach(select => select.addEventListener('change', chooseForMode));
    els.answerText.addEventListener('input', scheduleAutosave);
    els.markAnswered.addEventListener('click', () => saveAnswer('answered').catch(showError));
    els.deferQuestion.addEventListener('click', () => saveAnswer('deferred').then(nextQuestion).catch(showError));
    els.skipQuestion.addEventListener('click', () => saveAnswer('skipped').then(nextQuestion).catch(showError));
    els.nextQuestion.addEventListener('click', nextQuestion);
    els.pickRandom.addEventListener('click', chooseForMode);
    els.attachmentInput.addEventListener('change', () => {
        const [file] = els.attachmentInput.files;
        if (file) uploadAttachment(file).catch(showError).finally(() => { els.attachmentInput.value = ''; });
    });
    els.recordAudio.addEventListener('click', () => startMediaRecording('audio').catch(showError));
    els.recordVideo.addEventListener('click', () => startMediaRecording('video').catch(showError));
    els.stopRecording.addEventListener('click', stopAudioRecording);
    els.researchSearch.addEventListener('input', () => {
        clearTimeout(state.researchTimer);
        state.researchTimer = setTimeout(() => loadResearch().catch(showError), 300);
    });
    if (!recordingSupported()) {
        els.recordAudio.disabled = true;
        els.recordVideo.disabled = true;
        els.recordingState.textContent = 'Запись недоступна в этом браузере; можно загрузить готовый аудиофайл.';
    }
    window.addEventListener('beforeunload', () => {
        state.recordingStream?.getTracks().forEach(track => track.stop());
    });
    window.addEventListener('online', () => retryQueuedUploads().catch(showError));
    els.pickRandom.hidden = true;
    load().then(retryQueuedUploads).catch(showError);
})();
