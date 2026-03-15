/* ============================================================
   OutfitCraft - Main JS (main.js)
   ============================================================ */

$(function () {

  // ---- Toast helper ----
  window.showToast = function (msg, type = 'success') {
    const icon = type === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill';
    const id   = 'toast_' + Date.now();
    const html = `
      <div id="${id}" class="toast align-items-center text-white bg-${type === 'success' ? 'success' : 'danger'} border-0 show"
           style="position:fixed;bottom:20px;right:20px;z-index:9999;border-radius:12px;padding:.6rem 1rem;min-width:240px;box-shadow:0 8px 30px rgba(0,0,0,.4)">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-${icon}"></i>
          <span>${msg}</span>
          <button type="button" class="btn-close btn-close-white ms-auto" onclick="$('#${id}').remove()"></button>
        </div>
      </div>`;
    $('body').append(html);
    setTimeout(() => $(`#${id}`).remove(), 3500);
  };

  // ---- AJAX Cart Update (add) ----
  $(document).on('click', '.btn-add-cart', function (e) {
    e.preventDefault();
    const btn = $(this);
    const productId = btn.data('product-id');
    const custId    = btn.data('customization-id') || '';
    btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
    $.post(APP_URL + '/ajax/cart_add.php', { product_id: productId, customization_id: custId, quantity: 1 })
      .done(function (res) {
        if (res.success) {
          $('.cart-badge').text(res.cart_count).show();
          showToast('Added to cart!');
        } else {
          showToast(res.message || 'Error', 'danger');
        }
      })
      .fail(function () { showToast('Request failed', 'danger'); })
      .always(function () { btn.prop('disabled', false).html('<i class="bi bi-bag-plus"></i> Add to Cart'); });
  });

  // ---- AJAX Cart Quantity ----
  $(document).on('click', '.qty-btn', function () {
    const btn    = $(this);
    const itemId = btn.closest('.cart-row').data('cart-id');
    const action = btn.data('action');
    $.post(APP_URL + '/ajax/cart_update.php', { cart_id: itemId, action })
      .done(function (res) {
        if (res.success) {
          if (res.removed) {
            btn.closest('.cart-row').slideUp(300, function () { $(this).remove(); updateCartTotals(res); });
          } else {
            btn.closest('.cart-row').find('.qty-value').text(res.quantity);
            btn.closest('.cart-row').find('.item-subtotal').text('$' + res.item_subtotal);
            updateCartTotals(res);
          }
          $('.cart-badge').text(res.cart_total_qty);
        }
      });
  });

  function updateCartTotals (res) {
    $('#cart-subtotal').text('$' + res.subtotal);
    $('#cart-shipping').text(res.shipping === 0 ? 'FREE' : '$' + res.shipping);
    $('#cart-total').text('$' + res.total);
  }

  // ---- AJAX Cart Remove ----
  $(document).on('click', '.btn-remove-cart', function () {
    const btn    = $(this);
    const itemId = btn.closest('.cart-row').data('cart-id');
    $.post(APP_URL + '/ajax/cart_remove.php', { cart_id: itemId })
      .done(function (res) {
        if (res.success) {
          btn.closest('.cart-row').slideUp(300, function () { $(this).remove(); updateCartTotals(res); });
          $('.cart-badge').text(res.cart_total_qty);
          if (res.cart_total_qty === 0) location.reload();
        }
      });
  });

  // ---- Search filter (product page) ----
  $('#search-input').on('keyup', function () {
    const q = $(this).val().toLowerCase();
    $('.product-card-wrap').each(function () {
      const name = $(this).find('.product-name').text().toLowerCase();
      $(this).toggle(name.includes(q));
    });
  });

  // ---- Category filter ----
  $(document).on('click', '.cat-filter-btn', function () {
    const cat = $(this).data('cat');
    $('.cat-filter-btn').removeClass('active');
    $(this).addClass('active');
    if (cat === 'all') {
      $('.product-card-wrap').show();
    } else {
      $('.product-card-wrap').each(function () {
        $(this).toggle($(this).data('cat') === cat);
      });
    }
  });

  // ---- Image preview on file input ----
  $(document).on('change', '.file-preview-input', function () {
    const file  = this.files[0];
    const target = $(this).data('preview');
    if (file && target) {
      const reader = new FileReader();
      reader.onload = e => $(target).attr('src', e.target.result).show();
      reader.readAsDataURL(file);
    }
  });

  // ---- Drag-and-drop upload zone ----
  $('.upload-zone').on('dragover', function (e) {
    e.preventDefault();
    $(this).addClass('drag-over');
  }).on('dragleave drop', function (e) {
    e.preventDefault();
    $(this).removeClass('drag-over');
    if (e.type === 'drop') {
      const input = $(this).find('input[type=file]')[0];
      if (input) {
        input.files = e.originalEvent.dataTransfer.files;
        $(input).trigger('change');
      }
    }
  });

  // ---- Admin sidebar toggle (mobile) ----
  $('#adminToggle').on('click', function () {
    $('.admin-sidebar').toggleClass('sidebar-open');
  });

  // ---- Confirm delete dialogs ----
  $(document).on('click', '.btn-confirm-delete', function (e) {
    if (!confirm('Are you sure you want to delete this? This action cannot be undone.')) {
      e.preventDefault();
    }
  });

  // ---- Form validation helper ----
  $('form.needs-validation').on('submit', function (e) {
    if (!this.checkValidity()) {
      e.preventDefault();
      e.stopPropagation();
    }
    $(this).addClass('was-validated');
  });

});
