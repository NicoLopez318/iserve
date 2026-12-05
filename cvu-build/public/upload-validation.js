document.querySelectorAll('form[enctype="multipart/form-data"]').forEach(form => {
    const uploads = [...form.querySelectorAll('input[type="file"]')];
    if (!uploads.length) return;

    const notice = document.createElement('div');
    notice.className = 'notice error';
    notice.setAttribute('role', 'alert');
    notice.hidden = true;
    const heading = document.createElement('strong');
    heading.textContent = 'Check your uploads before submitting.';
    const list = document.createElement('ul');
    notice.append(heading, list);
    form.prepend(notice);
    let attempted = false;

    const fieldName = input => input.dataset.uploadLabel
        || input.labels[0]?.textContent.trim().replace(/\s+/g, ' ')
        || 'Attachment';

    function validationMessage(input) {
        const limit = Number(input.dataset.maxMb || 5);
        const maxFiles = Number(input.dataset.maxFiles);
        if (maxFiles && input.files.length > maxFiles) return `Select up to ${maxFiles} files.`;
        const accepted = input.accept.toLowerCase().split(',').map(type => type.trim()).filter(Boolean);
        for (const file of input.files) {
            if (!file.size) return 'Choose a file that is not empty.';
            if (file.size > limit * 1024 * 1024) return `Choose a file no larger than ${limit} MB.`;
            const type = file.type.toLowerCase();
            const name = file.name.toLowerCase();
            const matches = accepted.some(format => {
                if (format.startsWith('.')) return name.endsWith(format);
                if (!type) return true;
                return format.endsWith('/*') ? type.startsWith(format.slice(0, -1)) : type === format;
            });
            if (accepted.length && !matches) return 'Choose a file in one of the accepted formats.';
        }
        return '';
    }

    function totalSizeMessage() {
        const limit = Number(form.dataset.maxTotalMb);
        if (!limit) return '';
        const bytes = uploads.filter(input => !input.disabled)
            .flatMap(input => Array.from(input.files))
            .reduce((total, file) => total + file.size, 0);
        return bytes > limit * 1024 * 1024 ? `The combined uploads must be ${limit} MB or smaller.` : '';
    }

    function updateNotice() {
        const issues = uploads.filter(input => !input.disabled).flatMap(input => {
            if (attempted && input.validity.valueMissing) return [`Upload ${fieldName(input)}.`];
            if (input.validity.customError) return [`${fieldName(input)}. ${input.validationMessage}`];
            return [];
        });
        const sizeMessage = totalSizeMessage();
        if (sizeMessage) issues.push(sizeMessage);
        list.replaceChildren(...issues.map(issue => {
            const item = document.createElement('li');
            item.textContent = issue;
            return item;
        }));
        notice.hidden = !issues.length;
    }

    form.addEventListener('change', event => {
        if (uploads.includes(event.target)) event.target.setCustomValidity(validationMessage(event.target));
        updateNotice();
    });
    form.addEventListener('invalid', event => {
        if (!uploads.includes(event.target)) return;
        attempted = true;
        updateNotice();
    }, true);
    form.addEventListener('submit', event => {
        if (totalSizeMessage()) {
            event.preventDefault();
            updateNotice();
        }
    });
});
