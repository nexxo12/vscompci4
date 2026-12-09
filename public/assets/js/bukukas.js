$("#jenis-transaksi-buku-kas").change(function() {
    var jenisTransaksi = $(this).val();
    if (jenisTransaksi === "pemasukan") {
        $("#rincian-form").show();
        $("#kategori-form").show();
        $("#pemasukan-form").show();
        $("#pengeluaran-form").hide();
    }
    else if (jenisTransaksi === "pengeluaran") {
        $("#rincian-form").show();
        $("#kategori-form").show();
        $("#pemasukan-form").hide();
        $("#pengeluaran-form").show();
    }   
    else {
        $("#rincian-form").hide();
        $("#kategori-form").hide();
        $("#pemasukan-form").hide();
        $("#pengeluaran-form").hide();
    }   
})


$("#btn-save-buku-kas").click(function(e){
    e.preventDefault();
    if ($("#jenis-transaksi-buku-kas").val() === "") {
        Swal.fire({
        title: 'Error!',
        text: 'Jenis transaksi harus dipilih.',
        icon: 'error',
        confirmButtonText: 'OK'
        });
        return;
    }
    if ($("#rincian-buku-kas").val() === "") {
        Swal.fire({
            title: 'Error!',
            text: 'Rincian kas harus diisi!',
            icon: 'error',
            confirmButtonText: 'OK'
        });
        return;
    }
    if ($("#kategori-buku-kas").val() === "") {
        Swal.fire({
            title: 'Error!',
            text: 'Kategori kas harus diisi!',
            icon: 'error',
            confirmButtonText: 'OK'
        });
        return;
    }
    var formData = $('#form-buku-kas').serialize();
    $.ajax({
        type: "POST",
        async: false,   
        url: '/Finance/save_buku_kas',
        data: formData,
        dataType: "JSON",
        success: function(result) {
            console.log(result);    
            if (result.status == 'success') {
                Swal.fire({
                    title: 'Berhasil!',
                    text: result.message,
                    icon: 'success',
                    confirmButtonText: 'OK'
                });
                $('#form-buku-kas')[0].reset();
                $("#rincian-form").hide();
                $("#kategori-form").hide();
                $("#pemasukan-form").hide();
                $("#pengeluaran-form").hide();
                $('#datatable-buku-kas').DataTable().ajax.reload();
            }
        },
        error: function(xhr, ajaxOptions, thrownError) { // Ketika ada error
            alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError); // Munculkan alert error
        }
    });
})

