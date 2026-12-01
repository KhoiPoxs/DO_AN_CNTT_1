/**
 * Trình cắt ảnh đại diện tỷ lệ 1:1 hình tròn (HTML5 Canvas)
 * Bắt buộc cắt trước khi gửi lên máy chủ để đảm bảo ảnh đại diện luôn vuông chuẩn 1:1.
 */
(function () {
  let img = null;
  let zoom = 1;
  let offsetX = 0;
  let offsetY = 0;
  let dragging = false;
  let lastX = 0, lastY = 0;

  /** Vẽ lại bản xem trước ảnh đại diện đã phóng to/dịch chuyển cắt theo hình tròn lên Canvas. */
  function draw() {
    const canvas = document.getElementById('avatarCropCanvas');
    if (!canvas || !img) return;
    const ctx = canvas.getContext('2d');
    const size = canvas.width;
    ctx.clearRect(0, 0, size, size);

    ctx.save();
    // Vẽ nền & ảnh theo zoom + dịch chuyển
    const baseScale = Math.max(size / img.width, size / img.height);
    const scale = baseScale * zoom;
    const drawW = img.width * scale;
    const drawH = img.height * scale;
    const x = (size - drawW) / 2 + offsetX;
    const y = (size - drawH) / 2 + offsetY;

    ctx.beginPath();
    ctx.arc(size / 2, size / 2, size / 2, 0, Math.PI * 2);
    ctx.clip();
    ctx.drawImage(img, x, y, drawW, drawH);
    ctx.restore();

    // Viền vòng tròn hướng dẫn
    ctx.strokeStyle = '#5865f2';
    ctx.lineWidth = 3;
    ctx.beginPath();
    ctx.arc(size / 2, size / 2, size / 2 - 2, 0, Math.PI * 2);
    ctx.stroke();
  }

  document.addEventListener('DOMContentLoaded', () => {
    const fileInput = document.getElementById('avatarFileInput');
    const modal = document.getElementById('avatarCropModal');
    const canvas = document.getElementById('avatarCropCanvas');
    const zoomRange = document.getElementById('avatarZoomRange');
    const confirmBtn = document.getElementById('avatarCropConfirmBtn');
    const cancelBtn = document.getElementById('avatarCropCancelBtn');

    if (!fileInput || !canvas || !modal) return;

    fileInput.addEventListener('change', (e) => {
      const file = e.target.files[0];
      if (!file) return;
      if (!file.type.startsWith('image/')) {
        AlgoQuest.alert('Vui lòng chọn tệp hình ảnh (PNG, JPG, WebP).');
        return;
      }
      const reader = new FileReader();
      reader.onload = (ev) => {
        img = new Image();
        img.onload = () => {
          zoom = 1;
          offsetX = 0;
          offsetY = 0;
          if (zoomRange) zoomRange.value = '1';
          modal.style.display = 'flex';
          draw();
        };
        img.src = ev.target.result;
      };
      reader.readAsDataURL(file);
    });

    zoomRange?.addEventListener('input', (e) => {
      zoom = parseFloat(e.target.value) || 1;
      draw();
    });

    canvas.addEventListener('mousedown', (e) => { dragging = true; lastX = e.clientX; lastY = e.clientY; });
    window.addEventListener('mouseup', () => { dragging = false; });
    window.addEventListener('mousemove', (e) => {
      if (!dragging) return;
      offsetX += e.clientX - lastX;
      offsetY += e.clientY - lastY;
      lastX = e.clientX; lastY = e.clientY;
      draw();
    });

    cancelBtn?.addEventListener('click', () => {
      modal.style.display = 'none';
      fileInput.value = '';
    });

    confirmBtn?.addEventListener('click', async () => {
      if (!img) return;
      // Xuất ảnh vuông 1:1 sạch (không vẽ viền xanh lên file lưu)
      const outCanvas = document.createElement('canvas');
      outCanvas.width = 256;
      outCanvas.height = 256;
      const octx = outCanvas.getContext('2d');
      const size = canvas.width;
      const ratio = 256 / size;
      const baseScale = Math.max(size / img.width, size / img.height);
      const scale = baseScale * zoom * ratio;
      const drawW = img.width * scale;
      const drawH = img.height * scale;
      const x = (256 - drawW) / 2 + offsetX * ratio;
      const y = (256 - drawH) / 2 + offsetY * ratio;

      octx.beginPath();
      octx.arc(128, 128, 128, 0, Math.PI * 2);
      octx.clip();
      octx.drawImage(img, x, y, drawW, drawH);

      const dataUrl = outCanvas.toDataURL('image/png');
      confirmBtn.disabled = true;
      const res = await AlgoQuest.postJson('api/auth/avatar_upload.php', { mode: 'upload_cropped', image_base64: dataUrl });
      confirmBtn.disabled = false;
      await AlgoQuest.alert(res.message);
      if (res.ok) location.reload();
    });
  });
})();
