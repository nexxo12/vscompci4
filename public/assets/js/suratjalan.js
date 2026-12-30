$(document).ready(function() {
    generateNoSuratJalanService();
    show_barang_suratjalan_service();
});

var suratJalanPengirimanItems = [];
var invoiceSuratJalanTable = null;
var daftarSuratJalanPengirimanTable = null;

function escapeSuratJalanHtml(value) {
    return $('<div>')
        .text(value === null || value === undefined ? '' : value)
        .html()
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function isInvoiceAdded(invoiceId) {
    return suratJalanPengirimanItems.some(function(item) {
        return item.invoice_id === String(invoiceId);
    });
}

function updateInvoiceAddButtons() {
    if (!invoiceSuratJalanTable) {
        return;
    }

    invoiceSuratJalanTable.rows({ page: 'current' }).every(function() {
        var item = this.data();
        var button = $(this.node()).find('.btn-add-invoice-suratjalan');
        var added = isInvoiceAdded(item.INV_PENJUALAN);
        button.prop('disabled', added).text(added ? 'Ditambahkan' : 'Add');
    });
}

function renderSuratJalanItems() {
    var rows = '';
    if (suratJalanPengirimanItems.length === 0) {
        $('#tbl-body-item-suratjalan-pengiriman').html(
            '<tr><td colspan="5" class="text-center text-muted">Belum ada barang ditambahkan.</td></tr>'
        );
        return;
    }

    suratJalanPengirimanItems.forEach(function(item, index) {
        rows += '<tr>' +
            '<td>' + escapeSuratJalanHtml(item.invoice_id || '-') + '</td>' +
            '<td>' + escapeSuratJalanHtml(item.barang) + '</td>' +
            '<td>' + escapeSuratJalanHtml(item.qty) + '</td>' +
            '<td>' + (item.invoice_id ? 'Invoice' : 'Manual') + '</td>' +
            '<td><button type="button" class="btn btn-danger btn-sm btn-remove-item-suratjalan" data-index="' + index + '">Hapus</button></td>' +
            '</tr>';
    });
    $('#tbl-body-item-suratjalan-pengiriman').html(rows);
}

function addInvoiceItemsToSuratJalan(invoiceId, invoiceItems) {
    invoiceId = String(invoiceId);
    if (isInvoiceAdded(invoiceId)) {
        return false;
    }
    if (!Array.isArray(invoiceItems) || invoiceItems.length === 0) {
        Swal.fire('Tidak dapat ditambahkan', 'Barang pada transaksi ini tidak ditemukan.', 'warning');
        return false;
    }
    if (invoiceItems.some(function(item) {
        var quantity = Number(item.JUMLAH_BELI);
        return !item.ID_PENJUALAN || !item.NAMA_BARANG || !Number.isInteger(quantity) || quantity < 1;
    })) {
        Swal.fire('Tidak dapat ditambahkan', 'Data barang atau jumlah pada invoice tidak valid.', 'warning');
        return false;
    }

    invoiceItems.forEach(function(item) {
        suratJalanPengirimanItems.push({
            invoice_id: String(item.INV_PENJUALAN || invoiceId),
            penjualan_id: String(item.ID_PENJUALAN),
            barang: item.NAMA_BARANG,
            qty: Number(item.JUMLAH_BELI) || 0
        });
    });
    renderSuratJalanItems();
    $('#wrap-item-suratjalan-pengiriman').show();
    updateInvoiceAddButtons();
    return true;
}

function showInvoiceSuratJalanDetail(items) {
    var rows = '';

    items.forEach(function(item) {
        rows += '<tr>' +
            '<td>' + escapeSuratJalanHtml(item.INV_PENJUALAN || '-') + '</td>' +
            '<td>' + escapeSuratJalanHtml(item.NAMA_BARANG || '-') + '</td>' +
            '<td>' + escapeSuratJalanHtml(item.JUMLAH_BELI || '-') + '</td>' +
            '</tr>';
    });

    $('#detail-invoice-suratjalan').html(rows);
    $('#ModalViewInvoiceSuratJalan').one('hidden.bs.modal', function() {
        $('#ModalInvoiceSuratJalan').modal('show');
    });
    $('#ModalInvoiceSuratJalan').one('hidden.bs.modal', function() {
        $('#ModalViewInvoiceSuratJalan').modal('show');
    }).modal('hide');
}

$("#btn-suratjalan-service").click(function(event) {
        event.preventDefault();
        $("#ModalSuratJalan").modal("show");
        if ($.fn.DataTable.isDataTable('#tbl-daftar-suratjalan')) {
            $('#tbl-daftar-suratjalan').DataTable().destroy(); // Hapus instance DataTable sebelumnya
        }
        $('#tbl-daftar-suratjalan').DataTable({
            autoWidth: true,
            processing: true,
            serverSide: true,
            ajax: {
                url: '/Transaksi/view_daftar_suratjalan',
                type: 'GET',
                data: function(data) {
                    data.surat_type = 'Service';
                }
            },
            columnDefs: [
                {
                    render: function(data, type, row) {
                        return row.edit + ' ' + row.print + ' ' + row.delete; // Gabungkan tombol edit dan delete
                    },
                    targets: 7 // Target kolom indeks
                },
            
            ],
            columns: [{
                    data: 'SURAT_NOMOR',
                },
                {
                    data: 'SURAT_TANGGAL'
                },
                {
                    data: 'SURAT_KEPADA'
                },
                {
                    data: 'SURAT_BARANG'
                },
                {
                    data: 'SURAT_KERUSAKAN'
                },
                {
                    data: 'SURAT_STATUS',
                    render: function(data, type, row) {
                            var badgeStyle = 'display:inline-block; min-width:110px; font-size:0.95rem; padding:0.45rem 0.7rem; text-align:center;';
                            if (data === 'Proses') {
                                return '<span class="badge bg-warning text-dark" style="' + badgeStyle + '">Proses</span>';
                            } else if (data === 'Selesai') {
                                return '<span class="badge bg-success" style="' + badgeStyle + '">Selesai</span>';
                            } else if (data === 'Potong Nota') {
                                return '<span class="badge bg-info" style="' + badgeStyle + '">Potong Nota</span>';
                            } else if (data === 'Reject') {
                                return '<span class="badge bg-danger" style="' + badgeStyle + '">Reject</span>';
                            } else {
                                return '<span class="badge bg-secondary" style="' + badgeStyle + '">Unknown</span>';
                            }
                    }
                },
                {
                    data: 'SURAT_TGL_TERIMA'
                },
                {
                    data: 'edit', orderable: false
                },

            ]
        });
});

$('#btn-export-suratjalan-proses').on('click', function() {
    var button = $(this);
    if (!$.fn.DataTable || !$.fn.dataTable.ext.buttons || !$.fn.dataTable.ext.buttons.excelHtml5 ||
        !$.fn.dataTable.ext.buttons.excelHtml5.available() || !window.JSZip) {
        alert('Export Excel tidak tersedia. Muat ulang halaman dan coba lagi.');
        return;
    }

    button.prop('disabled', true);
    $.ajax({
        url: '/transaksi/suratjalan/export-service-proses',
        type: 'GET',
        dataType: 'json',
        success: function(rows) {
            if (!Array.isArray(rows)) {
                alert('Data export surat jalan tidak valid.');
                return;
            }
            if (rows.length === 0) {
                alert('Tidak ada surat jalan service berstatus Proses untuk diexport.');
                return;
            }

            var table = $('<table><thead><tr><th>No. Surat</th><th>Tanggal</th><th>Kepada</th><th>Barang</th><th>Kerusakan</th><th>Status</th><th>Tanggal Terima</th></tr></thead></table>');
            var container = $('<div hidden></div>').append(table).appendTo('body');
            var exportTable;
            try {
                exportTable = table.DataTable({
                    data: rows,
                    dom: 'B',
                    columns: [
                        { data: 'SURAT_NOMOR', defaultContent: '' },
                        { data: 'SURAT_TANGGAL', defaultContent: '' },
                        { data: 'SURAT_KEPADA', defaultContent: '' },
                        { data: 'SURAT_BARANG', defaultContent: '' },
                        { data: 'SURAT_KERUSAKAN', defaultContent: '' },
                        { data: 'SURAT_STATUS', defaultContent: '' },
                        { data: 'SURAT_TGL_TERIMA', defaultContent: '' }
                    ],
                    columnDefs: [{ targets: '_all', render: $.fn.dataTable.render.text() }],
                    buttons: [{
                        extend: 'excelHtml5',
                        title: 'Daftar Surat Jalan Service Proses',
                        filename: 'surat-jalan-service-proses'
                    }]
                });
                exportTable.button(0).trigger();
            } catch (error) {
                console.error('Gagal membuat export Excel surat jalan:', error);
                alert('Gagal membuat export Excel surat jalan.');
            } finally {
                if (exportTable) {
                    exportTable.destroy();
                }
                container.remove();
            }
        },
        error: function(xhr) {
            console.error('Gagal mengambil data export surat jalan:', xhr.status, xhr.responseText);
            alert('Gagal mengambil data export surat jalan. Silakan coba lagi.');
        },
        complete: function() {
            button.prop('disabled', false);
        }
    });
});

$('#btn-cari-invoice-suratjalan').on('click', function() {
            $('#ModalInvoiceSuratJalan').modal('show');
            if ($.fn.DataTable.isDataTable('#tbl-invoice-suratjalan')) {
                invoiceSuratJalanTable.ajax.reload(null, false);
                return;
            }

            invoiceSuratJalanTable = $('#tbl-invoice-suratjalan').DataTable({
                processing: true,
                serverSide: true,
                pageLength: 10,
                order: [[1, 'desc']],
                ajax: '/Transaksi/view_invoice_suratjalan',
                drawCallback: updateInvoiceAddButtons,
                columns: [
                    {
                        data: 'INV_PENJUALAN',
                        render: function(data, type) {
                            return type === 'display' ? escapeSuratJalanHtml(data) : data;
                        }
                    },
                    {
                        data: 'INVOICE_DATE',
                        searchable: false,
                        render: function(data, type) {
                            return type === 'display' ? escapeSuratJalanHtml(data) : data;
                        }
                    },
                    {
                        data: 'BARANG',
                        searchable: false,
                        render: function(data, type) {
                            return type === 'display' ? escapeSuratJalanHtml(data) : data;
                        }
                    },
                    { data: 'JUMLAH_ITEM', searchable: false },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        render: function(data, type, row) {
                            var invoiceId = escapeSuratJalanHtml(row.INV_PENJUALAN);
                            return '<button type="button" class="btn btn-info btn-sm btn-view-invoice-suratjalan" data-invoice-id="' + invoiceId + '">View</button> ' +
                                '<button type="button" class="btn btn-primary btn-sm btn-add-invoice-suratjalan" data-invoice-id="' + invoiceId + '">Add</button>';
                        }
                    }
                ]
            });
});

