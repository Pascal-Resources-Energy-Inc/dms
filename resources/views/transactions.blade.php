@extends('layouts.header')
@section('css')
<link rel="stylesheet" href="{{ asset('design/vendors/datatables.net-bs4/dataTables.bootstrap4.css') }}">
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" rel="stylesheet">
@include('partials.transactions-styles')
@endsection

@section('head')
<meta name="csrf-token" content="{{ csrf_token() }}">
@endsection
@section('content')
@php
    $transactions = collect($transactions);
    $selectedProject = $selectedProject ?? 'Regular';
    $isProjectTransactions = $selectedProject !== 'Regular';
    $canDeleteTransactions = !$isProjectTransactions && auth()->user()->role === 'Admin' && auth()->user()->can_delete === 'on';
    $transactionSummary = $transactionSummary ?? ['total' => $transactions->count(),
        'sales' => $transactions->sum(function ($transaction) { return $transaction->price * $transaction->qty; }),
        'qty' => $transactions->sum('qty'), 'points' => $transactions->sum('points_dealer') + $transactions->sum('points_client')];
@endphp
<section class="transaction-page">
    <header class="transaction-heading">
        <div><h3>Transactions</h3><p>Review sales, quantities, and loyalty points in one place.</p></div>
    </header>
    @if(!empty($projectTabs))
    <nav class="transaction-project-tabs" aria-label="Transaction projects">
        @foreach($projectTabs as $projectTab)
        <a href="{{ route('transactions', ['project' => $projectTab['label']]) }}"
            class="transaction-project-tab {{ $selectedProject === $projectTab['label'] ? 'is-active' : '' }}"
            @if($selectedProject === $projectTab['label']) aria-current="page" @endif>
            <span>{{ $projectTab['label'] }}</span>
            <span class="transaction-project-count">{{ $projectTab['unavailable'] ? '—' : number_format($projectTab['count']) }}</span>
        </a>
        @endforeach
    </nav>
    @endif
    @if(!empty($projectLoadError))
        <div class="alert alert-warning mb-0" role="alert">Unable to load {{ $selectedProject }} transactions. Please refresh to try again.</div>
    @endif
    <div class="transaction-summary-grid">
        <article class="transaction-stat is-sales">
            <span class="transaction-stat-icon"><i class="bi bi-cash-stack" aria-hidden="true"></i></span>
            <div><span class="transaction-stat-label">Total sales</span><strong class="transaction-stat-value">₱{{ number_format($transactionSummary['sales'], 2) }}</strong></div>
        </article>
        <article class="transaction-stat">
            <span class="transaction-stat-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span>
            <div><span class="transaction-stat-label">Transactions</span><strong class="transaction-stat-value">{{ number_format($transactionSummary['total']) }}</strong></div>
        </article>
        <article class="transaction-stat is-qty">
            <span class="transaction-stat-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
            <div><span class="transaction-stat-label">Quantity sold</span><strong class="transaction-stat-value">{{ number_format($transactionSummary['qty'], 2) }}</strong></div>
        </article>
        <article class="transaction-stat is-points">
            <span class="transaction-stat-icon"><i class="bi bi-stars" aria-hidden="true"></i></span>
            <div><span class="transaction-stat-label">Total points</span><strong class="transaction-stat-value">{{ number_format($transactionSummary['points'], 2) }}</strong></div>
        </article>
    </div>
    <div class="transaction-panel">
        <div class="transaction-toolbar">
            <div><h5>Transaction history <span class="transaction-record-count">{{ number_format($transactionSummary['total']) }} records</span></h5><p>{{ $isProjectTransactions ? $selectedProject . ' customer transactions.' : 'Search and review recorded customer transactions.' }}</p></div>
            <div class="transaction-toolbar-actions">
                @if(auth()->user()->role === 'Admin')
                    @if(!$isProjectTransactions)<button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTransactionModalAdmin"><i class="bi bi-search" aria-hidden="true"></i> Search Name</button>@endif
                    <div id="exportExcelContainer"></div>
                @else
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#qrScannerModal"><i class="bi bi-qr-code-scan" aria-hidden="true"></i> Scan QR</button>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTransactionModal"><i class="bi bi-search" aria-hidden="true"></i> Search Name</button>
                @endif
            </div>
        </div>
        @if($isProjectTransactions)
        <div class="transaction-data-error alert alert-warning m-3" id="transactionDataError" role="alert" hidden>
            Unable to load transactions. <button type="button" class="btn btn-outline-primary" id="retryProjectTransactions">Retry</button>
        </div>
        @endif
        @if($canDeleteTransactions)
            <div class="transaction-selection" id="transactionSelection" hidden>
                <strong id="selectedTransactionCount" aria-live="polite"></strong>
                <div class="transaction-selection-actions">
                    <button type="button" class="btn btn-outline-primary" id="clearTransactionSelection">Clear selection</button>
                    <button type="button" class="btn btn-outline-danger" id="deleteSelectedBtn"><i class="bi bi-trash" aria-hidden="true"></i> Delete selected</button>
                </div>
            </div>
        @endif
        <table class="table transaction-table" id="example" style="width:100%" aria-label="Transaction history">
            <thead><tr>
                @if($canDeleteTransactions)<th class="transaction-select"><input type="checkbox" id="selectAll" aria-label="Select transactions on this page" title="Select this page"></th>@endif
                <th>ID</th><th>Date</th><th>Dealer</th><th>Customer</th><th>Product</th><th class="transaction-numeric">Quantity</th><th class="transaction-numeric">Amount (PHP)</th><th class="transaction-numeric">Dealer points</th><th class="transaction-numeric">Customer points</th>
                @if($canDeleteTransactions)<th class="transaction-actions">Actions</th>@endif
            </tr></thead>
            <tbody id="transactionBody">
                @foreach($transactions as $transaction)
                    <tr id="transaction-row-{{ $transaction->id }}">
                        @if($canDeleteTransactions)
                            <td class="transaction-select"><input type="checkbox" class="checkbox-item" id="transaction-check-{{ $transaction->id }}" data-id="{{ $transaction->id }}" aria-label="Select transaction {{ $transaction->id }}"><label class="transaction-select-label" for="transaction-check-{{ $transaction->id }}">Select transaction</label></td>
                        @endif
                        <td class="transaction-reference" data-label="ID" data-order="{{ $transaction->id }}">{{ $transaction->id }}</td>
                        <td class="transaction-date" data-label="Date" data-order="{{ strtotime($transaction->date) }}">{{ date('M d, Y', strtotime($transaction->date)) }}</td>
                        <td class="transaction-person" data-label="Dealer">{{ $transaction->dealer->name ?? '—' }}</td>
                        <td class="transaction-person" data-label="Customer">{{ $transaction->customer->name ?? '—' }}</td>
                        <td class="transaction-product" data-label="Product">{{ strtoupper($transaction->item) }}</td>
                        <td class="transaction-numeric" data-label="Quantity" data-order="{{ $transaction->qty }}">{{ number_format($transaction->qty, 2) }}</td>
                        <td class="transaction-numeric transaction-amount" data-label="Amount (PHP)" data-order="{{ $transaction->qty * $transaction->price }}">{{ number_format($transaction->qty * $transaction->price, 2) }}</td>
                        <td class="transaction-numeric" data-label="Dealer points" data-order="{{ $transaction->points_dealer }}"><span class="transaction-point">{{ number_format($transaction->points_dealer, 2) }}</span></td>
                        <td class="transaction-numeric" data-label="Customer points" data-order="{{ $transaction->points_client }}"><span class="transaction-point">{{ number_format($transaction->points_client, 2) }}</span></td>
                        @if($canDeleteTransactions)
                            <td class="transaction-actions" data-label="Actions"><button type="button" class="btn delete-single" data-id="{{ $transaction->id }}" title="Delete transaction" aria-label="Delete transaction {{ $transaction->id }}"><i class="bi bi-trash" aria-hidden="true"></i></button></td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
