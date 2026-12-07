@extends('adminlte::page')

@section('title','Supplier')

@section('content_header')

    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">Brands</h1>
        <button type="button" class="btn btn-primary" id="btnAddNew">
            <i class="fas fa-plus mr-1"></i> Add Supplier
        </button>
    </div>

@stop

@section('content')

    <div id="alertContainer"></div>

    <div class="card card-outline card-primary">
        <div class="card-header">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <h3 class="card-title mb-2 mb-sm-0">Supplier List</h3>
                <div class="input-group input-group-sm" style="width: 260px;">
                    <input type="text" id="inputSearch" class="form-control" placeholder="Search brand...">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-default" id="btnRefresh" title="Refresh">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-body table-responsive p-0">
            <table class="table table-hover table-striped text-nowrap mb-0" id="brandsTable">
                <thead>
                    <tr>
                        <th style="width: 60px;">#</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th style="width: 160px;" class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody id="tableBody">
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="fas fa-spinner fa-spin mr-1"></i> Loading brands...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Create / Edit Brand Modal --}}
        <div class="modal fade" id="opentModal" tabindex="-1" role="dialog" aria-labelledby="brandModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <form id="Form">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="ModalLabel">Add Supplier</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>

                        <div class="modal-body">
                            <input type="hidden" id="supplier_id" name="id">

                            <div class="form-group">
                                <label for="name">Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" placeholder="Enter supplier name">
                                <div class="invalid-feedback" id="error-name"></div>
                            </div>

                            <div class="form-group">
                                <label for="phone">Phone <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="phone" name="phone" placeholder="Enter supplier phone">
                                <div class="invalid-feedback" id="error-phone"></div>
                            </div>

                            <div class="form-group">
                                <label for="email">Email <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="email" name="email" placeholder="Enter supplier email">
                                <div class="invalid-feedback" id="error-email"></div>
                            </div>

                            <div class="form-group">
                                <label for="address">address</label>
                                <textarea class="form-control" id="address" name="address" rows="3" placeholder="Enter address (optional)"></textarea>
                                <div class="invalid-feedback" id="error-address"></div>
                            </div>


                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary" id="btnSave">
                                <i class="fas fa-save mr-1"></i> Save
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Delete Confirmation Modal --}}
        <div class="modal fade" id="modalDelete" tabindex="-1" role="dialog" aria-labelledby="deleteBrandModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-sm" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-danger">
                        <h5 class="modal-title" id="deleteData">Confirm Delete</h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-0">Are you sure you want to delete <strong id="deleteBrandName"></strong>?</p>
                        <input type="hidden" id="delete_brand_id">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger btn-sm" id="btnConfirmDelete">
                            <i class="fas fa-trash mr-1"></i> Delete
                        </button>
                    </div>
                </div>
            </div>
        </div>


    </div>



@stop


