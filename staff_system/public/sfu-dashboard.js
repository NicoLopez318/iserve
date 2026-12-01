const sfuFilters = document.querySelector('[data-sfu-filters]');
sfuFilters?.addEventListener('change', (event) => {
    if (event.target.matches('select')) sfuFilters.requestSubmit();
});

const contentCarousel = document.querySelector('[data-content-carousel]');
if (contentCarousel) {
    const slides = [...contentCarousel.querySelectorAll('[data-content-slide]')];
    const dots = [...contentCarousel.querySelectorAll('[data-content-dot]')];
    const status = contentCarousel.querySelector('[data-content-slide-status]');
    let active = 0;

    function showContentSlide(index) {
        active = (index + slides.length) % slides.length;
        slides.forEach((slide, position) => { slide.hidden = position !== active; });
        dots.forEach((dot, position) => {
            if (position === active) dot.setAttribute('aria-current', 'true');
            else dot.removeAttribute('aria-current');
        });
        status.textContent = `Preview ${active + 1} of ${slides.length}`;
    }

    contentCarousel.querySelector('[data-content-prev]')?.addEventListener('click', () => showContentSlide(active - 1));
    contentCarousel.querySelector('[data-content-next]')?.addEventListener('click', () => showContentSlide(active + 1));
    dots.forEach((dot, index) => dot.addEventListener('click', () => showContentSlide(index)));
    contentCarousel.addEventListener('keydown', (event) => {
        if (slides.length < 2 || event.target.closest('[data-content-slide]') || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        showContentSlide(active + (event.key === 'ArrowLeft' ? -1 : 1));
    });
}

document.querySelector('.slu-report-review-form')?.addEventListener('invalid', (event) => {
    const details = event.target.closest('details');
    if (details) details.open = true;
}, true);

const achievementReview = document.querySelector('[data-achievement-review]');
if (achievementReview) {
    const points = achievementReview.elements.awarded_points;
    const impact = achievementReview.querySelector('[data-achievement-impact]');
    const endorse = achievementReview.querySelector('[data-achievement-endorse]');
    const format = new Intl.NumberFormat('en-PH');

    function updateAchievementImpact() {
        const amount = points.value === '' ? Number(achievementReview.dataset.defaultPoints) : points.valueAsNumber;
        const valid = points.validity.valid && Number.isInteger(amount);
        impact.textContent = valid
            ? `${amount > 0 ? '+' : ''}${format.format(amount)} points after final approval`
            : 'Enter a valid point amount';
        if (endorse) endorse.textContent = valid ? `Endorse for ${format.format(amount)} Points` : 'Endorse to Assistant';
    }
    points.addEventListener('input', updateAchievementImpact);
    updateAchievementImpact();
}

if (document.querySelector('[data-slu-event-calendar]')) {
    function openLinkedEvent() {
        const match = window.location.hash.match(/^#(event-\d+)-(attendance|entry)$/);
        if (!match) return;
        const [, event, target] = match;
        if (target === 'entry' && document.getElementById(`${event}-entry`)) return;
        const dialog = document.getElementById(target === 'attendance' ? `${event}-attendance` : event);
        if (dialog && !dialog.open) dialog.showModal();
    }
    window.addEventListener('hashchange', openLinkedEvent);
    openLinkedEvent();
}

const organizationForm = document.querySelector('[data-slu-org-create]');
if (organizationForm) {
    const studentInput = organizationForm.elements.president_ref;
    const studentId = organizationForm.elements.president_id;
    const verify = organizationForm.querySelector('[data-verify-organization-leader]');
    const portalVisibility = organizationForm.querySelector('#slu-portal-visible');
    const status = organizationForm.querySelector('[data-org-leader-message]');
    const name = organizationForm.querySelector('[data-org-leader-name]');
    const program = organizationForm.querySelector('[data-org-leader-program]');
    const enrollment = organizationForm.querySelector('[data-org-leader-enrollment]');
    let lookup;
    let verifiedReference = '';

    function showStudent(record, message, state = '') {
        studentId.value = record?.id ?? '';
        name.textContent = record?.name ?? '—';
        program.textContent = record?.program || '—';
        enrollment.textContent = record ? 'Not recorded' : '—';
        verifiedReference = record?.reference ?? '';
        studentInput.setCustomValidity(!record && studentInput.value.trim() ? 'Verify the student before creating the organization.' : '');
        status.textContent = message;
        status.dataset.state = state;
    }

    function resetStudent() {
        lookup?.abort();
        lookup = undefined;
        verify.disabled = false;
        verify.textContent = 'Verify';
        showStudent(null, 'Enter a student ID, then select Verify.');
    }

    async function verifyStudent() {
        resetStudent();
        const reference = studentInput.value.trim();
        if (!reference) {
            showStudent(null, 'Enter a student ID to verify.', 'error');
            studentInput.focus();
            return;
        }

        const controller = new AbortController();
        lookup = controller;
        verify.disabled = true;
        verify.textContent = 'Verifying…';
        showStudent(null, 'Checking the student account…');
        try {
            const response = await fetch(organizationForm.dataset.verifyUrl, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new URLSearchParams({
                    _token: organizationForm.elements._token.value,
                    student_ref: reference,
                }),
                signal: controller.signal,
            });
            if (![200, 404, 422].includes(response.status)) throw new Error('Verification unavailable');
            const record = await response.json();
            if (lookup !== controller) return;
            if (!response.ok) {
                showStudent(null, record.message, 'error');
                return;
            }
            studentInput.value = record.reference;
            showStudent(record, 'Student account verified in iServe.', 'verified');
        } catch {
            if (lookup === controller) showStudent(null, 'Could not verify the student. Try again.', 'error');
        } finally {
            if (lookup === controller) {
                lookup = undefined;
                verify.disabled = false;
                verify.textContent = 'Verify';
            }
        }
    }

    function restoreStudent() {
        const savedId = studentId.value;
        if (savedId && studentInput.value === verifiedReference) return;
        if (savedId && !studentInput.value.trim()) {
            const saved = Array.from(studentInput.list?.options ?? []).find(option => option.dataset.userId === savedId);
            if (saved) studentInput.value = saved.value;
        }
        if (savedId && studentInput.value.trim()) verifyStudent();
        else resetStudent();
    }

    studentInput.addEventListener('input', resetStudent);
    studentInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            verifyStudent();
        }
    });
    verify.addEventListener('click', verifyStudent);
    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-dialog="create-organization"]');
        if (!opener) return;
        if (opener.dataset.draft) {
            const { fields } = JSON.parse(opener.dataset.draft);
            portalVisibility.checked = String(fields.portal_visible ?? '1') === '1';
        }
        restoreStudent();
    });
    restoreStudent();
}

