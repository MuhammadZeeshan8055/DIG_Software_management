<div
    class="sales-report-page"
    @study-visa-sales-report-panel-opened.window="$wire.$refresh()"
    x-data="{ panel: 'form' }"
>
    @if ($denied ?? false)
        <div class="data-panel">
            <p>You do not have access to Study Visa. Ask an admin to enable it in Manage Users.</p>
        </div>
    @elseif ($tableMissing ?? false)
        <div class="data-panel">
            <p>Study Visa table is not ready yet. Run <code>php artisan migrate</code> and refresh this page.</p>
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
                    <h3 class="data-panel__title">Study Visa</h3>
                    <p class="import-ticket__hint">
                        Remaining = Package − Advance.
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
                        wire:key="study-visa-sale-form-{{ $entryOnly ? 'mine' : 'all' }}-{{ $editingId ?? 'new' }}"
                        x-data="{
                            n(v) { return parseFloat(String(v ?? '0').replace(/,/g, '')) || 0; },
                            packageAmount: @js($package),
                            advance: @js($advance),
                            remaining() { return (this.n(this.packageAmount) - this.n(this.advance)).toFixed(2); }
                        }"
                    >
                        <section class="sales-report-entry__section">
                            <header class="sales-report-entry__head">
                                <h4 class="sales-report-entry__title">1. Student details</h4>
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
                                    <span class="import-ticket__label">Student Name</span>
                                    <input type="text" class="import-ticket__input" wire:model="student_name" placeholder="Student name">
                                    @error('student_name') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Father Name</span>
                                    <input type="text" class="import-ticket__input" wire:model="father_name" placeholder="Father name">
                                    @error('father_name') <span class="import-ticket__error">{{ $message }}</span> @enderror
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
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Programme</span>
                                    <input type="text" class="import-ticket__input" wire:model="programme" placeholder="Programme">
                                    @error('programme') <span class="import-ticket__error">{{ $message }}</span> @enderror
                                </label>
                            </div>
                        </section>

                        <section class="sales-report-entry__section">
                            <header class="sales-report-entry__head">
                                <h4 class="sales-report-entry__title">2. Amounts</h4>
                            </header>
                            <div class="sales-report-entry__grid sales-report-entry__grid--4">
                                <label class="import-ticket__field">
                                    <span class="import-ticket__label">Package</span>
                                    <input type="number" step="0.01" class="import-ticket__input" wire:model="package" x-model="packageAmount" placeholder="0">
                                    @error('package') <span class="import-ticket__error">{{ $message }}</span> @enderror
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
        <div class="stat-grid sales-report__stats" style="margin-bottom: 16px;">
            <article class="stat-card" style="--stat-i: 0">
                <div class="stat-card__top"><p class="stat-card__label">Package (PKR)</p></div>
                <p class="stat-card__value">{{ $currency }} {{ number_format($totals['package'], 2) }}</p>
                <p class="stat-card__hint">{{ number_format($totals['entries'], 0) }} entries</p>
            </article>
            <article class="stat-card stat-card--amber" style="--stat-i: 1">
                <div class="stat-card__top"><p class="stat-card__label">Advance (PKR)</p></div>
                <p class="stat-card__value">{{ $currency }} {{ number_format($totals['advance'], 2) }}</p>
                <p class="stat-card__hint">Received so far</p>
            </article>
            <article class="stat-card stat-card--navy" style="--stat-i: 2">
                <div class="stat-card__top"><p class="stat-card__label">Remaining (PKR)</p></div>
                <p class="stat-card__value">{{ $currency }} {{ number_format($totals['remaining'], 2) }}</p>
                <p class="stat-card__hint">Package − Advance</p>
            </article>
        </div>
        @endunless

        <div class="data-panel">
            <div class="data-panel__head">
                <h3 class="data-panel__title">{{ $entryOnly ? 'My study visa entries' : 'Study Visa entries' }} · {{ $this->monthLabel() }}</h3>
                <span class="add-account__count">{{ $entries->count() }} shown</span>
            </div>

            <div class="data-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>File Number</th>
                            <th>Student Name</th>
                            <th>Father Name</th>
                            <th>Contact</th>
                            <th>Email</th>
                            <th>Country</th>
                            <th>Programme</th>
                            <th>Package</th>
                            <th>Advance</th>
                            <th>Remaining</th>
                            <th>Status</th>
                            <th>Remarks</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($entries as $entry)
                            @php
                                $rowRemaining = round((float) $entry->package - (float) $entry->advance, 2);
                                $canChange = auth()->user()->isAdmin() || (int) $entry->user_id === (int) auth()->id();
                                $deleteEvent = $entryOnly ? 'confirm-delete-study-visa-form-sales' : 'confirm-delete-study-visa-sales';
                            @endphp
                            <tr wire:key="study-visa-sale-entry-{{ $entryOnly ? 'mine' : 'all' }}-{{ $entry->id }}">
                                <td>{{ optional($entry->sale_date)->format('d-M-y') }}</td>
                                <td>{{ $entry->file_number }}</td>
                                <td>{{ $entry->student_name }}</td>
                                <td>{{ $entry->father_name ?: '—' }}</td>
                                <td>{{ $entry->contact ?: '—' }}</td>
                                <td>{{ $entry->email ?: '—' }}</td>
                                <td>{{ $entry->country ?: '—' }}</td>
                                <td>{{ $entry->programme ?: '—' }}</td>
                                <td>{{ number_format((float) $entry->package, 2) }}</td>
                                <td>{{ number_format((float) $entry->advance, 2) }}</td>
                                <td>{{ number_format($rowRemaining, 2) }}</td>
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
                                                message: 'This study visa row will be permanently removed from the report.'
                                            })"
                                        >Delete</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14">
                                    No study visa sales for this month yet. Add an entry above.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-confirm-delete-modal event="{{ $entryOnly ? 'confirm-delete-study-visa-form-sales' : 'confirm-delete-study-visa-sales' }}" />
    @endif
</div>
