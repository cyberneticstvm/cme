@extends('layouts.admin')
@section('title', 'Registrations')
@section('content')
<div class="admin-page-heading"><div><p class="admin-eyebrow">ONE COMMUNITY. A SHARED VISION.</p><h1>Your delegate community<span>.</span></h1><p>A clear view of every registration, from the first connection onward.</p></div><a class="admin-button admin-button-primary" href="{{ route('admin.registrations.export', $filters) }}"><x-icon name="download" />Export to Excel</a></div>
<div class="admin-stats" aria-label="All registration statistics">
    <a class="admin-stat admin-stat-total {{ empty($filters['profession']) ? 'is-selected' : '' }}" href="{{ route('admin.dashboard', array_diff_key($filters, ['profession' => true])) }}"><span class="admin-stat-icon"><x-icon name="users" /></span><span class="admin-stat-label">Total registrations</span><strong>{{ number_format($total) }}</strong><span class="admin-stat-caption">{{ number_format($newCount) }} awaiting review <x-icon name="arrow-up-right" /></span></a>
    @foreach($professions as $profession)
        <a class="admin-stat {{ ($filters['profession'] ?? '') === $profession->value ? 'is-selected' : '' }}" href="{{ route('admin.dashboard', array_merge($filters, ['profession' => $profession->value])) }}"><span class="admin-stat-icon admin-stat-{{ $profession->value }}"><x-profession-icon :profession="$profession->value" /></span><span class="admin-stat-label">{{ $profession->pluralLabel() }}</span><strong>{{ number_format($totals[$profession->value] ?? 0) }}</strong><span class="admin-stat-caption">View registrations <x-icon name="arrow-up-right" /></span></a>
    @endforeach
</div>
<section class="admin-register-panel admin-attendance-planning" aria-labelledby="attendance-planning-heading">
    <div class="admin-panel-heading">
        <div><h2 id="attendance-planning-heading">Attendance planning</h2><p>Totals across all registrations, excluding cancellations.</p></div>
    </div>
    <dl class="admin-attendance-totals">
        @foreach($attendanceIntentions as $intention)
            <div class="admin-attendance-total admin-intention-{{ $intention->value }}">
                <dt>{{ $intention->label() }}</dt>
                <dd>{{ number_format($attendanceTotals[$intention->value] ?? 0) }}</dd>
            </div>
        @endforeach
    </dl>
