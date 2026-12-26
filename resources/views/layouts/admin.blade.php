@php
$modulesList = $modules ?? config('admin.modules', []);
$modulesMap = collect($modulesList)->keyBy('key')->all();
$workspace = $workspace ?? config('admin_workspace', []);
$sidebarIconNames = collect($modulesList)
    ->flatMap(function (array $module) {
        return collect($module['children'] ?? [])
            ->pluck('icon')
            ->push($module['icon'] ?? null);
    })
    ->push('grid', 'chart', 'file-text')
    ->filter()
    ->unique()
    ->values();
$sidebarIcons = $sidebarIconNames->mapWithKeys(function (string $name) {
    return [$name => view('components.admin-icon', ['name' => $name, 'size' => 15])->render()];
})->all();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') — DHOTHAR</title>

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=3">
    <link rel="shortcut icon" type="image/png" href="{{ asset('favicon.png') }}?v=3">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    @livewireStyles
</head>

<body
    class="admin-body"
    @open-my-attendance.window="openMyAttendance()"
    @open-my-account.window="openMyAccount()"
    @open-notification-nav.window="
        if ($event.detail?.module && modules[$event.detail.module]) {
            openModule($event.detail.module);
            if ($event.detail.option) {
                selectOption($event.detail.option);
                $nextTick(() => {
                    if ($event.detail.option === 'leave-approvals') {
                        window.dispatchEvent(new CustomEvent('leave-approvals-panel-opened'));
                    }
                    if ($event.detail.option === 'apply-leave') {
                        window.dispatchEvent(new CustomEvent('apply-leave-panel-opened'));
                    }
                    if ($event.detail.option === 'invoices') {
                        window.dispatchEvent(new CustomEvent('invoices-panel-opened'));
                    }
                    if ($event.detail.option === 'reports') {
                        window.dispatchEvent(new CustomEvent('sales-report-panel-opened'));
                    }
                    if ($event.detail.option === 'umrah-sales-report') {
                        window.dispatchEvent(new CustomEvent('umrah-sales-report-panel-opened'));
                    }
                    if ($event.detail.option === 'visa-sales-report') {
                        window.dispatchEvent(new CustomEvent('visa-sales-report-panel-opened'));
                    }
                    if ($event.detail.option === 'study-visa-sales-report') {
                        window.dispatchEvent(new CustomEvent('study-visa-sales-report-panel-opened'));
                    }
                    if ($event.detail.option === 'my-queue') {
                        window.dispatchEvent(new CustomEvent('my-queue-panel-opened'));
                    }
                    if ($event.detail.option === 'reminders-list') {
                        window.dispatchEvent(new CustomEvent('reminders-panel-opened'));
                    }
                    if ($event.detail.option === 'register') {
                        window.dispatchEvent(new CustomEvent('daily-visitors-panel-opened'));
                    }
                });
            }
        }
    "
    x-data="{
        sidebarOpen: false,
        activeModule: null,
        activeOption: null,
        viewingMyAttendance: false,
        viewingMyAccount: false,
        modules: @js($modulesMap),
        workspace: @js($workspace),
        sidebarIcons: @js($sidebarIcons),
        lastPageKey: 'dhothar_last_page',

        init() {
            document.body.classList.remove('mu-modal-open');

            // Prefer URL (?m=&o= or ?v=) so refresh / share / debug stay on the same screen
            if (this.openFromUrl()) {
                return;
            }

            this.openLastPage();
        },

        // Keep address bar in sync: /dashboard?m=daily-visitors&o=register
        syncUrl() {
            const params = new URLSearchParams();

            if (this.viewingMyAttendance) {
                params.set('v', 'my-attendance');
            } else if (this.viewingMyAccount) {
                params.set('v', 'my-account');
            } else if (this.activeModule) {
                params.set('m', this.activeModule);
                if (this.activeOption) {
                    params.set('o', this.activeOption);
                }
            }

            const qs = params.toString();
            const next = qs ? (window.location.pathname + '?' + qs) : window.location.pathname;

            if (next !== (window.location.pathname + window.location.search)) {
                history.replaceState({}, '', next);
            }
        },

        // Remember current page in browser (survives refresh) + update URL
        saveLastPage() {
            if (this.viewingMyAttendance) {
                localStorage.setItem(this.lastPageKey, JSON.stringify({ view: 'my-attendance' }));
                this.syncUrl();
                return;
            }

            if (this.viewingMyAccount) {
                localStorage.setItem(this.lastPageKey, JSON.stringify({ view: 'my-account' }));
                this.syncUrl();
                return;
            }

            if (! this.activeModule) {
                localStorage.removeItem(this.lastPageKey);
                this.syncUrl();
                return;
            }

            localStorage.setItem(this.lastPageKey, JSON.stringify({
                module: this.activeModule,
                option: this.activeOption,
            }));
            this.syncUrl();
        },

        // Restore from ?m=&o= or ?v= (returns true if applied)
        openFromUrl() {
            const params = new URLSearchParams(window.location.search);
            const view = params.get('v');
            const module = params.get('m');
            const option = params.get('o');

            if (view === 'my-attendance' || view === 'my-account') {
                this.applyPage({ view });
                return true;
            }

            if (module && this.modules[module]) {
                this.applyPage({ module, option: option || null });
                return true;
            }

            return false;
        },

        // Open last page after refresh (localStorage fallback)
        openLastPage() {
            const saved = localStorage.getItem(this.lastPageKey);
            if (! saved) {
                return;
            }

            let page;
            try {
                page = JSON.parse(saved);
            } catch (e) {
                localStorage.removeItem(this.lastPageKey);
                return;
            }

            this.applyPage(page);
        },

        applyPage(page) {
            if (! page) {
                return;
            }

            if (page.view === 'my-attendance') {
                this.viewingMyAttendance = true;
                this.viewingMyAccount = false;
                this.activeModule = null;
                this.activeOption = null;
                this.syncUrl();
                this.$nextTick(() => {
                    window.dispatchEvent(new CustomEvent('my-attendance-opened'));
                });
                return;
            }

            if (page.view === 'my-account') {
                this.viewingMyAccount = true;
                this.viewingMyAttendance = false;
                this.activeModule = null;
                this.activeOption = null;
                this.syncUrl();
                return;
            }

            if (! page.module || ! this.modules[page.module]) {
                return;
            }

            this.viewingMyAttendance = false;
            this.viewingMyAccount = false;
            this.activeModule = page.module;
            this.activeOption = page.option || null;
            this.syncUrl();
            this.firePanelOpened(this.activeOption);
        },

        firePanelOpened(option) {
            if (! option) {
                return;
            }

            const events = {
                'import-ticket-details': 'import-ticket-panel-opened',
                'payments': 'payments-panel-opened',
                'bank-accounts': 'bank-accounts-panel-opened',
                'invoices': 'invoices-panel-opened',
                'reports': 'sales-report-panel-opened',
                'umrah-sales-report': 'umrah-sales-report-panel-opened',
                'visa-sales-report': 'visa-sales-report-panel-opened',
                'study-visa-sales-report': 'study-visa-sales-report-panel-opened',
                'users': 'users-panel-opened',
                'desks': 'desks-panel-opened',
                'leave-approvals': 'leave-approvals-panel-opened',
                'apply-leave': 'apply-leave-panel-opened',
                'salary-slips': 'salary-slips-panel-opened',
                'my-daily-attendance': 'my-attendance-opened',
                'register': 'daily-visitors-panel-opened',
                'list': 'all-visitors-panel-opened',
                'my-queue': 'my-queue-panel-opened',
                'reminders-list': 'reminders-panel-opened',
            };

            const eventName = events[option];
            if (! eventName) {
                return;
            }

            this.$nextTick(() => {
                window.dispatchEvent(new CustomEvent(eventName));
            });
        },

        navIcon(name) {
            return this.sidebarIcons[name] || this.sidebarIcons['file-text'] || '';
        },

        currentModule() {
            return this.activeModule ? (this.modules[this.activeModule] || null) : null;
        },
        currentWorkspace() {
            return this.activeModule ? (this.workspace[this.activeModule] || null) : null;
        },
        currentStats() {
            return this.currentWorkspace()?.stats || [];
        },
        currentTrend() {
            return this.currentWorkspace()?.trend || null;
        },
        currentShare() {
            return this.currentWorkspace()?.share || null;
        },
        currentTable() {
            if (!this.activeModule || !this.activeOption) return null;
            return (this.currentWorkspace()?.tables || {})[this.activeOption] || null;
        },
        trendPoints() {
            const trend = this.currentTrend();
            if (!trend?.values?.length) return '';
            const vals = trend.values;
            const max = Math.max(...vals, 1);
            const w = 320;
            const h = 120;
            const step = w / Math.max(vals.length - 1, 1);
            return vals.map((v, i) => {
                const x = (i * step).toFixed(1);
                const y = (h - ((v / max) * (h - 16)) - 8).toFixed(1);
                return x + ',' + y;
            }).join(' ');
        },
        trendArea() {
            const pts = this.trendPoints();
            if (!pts) return '';
            return '0,120 ' + pts + ' 320,120';
        },
        openModule(key) {
            if (!key || !this.modules[key]) return;
            window.dispatchEvent(new CustomEvent('close-ticket-view'));
            this.viewingMyAttendance = false;
            this.viewingMyAccount = false;
            this.activeModule = key;
            this.activeOption = null;

            // Single-screen modules — open first option (no Module Dashboard)
            if (key === 'daily-visitors' || key === 'my-visitors') {
                const mod = this.modules[key];
                const kids = (mod && mod.children) ? mod.children : [];
                if (kids.length > 0) {
                    this.activeOption = kids[0].key;
                    this.$nextTick(() => {
                        if (this.activeOption === 'register') {
                            window.dispatchEvent(new CustomEvent('daily-visitors-panel-opened'));
                        }
                        if (this.activeOption === 'my-queue') {
                            window.dispatchEvent(new CustomEvent('my-queue-panel-opened'));
                        }
                        if (this.activeOption === 'reminders-list') {
                            window.dispatchEvent(new CustomEvent('reminders-panel-opened'));
                        }
                    });
                }
            }

            this.saveLastPage();
            if (window.matchMedia('(max-width: 1024px)').matches) {
                this.sidebarOpen = true;
            }
        },
        openMyAttendance() {
            window.dispatchEvent(new CustomEvent('close-ticket-view'));
            this.activeModule = null;
            this.activeOption = null;
            this.sidebarOpen = false;
            this.viewingMyAccount = false;
            this.viewingMyAttendance = true;
            this.saveLastPage();
            this.$nextTick(() => {
                window.dispatchEvent(new CustomEvent('my-attendance-opened'));
            });
        },
        openMyAccount() {
            window.dispatchEvent(new CustomEvent('close-ticket-view'));
            this.activeModule = null;
            this.activeOption = null;
            this.sidebarOpen = false;
            this.viewingMyAttendance = false;
            this.viewingMyAccount = true;
            this.saveLastPage();
        },
        closeMyAttendance() {
            this.viewingMyAttendance = false;
            this.saveLastPage();
        },
        closeModule() {
            window.dispatchEvent(new CustomEvent('close-ticket-view'));
            this.activeModule = null;
            this.activeOption = null;
            this.viewingMyAttendance = false;
            this.viewingMyAccount = false;
            this.sidebarOpen = false;
            this.saveLastPage();
        },
        selectOption(key) {
            if (key !== 'import-ticket-details') {
                window.dispatchEvent(new CustomEvent('close-ticket-view'));
            }
            this.viewingMyAttendance = false;
            this.viewingMyAccount = false;
            this.activeOption = key;
            this.saveLastPage();
            if (key === 'import-ticket-details') {
                window.dispatchEvent(new CustomEvent('import-ticket-panel-opened'));
            }
            if (key === 'payments') {
                window.dispatchEvent(new CustomEvent('payments-panel-opened'));
            }
            if (key === 'bank-accounts') {
                window.dispatchEvent(new CustomEvent('bank-accounts-panel-opened'));
            }
            if (key === 'invoices') {
                window.dispatchEvent(new CustomEvent('invoices-panel-opened'));
            }
            if (key === 'reports') {
                window.dispatchEvent(new CustomEvent('sales-report-panel-opened'));
            }
            if (key === 'umrah-sales-report') {
                window.dispatchEvent(new CustomEvent('umrah-sales-report-panel-opened'));
            }
            if (key === 'visa-sales-report') {
                window.dispatchEvent(new CustomEvent('visa-sales-report-panel-opened'));
            }
            if (key === 'study-visa-sales-report') {
                window.dispatchEvent(new CustomEvent('study-visa-sales-report-panel-opened'));
            }
            if (key === 'users') {
                window.dispatchEvent(new CustomEvent('users-panel-opened'));
            }
            if (key === 'desks') {
                window.dispatchEvent(new CustomEvent('desks-panel-opened'));
            }
            if (key === 'my-daily-attendance') {
                window.dispatchEvent(new CustomEvent('my-attendance-opened'));
            }
            if (key === 'leave-approvals') {
                window.dispatchEvent(new CustomEvent('leave-approvals-panel-opened'));
            }
            if (key === 'apply-leave') {
                window.dispatchEvent(new CustomEvent('apply-leave-panel-opened'));
            }
            if (key === 'salary-slips') {
                window.dispatchEvent(new CustomEvent('salary-slips-panel-opened'));
            }
            if (key === 'register') {
                window.dispatchEvent(new CustomEvent('daily-visitors-panel-opened'));
            }
            if (key === 'list') {
                window.dispatchEvent(new CustomEvent('all-visitors-panel-opened'));
            }
            if (key === 'my-queue') {
                window.dispatchEvent(new CustomEvent('my-queue-panel-opened'));
            }
            if (key === 'reminders-list') {
                window.dispatchEvent(new CustomEvent('reminders-panel-opened'));
            }
            if (window.matchMedia('(max-width: 1024px)').matches) {
                this.sidebarOpen = false;
            }
        },
        clearOption() {
            // These modules have no Module Dashboard — keep first screen open
            if (this.activeModule === 'daily-visitors' || this.activeModule === 'my-visitors') {
                const mod = this.modules[this.activeModule];
                const kids = (mod && mod.children) ? mod.children : [];
                if (kids.length > 0) {
                    this.selectOption(kids[0].key);
                    return;
                }
            }
            this.activeOption = null;
            this.saveLastPage();
        }
    }">

    <div class="admin-shell">
        @include('admin.partials.sidebar')

        <div class="admin-main">
            @include('admin.partials.header')

            <div class="admin-content">
                @yield('content')
            </div>
        </div>
    </div>

    {{--
      Manage Users lives OUTSIDE admin-shell so the modal can cover header + sidebar.
      Uses x-show (not x-if) so Livewire stays mounted.
    --}}
    <div
        class="manage-users-layer"
        x-show="activeModule === 'settings' && activeOption === 'users' && !viewingMyAttendance && !viewingMyAccount"
        x-cloak
        x-transition.opacity.duration.200ms>
        <livewire:admin.settings.manage-users />
    </div>

    <div
        class="admin-overlay"
        x-show="sidebarOpen"
        x-transition.opacity
        @click="sidebarOpen = false"
        x-cloak></div>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    @livewireScripts
</body>

</html>