(function () {
  'use strict';

  function formatRupiah(nilai) {
    return (
      'Rp ' +
      new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.round(nilai || 0))
    );
  }

  function parseJumlah(value) {
    var n = parseFloat(String(value == null ? '' : value).replace(',', '.'));
    return isFinite(n) && n > 0 ? n : 0;
  }

  function serviceInfo(select) {
    var opt = select && select.options[select.selectedIndex];
    if (!opt || !opt.value) {
      return null;
    }
    return {
      harga: Number(opt.getAttribute('data-harga') || 0),
      satuan: opt.getAttribute('data-satuan') || 'kg',
      jenis: opt.getAttribute('data-jenis') || 'Kiloan',
    };
  }

  function applyUnit(qtyInput, unitEl, info) {
    if (!qtyInput || !unitEl) {
      return;
    }
    if (info) {
      unitEl.textContent = info.satuan;
      var isSatuan = info.jenis === 'Satuan';
      qtyInput.min = isSatuan ? '1' : '0.01';
      qtyInput.step = isSatuan ? '1' : '0.01';
      qtyInput.placeholder = isSatuan ? 'Jumlah (' + info.satuan + ')' : 'Kilo (kg)';
    } else {
      unitEl.textContent = 'kg';
      qtyInput.min = '0.01';
      qtyInput.step = '0.01';
      qtyInput.placeholder = 'Kilo';
    }
  }

  function loadLayananByKota() {
    var el = document.getElementById('layanan-kota-data');
    if (!el) {
      return {};
    }
    try {
      return JSON.parse(el.textContent || '{}') || {};
    } catch (e) {
      return {};
    }
  }

  function fillServiceSelect(select, kota, layananByKota) {
    var previous = select.value;
    select.innerHTML = '';

    var placeholder = document.createElement('option');
    placeholder.value = '';
    select.appendChild(placeholder);

    if (!kota) {
      placeholder.textContent = '-- Pilih outlet dulu --';
      select.value = '';
      select.disabled = true;
      return;
    }

    placeholder.textContent = '-- Pilih item pesanan --';
    select.disabled = false;

    var daftar = layananByKota[kota] || [];
    daftar.forEach(function (item) {
      var opt = document.createElement('option');
      opt.value = String(item.id);
      opt.textContent = item.nama_layanan + ' (' + formatRupiah(item.harga) + '/' + item.satuan + ')';
      opt.setAttribute('data-harga', String(item.harga));
      opt.setAttribute('data-satuan', item.satuan);
      opt.setAttribute('data-jenis', item.jenis);
      select.appendChild(opt);
    });

    // Pertahankan pilihan sebelumnya hanya jika masih tersedia di kota outlet ini.
    var cocok = previous
      ? Array.prototype.some.call(select.options, function (opt) {
          return opt.value === previous;
        })
      : false;
    select.value = cocok ? previous : '';
  }

  function initCreateForm() {
    var container = document.getElementById('order-items');
    var template = document.getElementById('order-item-template');
    var addBtn = document.getElementById('add-order-item');
    var totalEl = document.getElementById('order-total');
    var outletSelect = document.getElementById('id_outlet');
    var outletInfo = document.getElementById('outlet-kota-info');
    if (!container || !template || !addBtn) {
      return;
    }

    var layananByKota = loadLayananByKota();
    var nextIndex = container.querySelectorAll('[data-order-item-row]').length;

    function outletKota() {
      if (!outletSelect) {
        return '';
      }
      var opt = outletSelect.options[outletSelect.selectedIndex];
      return opt && opt.value ? opt.getAttribute('data-kota') || '' : '';
    }

    function updateRow(row) {
      var select = row.querySelector('.order-service-select');
      var qty = row.querySelector('.order-qty');
      var unit = row.querySelector('[data-unit]');
      var priceInfo = row.querySelector('[data-unit-price]');
      var subtotalEl = row.querySelector('[data-row-subtotal]');

      var info = select ? serviceInfo(select) : null;
      applyUnit(qty, unit, info);

      if (priceInfo) {
        priceInfo.textContent = info
          ? 'Harga layanan: ' + formatRupiah(info.harga) + '/' + info.satuan
          : '';
      }

      var subtotal = info ? Math.round(info.harga * parseJumlah(qty ? qty.value : '')) : 0;
      if (subtotalEl) {
        subtotalEl.textContent = formatRupiah(subtotal);
      }
      return subtotal;
    }

    function updateAll() {
      var rows = container.querySelectorAll('[data-order-item-row]');
      var total = 0;
      rows.forEach(function (row, index) {
        total += updateRow(row);

        // Baris pertama wajib diisi; baris tambahan opsional, tetapi jika salah satu
        // kolomnya diisi maka layanan dan jumlahnya sama-sama wajib diisi.
        var select = row.querySelector('.order-service-select');
        var qty = row.querySelector('.order-qty');
        var terisi =
          (select && select.value !== '') || (qty && qty.value.trim() !== '');
        var wajib = index === 0 || terisi;
        if (select) {
          select.required = wajib;
        }
        if (qty) {
          qty.required = wajib;
        }
      });
      if (totalEl) {
        totalEl.textContent = formatRupiah(total);
      }

      var many = rows.length > 1;
      rows.forEach(function (row) {
        var btn = row.querySelector('[data-remove-row]');
        if (btn) {
          btn.disabled = !many;
          btn.title = many ? 'Hapus item pesanan' : 'Minimal satu item pesanan';
        }
      });
    }

    function syncRowsWithOutlet() {
      var kota = outletKota();

      if (outletInfo) {
        outletInfo.textContent = kota
          ? 'Kota outlet: ' + kota + '. Hanya layanan ' + kota + ' yang ditampilkan.'
          : 'Pilih outlet untuk menampilkan layanan sesuai kotanya.';
      }

      container.querySelectorAll('[data-order-item-row]').forEach(function (row) {
        var select = row.querySelector('.order-service-select');
        var qty = row.querySelector('.order-qty');
        if (!select) {
          return;
        }
        var sebelumnya = select.value;
        fillServiceSelect(select, kota, layananByKota);
        if (qty) {
          qty.disabled = !kota;
        }

        // Layanan lama tidak tersedia di kota outlet baru: kosongkan jumlahnya.
        if (sebelumnya && select.value !== sebelumnya) {
          if (qty) {
            qty.value = '';
          }
        }
      });

      updateAll();
    }

    if (outletSelect) {
      outletSelect.addEventListener('change', syncRowsWithOutlet);
    }

    container.addEventListener('change', function (e) {
      if (e.target.classList.contains('order-service-select')) {
        updateAll();
      }
    });

    container.addEventListener('input', function (e) {
      if (e.target.classList.contains('order-qty')) {
        updateAll();
      }
    });

    container.addEventListener('click', function (e) {
      var removeBtn = e.target.closest('[data-remove-row]');
      if (!removeBtn) {
        return;
      }
      var row = removeBtn.closest('[data-order-item-row]');
      if (!row || container.querySelectorAll('[data-order-item-row]').length <= 1) {
        return;
      }
      row.remove();
      updateAll();
    });

    addBtn.addEventListener('click', function () {
      var html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
      var wrapper = document.createElement('div');
      wrapper.innerHTML = html.trim();
      var row = wrapper.firstElementChild;
      if (!row) {
        return;
      }
      container.appendChild(row);

      var select = row.querySelector('.order-service-select');
      var qty = row.querySelector('.order-qty');
      if (select) {
        fillServiceSelect(select, outletKota(), layananByKota);
      }
      if (qty) {
        qty.disabled = !outletKota();
      }
      updateAll();
      if (select && !select.disabled) {
        select.focus();
      }
    });

    syncRowsWithOutlet();
  }

  function initAddForms() {
    var forms = document.querySelectorAll('.order-add-form');
    forms.forEach(function (form) {
      var select = form.querySelector('.order-add-service');
      var qty = form.querySelector('.order-add-qty');
      var unit = form.querySelector('[data-add-unit]');
      var subtotalEl = form.querySelector('[data-add-subtotal]');

      function update() {
        var info = select ? serviceInfo(select) : null;
        applyUnit(qty, unit, info);
        var subtotal = info ? Math.round(info.harga * parseJumlah(qty ? qty.value : '')) : 0;
        if (subtotalEl) {
          subtotalEl.textContent = formatRupiah(subtotal);
        }
      }

      if (select) {
        select.addEventListener('change', update);
      }
      if (qty) {
        qty.addEventListener('input', update);
      }
      update();
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initCreateForm();
    initAddForms();
  });
})();
