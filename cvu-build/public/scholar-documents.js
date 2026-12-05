document.querySelectorAll('.scholar-upload-control input').forEach(input => {
    const filename = document.getElementById(input.getAttribute('aria-describedby'));
    let preview = input.closest('.scholar-document-row')?.querySelector('.scholar-preview');
    if (!preview && filename) {
        preview = document.createElement('div');
        preview.className = 'scholar-preview';
        preview.setAttribute('aria-live', 'polite');
        filename.after(preview);
    }
    let previewUrls = [];
    let selectedFiles = [];
    let syncingInput = false;
    let imageDialog = document.querySelector('.scholar-image-dialog');
    if (!imageDialog) {
        imageDialog = document.createElement('dialog');
        imageDialog.className = 'scholar-image-dialog';
        imageDialog.innerHTML = '<button class="scholar-image-dialog-close" type="button" aria-label="Close image preview">×</button><img alt="">';
        document.body.append(imageDialog);
        imageDialog.querySelector('.scholar-image-dialog-close').addEventListener('click', () => imageDialog.close());
        imageDialog.addEventListener('click', event => {
            if (event.target === imageDialog) imageDialog.close();
        });
    }
    const dialogImage = imageDialog.querySelector('img');

    function syncInput() {
        const transfer = new DataTransfer();
        selectedFiles.forEach(file => transfer.items.add(file));
        syncingInput = true;
        input.files = transfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        syncingInput = false;
    }

    function renderPreview() {
        previewUrls.forEach(url => URL.revokeObjectURL(url));
        previewUrls = [];
        if (!preview) return;
        preview.replaceChildren();
        selectedFiles.forEach((file, index) => {
            const item = document.createElement('div');
            item.className = 'scholar-preview-item';
            if (file.type.startsWith('image/')) {
                const button = document.createElement('button');
                button.className = 'scholar-image-preview-button';
                button.type = 'button';
                button.setAttribute('aria-label', 'Open a larger preview of ' + file.name);
                const image = document.createElement('img');
                image.className = 'scholar-image-preview';
                image.alt = 'Preview of ' + file.name;
                const url = URL.createObjectURL(file);
                previewUrls.push(url);
                image.src = url;
                button.append(image);
                button.addEventListener('click', () => {
                    dialogImage.src = url;
                    dialogImage.alt = 'Large preview of ' + file.name;
                    imageDialog.showModal();
                });
                item.append(button);
            } else {
                const name = document.createElement('span');
                name.className = 'scholar-file-preview-name';
                name.textContent = file.name;
                item.append(name);
            }

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'scholar-image-remove';
            remove.textContent = '×';
            remove.setAttribute('aria-label', 'Remove ' + file.name);
            remove.addEventListener('click', () => {
                selectedFiles.splice(index, 1);
                syncInput();
            });
            item.append(remove);
            preview.append(item);
        });
    }

    input.addEventListener('change', () => {
        if (!syncingInput) selectedFiles = Array.from(input.files);
        if (filename) filename.textContent = selectedFiles.map(file => file.name).join(', ');
        if (imageDialog.open) imageDialog.close();
        renderPreview();
    });
});