$('#tbl-invoice-suratjalan').on('click', '.btn-view-invoice-suratjalan', function() {
    var invoiceId = $(this).attr('data-invoice-id');
    $.ajax({
        url: '/Transaksi/detail_invoice_suratjalan',
        type: 'GET',
        data: { invoice: invoiceId },
        dataType: 'json',
        success: function(items) {
            showInvoiceSuratJalanDetail(items);
        },
        error: function(xhr) {
            var message = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : 'Detail invoice gagal dimuat.';
            Swal.fire('Gagal', message, 'error');
        }
    });
});

$('#tbl-invoice-suratjalan').on('click', '.btn-add-invoice-suratjalan', function() {
    var invoiceId = $(this).attr('data-invoice-id');
    if (isInvoiceAdded(invoiceId)) {
        return;
    }

    var button = $(this);
    button.prop('disabled', true).text('Memuat...');
    $.ajax({
        url: '/Transaksi/detail_invoice_suratjalan',
        type: 'GET',
        data: { invoice: invoiceId },
        dataType: 'json',
        success: function(items) {
            if (addInvoiceItemsToSuratJalan(invoiceId, items)) {
                button.text('Ditambahkan');
            } else {
                button.prop('disabled', false).text('Add');
            }
        },
        error: function(xhr) {
            var message = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : 'Barang invoice gagal dimuat.';
            Swal.fire('Gagal', message, 'error');
            button.prop('disabled', false).text('Add');
        }
    });
});

