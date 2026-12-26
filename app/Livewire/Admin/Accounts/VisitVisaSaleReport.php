<?php

namespace App\Livewire\Admin\Accounts;

use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\VisitVisaSaleEntry;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class VisitVisaSaleReport extends Component
{
    use ConfirmsDeletion;

    #[Locked]
    public bool $entryOnly = false;

    #[Locked]
    public string $accessModule = 'accounts';

    #[Locked]
    public string $accessFeature = 'visa-sales-report';

    public string $report_month = '';

    public ?string $successMessage = null;

    public ?string $errorMessage = null;

    public string $sale_date = '';

    public string $file_number = '';

    public string $applicant_name = '';

    public string $contact = '';

    public string $email = '';

    public string $address = '';

    public string $country = '';

    public string $dig_rate = '';

    public string $final_rate = '';

    public string $advance = '';

    public string $status = 'Pending';

    public string $remarks = '';

    public ?int $editingId = null;

    public function mount(bool $entryOnly = false, string $accessModule = 'accounts', string $accessFeature = 'visa-sales-report'): void
    {
        $this->entryOnly = $entryOnly;
        $this->accessModule = $accessModule;
        $this->accessFeature = $accessFeature;
        $this->report_month = now()->format('Y-m');
        $this->sale_date = now()->toDateString();
        $this->status = 'Pending';
    }

    private function canAccess(): bool
    {
        return auth()->user()->canView($this->accessModule, $this->accessFeature);
    }

    private function canChange(?VisitVisaSaleEntry $entry): bool
    {
        if (! $entry || ! $this->canAccess()) {
            return false;
        }

        if (auth()->user()->isAdmin()) {
            return true;
        }

        return (int) $entry->user_id === (int) auth()->id();
    }

    public function monthLabel(): string
    {
        $month = $this->report_month !== '' ? $this->report_month : now()->format('Y-m');

        try {
            return \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y');
        } catch (\Throwable $e) {
            return $month;
        }
    }

    /** Save one row. Remaining = Final Rate − Advance. Profit = Final Rate − DIG Rate. */
    public function saveEntry(): void
    {
        abort_unless($this->canAccess(), 403);

        $this->successMessage = null;
        $this->errorMessage = null;

        if (! $this->tableReady()) {
            $this->errorMessage = 'Visit Visa table is not ready yet. Run php artisan migrate.';

            return;
        }

        $this->file_number = trim($this->file_number);

        $this->validate([
            'sale_date' => ['required', 'date'],
            'file_number' => [
                'required',
                'string',
                'max:80',
                Rule::unique('study_visit_sale_entries', 'file_number')->ignore($this->editingId),
            ],
            'applicant_name' => ['required', 'string', 'max:191'],
            'contact' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:191'],
            'address' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:120'],
            'dig_rate' => ['required', 'numeric'],
            'final_rate' => ['required', 'numeric'],
            'advance' => ['required', 'numeric'],
            'status' => ['required', Rule::in(VisitVisaSaleEntry::STATUSES)],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ], [
            'file_number.unique' => 'This file number is already used.',
        ]);

        $digRate = $this->money($this->dig_rate);
        $finalRate = $this->money($this->final_rate);
        $advance = $this->money($this->advance);
        $remaining = round($finalRate - $advance, 2);
        $profit = round($finalRate - $digRate, 2);
        $month = substr($this->sale_date, 0, 7);

        $data = [
            'sale_date' => $this->sale_date,
            'file_number' => $this->file_number,
            'applicant_name' => trim($this->applicant_name),
            'contact' => $this->blankToNull($this->contact),
            'email' => $this->blankToNull($this->email),
            'address' => $this->blankToNull($this->address),
            'country' => $this->blankToNull($this->country),
            'dig_rate' => $digRate,
            'final_rate' => $finalRate,
            'advance' => $advance,
            'remaining' => $remaining,
            'profit' => $profit,
            'status' => $this->status,
            'remarks' => $this->blankToNull($this->remarks),
            'report_month' => $month,
        ];

        try {
            if ($this->editingId) {
                $entry = VisitVisaSaleEntry::find($this->editingId);
                abort_unless($this->canChange($entry), 403);
                $entry->update($data);
                $this->successMessage = 'Sale entry updated.';
            } else {
                VisitVisaSaleEntry::create($data + [
                    'user_id' => auth()->id(),
                ]);
                $this->successMessage = 'Sale entry saved.';
            }
        } catch (\Illuminate\Database\QueryException $e) {
            report($e);
            $this->errorMessage = 'Could not save this entry. Check that the table exists and the file number is unique.';

            return;
        }

        $this->report_month = $month;
        $this->resetEntryForm();
    }

    public function startEdit(int $id): void
    {
        abort_unless($this->canAccess() && $this->tableReady(), 403);

        $entry = VisitVisaSaleEntry::find($id);
        abort_unless($this->canChange($entry), 403);

        $this->editingId = $entry->id;
        $this->sale_date = optional($entry->sale_date)->toDateString() ?: now()->toDateString();
        $this->file_number = (string) $entry->file_number;
        $this->applicant_name = (string) $entry->applicant_name;
        $this->contact = (string) ($entry->contact ?? '');
        $this->email = (string) ($entry->email ?? '');
        $this->address = (string) ($entry->address ?? '');
        $this->country = (string) ($entry->country ?? '');
        $this->dig_rate = (string) $entry->dig_rate;
        $this->final_rate = (string) $entry->final_rate;
        $this->advance = (string) $entry->advance;
        $this->status = (string) ($entry->status ?: 'Pending');
        $this->remarks = (string) ($entry->remarks ?? '');
        $this->successMessage = null;
        $this->errorMessage = null;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->resetEntryForm();
    }

    private function resetEntryForm(): void
    {
        $this->editingId = null;
        $this->sale_date = now()->toDateString();
        $this->file_number = '';
        $this->applicant_name = '';
        $this->contact = '';
        $this->email = '';
        $this->address = '';
        $this->country = '';
        $this->dig_rate = '';
        $this->final_rate = '';
        $this->advance = '';
        $this->status = 'Pending';
        $this->remarks = '';
        $this->resetValidation();
    }

    private function money(string $value): float
    {
        $clean = preg_replace('/[^\d.\-]/', '', str_replace(',', '', $value)) ?: '0';

        return round((float) $clean, 2);
    }

    private function blankToNull(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }

    protected function performPendingDelete(int $id): void
    {
        $this->deleteEntry($id);
    }

    public function deleteEntry(int $id): void
    {
        abort_unless($this->tableReady(), 403);

        $entry = VisitVisaSaleEntry::find($id);
        abort_unless($this->canChange($entry), 403);

        if ($this->editingId === $id) {
            $this->resetEntryForm();
        }

        if ($entry && $entry->delete()) {
            $this->successMessage = 'Deleted successfully.';
        }
    }

    public function render()
    {
        $denied = ! $this->canAccess();
        $tableMissing = ! $this->tableReady();
        $month = $this->report_month !== '' ? $this->report_month : now()->format('Y-m');
        $emptyTotals = [
            'entries' => 0,
            'dig_rate' => 0,
            'final_rate' => 0,
            'advance' => 0,
            'remaining' => 0,
            'profit' => 0,
        ];

        $entries = collect();
        $totals = $emptyTotals;

        if (! $denied && ! $tableMissing) {
            $query = VisitVisaSaleEntry::query()->forMonth($month);

            if ($this->entryOnly) {
                $query->where('user_id', auth()->id());
            }

            $entries = $query->orderBy('sale_date')->orderBy('id')->get();
            $totals = VisitVisaSaleEntry::totalsForMonth($month);
        }

        return view('livewire.admin.accounts.visit-visa-sale-report', [
            'denied' => $denied,
            'tableMissing' => $tableMissing,
            'entries' => $entries,
            'totals' => $totals,
            'statuses' => VisitVisaSaleEntry::STATUSES,
            'currency' => config('payment_status.currency', 'PKR'),
        ]);
    }

    private function tableReady(): bool
    {
        return Schema::hasTable('study_visit_sale_entries');
    }
}
