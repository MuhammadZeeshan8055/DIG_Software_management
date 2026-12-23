<div
    class="sales-report-page"
    @sales-report-panel-opened.window="$wire.$refresh()"
    x-data="{ panel: null }"
    x-effect="document.body.classList.toggle('mu-modal-open', !!$wire.showReplaceConfirm)"
    x-on:destroy="document.body.classList.remove('mu-modal-open')"
>
    @if ($denied ?? false)
        <div class="data-panel">
            <p>You do not have access to Sales Report. Ask an admin to enable it in Manage Users.</p>
        </div>
    @else

        @if ($successMessage)
            <x-admin-toast
                :title="str_starts_with($successMessage, 'Deleted') ? 'Deleted' : 'Saved'"
                wire-property="successMessage"
                :seconds="5"
            >
                {{ $successMessage }}
            </x-admin-toast>
        @endif

        @if ($errorMessage)
            <x-admin-toast type="error" title="Import failed" wire-property="errorMessage" :seconds="7">
                {{ $errorMessage }}
            </x-admin-toast>
        @endif

        <div class="data-panel import-ticket__panel" style="margin-bottom: 16px;">
            <div class="data-panel__head sales-report__head">
                <div>
                    <h3 class="data-panel__title">Sales Report</h3>
                    <p class="import-ticket__hint">
                        @if ($entryOnly)
                            Add a sale. Profit = Received − Payable.
                        @else
                            Add a sale by form or import Excel. Profit = Received − Payable.
                        @endif
                    </p>
                </div>
                @unless ($entryOnly)
                <div class="sales-report__toggles">
                    <button
                        type="button"
                        class="sales-report__toggle"
                        :class="{ 'sales-report__toggle--active': panel === 'form' }"
                        @click="panel = panel === 'form' ? null : 'form'"
                    >Add entry</button>
                    <button
                        type="button"
                        class="sales-report__toggle"
                        :class="{ 'sales-report__toggle--active': panel === 'import' }"
                        @click="panel = panel === 'import' ? null : 'import'"
                    >Import Excel</button>
                </div>
                @endunless
            </div>

            <div class="import-ticket__body sales-report__body">
                <div class="sales-report__toolbar">
                    <label class="import-ticket__field sales-report__month-field">
                        <span class="import-ticket__label">Report month</span>
                        <input
                            type="month"
                            class="import-ticket__input"
                            wire:model.live="report_month"
                        >
                    </label>
                </div>

                {{-- Manual entry form --}}
                <div
                    class="sales-report__import-panel"
                    @unless ($entryOnly)
                        x-show="panel === 'form' || $wire.editingId"
                        x-cloak
                        style="display: none;"
                    @endunless
                >
                    <form
                        wire:submit.prevent="saveEntry"
                        class="sales-report-entry"
                        wire:key="sale-form-{{ $editingId ?? 'new' }}"
                        x-data="{
                            n(v) { return parseFloat(String(v ?? '0').replace(/,/g, '')) || 0; },
                            payable: @js($payable),
                            received: @js($received),
                            profit() { return (this.n(this.received) - this.n(this.payable)).toFixed(2); }
                        }"
                    >
                        {{-- Section: Basic trip details --}}
                        <section class="sales-report-entry__section">
                            <header class="sales-report-entry__head">
                                <h4 class="sales-report-entry__title">1. Passenger &amp; flight</h4>
                            </header>
                            <div class="sales-report-entry__grid">
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Date</span>
                                    <input type="date" class="import-ticket__input" wire:model="sale_date">
                                    @error('sale_date') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Passenger Name</span>
                                    <input type="text" class="import-ticket__input" wire:model="passenger_name" placeholder="Passenger name">
                                    @error('passenger_name') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Sector</span>
                                    <input type="text" class="import-ticket__input" wire:model="sector" placeholder="e.g. LHE-JED">
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Airline</span>
                                    <input type="text" class="import-ticket__input" wire:model="airline" placeholder="Airline">
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Via / PNR</span>
                                    <input type="text" class="import-ticket__input" wire:model="via" placeholder="PNR / Via">
                                </label>
                            </div>
                        </section>

                        {{-- Section: Amounts — Profit = Received − Payable --}}
                        <section class="sales-report-entry__section">
                            <header class="sales-report-entry__head">
                                <h4 class="sales-report-entry__title">2. Amounts</h4>
                            </header>
                            <div class="sales-report-entry__grid sales-report-entry__grid--4">
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Payable</span>
                                    <input type="number" step="0.01" class="import-ticket__input" wire:model="payable" x-model="payable" placeholder="0">
                                    @error('payable') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Received</span>
                                    <input type="number" step="0.01" class="import-ticket__input" wire:model="received" x-model="received" placeholder="0">
                                    @error('received') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Profit (auto)</span>
                                    <input type="text" class="import-ticket__input sales-report-entry__readonly" :value="profit()" readonly tabindex="-1">
                                </label>
                            </div>
                        </section>

                        <div class="sales-report-entry__footer">
                            <button type="submit" class="hero-btn hero-btn--primary" wire:loading.attr="disabled" wire:target="saveEntry">
                                <span wire:loading.remove wire:target="saveEntry">{{ $editingId ? 'Update entry' : 'Save entry' }}</span>
                                <span wire:loading wire:target="saveEntry">Saving...</span>
                            </button>
                            @if ($editingId)
                                <button type="button" class="hero-btn hero-btn--secondary" wire:click="cancelEdit">Cancel</button>
                            @endif
                        </div>
                    </form>
                </div>

                @unless ($entryOnly)
                {{-- Excel import --}}
                <div
                    class="sales-report__import-panel"
                    x-show="panel === 'import'"
                    x-cloak
                    style="display: none;"
                >
                    <form wire:submit.prevent="requestImport" class="import-ticket__upload">
                        <p class="import-ticket__label">Travel sales report</p>

                        <label
                            for="excelFile"
                            @class([
                                'import-ticket__dropzone',
                                'import-ticket__dropzone--has-file' => (bool) $excelFile,
                            ])
                        >
                            <input
                                id="excelFile"
                                type="file"
                                accept=".xls,.xlsx,.csv,.html,.htm,text/html,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                                wire:model="excelFile"
                                class="import-ticket__file-input"
                            >

                            <span class="import-ticket__dropzone-icon" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                    <polyline points="14 2 14 8 20 8"/>
                                    <path d="M8 13h8M8 17h5"/>
                                </svg>
                            </span>

                            <span class="import-ticket__dropzone-text">
                                @if ($excelFile)
                                    <strong class="import-ticket__file-name">{{ $excelFile->getClientOriginalName() }}</strong>
                                    <span class="import-ticket__file-hint">Report selected — click to replace</span>
                                @else
                                    <strong class="import-ticket__file-name">Upload travel report</strong>
                                    <span class="import-ticket__file-hint">.xls / .xlsx / .csv · Excel HTML .xls supported · up to 20 MB</span>
                                @endif
                            </span>

                            <span class="import-ticket__browse-btn">Browse</span>
                        </label>

                        <div class="sales-report__columns">
                            <p class="sales-report__columns-title">Expected columns</p>
                            <div class="sales-report__column-chips" aria-label="Report columns">
                                <span>DATE</span>
                                <span>PASSENGER NAME</span>
                                <span>SECTOR</span>
                                <span>AIRLINE</span>
                                <span>PAYABLE</span>
                                <span>RECEIVED</span>
                                <span>VIA</span>
                            </div>
                            <p class="sales-report__columns-hint">
                                Profit = RECEIVED − PAYABLE. Rows named TOTAL or BALANCE are ignored.
                            </p>
                        </div>

                        @error('excelFile')
                            <p class="import-ticket__error">{{ $message }}</p>
                        @enderror
                        @error('report_month')
                            <p class="import-ticket__error">{{ $message }}</p>
                        @enderror

                        <div wire:loading wire:target="excelFile" class="import-ticket__loading">
                            <span class="import-ticket__loading-dot"></span>
                            Uploading file...
                        </div>

                        <div class="import-ticket__actions" style="margin-top: 14px;">
                            <button
                                type="submit"
                                class="hero-btn hero-btn--primary"
                                wire:loading.attr="disabled"
                                wire:target="requestImport,importSheetReplacing,excelFile"
                                @disabled(! $excelFile)
                            >
                                <span wire:loading.remove wire:target="requestImport,importSheetReplacing">Import sheet</span>
                                <span wire:loading wire:target="requestImport,importSheetReplacing">Working...</span>
                            </button>
                        </div>
                    </form>
                </div>
                @endunless
            </div>
        </div>

        @unless ($entryOnly)
        {{-- Summary cards — Payable, Received, Profit (Received − Payable) --}}
        <div class="stat-grid sales-report__stats" style="margin-bottom: 16px;">
            <article class="stat-card stat-card--amber" style="--stat-i: 0">
                <div class="stat-card__top"><p class="stat-card__label">Payable (PKR)</p></div>
                <p class="stat-card__value">{{ $currency }} {{ number_format($totals['payable'], 2) }}</p>
                <p class="stat-card__hint">{{ number_format($totals['entries'], 0) }} entries</p>
            </article>
            <article class="stat-card" style="--stat-i: 1">
                <div class="stat-card__top"><p class="stat-card__label">Received (PKR)</p></div>
                <p class="stat-card__value">{{ $currency }} {{ number_format($totals['received'], 2) }}</p>
                <p class="stat-card__hint">From report</p>
            </article>
            <article class="stat-card {{ $totals['profit'] < 0 ? 'stat-card--red' : 'stat-card--green' }}" style="--stat-i: 2">
                <div class="stat-card__top"><p class="stat-card__label">Profit (PKR)</p></div>
                <p class="stat-card__value">{{ $currency }} {{ number_format($totals['profit'], 2) }}</p>
                <p class="stat-card__hint">Received − Payable</p>
            </article>
        </div>
        @endunless

        {{-- Entries table --}}
        <div class="data-panel">
            <div class="data-panel__head">
                <h3 class="data-panel__title">{{ $entryOnly ? 'My sales entries' : 'Sales entries' }}</h3>
                <span class="add-account__count">{{ $entries->count() }} shown</span>
            </div>

            <div class="data-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Passenger Name</th>
                            <th>Sector</th>
                            <th>Airline</th>
                            <th>Payable</th>
                            <th>Received</th>
                            <th>Via</th>
                            <th>Profit</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($entries as $entry)
                            @php
                                $rowProfit = round((float) $entry->received - (float) $entry->payable, 2);
                                $canChange = auth()->user()->isAdmin() || (int) $entry->user_id === (int) auth()->id();
                                $deleteEvent = $entryOnly ? 'confirm-delete-ticketing-sales' : 'confirm-delete-sales';
                            @endphp
                            <tr wire:key="sale-entry-{{ $entryOnly ? 'mine' : 'all' }}-{{ $entry->id }}">
                                <td>{{ optional($entry->sale_date)->format('d-M-y') }}</td>
                                <td>{{ $entry->passenger_name }}</td>
                                <td>{{ $entry->sector ? $entry->sector : '—' }}</td>
                                <td>{{ $entry->airline ? $entry->airline : '—' }}</td>
                                <td>{{ number_format((float) $entry->payable, 2) }}</td>
                                <td>{{ number_format((float) $entry->received, 2) }}</td>
                                <td>{{ $entry->via ? $entry->via : '—' }}</td>
                                <td>{{ number_format($rowProfit, 2) }}</td>
                                <td class="manage-users-actions">
                                    @if ($canChange)
                                        <button
                                            type="button"
                                            class="payment-actions__btn"
                                            wire:click="startEdit({{ $entry->id }})"
                                            @click="panel = 'form'"
                                        >Edit</button>
                                        <button
                                            type="button"
                                            class="payment-actions__btn payment-actions__btn--danger"
                                            @click="$dispatch('{{ $deleteEvent }}', {
                                                id: {{ $entry->id }},
                                                title: 'Delete sale entry?',
                                                message: 'This sales row will be permanently removed from the report.'
                                            })"
                                        >Delete</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">
                                    @if ($entryOnly)
                                        No sales for this month yet. Add an entry above.
                                    @else
                                        No sales for this month yet. Add an entry or import Excel above.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-confirm-delete-modal event="{{ $entryOnly ? 'confirm-delete-ticketing-sales' : 'confirm-delete-sales' }}" />

        @if ($showReplaceConfirm)
            <div
                class="mu-modal confirm-delete-modal"
                wire:key="sales-replace-confirm"
                x-transition:enter="confirm-delete-modal-enter"
                x-transition:enter-start="confirm-delete-modal-enter-start"
                x-transition:enter-end="confirm-delete-modal-enter-end"
                wire:keydown.escape.window="cancelReplaceConfirm"
            >
                <button
                    type="button"
                    class="mu-modal__backdrop"
                    wire:click="cancelReplaceConfirm"
                    aria-label="Close"
                ></button>

                <div class="mu-modal__dialog confirm-delete-modal__dialog confirm-delete-modal__dialog--pop" role="dialog" aria-modal="true">
                    <div class="mu-modal__head">
                        <div class="confirm-delete-modal__head-main">
                            <span class="confirm-delete-modal__icon" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M3 6h18M8 6V4a2 2 0 0 0 2-2h4a2 2 0 0 0 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                    <path d="M10 11v6M14 11v6"/>
                                </svg>
                            </span>
                            <h3 class="mu-modal__title">{{ $replaceConfirmTitle }}</h3>
                        </div>
                        <button type="button" class="mu-modal__close" wire:click="cancelReplaceConfirm" aria-label="Close">&times;</button>
                    </div>

                    <div class="confirm-delete-modal__body">
                        <p>{{ $replaceConfirmMessage }}</p>
                    </div>

                    <div class="mu-modal__footer">
                        <button type="button" class="payment-actions__btn" wire:click="cancelReplaceConfirm">Cancel</button>
                        <button
                            type="button"
                            class="hero-btn confirm-delete-modal__confirm"
                            wire:click="importSheetReplacing"
                            wire:loading.attr="disabled"
                            wire:target="importSheetReplacing"
                        >
                            <span wire:loading.remove wire:target="importSheetReplacing">Yes, replace</span>
                            <span wire:loading wire:target="importSheetReplacing">Replacing...</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif

    @endif
</div>
