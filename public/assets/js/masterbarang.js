$(document).ready(function() {
    refreshid_masterbarang();
    viewdata_masterbarang();
});

function viewdata_masterbarang() {
var masterBarangTable = $('#tbl-masterbarang').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '/master/view_masterbarang',
                type: 'GET',
                data: function(data) {
                    data.filter_stok = $('input[name="filter-stok-masterbarang"]:checked').val();
                }
            },
            columnDefs: [{
                    targets: [5,6], // Target kolom indeks
                    render: $.fn.dataTable.render.number(',', '.', 0, 'Rp ')
                },
                {
                    render: function(data, type, row) {
                        return row.aksi + ' ' + row.delete; // Gabungkan tombol edit dan delete
                    },
                    targets: 7 // Target kolom indeks
                }
            
            ],
            columns: [{
                    data: 'ID_BARANG',
                },
                {
                    data: 'NAMA_BARANG'
                },
                {
                    data: 'KATEGORI'
                },

                {
                    data: 'STOK'
                },
                {
                    data: 'SATUAN'
                },
                {
                    data: 'HARGA_JUAL',
                },
                
                {
                    data: 'G_TOTAL',
                    // render: function(data, type, row) {
                    //     return 'Rp ' + (row.STOK * row.HARGA_BELI).toLocaleString('id-ID');
                    // }
                },
                {
                    data: 'delete',
                },

            ]
        });

    $('input[name="filter-stok-masterbarang"]').on('change', function() {
        masterBarangTable.ajax.reload();
    });
    }

function showBarangTotalModal() {
    showDaftarBarangModal('#modal-barang-total-modal', '#tbl-masterbarang-total-modal', '/master/showBarangbyStok');
}

function showDaftarBarangModal(modalSelector, tableSelector, ajaxOptions) {
    function renderHarga(data, type) {
        return type === 'display' || type === 'filter'
            ? 'Rp ' + Math.round(Number(data)).toLocaleString('id-ID')
            : Number(data);
    }

    $(modalSelector).modal('show');
    $(tableSelector).DataTable({
            destroy: true,    
            processing: false,
            serverSide: true,
            ajax: ajaxOptions,
            type: 'POST',
            order: [[2, 'asc']],
            pageLength: -1,
            lengthChange: false,  // Menghilangkan dropdown "Show entries"
            searching: false,     // Mematikan fungsi pencarian secara sistem

            buttons: [
            {
                extend: 'excelHtml5',
                text: '<i class="mdi mdi-file-excel-box"></i> Export Excel',
                className: 'btn btn-success btn-sm mr-2',
                footer: true,
                exportOptions: {
                    orthogonal: 'export',
                    format: {
                        footer: function(data, column) {
                            return column === 7 ? data.replace(/[^\d-]/g, '') : data;
                        }
                    }
                }
            },
            {
                extend: 'pdfHtml5',
                text: '<i class="mdi mdi-file-pdf-box"></i> Export PDF',
                className: 'btn btn-danger btn-sm',
                footer: true,
                orientation: 'landscape',
                exportOptions: {
                    orthogonal: 'display'
                },
                customize: function(doc) {
                    doc.defaultStyle.fontSize = 8;
                }
            }
            ],

            dom: "<'row mb-2'<'col-sm-12'B>>" + 
                 "tr" +
                 "<'row'<'col-sm-12'i>>",
            footerCallback: function() {
                var api = this.api();
                var total = api.column(7).data().reduce(function(sum, value) {
                    return sum + Number(value);
                }, 0);
                $(api.column(7).footer()).text('Rp ' + Math.round(total).toLocaleString('id-ID'));
            },
            columns: [
                {
                    data: 'nomor', orderable: false
                },
                {
                    data: 'ID_BARANG',
                },
                {
                    data: 'NAMA_BARANG', name: 'NAMA_BARANG_URUT'
                },
                {
                    data: 'KATEGORI', defaultContent: '-'
                },
                {
                    data: 'SATUAN'
                },
                {
                    data: 'STOK'
                },
                {
                    data: 'HARGA_BELI_MASTER',
                    className: 'text-right',
                    render: renderHarga
                },
                {
                    data: 'TOTAL_HARGA',
                    className: 'text-right',
                    render: renderHarga
                }
            ]
        });
}

