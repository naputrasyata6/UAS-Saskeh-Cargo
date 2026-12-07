@extends('layouts.app')

@section('title', 'Admin Dashboard — SASKEH CARGO')
@section('page-title', 'Admin Control Tower')
@section('page-subtitle', 'Global shipment analytics, carrier volume, and configurable business rules')

@section('content')
<div class="space-y-6">
    <!-- KPI Grid -->
    <div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-8 gap-4">
        <div class="card-clean p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-[#64748B]">Total Shipments</span>
                <div class="w-7 h-7 rounded-lg bg-[#EAF2FB] text-[#153E75] flex items-center justify-center"><i data-lucide="package" class="w-4 h-4"></i></div>
            </div>
            <div class="text-2xl font-extrabold text-[#153E75] mt-2">{{ $totalShipments }}</div>
        </div>

        <div class="card-clean p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-[#64748B]">In Transit</span>
                <div class="w-7 h-7 rounded-lg bg-[#EAF2FB] text-[#153E75] flex items-center justify-center"><i data-lucide="navigation" class="w-4 h-4"></i></div>
            </div>
            <div class="text-2xl font-extrabold text-[#153E75] mt-2">{{ $inTransitCount }}</div>
        </div>

        <div class="card-clean p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-[#64748B]">Delivered</span>
                <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center"><i data-lucide="check-circle" class="w-4 h-4"></i></div>
            </div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-2">{{ $deliveredCount }}</div>
        </div>

        <div class="card-clean p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-[#64748B]">Delayed</span>
                <div class="w-7 h-7 rounded-lg bg-red-50 text-[#C62828] flex items-center justify-center"><i data-lucide="clock-alert" class="w-4 h-4"></i></div>
            </div>
            <div class="text-2xl font-extrabold text-[#C62828] mt-2">{{ $delayedCount }}</div>
        </div>

        <div class="card-clean p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-[#64748B]">Open Exceptions</span>
                <div class="w-7 h-7 rounded-lg bg-red-50 text-[#C62828] flex items-center justify-center"><i data-lucide="alert-triangle" class="w-4 h-4"></i></div>
            </div>
            <div class="text-2xl font-extrabold text-[#C62828] mt-2">{{ $openExceptionsCount }}</div>
        </div>

        <div class="card-clean p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-[#64748B]">Total Carriers</span>
                <div class="w-7 h-7 rounded-lg bg-[#EAF2FB] text-[#153E75] flex items-center justify-center"><i data-lucide="ship" class="w-4 h-4"></i></div>
            </div>
            <div class="text-2xl font-extrabold text-[#153E75] mt-2">{{ $totalCarriers }}</div>
        </div>

        <div class="card-clean p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-[#64748B]">Avg Delay</span>
                <div class="w-7 h-7 rounded-lg bg-red-50 text-[#C62828] flex items-center justify-center"><i data-lucide="timer" class="w-4 h-4"></i></div>
            </div>
            <div class="text-2xl font-extrabold text-[#C62828] mt-2">{{ $avgDelayHours }}h</div>
        </div>

        <div class="card-clean p-4 bg-[#153E75] text-white border-[#153E75]">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold text-blue-200">On-Time Rate</span>
                <div class="w-7 h-7 rounded-lg bg-white/10 text-white flex items-center justify-center"><i data-lucide="activity" class="w-4 h-4"></i></div>
            </div>
            <div class="text-2xl font-extrabold text-white mt-2">{{ $onTimeRate }}%</div>
        </div>
    </div>

    <!-- Charts Row 1 -->
    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 card-clean p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-[#153E75]">Shipments by Status</h2>
                    <p class="text-xs text-[#64748B]">Real-time distribution across lifecycle states</p>
                </div>
            </div>
            <div class="h-64 flex items-center justify-center">
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        <div class="lg:col-span-7 card-clean p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-[#153E75]">Shipments by Period</h2>
                    <p class="text-xs text-[#64748B]">Scheduled departure volume by date from database</p>
                </div>
            </div>
            <div class="h-64">
                <canvas id="periodChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Charts Row 2: Carrier Allocation & Exception Statistics -->
    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 card-clean p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-[#153E75]">Shipments by Carrier</h2>
                    <p class="text-xs text-[#64748B]">Freight allocation across partner carriers</p>
                </div>
                <a href="{{ route('carriers.index') }}" class="text-xs font-semibold text-[#C62828] hover:underline">Manage Carriers →</a>
            </div>
            <div class="h-60">
                <canvas id="carrierChart"></canvas>
            </div>
        </div>

        <div class="lg:col-span-5 card-clean p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-[#153E75]">Exception Statistics</h2>
                    <p class="text-xs text-[#64748B]">Recorded incidents by exception type</p>
                </div>
                <a href="{{ route('exceptions.index') }}" class="text-xs font-semibold text-[#C62828] hover:underline">Exceptions →</a>
            </div>
            <div class="h-60">
                <canvas id="exceptionChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Shipments & Tracking Activity -->
    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 card-clean p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-[#153E75]">Recent Shipments</h2>
                <a href="{{ route('shipments.index') }}" class="btn-secondary px-3 py-1.5 rounded-lg text-xs font-semibold">View All</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-[#64748B] border-b border-slate-100">
                            <th class="pb-3 font-semibold">Shipment #</th>
                            <th class="pb-3 font-semibold">Route</th>
                            <th class="pb-3 font-semibold">Carrier</th>
                            <th class="pb-3 font-semibold">Status</th>
                            <th class="pb-3 font-semibold text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentShipments as $s)
                            <tr class="hover:bg-[#EAF2FB]/40 transition">
                                <td class="py-3 font-bold text-[#153E75]">
                                    {{ $s->shipment_number }}
                                    @if($s->is_delayed)
                                        <span class="block text-[10px] font-semibold text-[#C62828]">+{{ $s->delay_hours }}h ({{ $s->delay_severity }})</span>
                                    @endif
                                </td>
                                <td class="py-3 text-xs text-slate-700">{{ $s->origin->city }} → {{ $s->destination->city }}</td>
                                <td class="py-3 text-xs text-[#64748B]">{{ $s->carrier->name }}</td>
                                <td class="py-3"><x-status-badge :status="$s->current_status" /></td>
                                <td class="py-3 text-right">
                                    <a href="{{ route('shipments.show', $s) }}" class="text-xs font-semibold text-[#153E75] hover:text-[#C62828]">Inspect</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-xs text-[#64748B]">No shipments recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="lg:col-span-5 card-clean p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-[#153E75]">Recent Tracking Activity</h2>
                <a href="{{ route('tracking.index') }}" class="text-xs font-semibold text-[#C62828] hover:underline">Live Tracker →</a>
            </div>
            <div class="space-y-4">
                @forelse($recentTracking as $ev)
                    <div class="flex items-start gap-3 pb-3 border-b border-slate-100 last:border-0 last:pb-0">
                        <span class="mt-1 w-2.5 h-2.5 rounded-full shrink-0 {{ $ev->is_exception || $ev->status === 'DELAYED' ? 'bg-[#C62828]' : 'bg-[#153E75]' }}"></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-[#153E75]">{{ $ev->shipment?->shipment_number }}</span>
                                <span class="text-[11px] text-[#64748B]">{{ $ev->event_time?->diffForHumans() }}</span>
                            </div>
                            <div class="text-xs font-medium text-slate-700 mt-0.5">{{ $ev->status }} · {{ $ev->location_name }}</div>
                            <p class="text-[11px] text-[#64748B] truncate">{{ $ev->description }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-[#64748B]">No tracking activity yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Recent Exceptions Table -->
    <div class="card-clean p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-[#153E75]">Recent Exceptions</h2>
            <a href="{{ route('exceptions.index') }}" class="text-xs font-semibold text-[#C62828] hover:underline">Manage Exceptions →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-[#64748B] border-b border-slate-100">
                        <th class="pb-3 font-semibold">Shipment #</th>
                        <th class="pb-3 font-semibold">Type</th>
                        <th class="pb-3 font-semibold">Severity</th>
                        <th class="pb-3 font-semibold">Status</th>
                        <th class="pb-3 font-semibold">Notes</th>
                        <th class="pb-3 font-semibold text-right">Detected</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentExceptions as $ex)
                        <tr class="hover:bg-[#EAF2FB]/40 transition">
                            <td class="py-3 font-bold text-[#153E75]">
                                <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="hover:text-[#C62828]">{{ $ex->shipment?->shipment_number }}</a>
                            </td>
                            <td class="py-3 text-xs font-semibold text-slate-700">{{ str_replace('_', ' ', $ex->exception_type) }}</td>
                            <td class="py-3"><x-status-badge :status="$ex->severity" /></td>
                            <td class="py-3"><x-status-badge :status="$ex->status" /></td>
                            <td class="py-3 text-xs text-[#64748B] max-w-xs truncate">{{ $ex->notes }}</td>
                            <td class="py-3 text-right text-xs text-[#64748B]">{{ $ex->detected_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-4 text-center text-xs text-[#64748B]">No exceptions recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Configurable Business Rules & Audit Preview -->
    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-6 card-clean p-6">
            <h2 class="text-base font-bold text-[#153E75]">Configurable ETA & Delay Rules</h2>
            <p class="text-xs text-[#64748B] mb-4">Configure tolerance thresholds and LOW / MEDIUM / HIGH severity bands.</p>
            <form method="POST" action="{{ route('admin.settings.delay') }}" class="grid sm:grid-cols-3 gap-3">
                @csrf
                <div>
                    <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Threshold (Hours)</label>
                    <input type="number" name="delay_threshold_hours" min="0" value="{{ $delayRules['threshold_hours'] }}"
                           class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-[#153E75] mb-1">LOW Max (Hours)</label>
                    <input type="number" name="delay_low_max_hours" min="1" value="{{ $delayRules['low_max_hours'] }}"
                           class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-[#153E75] mb-1">MEDIUM Max (Hours)</label>
                    <input type="number" name="delay_medium_max_hours" min="2" value="{{ $delayRules['medium_max_hours'] }}"
                           class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm font-semibold">
                </div>
                <div class="sm:col-span-3 flex items-center justify-between pt-2">
                    <span class="text-[11px] text-[#64748B]">Above MEDIUM max is classified as HIGH severity.</span>
                    <button type="submit" class="btn-primary px-4 py-2 rounded-xl text-xs font-semibold">Save Rules</button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-6 card-clean p-6">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-[#153E75]">Latest Audit Trail</h2>
                <a href="{{ route('audit-logs.index') }}" class="text-xs font-semibold text-[#C62828] hover:underline">Full Audit Log →</a>
            </div>
            <div class="space-y-2.5 text-xs">
                @foreach($recentAudits as $log)
                    <div class="flex items-center justify-between py-2 border-b border-slate-100 last:border-0">
                        <div>
                            <span class="font-bold text-[#153E75]">{{ $log->action }}</span>
                            <span class="text-[#64748B]">on {{ $log->entity_type }} #{{ $log->entity_id ?? '-' }}</span>
                        </div>
                        <span class="text-[#64748B]">{{ $log->user?->name ?? 'System' }} · {{ $log->created_at?->diffForHumans() }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const statusData = @json($statusCounts);
    const statusLabels = Object.keys(statusData);
    const statusValues = Object.values(statusData);

    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusValues,
                backgroundColor: ['#153E75', '#C62828', '#3B82F6', '#60A5FA', '#93C5FD', '#1E40AF', '#EF4444'],
                borderWidth: 2,
                borderColor: '#FFFFFF'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } }
        }
    });

    const periodData = @json($periodStats);
    new Chart(document.getElementById('periodChart'), {
        type: 'line',
        data: {
            labels: periodData.map(p => p.period),
            datasets: [{
                label: 'Shipments',
                data: periodData.map(p => p.total),
                borderColor: '#153E75',
                backgroundColor: 'rgba(21, 62, 117, 0.12)',
                tension: 0.3,
                fill: true,
                pointBackgroundColor: '#C62828',
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } },
                x: { grid: { display: false } }
            }
        }
    });

    const carrierData = @json($carrierStats);
    new Chart(document.getElementById('carrierChart'), {
        type: 'bar',
        data: {
            labels: carrierData.map(c => c.code),
            datasets: [{
                label: 'Shipments',
                data: carrierData.map(c => c.total),
                backgroundColor: carrierData.map((_, i) => i % 2 === 0 ? '#153E75' : '#C62828'),
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } },
                x: { grid: { display: false } }
            }
        }
    });

    const exceptionData = @json($exceptionStats);
    const exLabels = Object.keys(exceptionData).map(k => k.replace(/_/g, ' '));
    const exValues = Object.values(exceptionData);
    new Chart(document.getElementById('exceptionChart'), {
        type: 'bar',
        data: {
            labels: exLabels.length ? exLabels : ['No Exceptions'],
            datasets: [{
                label: 'Incidents',
                data: exValues.length ? exValues : [0],
                backgroundColor: '#C62828',
                borderRadius: 8
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { beginAtZero: true, ticks: { precision: 0 } },
                y: { grid: { display: false } }
            }
        }
    });
});
</script>
@endpush