<div class="transaction-modals">
    @if(auth()->user()->role === 'Admin' && !$isProjectTransactions)
        @include('new_transaction_admin')
    @elseif(auth()->user()->role !== 'Admin')
        @include('new_transaction')
    @endif
    @include('qr_scanner')
</div>
@endsection

@section('javascript')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

{{-- <script>
 $(document).ready(function() {
  $('#customerSelect').select2({
    dropdownParent: $('#addTransactionModal') // ✅ replace with your modal's ID
  });
  $('#customerSelect123').select2({
    dropdownParent: $('#addTransactionModalAdmin') // ✅ replace with your modal's ID
  });
  $('#dealer').select2({
    dropdownParent: $('#addTransactionModalAdmin') // ✅ replace with your modal's ID
  });
});
</script> --}}
<script>
  document.addEventListener('DOMContentLoaded', function () {
    if (window.TomSelect && document.querySelector('#customerSelect')) {
      new TomSelect('#customerSelect', {
        create: false,
        allowEmptyOption: true,
        placeholder: "Search Customer"
      });
    }

    if (window.TomSelect && document.querySelector('#dealer')) {
      new TomSelect('#dealer', {
        create: false,
        allowEmptyOption: true,
        placeholder: "Search Dealer"
      });
    }
  });
</script>
<script>
(async function() {
    if (!window.jQuery) {
        return;
    }

    function loadScript(src) {
        return new Promise(function(resolve, reject) {
            if (document.querySelector('script[src="' + src + '"]')) {
                resolve();
                return;
            }

            var script = document.createElement('script');
            script.src = src;
            script.async = false;
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    async function ensureDataTables() {
        if ($.fn && $.fn.DataTable) {
            try {
                await loadScript("{{ asset('design/vendors/datatables.net-bs4/dataTables.bootstrap4.js') }}");
            } catch (error) {
                console.warn('Continuing with core DataTables styling.');
            }
            return true;
        }

        var sources = [
            "{{ asset('design/assets/libs/datatables.net/js/jquery.dataTables.min.js') }}",
            "{{ asset('design/vendors/datatables.net/jquery.dataTables.js') }}"
        ];

        for (var i = 0; i < sources.length; i++) {
            try {
                await loadScript(sources[i]);
                if ($.fn && $.fn.DataTable) {
                    break;
                }
            } catch (error) {
                console.warn('Unable to load DataTables from:', sources[i]);
            }
        }

        if (!$.fn || !$.fn.DataTable) {
            return false;
        }

        try {
            await loadScript("{{ asset('design/vendors/datatables.net-bs4/dataTables.bootstrap4.js') }}");
        } catch (error) {
            console.warn('DataTables Bootstrap integration did not load. Continuing with core DataTables.');
        }

        return true;
    }

$(async function() {
    const csrfToken = $('meta[name="csrf-token"]').attr('content');
    
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': csrfToken
        }
    });

    if (!await ensureDataTables()) {
        console.error('DataTables failed to load.');
        return;
    }

    if ($.fn.DataTable.isDataTable('#example')) {
        $('#example').DataTable().destroy();
    }

    var actionColumnIndex = $('#example thead th').length - 1;
    var hasSelectColumn = $('#selectAll').length > 0;
    var orderColumnIndex = hasSelectColumn ? 1 : 0;
    var disabledOrderTargets = hasSelectColumn ? [0, actionColumnIndex] : [];
    const isProjectTransactions = @json($isProjectTransactions);
    const selectedProject = @json($selectedProject);

    $.fn.dataTable.ext.pager.transactions_compact = function(page, pages) {
        var start = Math.max(0, Math.min(page - 2, pages - 5)), numbers = [];
        for (var n = start; n < Math.min(start + 5, pages); n++) numbers.push(n);
        numbers.DT_el = 'span';
        return ['previous', numbers, 'next'];
    };

    const table = $('#example').DataTable({
        dom: '<"transaction-table-tools"l<"transaction-page-select">f>r<"transaction-table-scroll"t><"transaction-table-footer"ip>',
        pagingType: 'transactions_compact',
        pageLength: 10,
        lengthMenu: isProjectTransactions ? [[10, 25, 50, 100], [10, 25, 50, 100]] : [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
        processing: isProjectTransactions,
        serverSide: isProjectTransactions,
        searchDelay: isProjectTransactions ? 350 : 0,
        @if($isProjectTransactions)
        ajax: {
            url: @json(route('transactions.data')),
            data: function(data) { data.project = selectedProject; },
            dataSrc: function(json) { $('#transactionDataError').prop('hidden', true); return json.data; },
            error: function() {
                $('#transactionDataError').prop('hidden', false);
                const settings = $.fn.dataTable.settings.filter(function(setting) { return setting.nTable.id === 'example'; })[0];
                if (settings) $.fn.dataTable.ext.internal._fnProcessingDisplay(settings, false);
            }
        },
        columns: Array.from({length: 9}, function(_, index) {
            return {data: index, render: function(value, type) { return type === 'sort' || type === 'type' ? value.sort : value.display; }};
        }),
        createdRow: function(row) {
            const labels = ['ID', 'Date', 'Dealer', 'Customer', 'Product', 'Quantity', 'Amount (PHP)', 'Dealer points', 'Customer points'];
            const classes = ['transaction-reference', 'transaction-date', 'transaction-person', 'transaction-person', 'transaction-product', 'transaction-numeric', 'transaction-numeric transaction-amount', 'transaction-numeric', 'transaction-numeric'];
            $(row).children('td').each(function(index) { $(this).attr('data-label', labels[index]).addClass(classes[index]); });
        },
        @endif
        autoWidth: false,
        responsive: false,
        columnDefs: [
            { 
                orderable: false, 
                targets: disabledOrderTargets
            },
            {
                className: 'text-center',
                targets: hasSelectColumn ? [0] : []
            }
        ],
        destroy: true,
        order: [[orderColumnIndex, 'desc']],
        language: {
            processing: 'Loading transactions...',
            search: 'Search transactions:',
            searchPlaceholder: 'ID, dealer, customer, item...',
            lengthMenu: 'Show _MENU_ records',
            info: 'Showing _START_ to _END_ of _TOTAL_ transactions',
            infoEmpty: 'No transactions to show',
            zeroRecords: 'No matching transactions found.',
            paginate: {
                previous: 'Previous',
                next: 'Next'
            }
        }
    });
    $('#retryProjectTransactions').on('click', function() { table.ajax.reload(null, false); });

    if (hasSelectColumn) {
        $('<label><input type="checkbox" id="mobileSelectAll"> Select this page</label>').appendTo('.transaction-page-select');
    }
    table.on('draw', updateUI);

    var $exportContainer = $('#exportExcelContainer');
    if ($exportContainer.length) {
        $('<button type="button" class="btn btn-outline-success export-btn-custom"><i class="bi bi-download" aria-hidden="true"></i> Export CSV</button>')
            .appendTo($exportContainer)
            .on('click', function() {
                if (isProjectTransactions) {
                    const order = table.order().map(function(column) { return {column: column[0], dir: column[1]}; });
                    window.location.href = @json(route('transactions.export')) + '?' + $.param({project: selectedProject, search: {value: table.search()}, order: order});
                    return;
                }
                var rows = table.rows({ search: 'applied' }).data().toArray();
                var headers = $('#example thead th').map(function() {
                    return $(this).text().trim();
                }).get();
                var excludedIndexes = hasSelectColumn ? [0, headers.length - 1] : [];
                var visibleHeaders = headers.filter(function(_, index) {
                    return excludedIndexes.indexOf(index) === -1;
                });

                var csvRows = rows.map(function(row) {
                    return row.filter(function(_, index) {
                        return excludedIndexes.indexOf(index) === -1;
                    }).map(function(cell) {
                        var display = cell && typeof cell === 'object' ? cell.display : cell;
                        return '"' + $('<div>').html(display).text().trim().replace(/"/g, '""') + '"';
                    }).join(',');
                });

                var csv = visibleHeaders.map(function(header) {
                    return '"' + header.replace(/"/g, '""') + '"';
                }).join(',') + '\n' + csvRows.join('\n');
                var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                var link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = 'transactions.csv';
                link.click();
                URL.revokeObjectURL(link.href);
            });
    }

    $(document).on('change', '.checkbox-item', function() {
        updateUI();
    });

    $(document).on('change', '#selectAll, #mobileSelectAll', function() {
        const isChecked = $(this).prop('checked');
        $(table.rows({page: 'current', search: 'applied'}).nodes()).find('.checkbox-item').prop('checked', isChecked);
        updateUI();
    });

    $('#clearTransactionSelection').on('click', function() {
        $(table.rows().nodes()).find('.checkbox-item').prop('checked', false);
        updateUI();
    });

    $(document).on('click', '#deleteSelectedBtn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        performBulkDelete();
    });

    $(document).on('click', '.delete-single', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const transactionId = $(this).data('id');
        performSingleDelete(transactionId);
    });

    function updateUI() {
        const $checkboxes = $(table.rows({page: 'current', search: 'applied'}).nodes()).find('.checkbox-item');
        const $checked = $(table.rows().nodes()).find('.checkbox-item:checked');
        const checkedCount = $checked.length;
        const pageCheckedCount = $checkboxes.filter(':checked').length;
        const totalCount = $checkboxes.length;

        $('#transactionSelection').prop('hidden', checkedCount === 0);
        $('#selectedTransactionCount').text(checkedCount + (checkedCount === 1 ? ' transaction selected' : ' transactions selected'));

        const $selectAll = $('#selectAll, #mobileSelectAll');
        if (pageCheckedCount === totalCount && totalCount > 0) {
            $selectAll.prop('checked', true);
            $selectAll.prop('indeterminate', false);
        } else if (pageCheckedCount > 0) {
            $selectAll.prop('checked', false);
            $selectAll.prop('indeterminate', true);
        } else {
            $selectAll.prop('checked', false);
            $selectAll.prop('indeterminate', false);
        }
    }

    function performSingleDelete(transactionId) {
        if (!transactionId || isNaN(transactionId)) {
            Swal.fire('Error!', 'Invalid transaction ID', 'error');
            return;
        }

        Swal.fire({
            title: 'Are you sure?',
            text: 'This transaction will be permanently deleted!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Deleting...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                const deleteUrl = `{{ url('/transactions') }}/${transactionId}`;

                $.ajax({
                    url: deleteUrl,
                    type: 'POST',
                    data: {
                        _token: csrfToken,
                        _method: 'DELETE'
                    },
                    success: function(response) {
                        Swal.fire('Deleted!', response.success || 'Transaction deleted successfully', 'success').then(() => {
                            window.location.reload();
                        });
                    },
                    error: function(xhr, status, error) {
                        let message = 'An error occurred while deleting the transaction';
                        
                        if (xhr.status === 404) {
                            message = 'Route not found. Please check your routes configuration.';
                        } else if (xhr.status === 405) {
                            message = 'Method not allowed. Check if the route accepts DELETE method.';
                        } else if (xhr.status === 403) {
                            message = 'You are not authorized to delete this transaction.';
                        } else if (xhr.status === 500) {
                            message = 'Server error. Please check the server logs.';
                        }
                        
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.error) {
                                message = response.error;
                            } else if (response.message) {
                                message = response.message;
                            }
                        } catch (e) {
                            // Use default message
                        }
                        
                        Swal.fire('Error!', message, 'error');
                    }
                });
            }
        });
    }

    function performBulkDelete() {
        const selectedIds = $(table.rows().nodes()).find('.checkbox-item:checked').map(function() {
            return parseInt($(this).data('id'));
        }).get();

        if (selectedIds.length === 0) {
            Swal.fire('No Selection', 'Please select at least one transaction to delete.', 'warning');
            return;
        }

        const invalidIds = selectedIds.filter(id => isNaN(id) || id <= 0);
        if (invalidIds.length > 0) {
            Swal.fire('Error!', 'Some transaction IDs are invalid', 'error');
            return;
        }

        Swal.fire({
            title: 'Are you sure?',
            text: `You are about to delete ${selectedIds.length} transaction(s). This cannot be undone!`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete them!'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Deleting...',
                    text: 'Please wait while we delete the selected transactions.',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                const bulkDeleteUrl = '{{ url("/transactions/bulk-delete") }}';

                $.ajax({
                    url: bulkDeleteUrl,
                    type: 'POST',
                    data: {
                        ids: selectedIds,
                        _token: csrfToken
                    },
                    success: function(response) {
                        Swal.fire('Deleted!', response.success || 'Transactions deleted successfully', 'success').then(() => {
                            window.location.reload();
                        });
                    },
                    error: function(xhr, status, error) {
                        let message = 'An error occurred while deleting the transactions';
                        
                        if (xhr.status === 404) {
                            message = 'Route not found. Please check your routes configuration.';
                        } else if (xhr.status === 405) {
                            message = 'Method not allowed. Check if the route accepts POST method.';
                        } else if (xhr.status === 403) {
                            message = 'You are not authorized to delete these transactions.';
                        } else if (xhr.status === 500) {
                            message = 'Server error. Please check the server logs.';
                        }
                        
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.error) {
                                message = response.error;
                            } else if (response.message) {
                                message = response.message;
                            }
                        } catch (e) {
                            // Use default message
                        }
                        
                        Swal.fire('Error!', message, 'error');
                    }
                });
            }
        });
    }

    updateUI();
});
})();
</script>

