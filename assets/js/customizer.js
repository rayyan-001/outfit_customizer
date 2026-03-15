/* ============================================================
   OutfitCraft - Clothing Customizer (customizer.js)
   Uses HTML5 Canvas for real-time clothing design preview
   ============================================================ */

(function () {
  'use strict';

  const canvas  = document.getElementById('customizer-canvas');
  if (!canvas) return;
  const ctx     = canvas.getContext('2d');
  const W       = 500, H = 550;
  canvas.width  = W;
  canvas.height = H;

  // ---- State ----
  const state = {
    bgColor:   '#FFFFFF',
    shirtType: 'tshirt',
    text:      '',
    textColor: '#000000',
    textFont:  'Arial',
    textSize:  28,
    textX:     250,
    textY:     260,
    logoImg:   null,
    logoX:     175,
    logoY:     170,
    logoW:     150,
    logoH:     150,
    dragging:  null,
    dragOffX:  0,
    dragOffY:  0,
    resizing:  false,
  };

  // ---- Shirt silhouette paths ----
  function drawShirt (type, color) {
    ctx.fillStyle = color;
    ctx.strokeStyle = 'rgba(0,0,0,0.08)';
    ctx.lineWidth = 1;

    if (type === 'tshirt') {
      // T-Shirt
      ctx.beginPath();
      ctx.moveTo(145, 80);
      ctx.lineTo(100, 130);
      ctx.lineTo(50,  120);
      ctx.lineTo(30,  210);
      ctx.lineTo(80,  220);
      ctx.lineTo(80,  460);
      ctx.lineTo(420, 460);
      ctx.lineTo(420, 220);
      ctx.lineTo(470, 210);
      ctx.lineTo(450, 120);
      ctx.lineTo(355, 130);
      ctx.quadraticCurveTo(310, 68, 250, 65);
      ctx.quadraticCurveTo(190, 68, 145, 80);
      ctx.closePath();
      ctx.fill(); ctx.stroke();
      // Collar
      ctx.beginPath();
      ctx.moveTo(145, 80);
      ctx.quadraticCurveTo(190, 115, 250, 118);
      ctx.quadraticCurveTo(310, 115, 355, 80);
      ctx.quadraticCurveTo(310, 68, 250, 65);
      ctx.quadraticCurveTo(190, 68, 145, 80);
      ctx.fillStyle = shadeColor(color, -10);
      ctx.fill(); ctx.stroke();
    } else if (type === 'hoodie') {
      // Hoodie
      ctx.beginPath();
      ctx.moveTo(150, 95);
      ctx.lineTo(110, 135);
      ctx.lineTo(45, 125);
      ctx.lineTo(25, 230);
      ctx.lineTo(75, 240);
      ctx.lineTo(75, 470);
      ctx.lineTo(425, 470);
      ctx.lineTo(425, 240);
      ctx.lineTo(475, 230);
      ctx.lineTo(455, 125);
      ctx.lineTo(350, 135);
      ctx.lineTo(310, 90);
      ctx.quadraticCurveTo(285, 70, 250, 68);
      ctx.quadraticCurveTo(215, 70, 190, 90);
      ctx.lineTo(150, 95);
      ctx.closePath();
      ctx.fill(); ctx.stroke();
      // Hood shadow
      ctx.beginPath();
      ctx.moveTo(150, 95);
      ctx.lineTo(190, 90);
      ctx.quadraticCurveTo(215, 70, 250, 68);
      ctx.quadraticCurveTo(285, 70, 310, 90);
      ctx.lineTo(350, 135);
      ctx.quadraticCurveTo(300, 155, 250, 158);
      ctx.quadraticCurveTo(200, 155, 150, 135);
      ctx.closePath();
      ctx.fillStyle = shadeColor(color, -15);
      ctx.fill();
      // Pocket
      ctx.beginPath();
      ctx.roundRect(175, 340, 150, 90, 8);
      ctx.fillStyle = shadeColor(color, -12);
      ctx.fill(); ctx.stroke();
      // Zipper line
      ctx.beginPath();
      ctx.moveTo(250, 158);
      ctx.lineTo(250, 340);
      ctx.strokeStyle = shadeColor(color, -25);
      ctx.lineWidth = 3;
      ctx.stroke();
      ctx.lineWidth = 1;
    } else if (type === 'jacket') {
      // Jacket
      ctx.beginPath();
      ctx.moveTo(155, 75);
      ctx.lineTo(105, 125);
      ctx.lineTo(40, 115);
      ctx.lineTo(20, 235);
      ctx.lineTo(70, 245);
      ctx.lineTo(70, 475);
      ctx.lineTo(430, 475);
      ctx.lineTo(430, 245);
      ctx.lineTo(480, 235);
      ctx.lineTo(460, 115);
      ctx.lineTo(395, 125);
      ctx.lineTo(345, 75);
      ctx.lineTo(310, 62);
      ctx.lineTo(250, 60);
      ctx.lineTo(190, 62);
      ctx.lineTo(155, 75);
      ctx.closePath();
      ctx.fill(); ctx.stroke();
      // Left lapel
      ctx.beginPath();
      ctx.moveTo(155, 75);
      ctx.lineTo(190, 62);
      ctx.lineTo(250, 60);
      ctx.lineTo(250, 300);
      ctx.lineTo(195, 270);
      ctx.lineTo(165, 200);
      ctx.lineTo(155, 140);
      ctx.closePath();
      ctx.fillStyle = shadeColor(color, -18);
      ctx.fill(); ctx.stroke();
      // Right lapel
      ctx.beginPath();
      ctx.moveTo(345, 75);
      ctx.lineTo(310, 62);
      ctx.lineTo(250, 60);
      ctx.lineTo(250, 300);
      ctx.lineTo(305, 270);
      ctx.lineTo(335, 200);
      ctx.lineTo(345, 140);
      ctx.closePath();
      ctx.fillStyle = shadeColor(color, -18);
      ctx.fill(); ctx.stroke();
      // Collar
      ctx.strokeStyle = shadeColor(color, -30);
      ctx.lineWidth = 2;
      ctx.beginPath();
      ctx.moveTo(165, 200);
      ctx.lineTo(195, 270);
      ctx.lineTo(250, 300);
      ctx.lineTo(305, 270);
      ctx.lineTo(335, 200);
      ctx.stroke();
      ctx.lineWidth = 1;
    }
  }

  function shadeColor (hex, pct) {
    const num  = parseInt(hex.replace('#',''), 16);
    const amt  = Math.round(2.55 * pct);
    const R    = Math.max(0, Math.min(255, (num >> 16) + amt));
    const G    = Math.max(0, Math.min(255, ((num >> 8) & 0x00FF) + amt));
    const B    = Math.max(0, Math.min(255, (num & 0x0000FF) + amt));
    return '#' + (0x1000000 + R * 0x10000 + G * 0x100 + B).toString(16).slice(1);
  }

  // ---- Main render ----
  function render () {
    ctx.clearRect(0, 0, W, H);
    // Background
    ctx.fillStyle = '#1a1a1a';
    ctx.fillRect(0, 0, W, H);
    // Shirt
    drawShirt(state.shirtType, state.bgColor);
    // Logo image
    if (state.logoImg) {
      ctx.drawImage(state.logoImg, state.logoX, state.logoY, state.logoW, state.logoH);
      // Resize handle
      ctx.fillStyle = '#FF5C35';
      ctx.fillRect(state.logoX + state.logoW - 10, state.logoY + state.logoH - 10, 10, 10);
    }
    // Text
    if (state.text) {
      ctx.font       = `${state.textSize}px ${state.textFont}`;
      ctx.fillStyle  = state.textColor;
      ctx.textAlign  = 'center';
      ctx.textBaseline = 'middle';
      // Shadow
      ctx.shadowColor   = 'rgba(0,0,0,.25)';
      ctx.shadowBlur    = 4;
      ctx.shadowOffsetY = 2;
      ctx.fillText(state.text, state.textX, state.textY);
      ctx.shadowBlur = 0;
      ctx.shadowOffsetY = 0;
    }
  }

  // ---- Drag ----
  canvas.addEventListener('mousedown', function (e) {
    const r   = canvas.getBoundingClientRect();
    const mx  = (e.clientX - r.left) * (W / r.width);
    const my  = (e.clientY - r.top)  * (H / r.height);
    if (state.logoImg) {
      const rx = state.logoX + state.logoW, ry = state.logoY + state.logoH;
      if (mx >= rx - 14 && mx <= rx + 2 && my >= ry - 14 && my <= ry + 2) {
        state.resizing = true; return;
      }
      if (mx >= state.logoX && mx <= rx && my >= state.logoY && my <= ry) {
        state.dragging = 'logo';
        state.dragOffX = mx - state.logoX;
        state.dragOffY = my - state.logoY;
        return;
      }
    }
    if (state.text) {
      state.dragging = 'text';
      state.dragOffX = mx - state.textX;
      state.dragOffY = my - state.textY;
    }
  });

  canvas.addEventListener('mousemove', function (e) {
    const r  = canvas.getBoundingClientRect();
    const mx = (e.clientX - r.left) * (W / r.width);
    const my = (e.clientY - r.top)  * (H / r.height);
    if (state.resizing) {
      state.logoW = Math.max(30, mx - state.logoX);
      state.logoH = Math.max(30, my - state.logoY);
      render();
    } else if (state.dragging === 'logo') {
      state.logoX = mx - state.dragOffX;
      state.logoY = my - state.dragOffY;
      render();
    } else if (state.dragging === 'text') {
      state.textX = mx - state.dragOffX;
      state.textY = my - state.dragOffY;
      render();
    }
    // Cursor hint
    if (state.logoImg) {
      const rx = state.logoX + state.logoW, ry = state.logoY + state.logoH;
      canvas.style.cursor = (mx >= rx - 14 && mx <= rx + 2 && my >= ry - 14 && my <= ry + 2) ? 'se-resize'
        : (mx >= state.logoX && mx <= rx && my >= state.logoY && my <= ry) ? 'move' : 'default';
    }
  });

  window.addEventListener('mouseup', function () {
    state.dragging = null; state.resizing = false;
  });

  // ---- Controls binding ----
  function bindControls () {
    // Color swatches
    document.querySelectorAll('.color-swatch').forEach(sw => {
      sw.addEventListener('click', function () {
        document.querySelectorAll('.color-swatch').forEach(s => s.classList.remove('active'));
        this.classList.add('active');
        state.bgColor = this.dataset.color;
        render();
      });
    });
    // Custom color picker
    const colorPicker = document.getElementById('custom-color');
    if (colorPicker) {
      colorPicker.addEventListener('input', function () {
        state.bgColor = this.value;
        document.querySelectorAll('.color-swatch').forEach(s => s.classList.remove('active'));
        render();
      });
    }
    // Size buttons
    document.querySelectorAll('.size-btn').forEach(btn => {
      btn.addEventListener('click', function () {
        document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('selected-size').value = this.dataset.size;
      });
    });
    // Text
    const textInput = document.getElementById('custom-text');
    if (textInput) {
      textInput.addEventListener('input', function () { state.text = this.value; render(); });
    }
    const textColor = document.getElementById('text-color');
    if (textColor) {
      textColor.addEventListener('input', function () { state.textColor = this.value; render(); });
    }
    const textFont = document.getElementById('text-font');
    if (textFont) {
      textFont.addEventListener('change', function () { state.textFont = this.value; render(); });
    }
    const textSize = document.getElementById('text-size');
    if (textSize) {
      textSize.addEventListener('input', function () {
        state.textSize = parseInt(this.value);
        document.getElementById('text-size-val').textContent = this.value + 'px';
        render();
      });
    }
    // Logo upload
    const logoInput = document.getElementById('logo-upload');
    if (logoInput) {
      logoInput.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = e => {
          const img = new Image();
          img.onload = () => {
            state.logoImg = img;
            state.logoW   = Math.min(150, img.width);
            state.logoH   = Math.round(state.logoW * img.height / img.width);
            render();
          };
          img.src = e.target.result;
        };
        reader.readAsDataURL(file);
      });
    }
    // Remove logo
    const removeLogo = document.getElementById('remove-logo');
    if (removeLogo) {
      removeLogo.addEventListener('click', function () {
        state.logoImg = null; render();
        if (logoInput) logoInput.value = '';
      });
    }
    // Product type
    const typeSelect = document.getElementById('product-type-select');
    if (typeSelect) {
      typeSelect.addEventListener('change', function () {
        state.shirtType = this.value;
        render();
      });
    }
  }

  // ---- Save canvas to hidden input ----
  function saveCanvasData () {
    const inp = document.getElementById('canvas-data');
    if (inp) inp.value = canvas.toDataURL('image/png');
    const custText = document.getElementById('hidden-text');
    if (custText) custText.value = state.text;
    const custColor = document.getElementById('hidden-color');
    if (custColor) custColor.value = state.bgColor;
    const custFont = document.getElementById('hidden-font');
    if (custFont) custFont.value = state.textFont;
    const custTextColor = document.getElementById('hidden-text-color');
    if (custTextColor) custTextColor.value = state.textColor;
    const custLogoX = document.getElementById('hidden-logo-x');
    if (custLogoX) custLogoX.value = state.logoX;
    const custLogoY = document.getElementById('hidden-logo-y');
    if (custLogoY) custLogoY.value = state.logoY;
    const custLogoW = document.getElementById('hidden-logo-w');
    if (custLogoW) custLogoW.value = state.logoW;
    const custLogoH = document.getElementById('hidden-logo-h');
    if (custLogoH) custLogoH.value = state.logoH;
  }

  // ---- Download preview ----
  const dlBtn = document.getElementById('btn-download-preview');
  if (dlBtn) {
    dlBtn.addEventListener('click', function () {
      const link = document.createElement('a');
      link.download = 'my-outfit-design.png';
      link.href = canvas.toDataURL('image/png');
      link.click();
    });
  }

  // ---- Submit hook ----
  const form = document.getElementById('customizer-form');
  if (form) {
    form.addEventListener('submit', function (e) {
      const size = document.getElementById('selected-size').value;
      if (!size) {
        e.preventDefault();
        alert('Please select a size before adding to cart.');
        return;
      }
      saveCanvasData();
    });
  }

  // ---- Init ----
  bindControls();
  // Select first color swatch
  const firstSwatch = document.querySelector('.color-swatch');
  if (firstSwatch) {
    firstSwatch.classList.add('active');
    state.bgColor = firstSwatch.dataset.color;
  }
  render();

})();