const sfuValidationButton = document.querySelector('[data-dialog="sfu-validate"]');
sfuValidationButton?.addEventListener('click', () => {
    document.querySelector('#sfu-validate textarea').value = document.querySelector('#sfu-remarks').value;
});

document.addEventListener('click', event => {
    const link = event.target.closest('[data-event-edit]');
    if (!link) return;

    event.preventDefault();
    const editor = document.getElementById(link.hash.slice(1));
    editor.open = true;
    editor.querySelector(`[name="${link.dataset.eventEdit}"]`).focus();
});

const createEvent = document.querySelector('[data-create-event]');
if (createEvent) {
    const preview = createEvent.querySelector('[data-event-preview]');
    const dateFormat = new Intl.DateTimeFormat('en-PH', { month: 'short', day: 'numeric', year: 'numeric', timeZone: 'UTC' });
    const timeFormat = new Intl.DateTimeFormat('en-PH', { hour: 'numeric', minute: '2-digit', hour12: true, timeZone: 'UTC' });
    const monthFormat = new Intl.DateTimeFormat('en-PH', { month: 'short', timeZone: 'UTC' });

    function previewDate(value) {
        // The form uses Manila wall time. Keep those same clock values in the preview in any browser timezone.
        const date = value ? new Date(value + 'Z') : null;
        return date && Number.isFinite(date.valueOf()) ? date : null;
    }

    function updateEventPreview() {
        const fields = new FormData(createEvent);
        const startValue = fields.get('starts_at');
        const endValue = fields.get('ends_at');
        const start = previewDate(startValue);
        const end = previewDate(endValue);
        const past = fields.get('event_period') === 'past';
        const description = fields.get('description').trim();
        const scheduleStart = start ? `${dateFormat.format(start)} · ${timeFormat.format(start)}` : '';
        const endDate = end && startValue.slice(0, 10) !== endValue.slice(0, 10) ? dateFormat.format(end) + ' · ' : '';
        const scheduleEnd = end ? endDate + timeFormat.format(end) : '';

        createEvent.querySelector('[data-preview-visibility]').textContent = past ? 'Event Archive' : 'Upcoming Events';
        createEvent.querySelector('[data-preview-capacity]').textContent = fields.get('capacity') || '—';
        createEvent.querySelector('[data-create-event-submit]').textContent = past ? 'Save to Archive' : 'Publish Now';
        preview.querySelector('[data-preview-day]').textContent = start ? start.getUTCDate() : '—';
        preview.querySelector('[data-preview-month]').textContent = start ? monthFormat.format(start) : '';
        preview.querySelector('[data-preview-title]').textContent = fields.get('title').trim() || 'Event title';
        preview.querySelector('[data-preview-schedule]').textContent = scheduleStart
            ? [scheduleStart, scheduleEnd].filter(Boolean).join(' – ') : 'Select a date and time';
        preview.querySelector('[data-preview-venue]').textContent = fields.get('venue')?.trim() || 'Select or enter a venue';
        const badge = fields.get('participation_badge').trim();
        const rewards = fields.get('points') ? [`Earn ${fields.get('points')} EXP`] : [];
        if (badge) rewards.push(`${badge} badge`);
        preview.querySelector('[data-preview-rewards]').textContent = rewards.join(' · ');
        const previewDescription = preview.querySelector('[data-preview-description]');
        previewDescription.textContent = description;
        previewDescription.hidden = !description;
    }

    preview.hidden = false;
    createEvent.addEventListener('input', updateEventPreview);
    createEvent.addEventListener('change', updateEventPreview);
    createEvent.querySelector('[data-venue-field]').addEventListener('venue-removed', updateEventPreview);
    updateEventPreview();
}

