<script>
$(async function () {
    var scripts = {};
    function loadScript(url) {
        if (!scripts[url]) scripts[url] = new Promise(function (resolve, reject) {
            var script = document.createElement('script'); script.src = url;
            script.onload = resolve; script.onerror = function () { delete scripts[url]; reject(new Error('Unable to load a required script.')); };
            document.head.appendChild(script);
        });
        return scripts[url];
    }
    try {
        if (!$.fn.DataTable) await loadScript(@json(asset('design/assets/libs/datatables.net/js/jquery.dataTables.min.js')));
        await loadScript(@json(asset('design/vendors/datatables.net-bs4/dataTables.bootstrap4.js')));
    } catch (error) {
        $('#adDirectorySummary').text('The table could not be loaded. Please refresh the page.');
        return;
    }
    $.fn.dataTable.ext.pager.ad_compact = function (page, pages) {
        var start = Math.max(0, Math.min(page - 2, pages - 5)), numbers = [];
        for (var n = start; n < Math.min(start + 5, pages); n++) numbers.push(n);
        numbers.DT_el = 'span';
        return ['previous', numbers, 'next'];
    };
    var $filters = $('#adDirectoryFilters'), debounce;
    function updateChips() {
        var chips = $('#adFilterChips').empty();
        var url = new URL(window.location.href);
        ['search', 'status', 'region', 'project_type', 'area', 'page'].forEach(function (key) { url.searchParams.delete(key); });
        $filters.find('input, select').each(function () {
            if (!this.value) return;
            url.searchParams.set(this.name, this.value);
            var label = $filters.find('label[for="' + this.id + '"]').text();
            $('<span>', { 'class': 'ad-filter-chip', text: label + ': ' + this.value }).appendTo(chips);
        });
        chips.prop('hidden', !chips.children().length);
        window.history.replaceState(null, '', url.pathname + url.search + url.hash);
    }
    var table = $('#example').DataTable({
        processing: true, serverSide: true, autoWidth: false, pageLength: 10,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        dom: '<"ad-table-tools"l>r<"ad-table-wrap"t><"ad-pagination"ip>',
        pagingType: 'ad_compact', order: [[2, 'asc']],
        ajax: {
            url: @json(route($dataRoute)),
            data: function (data) {
                data.keyword = $('#adSearch').val(); data.status = $('#adStatus').val();
                data.region = $('#adRegion').val(); data.project_type = $('#adProject').val(); data.area = $('#adArea').val();
                $('#adDirectoryError').prop('hidden', true); updateChips();
            },
            error: function () {
                $('#adDirectoryError').prop('hidden', false);
                $('#adDirectorySummary').text('Unable to load distributors. Try again.');
                $('#example_processing').hide();
            }
        },
        columns: [
            {data:'actions', orderable:false, searchable:false}, {data:'code', name:'store_code'},
            {data:'distributor', name:'name'}, {data:'contact', name:'contact_number'},
            {data:'business', name:'business_name'}, {data:'region', name:'location_region'},
            {data:'awards', orderable:false}, {data:'status', name:'status'}
        ],
        drawCallback: function () {
            var info = this.api().page.info();
            $('#adDirectoryCount').text(info.recordsDisplay.toLocaleString());
            $('#adDirectorySummary').text('Showing ' + (info.recordsDisplay ? info.start + 1 : 0) + '–' + info.end + ' of ' + info.recordsDisplay.toLocaleString() + ' distributors.');
            var pagination = $(this.api().table().container()).find('.dataTables_paginate');
            pagination.attr({role:'navigation', 'aria-label':'Distributor pagination'});
            pagination.find('.active .page-link').attr('aria-current', 'page');
        },
        language: {
            lengthMenu:'Show _MENU_ distributors', info:'Showing _START_ to _END_ of _TOTAL_ distributors',
            infoEmpty:'No distributors to show', emptyTable:'No distributors found.', zeroRecords:'No matching distributors found.',
            processing:'Loading distributors...', infoFiltered:'(filtered from _MAX_)'
        }
    });
    $filters.on('submit', function (event) { event.preventDefault(); clearTimeout(debounce); table.ajax.reload(); });
    $filters.find('select').on('change', function () { clearTimeout(debounce); table.ajax.reload(); });
    $filters.find('input[type="search"]').on('input', function () {
        clearTimeout(debounce); debounce = setTimeout(function () { table.ajax.reload(); }, 350);
    });
    $('[data-clear-filters]').on('click', function (event) {
        event.preventDefault(); clearTimeout(debounce); $filters.find('input, select').val(''); table.ajax.reload();
    });
    $('#adDirectoryRetry').on('click', function () { table.ajax.reload(null, false); });

    async function leaflet() {
        if (window.L) return;
        if (!document.querySelector('link[data-directory-leaflet]')) {
            var css = document.createElement('link'); css.rel = 'stylesheet'; css.href = @json(asset('inside_css/assets/libs/leaflet/leaflet.css'));
            css.setAttribute('data-directory-leaflet', ''); document.head.appendChild(css);
        }
        await loadScript(@json(asset('inside_css/assets/libs/leaflet/leaflet.js')));
    }
    var loadingModal = false;
    $(document).on('click', '.ad-load-modal', async function () {
        if (loadingModal) return;
        var button = this, id = button.dataset.modalId, label = button.innerHTML;
        var modal = document.getElementById(id);
        if (modal) { (bootstrap.Modal.getInstance(modal) || new bootstrap.Modal(modal)).show(); return; }
        loadingModal = true; button.disabled = true; button.setAttribute('aria-busy', 'true');
        button.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-label="Loading form"></span>';
        try {
            if (id.indexOf('edit_area_distributor-') === 0) {
                // A map-service failure must not prevent editing the saved profile.
                try { await leaflet(); } catch (error) { /* The edit form already handles an unavailable map. */ }
            }
            var html = await $.ajax({url:button.dataset.modalUrl, dataType:'html', headers:{Accept:'text/html'}});
            $('#adDirectoryModals').append(html);
            modal = document.getElementById(id);
            if (!modal) throw new Error('The requested form could not be loaded.');
            (bootstrap.Modal.getInstance(modal) || new bootstrap.Modal(modal)).show();
        } catch (error) {
            var message = error.status === 403 ? 'You do not have permission to manage this distributor.' : 'Unable to open this form. Please try again.';
            if (window.Swal) Swal.fire({icon:'error', title:'Unable to open form', text:message});
            else $('#adDirectoryError').prop('hidden', false);
        } finally { loadingModal = false; button.disabled = false; button.removeAttribute('aria-busy'); button.innerHTML = label; }
    });
    @if(session('success'))
        Swal.fire({icon:'success', title:'Success', text:@json(session('success')), confirmButtonText:'OK'});
    @endif
    @if(session('error'))
        Swal.fire({icon:'error', title:'Error', text:@json(session('error')), confirmButtonText:'OK'});
    @endif
});
</script>
