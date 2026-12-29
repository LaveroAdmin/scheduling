

<style>
    .output-body {
        white-space: pre-wrap;
        background: var(--la-console-bg, #0f172a);
        color: #e2e8f0;
        border: 1px solid var(--la-console-border, #1e293b);
        padding: 14px 16px;
        border-radius: var(--la-radius-md, 8px);
        font-family: var(--la-font-mono, Consolas, "Courier New", monospace);
        font-size: 0.81rem;
    }
</style>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th class="ps-3" style="width: 44px;">#</th>
                    <th>{{ trans('lavero-admin-scheduling::scheduling.task') }}</th>
                    <th>{{ trans('lavero-admin-scheduling::scheduling.run_at') }}</th>
                    <th class="text-nowrap">{{ trans('lavero-admin-scheduling::scheduling.next_run_time') }}</th>
                    <th class="text-nowrap">{{ trans('lavero-admin-scheduling::scheduling.last_run') }}</th>
                    <th>{{ trans('lavero-admin-scheduling::scheduling.description') }}</th>
                    <th class="text-nowrap">{{ trans('lavero-admin-scheduling::scheduling.status') }}</th>
                    <th class="text-end pe-3 text-nowrap">{{ trans('lavero-admin-scheduling::scheduling.run') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach($events as $index => $event)
                @php
                    $taskId = $index + 1;
                    $taskName = $event['task']['name'] ?? '';
                    $runInfo = $history[$taskId] ?? null;
                    $isDisabled = in_array($taskName, $disabled ?? [], true);
                @endphp
                <tr>
                    <td class="ps-3 text-muted la-tabular">{{ $taskId }}.</td>
                    <td><code class="la-code">{{ $taskName }}</code></td>
                    <td>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <code class="la-code">{{ $event['expression'] }}</code>
                            <span class="text-muted small">{{ $event['readable'] }}</span>
                        </div>
                    </td>
                    <td class="text-nowrap la-tabular small">{{ $event['nextRunDate'] }}</td>
                    <td class="small text-nowrap">
                        @if($runInfo)
                            <span class="badge bg-{{ ($runInfo['status'] ?? '') === 'success' ? 'success' : 'danger' }}">{{ $runInfo['status'] }}</span>
                            <span class="text-muted la-tabular">{{ $runInfo['last_run_at'] }} ({{ $runInfo['duration_ms'] }}ms)</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="small" style="min-width: 220px;">{{ $event['description'] }}</td>
                    <td class="text-nowrap">
                        <button type="button" class="btn btn-xs {{ $isDisabled ? 'btn-outline-secondary' : 'btn-soft-success' }} toggle-task" data-task="{{ $taskName }}">
                            {{ $isDisabled ? trans('lavero-admin-scheduling::scheduling.disabled') : trans('lavero-admin-scheduling::scheduling.active') }}
                        </button>
                    </td>
                    <td class="text-end pe-3 text-nowrap">
                        <button type="button" class="btn btn-xs btn-outline-primary run-task" data-id="{{ $taskId }}">{{ trans('lavero-admin-scheduling::scheduling.run') }}</button>
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card output-box d-none mt-3">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="icon-terminal text-muted"></i>
        <h3 class="card-title mb-0">{{ trans('lavero-admin-scheduling::scheduling.output') }}</h3>
    </div>
    <div class="card-body">
        <pre class="output-body mb-0"></pre>
    </div>
</div>
<script data-exec-on-popstate>

        document.querySelectorAll('.run-task').forEach(el => {

            el.addEventListener("click", function () {
                var id = this.dataset.id;
                var url = '{{ route('scheduling-run') }}';
                var data = {id: id};

                admin.ajax.post(url, data, function (result) {
                    if (result && result.data) {
                        document.querySelector('.output-box').classList.remove('d-none');
                        document.querySelector('.output-box .output-body').innerHTML = result.data.data || '';
                    }
                });
            });
        });

        document.querySelectorAll('.toggle-task').forEach(el => {
            el.addEventListener('click', function () {
                var task = this.dataset.task;
                admin.ajax.post('{{ route("scheduling-toggle") }}', { task: task }, function (res) {
                    if (res && res.data && res.data.status) {
                        admin.ajax.reload();
                    }
                });
            });
        });

</script>