document.querySelectorAll('.scholar-upload-control input').forEach(input => {
    input.addEventListener('change', () => {
        const filename = document.getElementById(input.getAttribute('aria-describedby'));
        if (filename) filename.textContent = Array.from(input.files, file => file.name).join(', ');
    });
});
