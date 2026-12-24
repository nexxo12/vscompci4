$(document).ready(function() {
        $('#nama_barang').select2({
            theme: 'bootstrap4',
        });

    $.ajax({
    url: '/Transaksi/getBarangPenjualan',
    type: 'GET',    
    dataType: 'json',
    headers: {
        "X-Requested-With": "XMLHttpRequest"
    },
        success: function(result) {
            // console.log(result);
            var select = $("#nama_barang");
            select.empty();
            select.append('<option value="">-- Pilih Barang --</option>');
            $.each(result, function(index, item) {
                select.append('<option value="' + item.ID_BARANG + '">' + item.NAMA_BARANG + '</option>');
            });
        },
        error: function(xhr, ajaxOptions, thrownError) {
            alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
        }
    });
});

$(document).ready(function() {
    const STORAGE_KEY = 'vsk_proforma_cart';
    let cartProforma = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');

    function formatRupiah(angka) {
        return 'Rp ' + (parseFloat(angka) || 0).toLocaleString('id-ID');
    }

    function simpanDanRenderCart() {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(cartProforma));

        let $tbody = $('#tbody_cart_proforma');
        $tbody.empty();

        if (cartProforma.length === 0) {
            $('#area_cart_proforma').hide();
            return;
        }

        $('#area_cart_proforma').show();
        let grandTotal = 0;

        cartProforma.forEach((item, index) => {
            let subtotal = item.qty * item.harga;
            grandTotal += subtotal;

            $tbody.append(`
                <tr>
                    <td class="text-center">${index + 1}</td>
                    <td>${item.nama_barang}</td>
                    <td class="text-center">${item.qty}</td>
                    <td class="text-right">${formatRupiah(item.harga)}</td>
                    <td class="text-right font-weight-bold">${formatRupiah(subtotal)}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-danger btn-sm btn-hapus-item" data-index="${index}" title="Hapus item">
                            <i class="fa fa-times"></i>
                        </button>
                    </td>
                </tr>
            `);
        });

        let dp = parseFloat($('#dp').val()) || 0;
        let sisa = Math.max(0, grandTotal - dp);

        $('#label_grand_total').text(formatRupiah(grandTotal));
        $('#label_dp').text(formatRupiah(dp));
        $('#label_sisa_bayar').text(formatRupiah(sisa));
    }

    // 1. Saat tombol Add Cart (submit form) diklik
    $('#form_proforma').on('submit', function(e) {
        e.preventDefault();

        let idBarang   = $('#nama_barang').val();
        let namaBarang = $('#nama_barang option:selected').text().trim();
        let qty        = parseInt($('#qty').val(), 10) || 0;
        let harga      = parseFloat($('#harga').val()) || 0;

        if (!idBarang || !namaBarang || qty <= 0) {
            alert('Nama barang dan Qty wajib diisi dengan benar.');
            return;
        }

        $.ajax({
            url: '/Transaksi/cekBarangPenjualan',
            type: 'GET',
            dataType: 'json',
            headers: {
                "X-Requested-With": "XMLHttpRequest"
            },
            data: { id: idBarang },
            success: function(response) {
                cartProforma.push({
                    id_barang: response.barang.ID_BARANG,
                    nama_barang: response.barang.NAMA_BARANG,
                    qty: qty,
                    harga: harga
                });

                $('#nama_barang').val('').focus();
                $('#qty').val(1);
                $('#harga').val(0);
                simpanDanRenderCart();
            },
            error: function(xhr, ajaxOptions, thrownError) {
                const message = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : xhr.status + "\n" + xhr.responseText + "\n" + thrownError;
                alert(message);
            }
        });
    });

    // 2. Hapus satu baris item dari keranjang
    $(document).on('click', '.btn-hapus-item', function() {
        let index = $(this).data('index');
        cartProforma.splice(index, 1);
        simpanDanRenderCart();
    });

    // 3. Kosongkan seluruh daftar
    $('#btn_reset_cart').on('click', function() {
        cartProforma = [];
        simpanDanRenderCart();
    });

    // 4. Hitung ulang Sisa Pembayaran secara langsung jika kolom DP diubah
    $('#dp').on('input change', function() {
        simpanDanRenderCart();
    });

    // 5. Gabungkan Info Customer + Array Barang saat tombol Cetak Proforma diklik
    $('#form_cetak_proforma').on('submit', function() {
        let payload = {
            tanggal : $('#tanggal').val(),
            invoice : $('#invoice').val(),
            nama    : $('#nama').val(),
            alamat  : $('#alamat').val(),
            note    : $('#note').val(),
            dp      : parseFloat($('#dp').val()) || 0,
            items   : cartProforma
        };
        $('#data_proforma_json').val(JSON.stringify(payload));
    });

    // Render awal saat halaman dibuka (jika masih ada sisa draft di localStorage)
    simpanDanRenderCart();

    // Fungsi membersihkan localStorage Proforma & mengosongkan form untuk transaksi baru
    function resetTransaksiProforma() {
        cartProforma = [];
        localStorage.removeItem(STORAGE_KEY);

        Object.keys(localStorage).forEach(function(key) {
            if (key.toLowerCase().includes('proforma')) {
                localStorage.removeItem(key);
            }
        });

        $('#form_proforma')[0].reset();
        $('#idbarang').val('').trigger('change');
        $('#qty').val(1);
        $('#harga').val(0);
        $('#dp').val(0);

        simpanDanRenderCart();
    }

    // 6. Tombol manual "Selesai / Reset Baru" di halaman Proforma
    $('#btn_selesai_proforma').on('click', function() {
        if (confirm('Selesaikan proforma ini dan bersihkan semua data inputan?')) {
            resetTransaksiProforma();
        }
    });

    // 7. Sinkronisasi otomatis: begitu tab Print Proforma ditutup / diklik "Selesai & Tutup",
    //    tabel keranjang dan form di tab utama ini langsung ikut bersih otomatis
    window.addEventListener('storage', function(e) {
        if (e.key === STORAGE_KEY && e.newValue === null) {
            cartProforma = [];
            $('#form_proforma')[0].reset();
            $('#idbarang').val('').trigger('change');
            $('#qty').val(1);
            $('#harga').val(0);
            $('#dp').val(0);
            simpanDanRenderCart();
        }
    });
});

