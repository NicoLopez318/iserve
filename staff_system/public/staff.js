document.addEventListener('click',event=>{const opener=event.target.closest('[data-dialog]');if(opener){const dialog=document.getElementById(opener.dataset.dialog);if(dialog){const form=dialog.querySelector('form');if(opener.dataset.draft&&form){const draft=JSON.parse(opener.dataset.draft);form.reset();for(const [name,value] of Object.entries({...draft.fields,draft_id:draft.id})){const field=form.elements.namedItem(name);if(field&&field.type!=='file')field.value=value??'';}}else if(form?.elements.namedItem('draft_id')){form.reset();form.elements.namedItem('draft_id').value='';}dialog.showModal();(dialog.querySelector('[autofocus]')??dialog.querySelector('input,textarea,select,button'))?.focus();}}if(event.target.closest('[data-close]'))event.target.closest('dialog')?.close();if(event.target.closest('[data-print]'))window.print();});
document.querySelectorAll('dialog').forEach(dialog => {
    const closeLink = dialog.querySelector('a.close-dialog');
    function dismiss() {
        if (closeLink) window.location.assign(closeLink.href);
        else dialog.close();
    }
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right ||
            event.clientY < bounds.top || event.clientY > bounds.bottom) dismiss();
    });
    if (closeLink) dialog.addEventListener('cancel', event => {
        event.preventDefault();
        dismiss();
    });
});
document.querySelectorAll('[data-verify]').forEach(button=>button.addEventListener('click',()=>{const select=document.getElementById(button.dataset.verify);const output=document.getElementById(button.dataset.result);output.textContent=select?.selectedOptions[0]?.dataset.info||'Select a verified student record first.';}));
document.querySelectorAll('[data-submit-on-change]').forEach(control => {
    control.addEventListener('change', () => control.form.requestSubmit());
});
const unitSettings = document.querySelector('[data-unit-settings]');
if (unitSettings) {
    const status = unitSettings.querySelector('[data-unit-settings-status]');
    const text = status.querySelector('span');
    const initialText = text.textContent;
    const rejected = status.hasAttribute('data-unsaved');
    const formValues = () => new URLSearchParams(new FormData(unitSettings)).toString();
    const initialValues = formValues();

    unitSettings.addEventListener('input', () => {
        const changed = formValues() !== initialValues;
        status.toggleAttribute('data-unsaved', changed || rejected);
        text.textContent = changed ? 'Unsaved changes' : initialText;
    });
}
document.querySelector('[data-report-proceed]')?.addEventListener('click', event => {
    const form = event.currentTarget.form;
    for (const name of ['date_from', 'date_to', 'summary']) {
        if (form.elements.namedItem(name).reportValidity()) continue;
        event.stopPropagation();
        break;
    }
});
const reportAttachment = document.querySelector('[data-report-attachment]');
reportAttachment?.querySelector('input').addEventListener('change', event => {
    const files = Array.from(event.currentTarget.files);
    const size = files.reduce((total, file) => total + file.size, 0);
    reportAttachment.querySelector('[data-attachment-name]').textContent =
        files.length > 1 ? `${files.length} files selected` : files[0]?.name ?? 'Attach';
    reportAttachment.querySelector('[data-attachment-size]').textContent =
        `(${Math.ceil(size / 1024).toLocaleString()} KB)`;
});