$(document).ready(function() {
   function renderAmount(data, type) {
        var amount = Number(data);
        if (isNaN(amount)) {
            amount = 0;
        }
        return type === 'display' ? amount.toLocaleString('id-ID') : amount;
   }

   function exportWithLoading(type, label, event, dataTable, button, config) {
        var exportCount = dataTable.rows({ search: 'applied' }).count();
        var action = $.fn.dataTable.ext.buttons[type].action;
        var buttonApi = this;

        if (exportCount <= 100) {
            return action.call(buttonApi, event, dataTable, button, config);
        }

        var $button = $(button);
        var originalText = $button.html();
        var restored = false;
        var fallbackTimer;
        var restoreButton = function() {
            if (restored) {
                return;
            }
            restored = true;
            clearTimeout(fallbackTimer);
            $button.html(originalText)
                .removeClass('disabled')
                .removeAttr('aria-busy aria-disabled')
                .prop('disabled', false);
        };

        $button.html('<i class="fa fa-spinner fa-spin mr-1" aria-hidden="true"></i>' + label)
            .addClass('disabled')
            .attr({ 'aria-busy': 'true', 'aria-disabled': 'true' })
            .prop('disabled', true);
        fallbackTimer = setTimeout(restoreButton, 120000);

        setTimeout(function() {
            try {
                if (type === 'excelHtml5' && window.JSZip && window.JSZip.prototype.generateAsync) {
                    var originalGenerateAsync = window.JSZip.prototype.generateAsync;
                    window.JSZip.prototype.generateAsync = function() {
                        var generation = originalGenerateAsync.apply(this, arguments);
                        if (generation && typeof generation.then === 'function') {
                            generation.then(restoreButton, restoreButton);
                        } else {
                            restoreButton();
                        }
                        return generation;
                    };
                    try {
                        action.call(buttonApi, event, dataTable, button, config);
                    } finally {
                        window.JSZip.prototype.generateAsync = originalGenerateAsync;
                    }
                } else if (type === 'pdfHtml5' && window.pdfMake) {
                    var originalCreatePdf = window.pdfMake.createPdf;
                    window.pdfMake.createPdf = function() {
                        var pdf = originalCreatePdf.apply(this, arguments);
                        var originalGetBuffer = pdf.getBuffer;
                        if (typeof originalGetBuffer === 'function') {
                            pdf.getBuffer = function(callback) {
                                return originalGetBuffer.call(this, function(buffer) {
                                    try {
                                        callback(buffer);
                                    } finally {
                                        restoreButton();
                                    }
                                });
                            };
                        }
                        var originalOpen = pdf.open;
                        if (typeof originalOpen === 'function') {
                            pdf.open = function() {
                                try {
                                    return originalOpen.apply(this, arguments);
                                } finally {
                                    restoreButton();
                                }
                            };
                        }
                        return pdf;
                    };
                    try {
                        action.call(buttonApi, event, dataTable, button, config);
                    } finally {
                        window.pdfMake.createPdf = originalCreatePdf;
                    }
                } else {
                    action.call(buttonApi, event, dataTable, button, config);
                    setTimeout(restoreButton, 1500);
                }
            } catch (error) {
                restoreButton();
                throw error;
            }
        }, 50);
   }
   window.runDataTableExportWithLoading = exportWithLoading;

   var table=  $('#datatable-buku-kas').DataTable({
        processing: true,
        serverSide: true,
        dom: "<'row'<'col-sm-12 col-md-6'B><'col-sm-12 col-md-6'f>>" +
             "<'row'<'col-sm-12'tr>>" +
             "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",

        buttons: [
            {
                extend: 'excelHtml5',
                text: '<span class="mdi mdi-file-excel-box"></span> Export',
                className: 'btn btn-success btn-sm mr-2',
                action: function(event, dataTable, button, config) {
                    window.runDataTableExportWithLoading.call(this, 'excelHtml5', 'Mengekspor Excel...', event, dataTable, button, config);
                },
                exportOptions: {
                    columns: ':visible',
                    orthogonal: 'export'
                },
                customize: function(xlsx) {
                    var styles = xlsx.xl['styles.xml'];
                    var sheet = xlsx.xl.worksheets['sheet1.xml'];
                    var numFmts = $('numFmts', styles);
                    var currencyFormat = '<numFmt numFmtId="164" formatCode="&quot;Rp&quot; #,##0;[Red](&quot;Rp&quot; #,##0)"/>';

                    if (numFmts.length) {
                        numFmts.attr('count', Number(numFmts.attr('count')) + 1).append(currencyFormat);
                    } else {
                        $('styleSheet', styles).prepend('<numFmts count="1">' + currencyFormat + '</numFmts>');
                    }

                    var cellXfs = $('cellXfs', styles);
                    var currencyStyle = Number(cellXfs.attr('count'));
                    cellXfs.append('<xf numFmtId="164" fontId="0" fillId="0" borderId="0" applyNumberFormat="1"/>');
                    cellXfs.attr('count', currencyStyle + 1);

                    ['E', 'F', 'G'].forEach(function(column) {
                        $('c[r^="' + column + '"]', sheet).not('[r="' + column + '1"]').attr('s', currencyStyle);
                    });
                }
            },
            {
                extend: 'pdfHtml5',
                text: '<span class="mdi mdi-file-pdf-box"></span> Export',
                className: 'btn btn-danger btn-sm',
                action: function(event, dataTable, button, config) {
                    window.runDataTableExportWithLoading.call(this, 'pdfHtml5', 'Mengekspor PDF...', event, dataTable, button, config);
                },
                exportOptions: {
                    columns: ':visible',
                    orthogonal: 'display'
                },
                customize: function(doc) {
                    doc.pageSize = 'A4';
                    doc.pageOrientation = 'landscape';
                    doc.pageMargins = [25, 25, 25, 25];
                    doc.defaultStyle.fontSize = 8;
                    doc.styles.tableHeader.fontSize = 9;

                    var tableContent = null;
                    for (var i = 0; i < doc.content.length; i++) {
                        if (doc.content[i].table) {
                            tableContent = doc.content[i];
                            break;
                        }
                    }
                    if (tableContent) {
                        tableContent.table.widths = [28, 70, 260, 120, 100, 100, 100];
                    }
                }
            }
        ],

        ajax: {
            url: '/Finance/viewdata_buku_kas',
            type: 'POST',
            data: function(d) {
                d.start_date = $('#filter-start-date').val();
                d.end_date = $('#filter-end-date').val();
            }
        },
        order: [[1, 'asc']],
        columns: [
            {
                data: 'no', orderable: false
            },
            { 
                data: 'ID_KAS', 
                visible: false
            },
            {
                data: 'TANGGAL_KAS'
            },
            {
                data: 'RINCIAN_KAS'
            },
            {
                data: 'KATEGORI_KAS'
            },
            {
                data: 'PEMASUKAN_KAS',
                render: renderAmount
            },
            {
                data: 'PENGELUARAN_KAS',
                render: renderAmount
            },
            {
                data: 'SALDO',
                orderable: false,
                searchable: false,
                render: renderAmount
            }
        ]
    });

    function reloadForActiveFilters() {
        var hasDateFilter = $('#filter-start-date').val() !== '' || $('#filter-end-date').val() !== '';
        var hasSearch = table.search() !== '';
        var pageLength = hasDateFilter || hasSearch ? -1 : 10;

        if (table.page.len() !== pageLength) {
            table.page.len(pageLength).draw();
        } else {
            table.ajax.reload(null, true);
        }
    }

    $('#btn-filter-buku-kas').on('click', function() {
        reloadForActiveFilters();
    });

    $('#btn-reset-filter-buku-kas').on('click', function() {
        $('#filter-start-date, #filter-end-date').val('');
        reloadForActiveFilters();
    });

// table.on('draw.dt', function () {
//     var info = table.page.info();
//     table.column(0, { search: 'applied', order: 'applied' }).nodes().each(function (cell, i) {
//         cell.innerHTML = info.start + i + 1;
//     });
// });
    
table.on('search.dt', function() {
        var query = table.search(); // Mengambil teks yang sedang dicari
        var hasDateFilter = $('#filter-start-date').val() !== '' || $('#filter-end-date').val() !== '';
        var pageLength = query !== '' || hasDateFilter ? -1 : 10;
        
        if (table.page.len() !== pageLength) {
            table.page.len(pageLength).draw(false);
        }
    });

});

$(document).ready(function() {
        $('#kategori-buku-kas').select2({
            theme: 'bootstrap4',
            tags: true,           // FITUR UTAMA: Memungkinkan penambahan opsi baru
            placeholder: "Pilih Kategori",
            allowClear: true,     // Menambahkan tombol "x" untuk menghapus pilihan
            createTag: function (params) {
                var term = $.trim(params.term);
                if (term === '') {
                    return null;
                }
                // Mengembalikan teks yang diketik pengguna sebagai opsi baru
                return {
                    id: term,
                    text: term + ' (Tambah)', // Teks indikator saat menambah
                    newTag: true // menandai bahwa ini adalah tag baru
                }
            }
        });
});



