document.querySelectorAll('[data-copy-portrait]').forEach(btn => {
  btn.addEventListener('click', async () => {
    const url = btn.dataset.copyPortrait;
    const label = btn;
    const original = label.textContent.trim();
    try {
      const res = await fetch(url, { credentials: 'same-origin', cache: 'force-cache' });
      if (!res.ok) throw new Error();
      const blob = await res.blob();
      const bmp = await createImageBitmap(blob);
      const canvas = document.createElement('canvas');
      canvas.width = bmp.width; canvas.height = bmp.height;
      canvas.getContext('2d').drawImage(bmp, 0, 0);
      canvas.toBlob(async png => {
        try {
          await navigator.clipboard.write([new ClipboardItem({ 'image/png': png })]);
          label.textContent = 'تم النسخ ✓';
        } catch {
          await navigator.clipboard.writeText(location.origin + url);
          label.textContent = 'تم نسخ الرابط ✓';
        }
        setTimeout(() => { label.textContent = original; }, 2000);
      }, 'image/png');
    } catch {
      label.textContent = 'تعذر النسخ ✗';
      setTimeout(() => { label.textContent = original; }, 2000);
    }
  });
});