document.querySelectorAll('dialog[data-auto-open]').forEach(dialog => {
    if (typeof dialog.showModal !== 'function') return;
    dialog.removeAttribute('open');
    dialog.showModal();
});
document.querySelectorAll('dialog form:not([data-server-restored])').forEach(form=>{const field=document.createElement('input');field.type='hidden';field.name='_dialog';field.value=form.closest('dialog').id;form.append(field);});
const restore=document.getElementById('form-restore');if(restore){const state=JSON.parse(restore.textContent);const dialog=document.getElementById(state.dialog);if(dialog){for(const form of dialog.querySelectorAll('form:not([data-server-restored])'))for(const [name,value]of Object.entries(state.fields)){const field=form.elements.namedItem(name);if(field&&field.type!=='file'&&field.type!=='password'){if(field.type==='checkbox')field.checked=Boolean(value);else field.value=value??'';}}if(!dialog.open)dialog.showModal();}}
const communityServiceSeverity = document.querySelector('[data-community-hours]');
if (communityServiceSeverity) {
    const form = communityServiceSeverity.form;
    const hours = form.elements.namedItem('required_hours');
    const hint = document.getElementById('assignment-hour-range');
    const updateHourRange = () => {
        const { minHours, maxHours } = communityServiceSeverity.selectedOptions[0]?.dataset ?? {};
        hours.min = minHours ?? '1';
        hours.max = maxHours ?? '500';
        hint.textContent = communityServiceSeverity.value ? `Enter ${hours.min} to ${hours.max} hours.` : '';
    };
    communityServiceSeverity.addEventListener('change', updateHourRange);
    form.closest('dialog').addEventListener('toggle', updateHourRange);
    updateHourRange();
}
const assignmentForm = document.querySelector('[data-assignment-form]');
if (assignmentForm) {
    const number = assignmentForm.elements.student_number;
    const find = assignmentForm.querySelector('[data-assignment-find]');
    const result = assignmentForm.querySelector('[data-assignment-match]');
    const status = assignmentForm.querySelector('[role="status"]');
    const attachment = assignmentForm.elements.supporting_record;
    const filename = assignmentForm.querySelector('[data-assignment-file]');
    const savedFilename = filename.textContent;

    number.addEventListener('input', () => {
        result.hidden = true;
        status.textContent = '';
    });
    number.addEventListener('keydown', event => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        find.click();
    });
    find.addEventListener('click', async () => {
        const studentNumber = number.value.trim();
        if (!studentNumber) {
            number.reportValidity();
            return;
        }
        const url = new URL(find.dataset.assignmentFind);
        url.searchParams.set('student_number', studentNumber);
        find.disabled = true;
        result.hidden = true;
        status.textContent = 'Looking up student…';
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const student = await response.json();
            if (studentNumber !== number.value.trim()) return;
            if (!response.ok) {
                status.textContent = response.status === 404 ? 'No student matches that ID.' : 'Unable to look up the student. Try again.';
                return;
            }
            result.querySelector('[data-student-name]').textContent = student.name;
            result.querySelector('[data-student-info]').textContent = [student.course, student.year_level].filter(Boolean).join(' · ');
            result.hidden = false;
            status.textContent = 'Student matched.';
        } catch {
            if (studentNumber === number.value.trim()) status.textContent = 'Unable to look up the student. Try again.';
        } finally {
            find.disabled = false;
        }
    });
    attachment.addEventListener('change', () => {
        filename.textContent = attachment.files[0]?.name ?? savedFilename;
    });
}
document.querySelectorAll('[data-seminar-material]').forEach(upload => {
    const input = upload.querySelector('input');
    const filename = upload.querySelector('[data-seminar-filename]');
    input.addEventListener('change', () => {
        filename.textContent = input.files[0]?.name ?? '';
    });
});
document.querySelectorAll('form').forEach(form=>form.addEventListener('submit',event=>{if(event.submitter?.formTarget==='_blank')return;if(form.dataset.submitting==='true'){event.preventDefault();return;}form.dataset.submitting='true';setTimeout(()=>{form.setAttribute('aria-busy','true');form.querySelectorAll('button[type="submit"],button:not([type])').forEach(button=>{button.disabled=true;});},0);}));
window.addEventListener('pageshow',()=>document.querySelectorAll('form[aria-busy]').forEach(form=>{delete form.dataset.submitting;form.removeAttribute('aria-busy');form.querySelectorAll('button').forEach(button=>button.disabled=false);}));

const venueRemovalDialog = document.getElementById('venue-removal');
venueRemovalDialog?.querySelector('[data-confirm-venue-removal]').addEventListener('click', () => venueRemovalDialog.close('delete'));

function confirmVenueRemoval(venue) {
    venueRemovalDialog.querySelector('[data-venue-to-remove]').textContent = venue;
    venueRemovalDialog.returnValue = '';
    venueRemovalDialog.showModal();
    return new Promise(resolve => {
        venueRemovalDialog.addEventListener('close', () => resolve(venueRemovalDialog.returnValue === 'delete'), { once: true });
    });
}

const venueFields = document.querySelectorAll('[data-venue-field]');
venueFields.forEach(field => {
    const choice = field.querySelector('[data-venue-choice]');
    const custom = field.querySelector('[data-venue-input]');
    const select = choice.querySelector('select');
    const input = custom.querySelector('input');
    const otherOption = select.querySelector('[data-other-venue]');
    const customFlag = field.querySelector('[name="custom_venue"]');
    const remove = field.querySelector('[data-remove-venue]');
    const feedback = field.querySelector('[data-venue-feedback]');
    const savedOption = [...select.options].find(option => option !== otherOption && option.value === input.value);
    let removing = false;

    (savedOption ?? otherOption).selected = true;
    if (savedOption) input.value = '';
    choice.hidden = false;

    function updateVenueField() {
        const isOther = select.selectedOptions[0] === otherOption;
        custom.hidden = !isOther;
        input.disabled = !isOther;
        customFlag.disabled = !isOther;
        select.required = !isOther;
        remove.disabled = removing || isOther || select.value === '';
        if (isOther) select.removeAttribute('name');
        else select.name = 'venue';
    }

    select.addEventListener('change', updateVenueField);
    field.addEventListener('venue-removed', ({ detail: venue }) => {
        const option = [...select.options].find(item => item !== otherOption && item.value === venue);
        if (!option) return;
        const wasSelected = option.selected;
        option.remove();
        if (wasSelected && input.defaultValue === venue) {
            otherOption.selected = true;
            input.value = venue;
        } else if (wasSelected) {
            select.selectedIndex = 0;
        }
        updateVenueField();
    });
    remove.addEventListener('click', async () => {
        const venue = select.value;
        if (remove.disabled || !await confirmVenueRemoval(venue)) return;
        removing = true;
        updateVenueField();
        try {
            const token = field.closest('form').elements.namedItem('_token').value;
            const response = await fetch(remove.dataset.removeVenue, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: new URLSearchParams({ venue }),
            });
            if (!response.ok) throw new Error('Venue removal failed');
            venueFields.forEach(item => item.dispatchEvent(new CustomEvent('venue-removed', { detail: venue })));
            feedback.textContent = 'Venue removed from the list.';
        } catch {
            feedback.textContent = 'The venue could not be removed. Refresh the page and try again.';
        } finally {
            feedback.hidden = false;
            removing = false;
            updateVenueField();
        }
    });
    updateVenueField();
});
