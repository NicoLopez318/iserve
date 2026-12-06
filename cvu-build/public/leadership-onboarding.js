document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-leadership-form]');
    if (!form) return;
    const panels = [...form.querySelectorAll('[data-leadership-step]')];
    const title = document.querySelector('[data-leadership-title]');
    const uploads = [...panels[1].querySelectorAll('input[type="file"]')];

    form.querySelectorAll('input[data-uppercase], textarea[data-uppercase]').forEach(input => {
        const normalize = () => {
            const start = input.selectionStart;
            input.value = input.value.toUpperCase();
            if (start !== null && document.activeElement === input) input.setSelectionRange(start, start);
        };
        input.addEventListener('input', normalize);
        normalize();
    });

    uploads.forEach(input => {
        input.addEventListener('change', () => {
            const file = input.files[0];
            const filename = document.getElementById(input.getAttribute('aria-describedby'));
            if (filename) filename.textContent = file?.name || '';
        });
    });
    const show = step => {
        panels.forEach((panel, index) => { panel.hidden = index !== step; });
        title.textContent = step ? 'Student Leader Validation' : 'Student Leadership Information';
    };
    form.querySelector('[data-leadership-next]').addEventListener('click', () => {
        const invalid = [...panels[0].querySelectorAll('input,select')].find(input => !input.checkValidity());
        if (invalid) return invalid.reportValidity();
        history.pushState({ leadershipStep: 1 }, '');
        show(1);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    window.addEventListener('popstate', event => show(event.state?.leadershipStep === 1 ? 1 : 0));
    form.addEventListener('invalid', event => {
        const panel = event.target.closest('[data-leadership-step]');
        if (panel) show(Number(panel.dataset.leadershipStep));
    }, true);
    let submitting = false;
    form.addEventListener('submit', event => {
        if (submitting) event.preventDefault();
        else { submitting = true; form.setAttribute('aria-busy', 'true'); }
    });
    window.addEventListener('pageshow', () => { submitting = false; form.removeAttribute('aria-busy'); });
});