$('#btn-add-manual-suratjalan').on('click', function() {
            var barang = $.trim($('#manual-suratjalan-barang').val());
            var qty = parseInt($('#manual-suratjalan-qty').val(), 10);
            if (!barang || !Number.isInteger(qty) || qty < 1) {
                Swal.fire('Data belum lengkap', 'Masukkan nama barang dan jumlah yang valid.', 'warning');
                return;
            }

            suratJalanPengirimanItems.push({
                invoice_id: '',
                penjualan_id: '',
                barang: barang,
                qty: qty
            });
            $('#manual-suratjalan-barang').val('');
            $('#manual-suratjalan-qty').val('1');
            renderSuratJalanItems();
            $('#wrap-item-suratjalan-pengiriman').show();
});

$('#tbl-item-suratjalan-pengiriman').on('click', '.btn-remove-item-suratjalan', function() {
    var index = Number($(this).attr('data-index'));
    var item = suratJalanPengirimanItems[index];
    if (item && item.invoice_id) {
        suratJalanPengirimanItems = suratJalanPengirimanItems.filter(function(currentItem) {
            return currentItem.invoice_id !== item.invoice_id;
        });
    } else {
        suratJalanPengirimanItems.splice(index, 1);
    }
    renderSuratJalanItems();
    updateInvoiceAddButtons();
});

