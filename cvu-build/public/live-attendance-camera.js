(() => {
  const MAX_SIDE = 1920;

  const readImage = file => new Promise((resolve, reject) => {
    const url = URL.createObjectURL(file);
    const image = new Image();
    image.onload = () => { URL.revokeObjectURL(url); resolve(image); };
    image.onerror = () => { URL.revokeObjectURL(url); reject(new Error('image')); };
    image.src = url;
  });

  const makeBlob = (canvas, quality) => new Promise((resolve, reject) => {
    canvas.toBlob(blob => blob?.size ? resolve(blob) : reject(new Error('watermark')), 'image/jpeg', quality);
  });

  const clean = value => String(value || '').replace(/\s+/g, ' ').trim();

  // The browser applies the watermark before upload so this works even when
  // the local PHP installation does not have the GD image extension enabled.
  window.iServeWatermarkPhoto = async (input, metadata = {}) => {
    if (!input?.files?.length || typeof DataTransfer !== 'function') throw new Error('photo');
    const current = input.files[0];
    if (input.dataset.watermarked === '1' || current.name.toLowerCase().startsWith('attendance-watermarked-')) return current;

    const image = await readImage(current);
    const scale = Math.min(1, MAX_SIDE / Math.max(image.naturalWidth || image.width, image.naturalHeight || image.height));
    const width = Math.max(1, Math.round((image.naturalWidth || image.width) * scale));
    const height = Math.max(1, Math.round((image.naturalHeight || image.height) * scale));
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const context = canvas.getContext('2d');
    if (!context) throw new Error('watermark');
    context.drawImage(image, 0, 0, width, height);

    const fontSize = Math.max(14, Math.round(width / 58));
    const lineHeight = Math.round(fontSize * 1.35);
    const pad = Math.round(fontSize * 0.85);
    const title = clean(metadata.title || 'ATTENDANCE');
    const identity = clean(metadata.name) || 'Student';
    const studentId = clean(metadata.studentId);
    const identityLine = studentId ? `${identity} | Student ID: ${studentId}` : identity;
    const stamp = metadata.timestamp || new Date().toLocaleString();
    const location = Number.isFinite(Number(metadata.latitude)) && Number.isFinite(Number(metadata.longitude))
      ? `GPS ${Number(metadata.latitude).toFixed(6)}, ${Number(metadata.longitude).toFixed(6)} +/-${Number.isFinite(Number(metadata.accuracy)) ? Math.round(Number(metadata.accuracy)) : '?'}m`
      : 'GPS unavailable';
    const lines = [
      'iServe | VERIFIED ATTENDANCE',
      `${title} | ${stamp}`,
      identityLine,
      location,
    ];
    const boxHeight = pad * 2 + lineHeight * lines.length;
    const boxTop = Math.max(0, height - boxHeight);
    const gradient = context.createLinearGradient(0, boxTop, 0, height);
    gradient.addColorStop(0, 'rgba(8, 18, 35, 0.62)');
    gradient.addColorStop(1, 'rgba(8, 18, 35, 0.9)');
    context.fillStyle = gradient;
    context.fillRect(0, boxTop, width, height - boxTop);
    context.font = `600 ${fontSize}px Arial, sans-serif`;
    context.textBaseline = 'top';
    lines.forEach((line, index) => {
      context.fillStyle = index === 0 ? '#ffcd53' : '#ffffff';
      context.fillText(line.slice(0, 180), pad, boxTop + pad + (index * lineHeight));
    });

    const blob = await makeBlob(canvas, 0.86);
    const transfer = new DataTransfer();
    transfer.items.add(new File([blob], `attendance-watermarked-${Date.now()}.jpg`, {type: 'image/jpeg'}));
    input.files = transfer.files;
    input.dataset.watermarked = '1';
    input.setCustomValidity('');
    input.dispatchEvent(new Event('change', {bubbles: true}));
    return input.files[0];
  };

  document.querySelectorAll('input[type="file"][capture][required]').forEach(input => {
    const form = input.closest('form');
    if (!form || !navigator.mediaDevices?.getUserMedia || typeof DataTransfer !== 'function') return;
    const box = document.createElement('div');
    box.className = 'live-attendance-camera';
    box.innerHTML = '<video autoplay muted playsinline hidden aria-label="Live camera preview"></video><img hidden alt="Captured attendance photo"><p role="status" aria-live="polite"></p><button type="button" data-start>Open camera</button> <button type="button" data-capture hidden>Capture photo</button> <button type="button" data-retake hidden>Retake</button>';
    const video = box.querySelector('video'), preview = box.querySelector('img');
    const status = box.querySelector('p'), start = box.querySelector('[data-start]');
    const capture = box.querySelector('[data-capture]'), retake = box.querySelector('[data-retake]');
    let stream, photoUrl, generation = 0;
    const stop = () => { generation++; stream?.getTracks().forEach(track => track.stop()); stream = null; video.srcObject = null; };
    const clear = () => {
      input.value = '';
      input.dataset.watermarked = '';
      input.setCustomValidity('');
      input.dispatchEvent(new Event('change', {bubbles: true}));
      if (photoUrl) URL.revokeObjectURL(photoUrl);
      photoUrl = null;
      preview.hidden = true;
    };
    const showFallback = message => {
      input.hidden = false;
      input.closest('.camera-input')?.classList.remove('live-camera-trigger');
      status.textContent = message + ' Use the photo control to take or choose a photo.';
    };
    async function open() {
      stop(); clear(); capture.hidden = true; retake.hidden = true;
      const attempt = generation;
      start.disabled = true;
      try {
        const media = await navigator.mediaDevices.getUserMedia({video: {facingMode: 'user', width: {ideal: 1280}}, audio: false});
        if (attempt !== generation) { media.getTracks().forEach(track => track.stop()); return; }
        stream = media; video.srcObject = stream; video.hidden = false;
        await video.play();
        if (attempt !== generation) return;
        capture.hidden = false; status.textContent = 'Position your face, then capture your photo.';
      } catch (error) {
        if (attempt !== generation) return;
        stop(); video.hidden = true;
        showFallback(error.name === 'NotAllowedError' ? 'Camera permission was denied.' : 'Live camera is unavailable.');
      } finally { start.disabled = false; }
    }
    start.addEventListener('click', open); retake.addEventListener('click', open);
    capture.addEventListener('click', async () => {
      if (!stream || !video.videoWidth) { status.textContent = 'Wait for the camera preview.'; return; }
      const attempt = generation;
      capture.disabled = true;
      try {
        const canvas = document.createElement('canvas'); canvas.width = video.videoWidth; canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.85));
        if (attempt !== generation) return;
        if (!blob?.size || blob.size > 5 * 1024 * 1024) throw new Error('capture');
        const transfer = new DataTransfer(); transfer.items.add(new File([blob], 'attendance-camera.jpg', {type: 'image/jpeg'}));
        input.files = transfer.files; input.dataset.watermarked = '';
        photoUrl = URL.createObjectURL(blob); preview.src = photoUrl; preview.hidden = false;
        input.dispatchEvent(new Event('change', {bubbles: true}));
        stop(); video.hidden = true; capture.hidden = true; retake.hidden = false; status.textContent = 'Photo captured. You can now submit your attendance.';
      } catch { showFallback('Could not capture the photo.'); }
      finally { capture.disabled = false; }
    });
    input.addEventListener('change', () => {
      if (!input.files.length) { input.dataset.watermarked = ''; return; }
      if (!input.files[0].name.toLowerCase().startsWith('attendance-watermarked-')) input.dataset.watermarked = '';
      if (photoUrl) URL.revokeObjectURL(photoUrl);
      photoUrl = URL.createObjectURL(input.files[0]);
      preview.src = photoUrl; preview.hidden = false;
    });
    input.required = false; input.hidden = true; input.closest('.camera-input')?.classList.add('live-camera-trigger');
    input.parentElement.insertAdjacentElement('afterend', box);
    form.addEventListener('submit', event => {
      if (!input.files.length) {
        event.preventDefault();
        status.textContent = input.hidden ? 'Capture a photo before submitting attendance.' : 'Take or choose a photo before submitting attendance.';
        (input.hidden ? start : input).focus();
      }
    });
    document.addEventListener('visibilitychange', () => { if (document.hidden) { stop(); capture.hidden = true; } });
    window.addEventListener('pagehide', stop);
  });

  document.querySelectorAll('form[data-watermark-submit]:not([data-attendance-location])').forEach(form => {
    const photo = form.elements.photo;
    if (!photo) return;
    photo.addEventListener('change', () => photo.setCustomValidity(''));
    form.addEventListener('submit', event => {
      if (event.defaultPrevented || photo.dataset.watermarked === '1') return;
      event.preventDefault();
      if (!photo.files.length) return;
      const button = event.submitter;
      if (button) button.disabled = true;
      window.iServeWatermarkPhoto(photo, {
        title: form.dataset.watermarkTitle,
        name: form.dataset.watermarkName,
        studentId: form.dataset.watermarkStudentId,
      }).then(() => {
        if (button) button.disabled = false;
        form.requestSubmit(button || undefined);
      }).catch(() => {
        if (button) button.disabled = false;
        photo.setCustomValidity('The attendance watermark could not be applied. Choose or capture the photo again.');
        photo.reportValidity();
      });
    });
  });
})();
