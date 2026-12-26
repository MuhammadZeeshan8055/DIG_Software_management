<div
    class="sales-report-page"
    @visa-sales-report-panel-opened.window="$wire.$refresh()"
    x-data="{ panel: 'form' }"
>
    @if ($denied ?? false)
        <div class="data-panel">
            <p>You do not have access to Visit Visa. Ask an admin to enable it in Manage Users.</p>
        </div>
    @elseif ($tableMissing ?? false)
        <div class="data-panel">
            <p>Visit Visa table is not ready yet. Run <code>php artisan migrate</code> and refresh this page.</p>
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
            <x-admin-toast type="error" title="Could not save" wire-property="errorMessage" :seconds="7">
                {{ $errorMessage }}
            </x-admin-toast>
        @endif

        <div class="data-panel import-ticket__panel" style="margin-bottom: 16px;">
            <div class="data-panel__head sales-report__head">
                <div>
                    <h3 class="data-panel__title">Visit Visa</h3>
                    <p class="import-ticket__hint">
                        Remaining = Final Rate − Advance. Profit = Final Rate − DIG Rate.
                    </p>
                </div>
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

                <div class="sales-report__import-panel">
                    <form
                        wire:submit.prevent="saveEntry"
                        class="sales-report-entry"
                        wire:key="visa-sale-form-{{ $entryOnly ? 'mine' : 'all' }}-{{ $editingId ?? 'new' }}"
                        x-data="{
                            n(v) { return parseFloat(String(v ?? '0').replace(/,/g, '')) || 0; },
                            digRate: @js($dig_rate),
                            finalRate: @js($final_rate),
                            advance: @js($advance),
                            remaining() { return (this.n(this.finalRate) - this.n(this.advance)).toFixed(2); },
                            profit() { return (this.n(this.finalRate) - this.n(this.digRate)).toFixed(2); }
                        }"
                    >
                        <section class="sales-report-entry__section">
                            <header class="sales-report-entry__head">
                                <h4 class="sales-report-entry__title">1. Applicant details</h4>
                            </header>
                            <div class="sales-report-entry__grid">
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Date</span>
                                    <input type="date" class="import-ticket__input" wire:model="sale_date">
                                    @error('sale_date') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">File Number</span>
                                    <input type="text" class="import-ticket__input" wire:model="file_number" placeholder="Unique file number">
                                    @error('file_number') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Applicant Name</span>
                                    <input type="text" class="import-ticket__input" wire:model="applicant_name" placeholder="Applicant name">
                                    @error('applicant_name') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Contact</span>
                                    <input type="text" class="import-ticket__input" wire:model="contact" placeholder="Phone / WhatsApp">
                                    @error('contact') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Email</span>
                                    <input type="email" class="import-ticket__input" wire:model="email" placeholder="Email">
                                    @error('email') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Country</span>
                                    <input type="text" class="import-ticket__input" wire:model="country" placeholder="Country">
                                    @error('country') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                                <label class="import-ticket__field sales-report-entry__span-full">
                                    <span class="import-ticket__label">Address</span>
                                    <input type="text" class="import-ticket__input" wire:model="address" placeholder="Address">
                                    @error('address') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                            </div>
                        </section>

                        <section class="sales-report-entry__section">
                            <header class="sales-report-entry__head">
                                <h4 class="sales-report-entry__title">2. Amounts</h4>
                            </header>
                            <div class="sales-report-entry__grid sales-report-entry__grid--4">
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">DIG Rate</span>
                                    <input type="number" step="0.01" class="import-ticket__input" wire:model="dig_rate" x-model="digRate" placeholder="0">
                                    @error('dig_rate') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Final Rate</span>
                                    <input type="number" step="0.01" class="import-ticket__input" wire:model="final_rate" x-model="finalRate" placeholder="0">
                                    @error('final_rate') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Advance</span>
                                    <input type="number" step="0.01" class="import-ticket__input" wire:model="advance" x-model="advance" placeholder="0">
                                    @error('advance') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Remaining (auto)</span>
                                    <input type="text" class="import-ticket__input sales-report-entry__readonly" :value="remaining()" readonly tabindex="-1">
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Profit (auto)</span>
                                    <input type="text" class="import-ticket__input sales-report-entry__readonly" :value="profit()" readonly tabindex="-1">
                                </label>
                            </div>
                        </section>

                        <section class="sales-report-entry__section">
                            <header class="sales-report-entry__head">
                                <h4 class="sales-report-entry__title">3. Status &amp; remarks</h4>
                            </header>
                            <div class="sales-report-entry__grid">
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Status</span>
                                    <select class="import-ticket__input" wire:model="status">
                                        @foreach ($statuses as $statusOption)
                                            <option value="{{ $statusOption }}">{{ $statusOption }}</option>
                                        @endforeach
                                    </select>
                                    @error('status') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                                <label class="import-ticket__field sales-report-entry__span-2">
                                    <span class="import-ticket__label">Remarks</span>
                                    <textarea class="import-ticket__input sales-report-entry__textarea" wire:model="remarks" rows="2" placeholder="Remarks"></textarea>
                                    @error('remarks') <span class="import-ticket__error">{{ $message }}</span> @enderror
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
            </div>
        </div>

        @unless ($entryOnly)
        <div class="stat-grid sales-report__stats sales-report__stats--4" style="margin-bottom: 16px;">
            <article class="stat-card stat-card--amber" style="--stat-i: 0">
                <div class="stat-card__top"><p class="stat-card__label">DIG Rate (PKR)</p></div>
                <p class="stat-card__value">{{ $currency }} {{ number_format($totals['dig_rate'], 2) }}</p>
                <p class="stat-card__hint">{{ number_format($totals['entries'], 0) }} entries</p>
            </article>
            <article class="stat-card" style="--stat-i: 1">
                <div class="stat-card__top"><p class="stat-card__label">Final Rate (PKR)</p></div>
                <p class="stat-card__value">{{ $currency }} {{ number_format($totals['final_rate'], 2) }}</p>
                <p class="stat-card__hint">Advance {{ $currency }} {{ number_format($totals['advance'], 2) }}</p>
            </article>
            <article class="stat-card stat-card--navy" style="--stat-i: 2">
                <div class="stat-card__top"><p class="stat-card__label">Remaining (PKR)</p></div>
                <p class="stat-card__value">{{ $currency }} {{ number_format($totals['remaining'], 2) }}</p>
                <p class="stat-card__hint">Final Rate − Advance</p>
            </article>
            <article class="stat-card {{ $totals['profit'] < 0 ? 'stat-card--red' : 'stat-card--green' }}" style="--stat-i: 3">
                <div class="stat-card__top"><p class="stat-card__label">Profit (PKR)</p></div>
                <p class="stat-card__value">{{ $currency }} {{ number_format($totals['profit'], 2) }}</p>
                <p class="stat-card__hint">Final Rate − DIG Rate</p>
            </article>
        </div>
        @endunless

        <div class="data-panel">
            <div class="data-panel__head">
                <h3 class="data-panel__title">{{ $entryOnly ? 'My visit visa entries' : 'Visit Visa entries' }} · {{ $this->monthLabel() }}</h3>
                <span class="add-account__count">{{ $entries->count() }} shown</span>
            </div>

            <div class="data-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>File Number</th>
                            <th>Applicant Name</th>
                            <th>Contact</th>
                            <th>Email</th>
                            <th>Country</th>
                            <th>DIG Rate</th>
                            <th>Final Rate</th>
                            <th>Advance</th>
                            <th>Remaining</th>
                            <th>Profit</th>
                            <th>Status</th>
                            <th>Remarks</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($entries as $entry)
                            @php
                                $rowRemaining = round((float) $entry->final_rate - (float) $entry->advance, 2);
                                $rowProfit = round((float) $entry->final_rate - (float) $entry->dig_rate, 2);
                                $canChange = auth()->user()->isAdmin() || (int) $entry->user_id === (int) auth()->id();
                                $deleteEvent = $entryOnly ? 'confirm-delete-visa-form-sales' : 'confirm-delete-visa-sales';
                            @endphp
                            <tr wire:key="visa-sale-entry-{{ $entryOnly ? 'mine' : 'all' }}-{{ $entry->id }}">
                                <td>{{ optional($entry->sale_date)->format('d-M-y') }}</td>
                                <td>{{ $entry->file_number }}</td>
                                <td>{{ $entry->applicant_name }}</td>
                                <td>{{ $entry->contact ?: '—' }}</td>
                                <td>{{ $entry->email ?: '—' }}</td>
                                <td>{{ $entry->country ?: '—' }}</td>
                                <td>{{ number_format((float) $entry->dig_rate, 2) }}</td>
                                <td>{{ number_format((float) $entry->final_rate, 2) }}</td>
                                <td>{{ number_format((float) $entry->advance, 2) }}</td>
                                <td>{{ number_format($rowRemaining, 2) }}</td>
                                <td>{{ number_format($rowProfit, 2) }}</td>
                                <td>{{ $entry->status ?: '—' }}</td>
                                <td>{{ $entry->remarks ?: '—' }}</td>
                                <td class="manage-users-actions">
                                    @if ($canChange)
                                        <button
                                            type="button"
                                            class="payment-actions__btn"
                                            wire:click="startEdit({{ $entry->id }})"
                                        >Edit</button>
                                        <button
                                            type="button"
                                            class="payment-actions__btn payment-actions__btn--danger"
                                            @click="$dispatch('{{ $deleteEvent }}', {
                                                id: {{ $entry->id }},
                                                title: 'Delete sale entry?',
                                                message: 'This visit visa row will be permanently removed from the report.'
                                            })"
                                        >Delete</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14">
                                    No visit visa sales for this month yet. Add an entry above.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-confirm-delete-modal event="{{ $entryOnly ? 'confirm-delete-visa-form-sales' : 'confirm-delete-visa-sales' }}" />
    @endif
</div>