$('#btn-submit-suratjalan-pengiriman').on('click', function() {
            var button = $(this);
            $('#wrap-item-suratjalan-pengiriman').show();
            if (suratJalanPengirimanItems.length === 0) {
                Swal.fire('Barang belum ditambahkan', 'Pilih transaksi atau tambahkan barang manual terlebih dahulu.', 'warning');
                return;
            }

            var payload = {
                no_suratpengiriman: $('#no_suratpengiriman').val(),
                tanggal: $('#tanggal2').val(),
                kepada: $.trim($('#suratkirim_kepada').val()),
                alamat: $.trim($('#alamat').val()),
                keterangan: $.trim($('#pengiriman-keterangan').val()),
                coly: $('#pengiriman-coly').val(),
                items: suratJalanPengirimanItems
            };
            var originalText = button.text();
            button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mr-1"></i> Menyimpan...');

            $.ajax({
                type: 'POST',
                url: '/Transaksi/saveSuratJalanPengiriman',
                contentType: 'application/json',
                data: JSON.stringify(payload),
                dataType: 'json',
                success: function(response) {
                    if (response.status !== 'success') {
                        Swal.fire('Gagal', response.message || 'Surat jalan gagal disimpan.', 'error');
                        return;
                    }

                    $('#hasil-no-suratjalan-pengiriman').text(response.no_surat);
                    $('#btn-print-suratjalan-pengiriman').attr(
                        'href',
                        '/transaksi/suratjalan/printpengiriman/' + encodeURIComponent(response.no_surat)
                    );
                    $('#hasil-simpan-suratjalan-pengiriman').show();
                    button.text('Tersimpan');
                    if (daftarSuratJalanPengirimanTable) {
                        daftarSuratJalanPengirimanTable.ajax.reload(null, false);
                    }
                    Swal.fire('Berhasil', response.message, 'success');
                },
                error: function(xhr) {
                    var message = xhr.responseJSON && xhr.responseJSON.message
                        ? xhr.responseJSON.message
                        : 'Surat jalan gagal disimpan.';
                    Swal.fire('Gagal', message, 'error');
                    button.prop('disabled', false).text(originalText);
                }
            });
});

$('#btn-print-suratjalan-pengiriman').on('click', function(event) {
    event.preventDefault();
    var printUrl = $(this).attr('href');
    if (!printUrl || printUrl === '#') {
        return;
    }

    if (!window.open(printUrl, '_blank')) {
        Swal.fire('Print tidak terbuka', 'Izinkan pop-up untuk membuka halaman print, lalu coba lagi.', 'warning');
        return;
    }

    $('#form-pengiriman')[0].reset();
    var today = new Date();
    today.setMinutes(today.getMinutes() - today.getTimezoneOffset());
    $('#tanggal2').val(today.toISOString().slice(0, 10));

    suratJalanPengirimanItems = [];
    renderSuratJalanItems();
    $('#wrap-item-suratjalan-pengiriman').hide();
    updateInvoiceAddButtons();
    $('#hasil-no-suratjalan-pengiriman').empty();
    $('#hasil-simpan-suratjalan-pengiriman').hide();
    $('#btn-print-suratjalan-pengiriman').attr('href', '#');
    $('#btn-submit-suratjalan-pengiriman').prop('disabled', false).text('Submit');
    generateNoSuratJalanPengiriman();
});

