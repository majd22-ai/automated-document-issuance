(() => {
  'use strict';
  const form = document.querySelector('[data-linked-register]');
  function sync() {
    const path = form?.querySelector('[name="identity_path"]:checked')?.value;
    for (const [selector, visible] of [['[data-card-fields]', path === 'has_identity'], ['[data-family-fields]', path === 'no_identity']]) {
      form?.querySelectorAll(selector).forEach(group => {
        group.hidden = !visible;
        group.querySelectorAll('input, select').forEach(input => { input.disabled = !visible; });
      });
    }
  }
  form?.addEventListener('change', sync); sync();
  form?.querySelectorAll('[data-quad-name]').forEach(input => {
    function validateQuad() {
      if (input.disabled) {
        input.setCustomValidity('');
        return;
      }
      const val = input.value.trim();
      const parts = val ? val.split(/\s+/).filter(Boolean) : [];
      if (val && parts.length < 4) {
        input.setCustomValidity('يجب إدخال الاسم الرباعي كاملًا (أربعة مقاطع على الأقل).');
      } else {
        input.setCustomValidity('');
      }
    }
    input.addEventListener('input', validateQuad);
    input.addEventListener('change', validateQuad);
  });
  const emailInput = form?.querySelector('#linked-email') || form?.querySelector('input[type="email"]');
  if (emailInput) {
    const emailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    function validateEmail(report = false) {
      if (emailInput.disabled) {
        emailInput.setCustomValidity('');
        return true;
      }
      const val = emailInput.value.trim();
      if (val && (emailInput.validity.typeMismatch || !emailPattern.test(val))) {
        emailInput.setCustomValidity('صيغة البريد الإلكتروني غير صحيحة (مثال: name@example.com)');
        if (report) {
          emailInput.reportValidity();
        }
        return false;
      } else {
        emailInput.setCustomValidity('');
        return true;
      }
    }
    emailInput.addEventListener('input', () => {
      const val = emailInput.value.trim();
      if (!val || emailPattern.test(val)) {
        emailInput.setCustomValidity('');
      }
    });
    emailInput.addEventListener('blur', () => {
      if (emailInput.value.trim()) {
        validateEmail(true);
      }
    });
    emailInput.addEventListener('change', () => {
      validateEmail(false);
    });
  }
  document.querySelectorAll('[data-dialog-open]').forEach(b => b.addEventListener('click', () => document.getElementById(b.dataset.dialogOpen)?.showModal()));
  document.querySelectorAll('dialog[data-dialog-auto]').forEach(d => d.showModal());
  document.querySelectorAll('[data-copy-local]').forEach(b => b.addEventListener('click', async () => {
    const input = b.closest('dialog').querySelector('[data-copy-value]'); input.select();
    try { await navigator.clipboard.writeText(input.value); b.textContent = 'تم النسخ'; } catch { b.textContent = 'حدد الرمز وانسخه'; }
  }));
  let stream;
  const video = document.querySelector('[data-live-video]');
  const message = document.querySelector('[data-live-message]');
  const photoInput = document.querySelector('#mock-selfie');
  const cameraInput = document.querySelector('[data-photo-camera]');
  const previewWrap = document.querySelector('[data-photo-preview-wrap]');
  const previewImage = document.querySelector('[data-photo-preview]');
  const retakeButton = document.querySelector('[data-photo-retake]');
  let previewUrl = null;
  function clearPreview() {
    if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = null; }
    if (previewImage) previewImage.removeAttribute('src');
    if (previewWrap) previewWrap.hidden = true;
    if (retakeButton) retakeButton.hidden = true;
  }
  function photoSelected(source = 'upload') {
    const label = document.querySelector('[data-photo-name]');
    const file = photoInput?.files?.[0];
    if (label) label.textContent = file ? 'تم اختيار الصورة: ' + file.name : 'لم تُحدد صورة بعد.';
    clearPreview();
    if (source !== 'camera' && message) message.textContent = '';
    if (file && previewImage && previewWrap) {
      previewUrl = URL.createObjectURL(file);
      previewImage.src = previewUrl;
      previewWrap.hidden = false;
      if (retakeButton) retakeButton.hidden = source !== 'camera';
    }
  }
  function clearSelectedPhoto(clearStatus = true) {
    if (photoInput) photoInput.value = '';
    if (cameraInput) cameraInput.value = '';
    clearPreview();
    const label = document.querySelector('[data-photo-name]');
    if (label) label.textContent = 'لم تُحدد صورة بعد.';
    if (clearStatus && message) message.textContent = '';
  }
  document.querySelector('[data-photo-clear]')?.addEventListener('click', () => clearSelectedPhoto(true));
  retakeButton?.addEventListener('click', () => {
    clearSelectedPhoto(true);
    startLiveCamera();
  });
  const galleryButton = document.querySelector('[data-photo-gallery]');
  galleryButton?.addEventListener('click', () => { stop(); photoInput?.click(); });
  photoInput?.addEventListener('change', () => photoSelected('upload'));
  photoInput?.addEventListener('invalid', event => {
    event.preventDefault();
    if (message) message.textContent = 'اختر صورة من جهازك أو افتح الكاميرا لالتقاط صورة أولًا.';
    galleryButton?.focus();
  });
  cameraInput?.addEventListener('change', () => { if (cameraInput.files.length) { photoInput.files = cameraInput.files; photoSelected('camera'); } });
  const liveActions = document.querySelector('[data-live-actions]');
  const captureButton = document.querySelector('[data-live-capture]');
  const stopButton = document.querySelector('[data-live-stop]');
  async function startLiveCamera() {
    stop();
    if (!navigator.mediaDevices?.getUserMedia && cameraInput) { cameraInput.click(); return; }
    if (message) message.textContent = '';
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: 800, height: 800 }, audio: false });
      video.srcObject = stream;
      video.hidden = false;
      if (liveActions) liveActions.hidden = false;
      await video.play().catch(() => {});
    } catch {
      if (message) message.textContent = 'تعذر فتح الكاميرا. اسمح بالوصول إليها واستخدم HTTPS أو localhost، أو اختر صورة حديثة من المعرض.';
    }
  }
  document.querySelectorAll('[data-live-start]').forEach(button => button.addEventListener('click', startLiveCamera));
  stopButton?.addEventListener('click', () => {
    stop();
    if (message) message.textContent = '';
  });
  captureButton?.addEventListener('click', () => {
    if (!stream) { startLiveCamera(); return; }
    if (!video?.videoWidth) {
      if (message) message.textContent = 'انتظر لحظة حتى تعمل الكاميرا ثم اضغط «التقاط الصورة».';
      return;
    }
    const canvas = document.createElement('canvas'); canvas.width = video.videoWidth; canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);
    canvas.toBlob(blob => {
      if (!blob || !photoInput) return;
      const files = new DataTransfer();
      files.items.add(new File([blob], 'capture.jpg', { type: 'image/jpeg' }));
      photoInput.files = files.files;
      photoSelected('camera');
      if (message) message.textContent = 'تم التقاط الصورة. يمكنك الآن إرسالها لاستكمال التفعيل.';
      stop();
    }, 'image/jpeg', .9);
  });
  function stop() {
    stream?.getTracks().forEach(t => t.stop());
    stream = null;
    if (video) { video.srcObject = null; video.hidden = true; }
    if (liveActions) liveActions.hidden = true;
  }
  window.addEventListener('pagehide', () => { stop(); clearPreview(); }); document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); });
})();