@section('js')

    <script>
        $(function(){
            const routes = {
                index : "{{ route('supplier.index') }}",
                store : "{{ route('supplier.store') }}",
                base : "{{ url('supplier') }}"
            };

            let allSupplier = [];

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept' : 'application/json'
                }
            });

            function escapeHtml(value){
                return $('<div>').text(value ?? '').html();
            }

            function showAlert(type,message){
                const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
                const html = `
                    <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                        <i class="fas ${icon} mr-1"></i> ${escapeHtml(message)}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                `;
                $('#alertContainer').html(html);
            }

            // clear error
            function clearFormErrors(){
                $('#Form .form-control').removeClass('is-invalid');
                $('#Form .invalid-feedback').text('');
            }

            // clear data on input
            function resetForm(){
                $('#Form')[0].reset();
                $('#supplier_id').val('');
                $('#name').val('');
                $('#phone').val('');
                $('#address').val('');
                $('#email').val('');
                clearFormErrors();
            }

            function renderTable(supplier) {
                const keyword = $('#inputSearch').val().trim().toLowerCase();
                const filtered = keyword
                    ? supplier.filter(b =>
                        (b.name || '').toLowerCase().includes(keyword)
                    )
                    : supplier;

                if(filtered.length == 0) {
                    $('#tableBody').html(`
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                No brands found.
                            </td>
                        </tr>
                    `);
                    return;
                }

                const rows = filtered.map((supplier,index) => {
                    return `
                        <tr>
                            <td>${index + 1}</td>
                            <td class="font-weight-bold">${escapeHtml(supplier.name)}</td>
                            <td class="font-weight-bold">${escapeHtml(supplier.phone)}</td>
                            <td class="font-weight-bold">${escapeHtml(supplier.email)}</td>
                            <td class="text-wrap" style="max-width: 320px;">${escapeHtml(supplier.addrss || '-')}</td>
                            <td class="text-right">
                                <button type="button" class="btn btn-sm btn-info btn-edit" data-id="${supplier.id}">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button type="button" class="btn btn-sm btn-danger btn-delete" data-id="${supplier.id}" data-name="${escapeHtml(supplier.name)}">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </td>
                        </tr>
                    `
                }).join('');

                $('#tableBody').html(rows);
            }

            function fetchData(){
                $.get(routes.index)
                    .done(function (response) {
                        allSupplier = response.data || [];
                        renderTable(allSupplier);
                    })
                    .fail(function () {
                        $('#tableBody').html(`
                            <tr>
                                <td colspan="6" class="text-center py-4 text-danger">
                                    Failed to load brands. Please try again.
                                </td>
                            </tr>
                        `);
                    });
            }

            // open modal for create data
            $('#btnAddNew').on('click',function () {
                resetForm();
                $('#ModalLabel').text('Add Supplier');
                $('#btnSave').html('<i class="fas fa-save mr-1"></i> Save');
                $('#opentModal').modal('show');

            })

            //open modal for update data
            $('#tableBody').on('click','.btn-edit', function () {
                const id = $(this).data('id');
                resetForm();
                $('#ModalLabel').text('Edit Supplier');
                $('#btnSave').html('<i class="fas fa-save mr-1"></i> Update');

                $.get(`${routes.base}/${id}`)
                    .done(function (supplier){
                        $('#supplier_id').val(supplier.id);
                        $('#name').val(supplier.name);
                        $('#phone').val(supplier.phone);
                        $('#email').val(supplier.email);
                        $('#address').val(supplier.addrss);
                    })
                    .fail(function () {
                        showAlert('danger','Unable to fetch brand details.')
                    })
            })

            //​ Submit Crat or updat
            $('#Form').on('submit', function (e){
                e.preventDefault();
                clearFormErrors();

                const id = $('#supplier_id').val();
                const isUpdate = Boolean(id);
                const url = isUpdate ? `${routes.base}/${id}` : routes.store;

                const payload = {
                    name : $('#name').val().trim(),
                    phone: $('#phone').val().trim(),
                    email: $('#email').val().trim(),
                    address: $('#address').val().trim()
                };

                if(isUpdate){
                    payload._method = 'PUT';
                }

                const $saveBtn = $('#btnSave');
                const originalHtml = $saveBtn.html();
                $saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Saving...');

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: payload
                })
                .done(function (response) {
                    $('#opentModal').modal('hide');
                    showAlert('success', response.message || 'Operation completed.');
                    fetchData();
                })
                .fail(function (xhr) {
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        const errors = xhr.responseJSON.errors;
                        Object.keys(errors).forEach(function (field) {
                            $(`#${field}`).addClass('is-invalid');
                            $(`#error-${field}`).text(errors[field][0]);
                        });
                    } else {
                        const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Something went wrong.';
                        showAlert('danger', msg);
                    }
                })
                .always(function () {
                    $saveBtn.prop('disabled', false).html(originalHtml);
                });

            })



            fetchData();

        })
    </script>

@stop