$('#btn-suratjalan-pengiriman').on('click', function(event) {
            event.preventDefault();
            $('#ModalDaftarSuratJalanPengiriman').modal('show');
            if ($.fn.DataTable.isDataTable('#tbl-daftar-suratjalan-pengiriman')) {
                daftarSuratJalanPengirimanTable.ajax.reload();
                return;
            }

            daftarSuratJalanPengirimanTable = $('#tbl-daftar-suratjalan-pengiriman').DataTable({
                processing: true,
                serverSide: true,
                pageLength: 10,
                order: [[1, 'desc']],
                ajax: {
                    url: '/Transaksi/view_daftar_suratjalan',
                    type: 'GET',
                    data: function(data) {
                        data.surat_type = 'kirim';
                    }
                },
                columns: [
                    { data: 'SURAT_NOMOR', render: function(data, type) { return type === 'display' ? escapeSuratJalanHtml(data) : data; } },
                        { data: 'SHIPMENT_DATE', searchable: false, render: function(data, type) { return type === 'display' ? escapeSuratJalanHtml(data) : data; } },
                        { data: 'SHIPMENT_RECIPIENT', searchable: false, render: function(data, type) { return type === 'display' ? escapeSuratJalanHtml(data) : data; } },
                        { data: 'SHIPMENT_INVOICES', searchable: false, defaultContent: '-', render: function(data, type) { return type === 'display' ? escapeSuratJalanHtml(data || '-') : data; } },
                        { data: 'SHIPMENT_ITEMS', searchable: false, render: function(data, type) { return type === 'display' ? escapeSuratJalanHtml(data) : data; } },
                        { data: 'SHIPMENT_QTY', searchable: false },
                        { data: 'SHIPMENT_COLY', searchable: false },
                    { data: 'print', orderable: false, searchable: false }
                ]
        });
});

function delete_sj_service() {
        $(".delete_SJ").click(function(e) {
            e.preventDefault();
            Swal.fire({
            title: 'Apakah Anda yakin?',
            text: "Data yang dihapus tidak dapat dikembalikan!",    
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
            }).then((result) => {   if (result.isConfirmed) {
                $.ajax({
                    type: "POST",
                    url: $(this).attr('href'),
                    dataType: "JSON",
                    success: function(response) {   
                        if (response.status === 'success') {
                            Swal.fire('Berhasil!', 'Data berhasil dihapus!', 'success');
                            $('#tbl-daftar-suratjalan').DataTable().ajax.reload(); // Reload DataTable
                        } else {
                            alert('Gagal menghapus data!');
                        }       
                    },
                    error: function(xhr, ajaxOptions, thrownError) { // Ketika ada error
                        alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError); // Munculkan alert error
                    }
                });
            }
        });
       
    });
}

function edit_sj_service() {
    $(".edit_SJ").click(function(e) {
        e.preventDefault();
        $("#ModalEditSuratJalan").modal("show");
        $('#edit_suratjalan_id').val(''); // Clear the input field
        $('#edit_suratjalan_status').val(''); // Clear the select field
        // var noSuratService = $(this).attr('href').split('=')[1];
        $.ajax({
            type: "POST",
            async: false,
            url: $(this).attr('href'),
            dataType: "JSON",
            success: function(result) {
                console.log(result);
                for (var i = 0; i < result.length; i++) {
                    $('#edit_suratjalan_id').val(result[i].ID_SURAT);
                    $('#edit_suratjalan_status').val(result[i].SURAT_STATUS);

                }
            },
            error: function(xhr, ajaxOptions, thrownError) {
            alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
        }
        });

    })
}

$(".btn-save-edit-suratjalan-service").click(function(e) {
    e.preventDefault();
    // alert("oke");
    var formData = $('#form-edit-suratjalan-service').serialize();
    $.ajax({
        type: "POST",
        async: false,
        url: '/Transaksi/save_edit_suratjalan_service',
        data: formData,
        dataType: "JSON",
        success: function(result) {
            console.log(result);
            if (result.status === 'success') {
                Swal.fire('Berhasil!', 'Data berhasil diupdate!', 'success');
                $('#ModalEditSuratJalan').modal('hide');
                $('#form-edit-suratjalan-service')[0].reset();
                $('#tbl-daftar-suratjalan').DataTable().ajax.reload(); // Reload DataTable
            } else {
                alert('Gagal mengupdate data!');
            }   
        },
        error: function(xhr, ajaxOptions, thrownError) { // Ketika ada error
            alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError); // Munculkan alert error
        }
    });
})
    

function generateNoSuratJalanService() {
    $.ajax({
        url: '/Transaksi/NoSuratJalanService',
        type: 'GET',
        dataType: 'json',
        cache: false,
        success: function(result) {
            // console.log(result);
            $("#no_suratservice").val("SJ-SR-"+result);
        },
        error: function(xhr, ajaxOptions, thrownError) {
            alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
        }
    });

    generateNoSuratJalanPengiriman();
}

function generateNoSuratJalanPengiriman() {
    $.ajax({
        url: '/Transaksi/NoSuratJalanPengiriman',
        type: 'GET',
        dataType: 'json',
        cache: false,
        success: function(result) {
            // console.log(result);
            $("#no_suratpengiriman").val("SJ-VSC-"+result);
        },
        error: function(xhr, ajaxOptions, thrownError) {
            alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
        }
    });
}