const scholarForm = document.querySelector('#add-scholar form');
if (scholarForm) {
    const fileInputs = [...scholarForm.querySelectorAll('input[type="file"]')];
    let savedFiles = {};

    function showFile(input) {
        document.getElementById(input.getAttribute('aria-describedby')).textContent =
            input.files[0]?.name ?? savedFiles[input.name] ?? '';
    }

    function showDraftFiles(draft) {
        savedFiles = draft?.files ?? {};
        fileInputs.forEach(showFile);
    }

    fileInputs.forEach(input => input.addEventListener('change', () => showFile(input)));
    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-dialog="add-scholar"]');
        if (opener) showDraftFiles(opener.dataset.draft ? JSON.parse(opener.dataset.draft) : null);
    });

    const draftId = scholarForm.elements.draft_id.value;
    if (draftId) {
        const drafts = [...document.querySelectorAll('[data-dialog="add-scholar"][data-draft]')];
        showDraftFiles(drafts.map(button => JSON.parse(button.dataset.draft)).find(draft => draft.id === draftId));
    }

    const studentId = scholarForm.elements.student_id;
    studentId.addEventListener('change', () => {
        const record = [...studentId.list.options].find(option => option.value === studentId.value.trim());
        if (!record) return;
        for (const [input, key] of Object.entries({full_name: 'name', course: 'course', year_level: 'year'})) {
            if (record.dataset[key]) scholarForm.elements[input].value = record.dataset[key];
        }
    });
}
