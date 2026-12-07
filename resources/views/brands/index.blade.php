@extends('adminlte::page')

@section('title', 'Brands')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">Brands</h1>
        <button type="button" class="btn btn-primary" id="btnAddBrand">
            <i class="fas fa-plus mr-1"></i> Add Brand
        </button>
    </div>
@stop

@section('content')
    <div id="alertContainer"></div>

    <div class="card card-outline card-primary">
        <div class="card-header">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <h3 class="card-title mb-2 mb-sm-0">Brand List</h3>
                <div class="input-group input-group-sm" style="width: 260px;">
                    <input type="text" id="brandSearch" class="form-control" placeholder="Search brand...">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-default" id="btnRefreshBrands" title="Refresh">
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
                        <th>Description</th>
                        <th style="width: 120px;">Status</th>
                        <th style="width: 170px;">Created At</th>
                        <th style="width: 160px;" class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody id="brandsTableBody">
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="fas fa-spinner fa-spin mr-1"></i> Loading brands...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Create / Edit Brand Modal --}}
    <div class="modal fade" id="brandModal" tabindex="-1" role="dialog" aria-labelledby="brandModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form id="brandForm">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="brandModalLabel">Add Brand</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="modal-body">
                        <input type="hidden" id="brand_id" name="id">

                        <div class="form-group">
                            <label for="name">Brand Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" placeholder="Enter brand name">
                            <div class="invalid-feedback" id="error-name"></div>
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" placeholder="Enter description (optional)"></textarea>
                            <div class="invalid-feedback" id="error-description"></div>
                        </div>

                        <div class="form-group mb-0">
                            <label for="status">Status <span class="text-danger">*</span></label>
                            <select class="form-control" id="status" name="status">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                            <div class="invalid-feedback" id="error-status"></div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="btnSaveBrand">
                            <i class="fas fa-save mr-1"></i> Save
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete Confirmation Modal --}}
    <div class="modal fade" id="deleteBrandModal" tabindex="-1" role="dialog" aria-labelledby="deleteBrandModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger">
                    <h5 class="modal-title" id="deleteBrandModalLabel">Confirm Delete</h5>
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
@stop