function show_barang_suratjalan_service() {
    $.ajax({
        url: '/Transaksi/getBarangService',
        type: 'GET',    
    dataType: 'json',
        success: function(result) {
            // console.log(result);
            var select = $("#sj-service-namabarang");
            select.empty();
            select.append('<option value="">-- Pilih Barang --</option>');
            $.each(result, function(index, item) {
                // console.log(item);
                select.append('<option value="' + item.NAMA_BARANG + '">' + item.NAMA_BARANG + '</option>');
            });
        },
        error: function(xhr, ajaxOptions, thrownError) {
            alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
        }
    });

}

function preview_suratjalan_service() {
    var noSuratService = $("#no_suratservice").val();
    $.ajax({
        url: '/Transaksi/Ctrl_showSuratJalanService',
        type: 'POST',
        data: { no_suratservice: noSuratService },
        dataType: 'json',
        success: function(result) {
            console.log(result);
            $("#title-no-surat").text("No. Surat Jalan: " + noSuratService);
            var dataList = Array.isArray(result) ? result : (result ? [result] : []);

            if (!dataList || dataList.length === 0) {
                alert("Data tidak ditemukan untuk nomor surat jalan ini!");
                // bersihkan tampilan preview
                $("#title-kpd-surat").text("Kepada: -");
                $("#title-tgl-surat").text("Tanggal: -");
                $('#tbl-preview-suratjalan-service').html('');
                return;
            }
            
            var rows = '';
            var firstItem = dataList[0];
            
            $.each(dataList, function(index, item) {
                rows += '<tr>' +
                    '<td>' + (item.SURAT_BARANG || '-') + '</td>' +
                    '<td>' + (item.SURAT_QTY || '-') + '</td>' +
                    '<td>' + (item.SURAT_SERIAL || '-') + '</td>' +
                    '<td>' + (item.SURAT_KETERANGAN || '-') + '</td>' +
                    '<td>' + (item.SURAT_KERUSAKAN || '-') + '</td>' +
                    '</tr>';
            });
            
            $("#title-kpd-surat").text("Kepada: " + (firstItem ? firstItem.SURAT_KEPADA : '-'));
            $("#title-tgl-surat").text("Tanggal: " + (firstItem ? firstItem.SURAT_TANGGAL : '-'));

            // target table body; if no tbody exists, append directly to table
            // var tbody = $('#tbl-preview-suratjalan-service tbody');
            // if (tbody.length === 0) {
            //     $('#tbl-preview-suratjalan-service').html(rows);
            // } else {
            //     tbody.html(rows);
            // }
            $('#tbl-preview-suratjalan-service').html(rows);
        },
        error: function(xhr, ajaxOptions, thrownError) {
            alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
        }
    });
}

$("#btn-tambah-suratjalan-service").click(function(event) {
        event.preventDefault();
        
        if ($("#sj-service-namabarang").val() === "") {
            alert("Harap masukan nama barang!");
            return;
        }
        $.ajax({
            type: "POST",
            url: '/Transaksi/saveSuratJalanService',
            data: $('#form-suratjalan-service').serialize(),
            dataType: "JSON",
            headers: {
                "X-Requested-With": "XMLHttpRequest"
            },
            success: function(response) {
               console.log(response);
                if (response.status === 'success') {
                    preview_suratjalan_service();
                    $("#preview-sj-service").show();
                    alert('Data berhasil ditambahkan!');
                    // $('#sj-service-namabarang').val('');
                    $('#kelengkapan-suratjalan-service').val('');
                    $('#serialnumber-suratjalan-service').val('');
                    $('#kerusakan-suratjalan-service').val('');
                }  else {
                    alert('Gagal menambahkan data!');
                }

            },
            error: function(xhr, ajaxOptions, thrownError) { // Ketika ada error
                alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError); // Munculkan alert error
            }
        });
});


$("#btn-suratjalan-service-print").click(function(event) {
        event.preventDefault();
        // alert("oke");
        var noSuratService = $("#no_suratservice").val();
        if ($("#tbl-preview-suratjalan-service tr").length === 0) {
            alert("Lengkapi data terlebih dahulu!!");
            return;
        }
        window.open('/transaksi/suratjalan/printsurat/' + noSuratService, '_blank');
        setTimeout(function() {
            location.reload();
        }, 500);
});


           
