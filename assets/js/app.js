/* Kedai Kopi — Kasir & Menu. Keranjang di sisi klien, hitung total
   dan kembalian, validasi sederhana. Harga akhir tetap dihitung ulang
   di server (kasir.php) — data di sini hanya tampilan. */
(function () {
  'use strict';

  function rupiah(angka) {
    return 'Rp ' + Math.round(angka).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  /* Validasi umum: input wajib tidak boleh kosong. */
  document.querySelectorAll('form[data-validasi]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var kosong = false;
      form.querySelectorAll('[required]').forEach(function (el) {
        if (!String(el.value || '').trim()) { kosong = true; }
      });
      if (kosong) {
        e.preventDefault();
        alert('Mohon lengkapi semua isian wajib.');
      }
    });
  });

  /* ---- Filter menu di layar kasir: pencarian + chip kategori ---- */
  var cari = document.getElementById('cari-produk');
  var chipBar = document.getElementById('chip-kategori');
  var kategoriAktif = '';
  function terapkanFilter() {
    var kata = cari ? cari.value.trim().toLowerCase() : '';
    document.querySelectorAll('#daftar-produk .kartu-kasir').forEach(function (kartu) {
      var cocokNama = !kata || (kartu.dataset.nama || '').indexOf(kata) !== -1;
      var cocokKategori = !kategoriAktif || (kartu.dataset.kategori || '') === kategoriAktif;
      kartu.style.display = cocokNama && cocokKategori ? '' : 'none';
    });
  }
  if (cari) {
    cari.addEventListener('input', terapkanFilter);
  }
  if (chipBar) {
    chipBar.querySelectorAll('.chip').forEach(function (chip) {
      chip.addEventListener('click', function () {
        chipBar.querySelectorAll('.chip').forEach(function (c) { c.classList.remove('aktif'); });
        chip.classList.add('aktif');
        kategoriAktif = chip.dataset.kategori || '';
        terapkanFilter();
      });
    });
  }

  /* ---- Keranjang POS (menu jual, bukan bahan baku) ---- */
  var produk = window.MENU_KASIR || null;
  var formBayar = document.getElementById('form-bayar');
  if (!produk || !formBayar) { return; }

  var perProduk = {};
  produk.forEach(function (p) { perProduk[p.id] = p; });
  var keranjang = {}; // id_menu -> jumlah

  var isiKeranjang = document.getElementById('isi-keranjang');
  var inputKeranjang = document.getElementById('input-keranjang');
  var totalHargaEl = document.getElementById('total-harga');
  var tunaiEl = document.getElementById('tunai');
  var kembalianEl = document.getElementById('kembalian');
  var tombolBayar = document.getElementById('tombol-bayar');
  var peringatanTunai = document.getElementById('peringatan-tunai');
  var blokTunai = document.getElementById('blok-tunai');

  function metodeBayar() {
    var dipilih = formBayar.querySelector('input[name="metode_bayar"]:checked');
    return dipilih ? dipilih.value : 'tunai';
  }

  function hitungTotal() {
    var total = 0;
    Object.keys(keranjang).forEach(function (id) {
      total += perProduk[id].harga * keranjang[id];
    });
    return total;
  }

  function renderKeranjang() {
    var ids = Object.keys(keranjang);
    isiKeranjang.innerHTML = '';
    inputKeranjang.innerHTML = '';
    if (!ids.length) {
      isiKeranjang.innerHTML = '<tr class="keranjang-kosong"><td colspan="4">Keranjang masih kosong.</td></tr>';
    }
    ids.forEach(function (id) {
      var p = perProduk[id];
      var jumlah = keranjang[id];
      var tr = document.createElement('tr');
      var tdNama = document.createElement('td');
      tdNama.textContent = p.nama;
      var tdJumlah = document.createElement('td');
      var btnKurang = document.createElement('button');
      btnKurang.type = 'button';
      btnKurang.className = 'tombol tombol-kecil tombol-sekunder';
      btnKurang.textContent = '−';
      btnKurang.setAttribute('aria-label', 'Kurangi ' + p.nama);
      btnKurang.addEventListener('click', function () {
        if (keranjang[id] > 1) {
          keranjang[id] -= 1;
        } else {
          delete keranjang[id];
        }
        renderKeranjang();
      });
      var inputJumlah = document.createElement('input');
      inputJumlah.type = 'number';
      inputJumlah.min = '1';
      inputJumlah.value = String(jumlah);
      inputJumlah.setAttribute('aria-label', 'Jumlah ' + p.nama);
      inputJumlah.addEventListener('change', function () {
        var nilai = parseInt(inputJumlah.value, 10);
        if (isNaN(nilai) || nilai < 1) { nilai = 1; }
        keranjang[id] = nilai;
        renderKeranjang();
      });
      var btnTambah = document.createElement('button');
      btnTambah.type = 'button';
      btnTambah.className = 'tombol tombol-kecil tombol-sekunder';
      btnTambah.textContent = '+';
      btnTambah.setAttribute('aria-label', 'Tambah ' + p.nama);
      btnTambah.addEventListener('click', function () {
        keranjang[id] += 1;
        renderKeranjang();
      });
      tdJumlah.appendChild(btnKurang);
      tdJumlah.appendChild(inputJumlah);
      tdJumlah.appendChild(btnTambah);
      var tdSubtotal = document.createElement('td');
      tdSubtotal.textContent = rupiah(p.harga * jumlah);
      var tdHapus = document.createElement('td');
      var btnHapus = document.createElement('button');
      btnHapus.type = 'button';
      btnHapus.className = 'tombol tombol-kecil tombol-sekunder';
      btnHapus.textContent = 'Hapus';
      btnHapus.addEventListener('click', function () {
        delete keranjang[id];
        renderKeranjang();
      });
      tdHapus.appendChild(btnHapus);
      tr.appendChild(tdNama);
      tr.appendChild(tdJumlah);
      tr.appendChild(tdSubtotal);
      tr.appendChild(tdHapus);
      isiKeranjang.appendChild(tr);

      [['id_menu', id], ['jumlah', jumlah]].forEach(function (pasangan) {
        var hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = pasangan[0] + '[]';
        hidden.value = String(pasangan[1]);
        inputKeranjang.appendChild(hidden);
      });
    });

    var total = hitungTotal();
    totalHargaEl.textContent = rupiah(total);
    perbaruiKembalian();
  }

  function perbaruiKembalian() {
    var total = hitungTotal();
    var kosong = Object.keys(keranjang).length === 0;
    if (metodeBayar() === 'qris') {
      kembalianEl.textContent = rupiah(0);
      peringatanTunai.hidden = true;
      tombolBayar.disabled = kosong || total <= 0;
      return;
    }
    var tunai = parseFloat(tunaiEl.value || '0') || 0;
    var kembalian = tunai - total;
    kembalianEl.textContent = rupiah(Math.max(kembalian, 0));
    var cukup = !kosong && tunai >= total && total > 0;
    tombolBayar.disabled = !cukup;
    peringatanTunai.hidden = kosong || tunai >= total;
  }

  formBayar.querySelectorAll('input[name="metode_bayar"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      var qris = metodeBayar() === 'qris';
      if (blokTunai) { blokTunai.style.display = qris ? 'none' : ''; }
      if (tunaiEl) { tunaiEl.disabled = qris; }
      perbaruiKembalian();
    });
  });

  document.querySelectorAll('.tambah-ke-keranjang').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = btn.dataset.id;
      var p = perProduk[id];
      if (!p) { return; }
      keranjang[id] = (keranjang[id] || 0) + 1;
      renderKeranjang();
    });
  });

  document.getElementById('tombol-bersihkan').addEventListener('click', function () {
    keranjang = {};
    renderKeranjang();
  });
  tunaiEl.addEventListener('input', perbaruiKembalian);
  formBayar.addEventListener('submit', function (e) {
    if (Object.keys(keranjang).length === 0) {
      e.preventDefault();
      alert('Keranjang masih kosong.');
      return;
    }
    if (metodeBayar() === 'tunai') {
      var total = hitungTotal();
      var tunai = parseFloat(tunaiEl.value || '0') || 0;
      if (tunai < total) {
        e.preventDefault();
        alert('Uang tunai kurang dari total ' + rupiah(total) + '.');
      }
    }
  });

  renderKeranjang();
})();