function edit_barang() {
    $(".edit-barang").click(function(e) {
        e.preventDefault();
        $('#modal-edit-barang').modal('show');
        $.ajax({
            type: "POST",
            async: false,
            url: $(this).attr('href'),
            dataType: "JSON",
            success: function(result) {
                for (var i = 0; i < result.length; i++) {
                    $('#kode-barang-edit').val(result[i].ID_BARANG);
                    $('#nama-barang-edit').val(result[i].NAMA_BARANG);
                    $('#kategori-barang-edit').val(result[i].ID_KATEGORI).change();
                    $('#stok-barang-edit').val(result[i].STOK);
                    $('#harga-beli-terbaru-edit').val(result[i].HARGA_BELI_MASTER);
                    if ($('#harga-jual-rekomendasi-edit').prop('readonly')) {
                        $('#harga-jual-rekomendasi-edit').val(result[i].HARGA_JUAL);
                    } else {
                        $('#harga-jual-rekomendasi-edit').val(Math.round(result[i].HARGA_BELI_MASTER * 1.2));
                    }

                }
            },
            error: function(xhr, ajaxOptions, thrownError) { // Ketika ada error
                alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError); // Munculkan alert error
            }
        });

    });
}

 function delete_barang() {
        $(".delete-barang").click(function(e) {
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
                            $('#tbl-masterbarang').DataTable().ajax.reload(); // Reload DataTable
                            $('#form-masterbarang')[0].reset(); // Reset form
                            refreshid_masterbarang(); // Refresh ID dengan data terbaru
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


    function save_edit_barang() {
        $.ajax({
            type: "POST",
            async: false,
            url: '/master/save_edit_barang',
            data: $('#form-edit-barang').serialize(),
            dataType: "JSON",
            success: function(result) {
                console.log(result);
                if (result.status === 'success') {
                    Swal.fire('Berhasil!', 'Data berhasil diupdate!', 'success');
                    $('#modal-edit-barang').modal('hide');
                    $('#form-edit-barang')[0].reset(); // Reset form
                    refreshid_masterbarang(); // Refresh ID dengan data terbaru
                    $('#tbl-masterbarang').DataTable().ajax.reload(); // Reload DataTable
                } else {
                    alert('Gagal mengupdate data!');
                }
            },
            error: function(xhr, ajaxOptions, thrownError) { // Ketika ada error
                alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError); // Munculkan alert error
            }
        });

    
       
    }


function refreshid_masterbarang() {
        $.ajax({
            type: "POST",
            async: false,
            url: '/master/refreshid_masterbarang',
            dataType: "JSON",
            success: function(result) {
                for (var i = 0; i < result.length; i++) {
                    var idpj = parseInt(result[i].ID_BARANG);
                    idpj++;
                    $("#idbarang").val("BAR" + idpj);

                }
            },
            error: function(xhr, ajaxOptions, thrownError) { // Ketika ada error
                alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError); // Munculkan alert error
            }
        });
    }

$("#btn-masterbarang").click(function(e) {
    e.preventDefault();
    // var idbarang = $("#idbarang").val();
    // var namabarang = $("#namabarang").val();
    // var kategori = $("#kategori").val();   
    if ($('#namabarang').val() === '' || $('#kategori').val() === '') {
        alert('Nama barang dan kategori harus diisi!');
        return; // Hentikan eksekusi jika ada field yang kosong
    }
    $.ajax({
            type: "POST",
            url: '/master/save_masterbarang',
            data: $('#form-masterbarang').serialize(),
            dataType: "JSON",
            headers: {
                "X-Requested-With": "XMLHttpRequest"
            },
            success: function(response) {
               console.log(response);
                if (response.status === 'success') {
                    alert('Data berhasil disimpan!');
                    $('#form-masterbarang')[0].reset(); // Reset form
                    refreshid_masterbarang(); // Refresh ID dengan data terbaru
                    
                }  else {
                    alert('Gagal menyimpan data!');
                }

            },
            error: function(xhr, ajaxOptions, thrownError) { // Ketika ada error
                alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError); // Munculkan alert error
            }
        });
    // alert(idbarang); 
});

function add_kategori() {
        $('#modal-kategori').modal('show');
}

function save_kategori() {
         $.ajax({
            type: "POST",
            url: '/master/save_kategori',
            data: $('#form-add-kategori').serialize(),
            dataType: "JSON",
            headers: {
                "X-Requested-With": "XMLHttpRequest"
            },
            success: function(response) {
                if (response.status === 'success') {
                    alert('Kategori berhasil disimpan!');
                    $('#modal-kategori').modal('hide');
                    location.reload();  
                } else {
                   alert('Gagal menyimpan kategori!');
                }
            },
            error: function(xhr, ajaxOptions, thrownError) { // Ketika ada error
                alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError); // Munculkan alert error
            }
        });
}