<script>
 let html5QrcodeScanner = null;

function startScanner() {
    if (!html5QrcodeScanner) {
        document.getElementById("reader").innerHTML = "";
        html5QrcodeScanner = new Html5Qrcode("reader");
    }

    const config = { fps: 10, qrbox: 250 };

    html5QrcodeScanner.start(
        { facingMode: "environment" }, 
        config,
        qrCodeMessage => {
            document.getElementById('result').innerText = qrCodeMessage;
            fetchUserInfo(qrCodeMessage);
            html5QrcodeScanner.stop();
        },
        errorMessage => {
            // optional: handle scanning errors
        }
    ).catch(err => {
        console.error("Unable to start scanning.", err);
    });
}

function stopScanner() {
    if (html5QrcodeScanner) {
        html5QrcodeScanner.stop().then(() => {
            html5QrcodeScanner.clear();
            html5QrcodeScanner = null;
        }).catch(err => {
            console.warn("Failed to stop scanner", err);
            html5QrcodeScanner = null;
        });
    }
}

function fetchUserInfo(userId) {
      fetch(`{{ url('get-user') }}/${userId}`, {
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('userId').value = data.user.id;
            document.getElementById('userName').value = data.user.name;

            var qrModal = bootstrap.Modal.getInstance(document.getElementById('qrScannerModal'));
            qrModal.hide();
            var transactionModal = new bootstrap.Modal(document.getElementById('addTransactionModaldd'));
            transactionModal.show();
        } else {
            alert("User not found");
            location.reload();
        }
    })
    .catch(error => {
        console.error('Error fetching user info:', error);
        alert("Error fetching user info");
    });
}

document.getElementById('qrScannerModal').addEventListener('shown.bs.modal', startScanner);
document.getElementById('qrScannerModal').addEventListener('hidden.bs.modal', stopScanner);
</script>

@endsection