@section('js')
    <script>
        $(function () {
            const routes = {
                index: "{{ route('brands.index') }}",
                store: "{{ route('brands.store') }}",
                base: "{{ url('brands') }}"
            };

            let allBrands = [];

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                }
            });

            function escapeHtml(value) {
                return $('<div>').text(value ?? '').html();
            }

            function formatDate(isoString) {
                if (!isoString) return '-';
                const date = new Date(isoString);
                return Number.isNaN(date.getTime()) ? isoString : date.toLocaleString();
            }

            function showAlert(type, message) {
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

            function clearFormErrors() {
                $('#brandForm .form-control').removeClass('is-invalid');
                $('#brandForm .invalid-feedback').text('');
            }

            function resetForm() {
                $('#brandForm')[0].reset();
                $('#brand_id').val('');
                $('#status').val('1');
                clearFormErrors();
            }

            function renderTable(brands) {
                const keyword = $('#brandSearch').val().trim().toLowerCase();
                const filtered = keyword
                    ? brands.filter(b =>
                        (b.name || '').toLowerCase().includes(keyword) ||
                        (b.description || '').toLowerCase().includes(keyword)
                    )
                    : brands;

                if (filtered.length === 0) {
                    $('#brandsTableBody').html(`
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                No brands found.
                            </td>
                        </tr>
                    `);
                    return;
                }

                const rows = filtered.map((brand, index) => {
                    const statusBadge = brand.status
                        ? '<span class="badge badge-success">Active</span>'
                        : '<span class="badge badge-secondary">Inactive</span>';

                    return `
                        <tr>
                            <td>${index + 1}</td>
                            <td class="font-weight-bold">${escapeHtml(brand.name)}</td>
                            <td class="text-wrap" style="max-width: 320px;">${escapeHtml(brand.description || '-')}</td>
                            <td>${statusBadge}</td>
                            <td>${escapeHtml(formatDate(brand.created_at))}</td>
                            <td class="text-right">
                                <button type="button" class="btn btn-sm btn-info btn-edit" data-id="${brand.id}">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button type="button" class="btn btn-sm btn-danger btn-delete" data-id="${brand.id}" data-name="${escapeHtml(brand.name)}">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');

                $('#brandsTableBody').html(rows);
            }

            function fetchBrands() {
                $.get(routes.index)
                    .done(function (response) {
                        allBrands = response.data || [];
                        renderTable(allBrands);
                    })
                    .fail(function () {
                        $('#brandsTableBody').html(`
                            <tr>
                                <td colspan="6" class="text-center py-4 text-danger">
                                    Failed to load brands. Please try again.
                                </td>
                            </tr>
                        `);
                    });
            }

            // Open modal for Create
            $('#btnAddBrand').on('click', function () {
                resetForm();
                $('#brandModalLabel').text('Add Brand');
                $('#btnSaveBrand').html('<i class="fas fa-save mr-1"></i> Save');
                $('#brandModal').modal('show');
            });

            // Open modal for Edit via Ajax
            $('#brandsTableBody').on('click', '.btn-edit', function () {
                const id = $(this).data('id');
                resetForm();
                $('#brandModalLabel').text('Edit Brand');
                $('#btnSaveBrand').html('<i class="fas fa-save mr-1"></i> Update');

                $.get(`${routes.base}/${id}`)
                    .done(function (brand) {
                        $('#brand_id').val(brand.id);
                        $('#name').val(brand.name);
                        $('#description').val(brand.description ?? '');
                        $('#status').val(brand.status ? '1' : '0');
                        $('#brandModal').modal('show');
                    })
                    .fail(function () {
                        showAlert('danger', 'Unable to fetch brand details.');
                    });
            });

            // Submit Create or Update via Ajax
            $('#brandForm').on('submit', function (e) {
                e.preventDefault();
                clearFormErrors();

                const id = $('#brand_id').val();
                const isUpdate = Boolean(id);
                const url = isUpdate ? `${routes.base}/${id}` : routes.store;
                const payload = {
                    name: $('#name').val().trim(),
                    description: $('#description').val().trim(),
                    status: $('#status').val()
                };

                if (isUpdate) {
                    payload._method = 'PUT';
                }

                const $saveBtn = $('#btnSaveBrand');
                const originalHtml = $saveBtn.html();
                $saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Saving...');

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: payload
                })
                .done(function (response) {
                    $('#brandModal').modal('hide');
                    showAlert('success', response.message || 'Operation completed.');
                    fetchBrands();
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
            });

            // Open Delete Confirmation Modal
            $('#brandsTableBody').on('click', '.btn-delete', function () {
                $('#delete_brand_id').val($(this).data('id'));
                $('#deleteBrandName').text($(this).data('name'));
                $('#deleteBrandModal').modal('show');
            });

            // Confirm Delete via Ajax
            $('#btnConfirmDelete').on('click', function () {
                const id = $('#delete_brand_id').val();
                const $btn = $(this);
                const originalHtml = $btn.html();
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Deleting...');

                $.ajax({
                    url: `${routes.base}/${id}`,
                    type: 'POST',
                    data: { _method: 'DELETE' }
                })
                .done(function (response) {
                    $('#deleteBrandModal').modal('hide');
                    showAlert('success', response.message || 'Brand deleted.');
                    fetchBrands();
                })
                .fail(function () {
                    $('#deleteBrandModal').modal('hide');
                    showAlert('danger', 'Failed to delete brand.');
                })
                .always(function () {
                    $btn.prop('disabled', false).html(originalHtml);
                });
            });

            // Live search and manual refresh
            $('#brandSearch').on('input', function () {
                renderTable(allBrands);
            });

            $('#btnRefreshBrands').on('click', function () {
                fetchBrands();
            });

            // Initial load
            fetchBrands();
        });
    </script>
@stop
