@extends('layouts.admin')

@section('title', 'Operations Overview')

@section('content')
<div class="dashboard-page">
    {{-- Main overview (default) --}}
    <div
        class="dashboard-view"
        x-show="!activeModule && !viewingMyAttendance && !viewingMyAccount"
        x-transition:enter="dash-enter"
        x-transition:enter-start="dash-enter-start"
        x-transition:enter-end="dash-enter-end"
        x-transition:leave="dash-leave"
        x-transition:leave-start="dash-leave-start"
        x-transition:leave-end="dash-leave-end">
        <section class="dashboard-hero">
            <div class="dashboard-hero__glow dashboard-hero__glow--one" aria-hidden="true"></div>
            <div class="dashboard-hero__glow dashboard-hero__glow--two" aria-hidden="true"></div>
            <div class="dashboard-hero__glow dashboard-hero__glow--three" aria-hidden="true"></div>
            <div class="dashboard-hero__shine" aria-hidden="true"></div>

            <div class="dashboard-hero__main dashboard-reveal" style="--reveal-delay: 0ms">
                <p class="dashboard-hero__eyebrow">
                    <span class="dashboard-hero__eyebrow-dot"></span>
                    Employee Operations Center
                </p>
                <h2 class="dashboard-hero__title">Welcome back, {{ auth()->user()->name }}</h2>
                <p class="dashboard-hero__desc">
                    This workspace brings together your daily travel, Umrah, visa, hotel, ticketing,
                    transport, and customer operations in one place.
                </p>

                <div class="dashboard-hero__actions">
                    @foreach ($quickActions as $action)
                    <button
                        type="button"
                        class="hero-btn {{ $action['primary'] ? 'hero-btn--primary' : 'hero-btn--secondary' }}"
                        style="--btn-delay: {{ $loop->index * 40 }}ms">
                        @if ($action['primary'])
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <line x1="12" y1="5" x2="12" y2="19" />
                            <line x1="5" y1="12" x2="19" y2="12" />
                        </svg>
                        @else
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
                            <polyline points="15 3 21 3 21 9" />
                            <line x1="10" y1="14" x2="21" y2="3" />
                        </svg>
                        @endif
                        {{ $action['label'] }}
                    </button>
                    @endforeach
                </div>
            </div>

            <livewire:admin.attendance.attendance-today-panel />
        </section>

        <div class="module-grid">
            @foreach ($modules as $module)
            @php $menuKey = $module['key'] ?? \Illuminate\Support\Str::slug($module['title']); @endphp
            <button
                type="button"
                class="module-card dashboard-reveal"
                style="--reveal-delay: {{ 180 + ($loop->index * 45) }}ms"
                @click="openModule('{{ $menuKey }}')">
                <div class="module-card__sheen" aria-hidden="true"></div>
                <div class="module-card__top">
                    <div class="module-card__icon">
                        <x-admin-icon :name="$module['icon'] ?? 'grid'" :size="20" />
                    </div>
                    <div class="module-card__status">
                        <span class="module-card__status-dot"></span>
                        Active
                    </div>
                </div>

                <h2 class="module-card__title">{{ $module['title'] }}</h2>
                <p class="module-card__desc">{{ $module['description'] }}</p>

                <span class="module-card__link">
                    Open module
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="5" y1="12" x2="19" y2="12" />
                        <polyline points="12 5 19 12 12 19" />
                    </svg>
                </span>
            </button>
            @endforeach
        </div>
    </div>

    {{-- Module workspace (replaces overview) --}}
    <div
        class="dashboard-view module-workspace"
        x-show="activeModule && activeModule !== 'daily-visitors' && activeModule !== 'my-visitors' && !viewingMyAttendance && !viewingMyAccount && activeOption !== 'office-settings' && activeOption !== 'import-ticket-details' && activeOption !== 'payments' && activeOption !== 'bank-accounts' && activeOption !== 'invoices' && activeOption !== 'reports' && activeOption !== 'umrah-sales-report' && activeOption !== 'visa-sales-report' && activeOption !== 'study-visa-sales-report' && activeOption !== 'users' && activeOption !== 'desks' && activeOption !== 'my-daily-attendance' && activeOption !== 'staff-daily-attendance' && activeOption !== 'apply-leave' && activeOption !== 'leave-approvals' && activeOption !== 'holidays' && activeOption !== 'salary-slips' && activeOption !== 'register' && activeOption !== 'list' && activeOption !== 'my-queue' && activeOption !== 'reminders-list' && !(activeModule === 'hotel-vouchers' && activeOption === 'hotel-vouchers')"
        x-cloak
        x-transition:enter="dash-enter"
        x-transition:enter-start="dash-enter-start"
        x-transition:enter-end="dash-enter-end"
        x-transition:leave="dash-leave"
        x-transition:leave-start="dash-leave-start"
        x-transition:leave-end="dash-leave-end">
        <template x-if="currentModule()">
            <div>

                <section class="module-workspace__hero">
                    <div class="module-workspace__hero-glow" aria-hidden="true"></div>
                    <div class="module-workspace__hero-main">
                        <p class="module-workspace__eyebrow">
                            <span class="module-workspace__eyebrow-dot"></span>
                            Module workspace
                        </p>
                        <h2 class="module-workspace__title" x-text="currentModule().title"></h2>
                        <p class="module-workspace__desc" x-text="currentModule().description"></p>
                    </div>
                    <div class="module-workspace__hero-badge">
                        <span class="module-card__status-dot"></span>
                        Active
                    </div>
                </section>

                {{-- Module overview: stats + charts --}}
                <div
                    class="module-panel"
                    x-show="!activeOption"
                    x-transition.opacity.duration.200ms>
                    {{-- Attendance cards: Livewire + poll (leave balance stays live) --}}
                    <div x-show="activeModule === 'attendance'" x-cloak>
                        <livewire:admin.attendance.attendance-module-stats />
                    </div>

                    {{-- Other modules: static Alpine stats from first page load --}}
                    <div class="stat-grid" x-show="activeModule !== 'attendance'" x-cloak>
                        <template x-for="(stat, index) in currentStats()" :key="stat.label + '-' + index">
                            <article
                                class="stat-card"
                                :class="'stat-card--' + (stat.tone || 'blue')"
                                :style="'--stat-i:' + index">
                                <div class="stat-card__top">
                                    <p class="stat-card__label" x-text="stat.label"></p>
                                    <span class="stat-card__mark" aria-hidden="true"></span>
                                </div>
                                <p class="stat-card__value" x-text="stat.value"></p>
                                <p class="stat-card__hint" x-text="stat.hint || ''"></p>
                            </article>
                        </template>
                    </div>

                    <template x-if="currentTrend() || currentShare()">
                        <div class="chart-grid">
                            <article class="chart-card" x-show="currentTrend()">
                                <div class="chart-card__head">
                                    <h3 class="chart-card__title" x-text="currentTrend()?.title"></h3>
                                    <span class="chart-card__badge">7 days</span>
                                </div>
                                <div class="chart-card__body">
                                    <svg class="trend-chart" viewBox="0 0 320 120" preserveAspectRatio="none" aria-hidden="true">
                                        <defs>
                                            <linearGradient id="trendFill" x1="0" y1="0" x2="0" y2="1">
                                                <stop offset="0%" stop-color="#0091d4" stop-opacity="0.28" />
                                                <stop offset="100%" stop-color="#0091d4" stop-opacity="0.02" />
                                            </linearGradient>
                                            <linearGradient id="trendStroke" x1="0" y1="0" x2="1" y2="0">
                                                <stop offset="0%" stop-color="#0091d4" />
                                                <stop offset="100%" stop-color="#fdca09" />
                                            </linearGradient>
                                        </defs>
                                        <polygon class="trend-chart__area" :points="trendArea()" fill="url(#trendFill)"></polygon>
                                        <polyline class="trend-chart__line" :points="trendPoints()" fill="none" stroke="url(#trendStroke)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"></polyline>
                                    </svg>
                                    <div class="trend-chart__labels">
                                        <template x-for="label in (currentTrend()?.labels || [])" :key="label">
                                            <span x-text="label"></span>
                                        </template>
                                    </div>
                                </div>
                            </article>

                            <article class="chart-card" x-show="currentShare()">
                                <div class="chart-card__head">
                                    <h3 class="chart-card__title" x-text="currentShare()?.title"></h3>
                                    <span class="chart-card__badge">Share %</span>
                                </div>
                                <div class="chart-card__body chart-card__body--bars">
                                    <template x-for="item in (currentShare()?.items || [])" :key="item.label">
                                        <div class="bar-row">
                                            <div class="bar-row__meta">
                                                <span class="bar-row__label" x-text="item.label"></span>
                                                <span class="bar-row__value" x-text="item.value + '%'"></span>
                                            </div>
                                            <div class="bar-row__track">
                                                <span
                                                    class="bar-row__fill"
                                                    :class="'bar-row__fill--' + (item.tone || 'blue')"
                                                    :style="'width:' + item.value + '%'"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </article>
                        </div>
                    </template>
                </div>

                {{-- Other option tables (static demo data) --}}
                <div
                    class="module-panel"
                    x-show="activeOption && activeOption !== 'import-ticket-details' && activeOption !== 'payments' && activeOption !== 'bank-accounts' && activeOption !== 'my-daily-attendance' && activeOption !== 'invoices' && activeOption !== 'reports' && activeOption !== 'umrah-sales-report' && activeOption !== 'visa-sales-report' && activeOption !== 'study-visa-sales-report' && activeOption !== 'staff-daily-attendance' && activeOption !== 'office-settings' && activeOption !== 'apply-leave' && activeOption !== 'leave-approvals' && activeOption !== 'holidays' && activeOption !== 'salary-slips' && activeOption !== 'users' && activeOption !== 'desks' && activeOption !== 'register' && activeOption !== 'list' && activeOption !== 'my-queue' && activeOption !== 'reminders-list' && activeOption !== 'hotel-vouchers'"
                    x-cloak
                    x-transition.opacity.duration.200ms>
                    <template x-if="currentTable()">
                        <div class="data-panel">
                            <div class="data-panel__head">
                                <h3 class="data-panel__title" x-text="currentTable().title"></h3>
                            </div>

                            <div class="data-table-wrap">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <template x-for="col in currentTable().columns" :key="col">
                                                <th x-text="col"></th>
                                            </template>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="(row, rIndex) in currentTable().rows" :key="rIndex">
                                            <tr>
                                                <template x-for="(cell, cIndex) in row" :key="cIndex">
                                                    <td x-text="cell"></td>
                                                </template>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>

    {{-- Umrah & Hajj → Hotel Vouchers (Livewire) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'hotel-vouchers' && activeOption === 'hotel-vouchers' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <section class="module-workspace__hero" style="margin-bottom: 16px;">
            <div class="module-workspace__hero-glow" aria-hidden="true"></div>
            <div class="module-workspace__hero-main">
                <p class="module-workspace__eyebrow">
                    <span class="module-workspace__eyebrow-dot"></span>
                    Module workspace
                </p>
                <h2 class="module-workspace__title">Umrah &amp; Hajj Management</h2>
                <p class="module-workspace__desc">Create vouchers and manage hotel allotments.</p>
            </div>
            <div class="module-workspace__hero-badge">
                <span class="module-card__status-dot"></span>
                Active
            </div>
        </section>
        <livewire:admin.umrah.hotel-vouchers />
    </div>

    {{-- Umrah → Sale form (no Excel) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'hotel-vouchers' && activeOption === 'umrah-sales-report' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.accounts.umrah-sale-report :entry-only="true" access-module="hotel-vouchers" access-feature="umrah-sales-report" key="umrah-sales-form" />
    </div>

    {{-- Import Ticket Details (Livewire — must be in page HTML on load, not inside Alpine x-if) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'ticketing' && activeOption === 'import-ticket-details' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.ticketing.import-ticket-details />
    </div>

    {{-- Ticketing → Sales form (no Excel) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'ticketing' && activeOption === 'reports' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.accounts.sales-report :entry-only="true" access-module="ticketing" access-feature="reports" key="ticketing-sales-report" />
    </div>

    {{-- Study & Visit Visa → Visit Visa form --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'study-visit-visa' && activeOption === 'visa-sales-report' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.accounts.visit-visa-sale-report :entry-only="true" access-module="study-visit-visa" access-feature="visa-sales-report" key="visa-sales-form" />
    </div>

    {{-- Study & Visit Visa → Study Visa form --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'study-visit-visa' && activeOption === 'study-visa-sales-report' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.accounts.study-visa-sale-report :entry-only="true" access-module="study-visit-visa" access-feature="study-visa-sales-report" key="study-visa-sales-form" />
    </div>

    {{-- Accounts → Payments (Livewire) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'accounts' && activeOption === 'payments' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.accounts.payment-entries />
    </div>

    {{-- Accounts → Bank Accounts (Livewire) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'accounts' && activeOption === 'bank-accounts' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.accounts.manage-receiving-accounts />
    </div>

    {{-- Accounts → Invoices (Livewire) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'accounts' && activeOption === 'invoices' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.accounts.create-invoice />
    </div>

    {{-- Accounts → Sales Report (Livewire) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'accounts' && activeOption === 'reports' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.accounts.sales-report key="accounts-sales-report" />
    </div>

    {{-- Accounts → Umrah Sale Report (Livewire) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'accounts' && activeOption === 'umrah-sales-report' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.accounts.umrah-sale-report key="accounts-umrah-sale-report" />
    </div>

    {{-- Accounts → Visit Visa (Livewire) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'accounts' && activeOption === 'visa-sales-report' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.accounts.visit-visa-sale-report key="accounts-visa-sale-report" />
    </div>

    {{-- Accounts → Study Visa (Livewire) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'accounts' && activeOption === 'study-visa-sales-report' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.accounts.study-visa-sale-report key="accounts-study-visa-sale-report" />
    </div>

    {{-- My Daily Attendance (profile menu OR Attendance module) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="(viewingMyAttendance || (activeModule === 'attendance' && activeOption === 'my-daily-attendance')) && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.attendance.my-daily-attendance />
    </div>

    {{-- Staff Attendance (admin / super_admin) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'attendance' && activeOption === 'staff-daily-attendance' && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.attendance.staff-daily-attendance />
    </div>

    {{-- Office Settings (Attendance → Office Settings) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'attendance' && activeOption === 'office-settings'"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.attendance.office-settings />
    </div>

    {{-- Apply Leave (Attendance → Apply Leave) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'attendance' && activeOption === 'apply-leave'"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.attendance.apply-leave />
    </div>

    {{-- Leave Approvals (Attendance → Leave Approvals) — admin / super_admin only --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'attendance' && activeOption === 'leave-approvals'"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.attendance.leave-approvals />
    </div>

    {{-- Holidays (Attendance → Holidays) — admin / super_admin only --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'attendance' && activeOption === 'holidays' && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.attendance.manage-holidays />
    </div>

    {{-- Salary Slips (Attendance → Salary Slips) — admin / super_admin only --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'attendance' && activeOption === 'salary-slips' && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.attendance.salary-slips />
    </div>

    {{-- Daily Visitors (register) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'daily-visitors' && activeOption === 'register' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.daily-visitors.register-visitor />
    </div>

    {{-- Daily Visitors (admin list) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'daily-visitors' && activeOption === 'list' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.daily-visitors.all-visitors />
    </div>

    {{-- My Visitors (desk staff — separate block) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'my-visitors' && activeOption === 'my-queue' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.daily-visitors.my-queue />
    </div>

    {{-- Reminders (staff: My Visitors; admin: Daily Visitors) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="(activeModule === 'my-visitors' || activeModule === 'daily-visitors') && activeOption === 'reminders-list' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.daily-visitors.my-reminders />
    </div>

    {{-- Manage Desks (Settings → Manage Desks) --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="activeModule === 'settings' && activeOption === 'desks' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.settings.manage-desks />
    </div>

    {{-- My Account (profile menu) — email / password --}}
    <div
        class="dashboard-view dashboard-view--panel"
        x-show="viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.settings.my-account />
    </div>

</div>
@endsection