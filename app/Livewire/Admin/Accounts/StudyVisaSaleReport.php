<?php

namespace App\Livewire\Admin\Accounts;

use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\StudyVisaSaleEntry;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class StudyVisaSaleReport extends Component
{
    use ConfirmsDeletion;

    #[Locked]
    public bool $entryOnly = false;

    #[Locked]
    public string $accessModule = 'accounts';

    #[Locked]
    public string $accessFeature = 'study-visa-sales-report';

    public string $report_month = '';

    public ?string $successMessage = null;

    public ?string $errorMessage = null;

    public string $sale_date = '';

    public string $file_number = '';

    public string $student_name = '';

    public string $father_name = '';

    public string $contact = '';

    public string $email = '';

    public string $country = '';

    public string $programme = '';

    public string $package = '';

    public string $advance = '';

    public string $status = 'Pending';

    public string $remarks = '';

    public ?int $editingId = null;

    public function mount(bool $entryOnly = false, string $accessModule = 'accounts', string $accessFeature = 'study-visa-sales-report'): void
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

    private function canChange(?StudyVisaSaleEntry $entry): bool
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

    /** Save one row. Remaining = Package − Advance. */
    public function saveEntry(): void
    {
        abort_unless($this->canAccess(), 403);

        $this->successMessage = null;
        $this->errorMessage = null;

        if (! $this->tableReady()) {
            $this->errorMessage = 'Study Visa table is not ready yet. Run php artisan migrate.';

            return;
        }

        $this->file_number = trim($this->file_number);

        $this->validate([
            'sale_date' => ['required', 'date'],
            'file_number' => [
                'required',
                'string',
                'max:80',
                Rule::unique('study_visa_sale_entries', 'file_number')->ignore($this->editingId),
            ],
            'student_name' => ['required', 'string', 'max:191'],
            'father_name' => ['nullable', 'string', 'max:191'],
            'contact' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:191'],
            'country' => ['nullable', 'string', 'max:120'],
            'programme' => ['nullable', 'string', 'max:191'],
            'package' => ['required', 'numeric'],
            'advance' => ['required', 'numeric'],
            'status' => ['required', Rule::in(StudyVisaSaleEntry::STATUSES)],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ], [
            'file_number.unique' => 'This file number is already used.',
        ]);

        $package = $this->money($this->package);
        $advance = $this->money($this->advance);
        $remaining = round($package - $advance, 2);
        $month = substr($this->sale_date, 0, 7);

        $data = [
            'sale_date' => $this->sale_date,
            'file_number' => $this->file_number,
            'student_name' => trim($this->student_name),
            'father_name' => $this->blankToNull($this->father_name),
            'contact' => $this->blankToNull($this->contact),
            'email' => $this->blankToNull($this->email),
            'country' => $this->blankToNull($this->country),
            'programme' => $this->blankToNull($this->programme),
            'package' => $package,
            'advance' => $advance,
            'remaining' => $remaining,
            'status' => $this->status,
            'remarks' => $this->blankToNull($this->remarks),
            'report_month' => $month,
        ];

        try {
            if ($this->editingId) {
                $entry = StudyVisaSaleEntry::find($this->editingId);
                abort_unless($this->canChange($entry), 403);
                $entry->update($data);
                $this->successMessage = 'Sale entry updated.';
            } else {
                StudyVisaSaleEntry::create($data + [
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

        $entry = StudyVisaSaleEntry::find($id);
        abort_unless($this->canChange($entry), 403);

        $this->editingId = $entry->id;
        $this->sale_date = optional($entry->sale_date)->toDateString() ?: now()->toDateString();
        $this->file_number = (string) $entry->file_number;
        $this->student_name = (string) $entry->student_name;
        $this->father_name = (string) ($entry->father_name ?? '');
        $this->contact = (string) ($entry->contact ?? '');
        $this->email = (string) ($entry->email ?? '');
        $this->country = (string) ($entry->country ?? '');
        $this->programme = (string) ($entry->programme ?? '');
        $this->package = (string) $entry->package;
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
        $this->student_name = '';
        $this->father_name = '';
        $this->contact = '';
        $this->email = '';
        $this->country = '';
        $this->programme = '';
        $this->package = '';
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

        $entry = StudyVisaSaleEntry::find($id);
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
            'package' => 0,
            'advance' => 0,
            'remaining' => 0,
        ];

        $entries = collect();
        $totals = $emptyTotals;

        if (! $denied && ! $tableMissing) {
            $query = StudyVisaSaleEntry::query()->forMonth($month);

            if ($this->entryOnly) {
                $query->where('user_id', auth()->id());
            }

            $entries = $query->orderBy('sale_date')->orderBy('id')->get();
            $totals = StudyVisaSaleEntry::totalsForMonth($month);
        }

        return view('livewire.admin.accounts.study-visa-sale-report', [
            'denied' => $denied,
            'tableMissing' => $tableMissing,
            'entries' => $entries,
            'totals' => $totals,
            'statuses' => StudyVisaSaleEntry::STATUSES,
            'currency' => config('payment_status.currency', 'PKR'),
        ]);
    }

    private function tableReady(): bool
    {
        return Schema::hasTable('study_visa_sale_entries');
    }
}
