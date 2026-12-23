@extends('layouts.header')

@section('css')
<style>
    .at-page { display:grid; gap:20px; color:#18324b; }
    .at-heading { display:flex; justify-content:space-between; align-items:center; gap:16px; }
    .at-eyebrow { margin-bottom:5px; color:#0877bc; font-size:11px; font-weight:800; letter-spacing:.09em; text-transform:uppercase; }
    .at-heading h1 { margin:0; font-size:26px; font-weight:800; }
    .at-muted { margin:6px 0 0; color:#64748b; font-size:13px; line-height:1.5; }
    .at-button { display:inline-flex; align-items:center; justify-content:center; gap:7px; min-height:40px; padding:8px 14px; border:1px solid #cbdbe8; border-radius:8px; background:#fff; color:#245574; font-size:12px; font-weight:700; cursor:pointer; }
    .at-button:hover { background:#edf6fc; }
    .at-button:focus-visible, .at-page input:focus, .at-page select:focus { outline:3px solid #bce3ff; outline-offset:2px; }
    .at-stats { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; }
    .at-stat { padding:18px 20px; border:1px solid #e0e9f0; border-radius:12px; background:#fff; }
    .at-stat span { display:block; color:#64748b; font-size:12px; }
    .at-stat strong { display:block; margin-top:6px; color:#153b5b; font-size:25px; line-height:1.2; font-variant-numeric:tabular-nums; }
    .at-panel { min-width:0; overflow:hidden; border:1px solid #dfE8f0; border-radius:13px; background:#fff; box-shadow:0 7px 25px #18324b06; }
    .at-panel-head { display:flex; align-items:center; justify-content:space-between; gap:18px; padding:20px; border-bottom:1px solid #e7eef4; }
    .at-panel-head h2 { display:flex; align-items:center; gap:9px; margin:0; font-size:17px; font-weight:800; }
    .at-count { padding:4px 8px; border-radius:6px; background:#edf6fc; color:#24618b; font-size:11px; font-weight:700; }
    .at-search { width:320px; max-width:100%; }
    .at-page label { display:block; margin:0 0 6px; color:#40556a; font-size:12px; font-weight:650; }
    .at-page input, .at-page select { width:100%; min-width:0; min-height:40px; padding:8px 11px; border:1px solid #ccdbe8; border-radius:7px; background:#fff; color:#18324b; font-size:13px; }
    .at-page input::placeholder { color:#8090a0; }
    .at-filters { display:grid; grid-template-columns:1.4fr 1.2fr 1.5fr 1fr 1fr auto; align-items:end; gap:12px; padding:18px 20px; background:#fbfcfe; border-bottom:1px solid #e7eef4; }
    .at-alert { margin:16px 20px; padding:12px; border:1px solid #f0bdbd; border-radius:8px; background:#fff5f5; color:#a43131; font-size:13px; }
    .at-page [hidden], #auditDetailModal [hidden] { display:none !important; }
    .at-table-scroll { position:relative; overflow-x:auto; }
    #auditTable { width:100% !important; min-width:910px; margin:0; border-collapse:collapse; }
    #auditTable th { padding:13px 20px; background:#f5f8fb; border-bottom:1px solid #dce6ef; color:#607489; font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:.05em; text-align:left; white-space:nowrap; }
    #auditTable td { padding:16px 20px; border-bottom:1px solid #ecf1f6; vertical-align:middle; color:#28445c; font-size:12px; }
    #auditTable tbody tr:hover { background:#fcfdff; }
    #auditTable td strong { display:block; max-width:240px; font-size:12px; font-weight:700; overflow-wrap:anywhere; }
    #auditTable td small { display:block; max-width:250px; margin-top:4px; color:#748599; font-size:11px; overflow-wrap:anywhere; }
    .at-event { display:inline-flex; align-items:center; padding:5px 9px; border-radius:6px; font-size:11px; font-weight:750; white-space:nowrap; }
    .at-event.blue { color:#086393; background:#eaf6ff; } .at-event.green { color:#187350; background:#eaf8f1; }
    .at-event.neutral { color:#5b55a6; background:#f2f0fb; } .at-event.danger { color:#ad3737; background:#fff0ee; }
    .at-ip { color:#506b80; font-size:11px; background:none; white-space:nowrap; }
    .at-details-button { min-height:34px; padding:6px 10px; font-size:11px; white-space:nowrap; }
    #auditTable td.dataTables_empty { padding:50px 20px; text-align:center; color:#748599; }
    .at-footer { display:flex; flex-wrap:wrap; align-items:center; gap:14px; padding:16px 20px; }
    .at-page-size label { display:flex; align-items:center; gap:7px; margin:0; font-weight:400; white-space:nowrap; }
    .at-page-size select { width:65px; min-height:34px; padding:5px 8px; }
    .at-footer .dataTables_info { color:#718399; font-size:12px; }
    .at-footer .dataTables_paginate { margin-left:auto; display:flex; gap:4px; font-size:12px; }
    .at-footer .pagination { display:flex; gap:4px; margin:0; padding:0; list-style:none; }
    .at-footer .paginate_button:not(.page-item), .at-footer .page-link { display:inline-flex; align-items:center; justify-content:center; min-width:34px; min-height:34px; padding:6px 9px; border:0; border-radius:6px; background:#f7fafc; color:#35638a; cursor:pointer; }
    .at-footer .paginate_button.current, .at-footer .active .page-link { color:#fff; background:#0877b8; }
    .at-footer .paginate_button.disabled, .at-footer .disabled .page-link { color:#a0adba; cursor:default; }
    .at-page .dataTables_processing { position:absolute; z-index:2; top:55px; left:50%; transform:translateX(-50%); padding:12px 24px; border:1px solid #dbe6f0; border-radius:9px; background:#fff; box-shadow:0 5px 20px #18324b14; color:#24618b; }
    #auditDetailModal .modal-dialog { max-width:760px; }
    #auditDetailModal .modal-content { border:0; border-radius:14px; overflow:hidden; }
    #auditDetailModal .modal-header { display:flex; align-items:center; flex-wrap:nowrap; gap:16px; padding:20px; border-bottom:1px solid #e3eaf1; }
    #auditDetailModal .modal-title { margin:0; color:#18324b; font-size:18px; font-weight:800; }
    #auditDetailModal .btn-close { flex-shrink:0; margin-left:auto; }
    #auditDetailModal .modal-body { overflow-y:auto; padding:20px; }
    #auditDetailModal .modal-footer { padding:14px 20px; border-top:1px solid #e3eaf1; }
    .at-detail-grid { display:grid; grid-template-columns:1fr 1fr; gap:18px; margin:0; }
    .at-detail-grid div { min-width:0; } .at-detail-grid dt { margin-bottom:5px; color:#738498; font-size:11px; font-weight:600; }
    .at-detail-grid dd { margin:0; color:#1c3e59; font-size:13px; overflow-wrap:anywhere; }
    .at-detail-wide { grid-column:1 / -1; }
    .at-change-title { margin:24px 0 12px; color:#18324b; font-size:14px; font-weight:800; }
    .at-change { display:grid; grid-template-columns:1fr 1.5fr 1.5fr; gap:12px; padding:13px; border:1px solid #e3eaf1; border-radius:8px; margin-top:8px; background:#fbfcfe; }
    .at-change div { min-width:0; } .at-change small { display:block; margin-bottom:5px; color:#7b8a9a; font-size:10px; }
    .at-change pre { margin:0; white-space:pre-wrap; overflow-wrap:anywhere; color:#2f4a62; font-family:inherit; font-size:12px; line-height:1.5; }
    @media(max-width:1199px) { .at-filters { grid-template-columns:repeat(3,minmax(0,1fr)); } }
    @media(max-width:767px) {
        .at-heading { align-items:flex-start; } .at-heading h1 { font-size:23px; }
        .at-stats { grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; } .at-stat { padding:15px; }
        .at-panel-head { align-items:stretch; flex-direction:column; padding:16px; gap:14px; } .at-search { width:100%; }
        .at-filters { grid-template-columns:repeat(2,minmax(0,1fr)); padding:16px; }
        #auditTable { min-width:0; } #auditTable thead { display:none; }
        #auditTable, #auditTable tbody, #auditTable tr { display:block; }
        #auditTable tbody tr { padding:13px 16px; border-bottom:1px solid #dce6ef; }
        #auditTable td { display:grid; grid-template-columns:100px minmax(0,1fr); gap:12px; align-items:start; padding:7px 0; border:0; }
        #auditTable td::before { content:attr(data-label); color:#7b8a9c; font-size:11px; }
        #auditTable td > * { min-width:0; } #auditTable .at-event { justify-self:start; }
        #auditTable td.dataTables_empty { display:block; padding:28px 0; } #auditTable td.dataTables_empty::before { display:none; }
        .at-footer { padding:16px; gap:12px; justify-content:space-between; } .at-footer .dataTables_info { flex-basis:100%; order:3; }
        .at-footer .dataTables_paginate { margin:0; } .at-footer .paginate_button:not(.previous):not(.next):not(.current):not(.active):not(.disabled) { display:none; }
    }
    @media(max-width:399px) {
        .at-filters { grid-template-columns:1fr; } .at-heading { flex-wrap:wrap; } .at-heading > .at-button { width:100%; }
        .at-detail-grid { grid-template-columns:1fr; } .at-change { grid-template-columns:1fr; }
    }
</style>
@endsection

@section('content')
<section class="at-page">
    <header class="at-heading">
        <div><div class="at-eyebrow">Administration</div><h1>Audit Trail</h1><p class="at-muted">Sign-ins, module visits, and record changes in one place.</p></div>
        <button class="at-button" id="auditRefresh" type="button"><i class="ti ti-refresh" aria-hidden="true"></i>Refresh</button>
    </header>
    <div class="at-stats" aria-label="Activity totals for the current filters">
        @foreach(['total'=>'Matching events', 'signins'=>'Successful sign-ins', 'visits'=>'Module visits', 'changes'=>'Record changes'] as $key=>$label)
            <div class="at-stat"><span>{{ $label }}</span><strong data-stat="{{ $key }}">—</strong></div>
        @endforeach
    </div>
    <section class="at-panel" aria-labelledby="auditHistoryTitle">
        <div class="at-panel-head">
            <div><h2 id="auditHistoryTitle">Activity history <span class="at-count" id="auditResultCount" aria-live="polite">Loading</span></h2><p class="at-muted">Open an event to see its details. Times use {{ config('app.timezone') }}.</p></div>
            <div class="at-search"><label for="auditSearch">Search activity</label><input id="auditSearch" type="search" maxlength="200" placeholder="User, role, module, IP or record ID"></div>
        </div>
        <form id="auditFilters" class="at-filters">
            <div><label for="auditActor">User</label><input id="auditActor" name="actor" maxlength="120" placeholder="Name or user ID"></div>
            <div><label for="auditEvent">Event</label><select id="auditEvent" name="event"><option value="">All events</option>@foreach($events as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
            <div><label for="auditModule">Module</label><select id="auditModule" name="module"><option value="">All modules</option>@foreach($modules as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
            <div><label for="auditFrom">From date</label><input id="auditFrom" name="from" type="date"></div>
            <div><label for="auditTo">To date</label><input id="auditTo" name="to" type="date"></div>
            <button class="at-button" id="auditClear" type="button">Clear filters</button>
        </form>
        <div id="auditError" class="at-alert" role="alert" hidden></div>
        <table id="auditTable"><caption class="visually-hidden">Audit activity, newest first</caption><thead><tr><th>Date &amp; time</th><th>User</th><th>Activity</th><th>Module / record</th><th>IP address</th><th>Details</th></tr></thead><tbody></tbody></table>
    </section>
</section>
<div class="modal fade" id="auditDetailModal" tabindex="-1" aria-labelledby="auditDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title" id="auditDetailTitle">Activity details</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body" id="auditDetailBody" aria-live="polite"></div>
        <div class="modal-footer"><button type="button" class="at-button" data-bs-dismiss="modal">Close</button></div>
    </div></div>
</div>
@endsection

@section('javascript')
<script>
(async function () {
    const escape = value => $('<div>').text(value == null ? '—' : String(value)).html();
    const number = value => Number(value).toLocaleString();
    const errorBox = $('#auditError');
    let table, debounce, detailRequest, listRequest;
    try {
        if (!$.fn.DataTable) await $.getScript("{{ asset('design/assets/libs/datatables.net/js/jquery.dataTables.min.js') }}");
        table = $('#auditTable').DataTable({
            processing:true, serverSide:true, pageLength:25, lengthMenu:[10,25,50,100], autoWidth:false,
            order:[[0,'desc']], pagingType:'simple_numbers',
            dom:"<'at-table-scroll'tr><'at-footer'<'at-page-size'l>ip>",
            ajax:function (data, callback) {
                if (listRequest) listRequest.abort();
                data.actor=$('#auditActor').val(); data.event=$('#auditEvent').val(); data.module=$('#auditModule').val();
                data.from=$('#auditFrom').val(); data.to=$('#auditTo').val(); data.search.value=$('#auditSearch').val();
                errorBox.prop('hidden',true);
                listRequest=$.ajax({url:"{{ route('audit-trail.data') }}",data,dataType:'json'}).done(function (res) {
                    $('[data-stat]').each(function () { $(this).text(number(res.stats[$(this).data('stat')])); });
                    $('#auditResultCount').text(number(res.recordsFiltered)+' events');
                    callback(res);
                }).fail(function (xhr, state) {
                    if (state==='abort') return;
                    const response=xhr.responseJSON || {}, errors=response.errors ? Object.values(response.errors).flat() : [];
                    errorBox.text(errors[0] || response.message || 'Unable to load activity. Please refresh and try again.').prop('hidden',false);
                    $('[data-stat]').text('—'); $('#auditResultCount').text('Unavailable');
                    callback({draw:data.draw,recordsTotal:0,recordsFiltered:0,data:[]});
                });
            },
            columns:[
                {data:null,render:row=>'<div class="at-cell-copy"><strong>'+escape(row.date)+'</strong><small>'+escape(row.time)+'</small></div>'},
                {data:null,orderable:false,render:row=>'<div class="at-cell-copy"><strong>'+escape(row.actor)+'</strong><small>'+escape(row.role)+(row.user_id?' · #'+escape(row.user_id):'')+'</small></div>'},
                {data:null,orderable:false,render:row=>'<span class="at-event '+(['blue','green','neutral','danger'].includes(row.tone)?row.tone:'neutral')+'">'+escape(row.event_label)+'</span>'},
                {data:null,orderable:false,render:row=>'<div class="at-cell-copy"><strong>'+escape(row.module)+'</strong><small>'+escape(row.record)+'</small></div>'},
                {data:'ip',orderable:false,render:value=>'<code class="at-ip">'+escape(value)+'</code>'},
                {data:'id',orderable:false,searchable:false,render:id=>'<button type="button" class="at-button at-details-button" data-audit-id="'+Number(id)+'" aria-label="View event '+Number(id)+'">View details</button>'},
            ],
            createdRow:function (row) { $('td',row).each(function (index) { $(this).attr('data-label',['Date & time','User','Activity','Module / record','IP address','Details'][index]); }); },
            drawCallback:function () {
                const pagination=$(this.api().table().container()).find('.dataTables_paginate');
                pagination.attr({role:'navigation','aria-label':'Audit activity pagination'});
                pagination.find('.previous a, a.previous').attr('aria-label','Previous page');
                pagination.find('.next a, a.next').attr('aria-label','Next page');
                pagination.find('.current, .active .page-link').attr('aria-current','page');
            },
            language:{lengthMenu:'_MENU_ per page',info:'_START_–_END_ of _TOTAL_ events',infoEmpty:'No activity to show',
                emptyTable:'No activity recorded yet.',zeroRecords:'No events match these filters.',processing:'Loading activity…',paginate:{previous:'‹',next:'›'}}
        });
    } catch (error) {
        errorBox.text('Unable to load the activity table. Please refresh and try again.').prop('hidden',false);
        $('#auditResultCount').text('Unavailable');
        return;
    }
    function reload() {
        clearTimeout(debounce);
        const from=$('#auditFrom').val(), to=$('#auditTo').val(), end=document.getElementById('auditTo');
        end.setCustomValidity(from && to && to < from ? 'Choose an end date on or after the start date.' : '');
        if (!document.getElementById('auditFilters').reportValidity()) return;
        table.ajax.reload();
    }
    $('#auditSearch, #auditActor').on('input',function () { clearTimeout(debounce); debounce=setTimeout(reload,350); });
    $('#auditEvent, #auditModule, #auditFrom, #auditTo').on('change',reload);
    $('#auditFilters').on('submit',function (event) { event.preventDefault(); reload(); });
    $('#auditRefresh').on('click',reload);
    $('#auditClear').on('click',function () { document.getElementById('auditFilters').reset(); $('#auditSearch').val(''); reload(); });
    const modalElement=document.getElementById('auditDetailModal');
    $('#auditTable').on('click','[data-audit-id]',function () {
        if (detailRequest) detailRequest.abort();
        const id=Number($(this).data('audit-id')), body=$('#auditDetailBody');
        $('#auditDetailTitle').text('Event #'+id);
        body.text('Loading event details…').attr('aria-busy','true');
        if (window.bootstrap && bootstrap.Modal) bootstrap.Modal.getOrCreateInstance(modalElement).show(); else $(modalElement).modal('show');
        detailRequest=$.getJSON("{{ url('/audit-trail') }}/"+id).done(function (res) {
            body.empty();
            const grid=$('<dl class="at-detail-grid">').appendTo(body);
            [['User',res.actor+(res.user_id?' · #'+res.user_id:'')],['Role',res.role],['Event',res.event_label],['Result',res.outcome],
                ['Module',res.module],['Date & time',res.date+' · '+res.time],['Record / route',res.record],['IP address',res.ip],
                ['Request',[res.method,res.path,res.status?'HTTP '+res.status:''].join(' · ')],['Browser / device',res.user_agent]]
                .forEach(function (pair,index) { const item=$('<div>').toggleClass('at-detail-wide',index>=8).appendTo(grid); $('<dt>').text(pair[0]).appendTo(item); $('<dd>').text(pair[1]).appendTo(item); });
            if (res.reason) { const item=$('<div class="at-detail-wide">').appendTo(grid); $('<dt>').text('Reason').appendTo(item); $('<dd>').text(res.reason).appendTo(item); }
            if (res.changes.length) {
                $('<h3 class="at-change-title">').text('Record changes').appendTo(body);
                res.changes.forEach(function (change) {
                    const row=$('<div class="at-change">').appendTo(body);
                    [['Field',change.field],['Before',change.before],['After',change.after]].forEach(function (pair) {
                        const cell=$('<div>').appendTo(row); $('<small>').text(pair[0]).appendTo(cell);
                        $('<pre>').text(pair[1] == null ? '—' : (typeof pair[1]==='object'?JSON.stringify(pair[1],null,2):String(pair[1]))).appendTo(cell);
                    });
                });
            }
        }).fail(function (xhr,state) { if (state!=='abort') body.text(xhr.status===404?'This event is no longer available.':'Unable to load this event. Close this window and try again.'); })
            .always(function () { body.attr('aria-busy','false'); });
    });
    $(modalElement).on('hidden.bs.modal',function () { if (detailRequest) detailRequest.abort(); });
})();
</script>
@endsection
