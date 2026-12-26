
$(document).ready(function() {
    function formatRupiah(angka) {
        let num = parseFloat(angka) || 0;
        let prefix = num < 0 ? '-Rp ' : 'Rp ';
        return prefix + Math.abs(Math.round(num)).toLocaleString('id-ID');
    }

    // 1. Hitung ulang Total Aset, Total Pasiva, dan Status Balance secara real-time
    function hitungKalkulasiNeraca() {
        let kasTunai       = parseFloat($('#kas_tunai').val()) || 0;
        let kasBank        = parseFloat($('#kas_bank').val()) || 0;
        let kasMarketplace = parseFloat($('#kas_marketplace').val()) || 0;
        let subtotalKas    = kasTunai + kasBank + kasMarketplace;

        let piutang        = parseFloat($('#piutang_usaha').val()) || 0;
        let persediaan     = parseFloat($('#persediaan_barang').val()) || 0;
        let persediaanRma  = parseFloat($('#persediaan_rma').val()) || 0;
        let biayaDimuka    = parseFloat($('#biaya_dibayar_dimuka').val()) || 0;
        let asetTetap      = parseFloat($('#aset_tetap').val()) || 0;
        let akumPenyusutan = parseFloat($('#akumulasi_penyusutan').val()) || 0;

        let totalAset = (subtotalKas + piutang + persediaan + persediaanRma + biayaDimuka) + (asetTetap - akumPenyusutan);

        let utangUsaha     = parseFloat($('#utang_usaha').val()) || 0;
        let utangPajak     = parseFloat($('#utang_pajak').val()) || 0;
        let utangBiayaOps  = parseFloat($('#utang_biaya_operasional').val()) || 0;
        let utangPemegangSaham = parseFloat($('#utang_pemegang_saham').val()) || 0;
        let modalDisetor   = parseFloat($('#modal_disetor').val()) || 0;
        let labaDitahan    = parseFloat($('#laba_ditahan').val()) || 0;
        let labaBerjalan   = parseFloat($('#laba_tahun_berjalan').val()) || 0;
        let dividenInterim = parseFloat($('#dividen_interim').val()) || 0;

        let totalPasiva = (utangUsaha + utangPajak + utangBiayaOps + utangPemegangSaham)
            + (modalDisetor + labaDitahan + labaBerjalan - dividenInterim);
        let selisih     = Math.round(totalAset - totalPasiva);

        $('#subtotal_kas').text(formatRupiah(subtotalKas));
        $('#label_total_aset').text(formatRupiah(totalAset));
        $('#label_total_pasiva').text(formatRupiah(totalPasiva));

        let $badge = $('#badge_balance');
        if (selisih === 0) {
            $badge.removeClass('badge-danger badge-warning').addClass('badge-success')
                  .html('<i class="fa fa-check-circle mr-1"></i> SEIMBANG (BALANCE)');
        } else {
            $badge.removeClass('badge-success badge-warning').addClass('badge-danger')
                  .html('<i class="fa fa-exclamation-triangle mr-1"></i> SELISIH: ' + formatRupiah(selisih));
        }
    }

    // Trigger hitung setiap ada perubahan angka pada input form
    $(document).on('input change', '#form_neraca input[type="number"]', function() {
        hitungKalkulasiNeraca();
    });

    // 2. Fungsi menarik data otomatis dari database berdasarkan tanggal cut-off
    function muatDataPeriode(tanggalCutoff, refreshAuto = false) {
        $.ajax({
            url: '/neraca/preview_otomatis',
            type: 'POST',
            data: { tanggal_cutoff: tanggalCutoff },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    // Perbarui box informasi referensi
                    $('#info_saldo_kas').text(formatRupiah(res.auto.referensi_saldo_kas));
                    $('#info_laba_jual').text(formatRupiah(res.auto.laba_penjualan));
                    $('#info_beban_ops').text(formatRupiah(res.auto.beban_operasional));

                    if (res.existing) {
                        // Jika tanggal ini sudah pernah disimpan, tampilkan data tersimpannya
                        let d = res.existing;
                        $('#id_neraca').val(d.id_neraca);
                        $('#periode_label').val(d.periode_label);
                        $('#kas_tunai').val(d.kas_tunai);
                        $('#kas_bank').val(d.kas_bank);
                        $('#kas_marketplace').val(d.kas_marketplace);
                        $('#piutang_usaha').val(d.piutang_usaha);
                        $('#persediaan_barang').val(d.persediaan_barang);
                        $('#persediaan_rma').val(d.persediaan_rma);
                        $('#biaya_dibayar_dimuka').val(d.biaya_dibayar_dimuka);
                        $('#aset_tetap').val(d.aset_tetap);
                        $('#akumulasi_penyusutan').val(d.akumulasi_penyusutan);
                        $('#utang_usaha').val(d.utang_usaha);
                        $('#utang_pajak').val(d.utang_pajak);
                        $('#utang_biaya_operasional').val(d.utang_biaya_operasional);
                        $('#utang_pemegang_saham').val(d.utang_pemegang_saham || 0);
                        $('#modal_disetor').val(d.modal_disetor);
                        $('#laba_ditahan').val(d.laba_ditahan);
                        $('#laba_tahun_berjalan').val(d.laba_tahun_berjalan);
                        $('#dividen_interim').val(d.dividen_interim || 0);
                        $('#catatan').val(d.catatan);

                        let isLocked = (d.status_laporan === 'Terkunci');
                        $('#form_neraca input, #form_neraca textarea').prop('readonly', isLocked);
                        $('#btn_simpan_draft, #btn_kunci_neraca').prop('disabled', isLocked);

                        if (refreshAuto && !isLocked) {
                            $('#piutang_usaha').val(res.auto.piutang_usaha);
                            $('#persediaan_barang').val(res.auto.persediaan_barang);$('#aset_tetap').val(res.auto.aset_tetap);$('#akumulasi_penyusutan').val(res.auto.akumulasi_penyusutan);
                            $('#persediaan_rma').val(res.auto.persediaan_rma);
                            $('#utang_usaha').val(res.auto.utang_usaha);
                            $('#utang_pemegang_saham').val(res.auto.utang_pemegang_saham);
                            $('#modal_disetor').val(res.auto.modal_disetor);
                            $('#laba_ditahan').val(res.auto.laba_ditahan);
                            $('#laba_tahun_berjalan').val(res.auto.laba_tahun_berjalan);
                            $('#dividen_interim').val(res.auto.dividen_interim);
                        } else if (refreshAuto && isLocked) {
                            alert('Laporan sudah terkunci. Data otomatis tidak dapat diperbarui.');
                        }
                    } else {
                        // Jika periode baru, isi otomatis dari hasil kalkulasi database
                        $('#id_neraca').val('');
                        $('#form_neraca input, #form_neraca textarea').prop('readonly', false);
                        $('#btn_simpan_draft, #btn_kunci_neraca').prop('disabled', false);
                        $('#utang_pemegang_saham').val(res.auto.utang_pemegang_saham);

                        $('#piutang_usaha').val(res.auto.piutang_usaha);
                        $('#persediaan_barang').val(res.auto.persediaan_barang);$('#aset_tetap').val(res.auto.aset_tetap);$('#akumulasi_penyusutan').val(res.auto.akumulasi_penyusutan);
                        $('#persediaan_rma').val(res.auto.persediaan_rma);
                        $('#utang_usaha').val(res.auto.utang_usaha);
                        $('#modal_disetor').val(res.auto.modal_disetor);
                        $('#laba_ditahan').val(res.auto.laba_ditahan);
                        $('#laba_tahun_berjalan').val(res.auto.laba_tahun_berjalan);
                        $('#dividen_interim').val(res.auto.dividen_interim);
                    }

                    hitungKalkulasiNeraca();
                }
            }
        });
    }

    $('#btn_tarik_data').on('click', function() {
        muatDataPeriode($('#tanggal_cutoff').val(), true);
    });

    // 3. Inisialisasi DataTables Riwayat Laporan Neraca (Hermawan)
    let tableNeraca = $('#tbl-neraca').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        order: [[1, 'desc']],
        ajax: {
            url: '/neraca/viewdata_neraca',
            type: 'POST'
        },
        columns: [
            { data: 'periode_label' },
            { data: 'tanggal_cutoff' },
            {
                data: 'total_aset',
                className: 'text-right font-weight-bold',
                render: function(data) { return formatRupiah(data); }
            },
            {
                data: 'total_liabilitas_ekuitas',
                className: 'text-right font-weight-bold',
                render: function(data) { return formatRupiah(data); }
            },
            {
                data: 'status_laporan',
                className: 'text-center',
                render: function(data) {
                    return data === 'Terkunci'
                        ? '<span class="badge badge-success"><i class="fa fa-lock mr-1"></i> Terkunci</span>'
                        : '<span class="badge badge-warning">Draft</span>';
                }
            },
            {
                data: 'action',
                orderable: false,
                searchable: false,
                className: 'text-center text-nowrap'
            }
        ]
    });

    // 4. Fungsi Simpan Draft & Kunci Laporan
    function prosesSimpanNeraca(statusTarget) {
        $('#status_laporan').val(statusTarget);
        let formData = $('#form_neraca').serializeArray();
        formData.push({ name: 'periode_label', value: $('#periode_label').val() });
        formData.push({ name: 'tanggal_cutoff', value: $('#tanggal_cutoff').val() });

        $.ajax({
            url: '/neraca/simpan',
            type: 'POST',
            data: $.param(formData),
            dataType: 'json',
            success: function(res) {
                alert(res.message);
                if (res.status === 'success') {
                    $('#id_neraca').val(res.id_neraca);
                    tableNeraca.ajax.reload(null, false);
                    if (statusTarget === 'Terkunci') {
                        muatDataPeriode($('#tanggal_cutoff').val());
                    }
                }
            },
            error: function(xhr) {
                alert((xhr.responseJSON || {}).message || 'Gagal menyimpan laporan neraca.');
            }
        });
    }

    $('#btn_simpan_draft').on('click', function() {
        prosesSimpanNeraca('Draft');
    });

    $('#btn_kunci_neraca').on('click', function() {
        if (confirm('Kunci laporan neraca ini? Laporan yang sudah dikunci tidak dapat diubah lagi dan siap dicetak untuk pelaporan AHU Online.')) {
            prosesSimpanNeraca('Terkunci');
        }
    });

    // 5. Muat arsip dari tabel ke form atas
    $(document).on('click', '.btn-muat-neraca', function() {
        let tgl = $(this).data('tanggal');
        $('#tanggal_cutoff').val(tgl);
        muatDataPeriode(tgl);
        $('html, body').animate({ scrollTop: 0 }, 300);
    });

    // 6. Hapus Draft Neraca
    $(document).on('click', '.btn-hapus-neraca', function() {
        let id    = $(this).data('id');
        let label = $(this).data('label');

        if (confirm('Hapus draft laporan "' + label + '"?')) {
            $.ajax({
                url: '/neraca/hapus',
                type: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        tableNeraca.ajax.reload(null, false);
                    } else {
                        alert(res.message);
                    }
                }
            });
        }
    });

    // Kalkulasi awal saat halaman dibuka
    hitungKalkulasiNeraca();
});