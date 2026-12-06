document.addEventListener('DOMContentLoaded', () => {
    const inputs = [...document.querySelectorAll('form[enctype="multipart/form-data"] input[type="file"][data-upload-label]')];

    inputs.forEach(input => {
        const row = input.closest('.upload-row') || input.closest('label') || input.parentElement;
        if (!row) return;

        const preview = document.createElement('div');
        preview.className = 'transaction-upload-preview';
        preview.hidden = true;
        preview.setAttribute('aria-live', 'polite');
        input.insertAdjacentElement('afterend', preview);
        let objectUrl;

        const clearPreviewUrl = () => {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = undefined;
        };

        const clearInput = () => {
            input.value = '';
            input.dispatchEvent(new Event('change', { bubbles: true }));
        };

        const render = () => {
            clearPreviewUrl();
            preview.replaceChildren();
            const file = input.files?.[0];
            if (!file) {
                preview.hidden = true;
                return;
            }

            preview.hidden = false;
            const item = document.createElement('div');
            item.className = 'transaction-upload-preview-item';
            if (file.type.startsWith('image/')) {
                objectUrl = URL.createObjectURL(file);
                const image = document.createElement('img');
                image.src = objectUrl;
                image.alt = 'Preview of ' + file.name;
                image.className = 'transaction-upload-preview-image';
                item.append(image);
            }
            const name = document.createElement('span');
            name.textContent = file.name;
            name.className = 'transaction-upload-preview-name';
            item.append(name);

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'transaction-upload-preview-remove';
            remove.textContent = '×';
            remove.setAttribute('aria-label', 'Remove ' + file.name);
            remove.addEventListener('click', clearInput);
            item.append(remove);
            preview.append(item);
        };

        input.addEventListener('change', render);
    });

    document.querySelectorAll('[data-existing-upload]').forEach(existing => {
        const remove = existing.querySelector('[data-remove-existing-upload]');
        const key = existing.querySelector('[data-remove-existing-key]');
        if (!remove || !key) return;
        remove.addEventListener('click', () => {
            existing.hidden = true;
            key.disabled = false;
        });
    });
});