</section>
<section class="admin-register-panel" id="registrations" aria-labelledby="registrations-heading">
    <div class="admin-panel-heading"><div><h2 id="registrations-heading">Registrations <span>{{ number_format($registrations->total()) }}</span></h2><p>{{ $filters ? 'Showing registrations that match your filters.' : 'Every perspective, all in one place.' }}</p></div><a class="admin-button admin-button-primary" href="{{ route('admin.registrations.create') }}"><x-icon name="plus" />Add registration</a></div>
    @if($errors->any())<div class="admin-form-errors" role="alert" tabindex="-1" data-error-summary>@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <form method="GET" action="{{ route('admin.dashboard') }}" class="admin-filter-form">
        <div class="admin-search"><label class="admin-sr-only" for="q">Search registrations</label><x-icon name="search" /><input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name, email, phone, practice or registration ID" maxlength="100"></div>
        <div class="admin-filter-select"><label for="profession">Profession or designation</label><select id="profession" name="profession"><option value="">All professions and designations</option>@foreach($professions as $profession)<option value="{{ $profession->value }}" @selected(($filters['profession'] ?? '') === $profession->value)>{{ $profession->pluralLabel() }}</option>@endforeach</select></div>
        <div class="admin-filter-select"><label for="status">Status</label><select id="status" name="status"><option value="">All statuses</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
        <div class="admin-filter-select"><label for="attendance">Check-in status</label><select id="attendance" name="attendance"><option value="">All check-in statuses</option><option value="checked_in" @selected(($filters['attendance'] ?? '') === 'checked_in')>Checked in</option><option value="not_checked_in" @selected(($filters['attendance'] ?? '') === 'not_checked_in')>Not checked in</option></select></div>
        <div class="admin-filter-select">
            <label for="attendance_intention">Attendance intention</label>
            <select id="attendance_intention" name="attendance_intention">
                <option value="">All intentions</option>
                @foreach($attendanceIntentions as $intention)
                    <option value="{{ $intention->value }}" @selected(($filters['attendance_intention'] ?? '') === $intention->value)>{{ $intention->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="admin-filter-date">
            <label for="from">Registered from</label>
            <small id="from-hint">First date to include</small>
            <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" aria-describedby="from-hint">
        </div>
        <div class="admin-filter-date">
            <label for="to">Registered to</label>
            <small id="to-hint">Last date to include</small>
            <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" aria-describedby="to-hint">
        </div>
        <button class="admin-button admin-button-navy" type="submit"><x-icon name="filter" />Apply filters</button>@if($filters)<a href="{{ route('admin.dashboard') }}" class="admin-clear">Clear all</a>@endif
    </form>
    @if($total)
        <form id="admin-print-delegates" method="POST" action="{{ route('admin.registrations.passes.print') }}" class="admin-print-passes" data-print-delegates>
            @csrf
            <div>
                <h3>Print delegate passes or certificates</h3>
                <p>Select delegates across pages. Each A4 sheet fits two passes or one certificate.</p>
                <p class="admin-print-selection" data-print-selection aria-live="polite"></p>
            </div>
            <div class="admin-print-actions">
                <button type="button" class="admin-clear" data-print-clear hidden>Clear selection</button>
                <button type="submit" class="admin-button admin-button-navy"><x-icon name="download" />Generate passes</button>
                <button type="submit" formaction="{{ route('admin.registrations.certificates.print') }}" class="admin-button admin-button-navy"><x-icon name="download" />Print certificates</button>
            </div>
            <input type="hidden" data-print-input>
        </form>
    @endif
    @if($registrations->count())
    <div class="admin-table-wrap"><table class="admin-registration-table"><caption class="admin-sr-only">Delegate registrations matching the current filters</caption><thead><tr><th scope="col">Delegate</th><th scope="col">Profession</th><th scope="col">Practice &amp; location</th><th scope="col">Status</th><th scope="col">Attendance intention</th><th scope="col">Registered</th><th scope="col"><span class="admin-sr-only">Manage</span></th></tr></thead><tbody>
        @foreach($registrations as $registration)
        <tr><td class="admin-delegate-cell">
            <label class="admin-pass-select">
                <input type="checkbox" name="registration_ids[]" form="admin-print-delegates" value="{{ $registration->id }}" data-print-delegate="{{ $registration->reference }}" aria-label="Select {{ $registration->full_name }}" @disabled(!$registration->canIssuePass() && !$registration->canIssueCertificate())>
            </label>
            <span class="admin-table-avatar admin-avatar-{{ $registration->profession->value }}">{{ mb_strtoupper(mb_substr($registration->full_name, 0, 1)) }}</span><div><a href="{{ route('admin.registrations.show', $registration) }}" class="admin-delegate-name">{{ $registration->full_name }}</a><span>{{ $registration->email }}</span><small>{{ $registration->phone }}</small></div></td><td data-label="Profession"><span class="admin-profession-badge admin-badge-{{ $registration->profession->value }}">{{ $registration->profession->label() }}</span></td><td class="admin-practice-cell" data-label="Practice & location"><strong>{{ $registration->organisation ?: 'Independent practice' }}</strong><span>{{ $registration->city }}, {{ $registration->state }}</span></td><td data-label="Status"><span class="admin-status admin-status-{{ $registration->status->value }}"><i></i>{{ $registration->status->label() }}</span><span @class(['admin-attendance-state', 'is-checked-in' => $registration->checked_in_at])>{{ $registration->checked_in_at ? 'Checked in' : 'Not checked in' }}</span>@if($registration->canIssueCertificate())<a class="admin-record-link" href="{{ route('admin.registrations.certificate', $registration) }}">{{ $registration->certificate_sent_at ? 'Certificate emailed' : ($registration->certificate_id ? 'Certificate ready' : 'View certificate') }} <x-icon name="arrow-up-right" /></a>@endif</td>
            <td data-label="Attendance intention">
                <span class="admin-attendance-intention admin-intention-{{ $registration->attendance_intention->value }}">{{ $registration->attendance_intention->label() }}</span>
            </td>
            <td class="admin-date-cell" data-label="Registered"><time datetime="{{ $registration->created_at->toIso8601String() }}">{{ $registration->created_at->timezone('Asia/Kolkata')->format('d M Y') }}</time><span>{{ $registration->created_at->timezone('Asia/Kolkata')->format('h:i A') }} IST</span></td><td class="admin-row-action"><div class="admin-row-actions"><a href="{{ route('admin.registrations.show', $registration) }}" aria-label="Manage registration for {{ $registration->full_name }}"><span>Manage</span><x-icon name="arrow-up-right" /></a><x-admin-delete-button :registration="$registration" :compact="true" :filters="$filters" /></div></td></tr>
        @endforeach
    </tbody></table></div>
    <div class="admin-pagination"><p>Showing <strong>{{ $registrations->firstItem() }}&ndash;{{ $registrations->lastItem() }}</strong> of <strong>{{ number_format($registrations->total()) }}</strong> registrations</p><nav aria-label="Registration pagination">@if($registrations->onFirstPage())<span aria-disabled="true"><x-icon name="arrow-left" />Previous</span>@else<a href="{{ $registrations->previousPageUrl() }}"><x-icon name="arrow-left" />Previous</a>@endif<span class="admin-current-page">{{ $registrations->currentPage() }} / {{ $registrations->lastPage() }}</span>@if($registrations->hasMorePages())<a href="{{ $registrations->nextPageUrl() }}">Next<x-icon name="arrow-right" /></a>@else<span aria-disabled="true">Next<x-icon name="arrow-right" /></span>@endif</nav></div>
    @else
    <div class="admin-empty"><span><x-icon name="{{ $filters ? 'search' : 'users' }}" /></span><h3>{{ $filters ? 'No matching registrations.' : 'No registrations yet.' }}</h3><p>{{ $filters ? 'Try a different search or adjust your filters to find a delegate.' : 'New delegate registrations will appear here as they arrive.' }}</p>@if($filters)<a href="{{ route('admin.dashboard') }}" class="admin-button admin-button-navy">Clear filters <x-icon name="arrow-right" /></a>@endif</div>
    @endif
    <div class="admin-panel-foot"><x-icon name="lock" /><span>Delegate details are visible only within this protected workspace. Excel exports include all results matching your current filters.</span></div>
</section>
<x-admin-delete-dialog />
@endsection
