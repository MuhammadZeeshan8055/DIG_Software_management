<?php

namespace App\Livewire\Admin\Accounts;

use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\UmrahSaleEntry;
use App\Services\UmrahSaleSheetImporter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class UmrahSaleReport extends Component
{
    use ConfirmsDeletion;
    use WithFileUploads;

    #[Locked]
    public bool $entryOnly = false;

    #[Locked]
    public string $accessModule = 'accounts';

    #[Locked]
    public string $accessFeature = 'umrah-sales-report';

    public $excelFile;

    public string $report_month = '';

    public ?string $successMessage = null;

    public ?string $errorMessage = null;

    public bool $showReplaceConfirm = false;

    public string $replaceConfirmTitle = 'Replace month data?';

    public string $replaceConfirmMessage = '';

    /** Manual entry form (same columns as Excel) */
    public string $sale_date = '';

    public string $booking_id = '';

    public string $passenger_name = '';

    public string $passport_no = '';

    public string $total_pax = '1';

    public string $airline = '';

    public string $air_ticket_pp = '0';

    public string $visa_cost_pp = '0';

    public string $makkah_hotel_pp = '0';

    public string $madinah_hotel_pp = '0';

    public string $ziarat_pp = '0';

    public string $transport_pp = '0';

    public string $other_expense_pp = '0';

    public string $agent_profit_pp = '0';

    public string $received = '0';

    public ?int $editingId = null;

    public function mount(bool $entryOnly = false, string $accessModule = 'accounts', string $accessFeature = 'umrah-sales-report'): void
    {
        $this->entryOnly = $entryOnly;
        $this->accessModule = $accessModule;
        $this->accessFeature = $accessFeature;
        $this->report_month = now()->format('Y-m');
        $this->sale_date = now()->toDateString();
    }

    private function canAccess(): bool
    {
        return auth()->user()->canView($this->accessModule, $this->accessFeature);
    }

    private function canChange(?UmrahSaleEntry $entry): bool
    {
        if (! $entry || ! $this->canAccess()) {
            return false;
        }

        if (auth()->user()->isAdmin()) {
            return true;
        }

        return (int) $entry->user_id === (int) auth()->id();
    }

    public function updatedExcelFile(): void
    {
        $this->resetValidation();
        $this->successMessage = null;
        $this->errorMessage = null;

        if (! $this->excelFile) {
            return;
        }

        // Always pass rules here — validateOnly() alone has no rules and causes 500
        $this->validateOnly('excelFile', [
            'excelFile' => $this->excelFileRules(),
        ], $this->excelFileMessages());
    }

    public function monthLabel(): string
    {
        $month = $this->report_month ?: now()->format('Y-m');

        try {
            return \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y');
        } catch (\Throwable $e) {
            return $month;
        }
    }

    /** Read file → ask replace if month has data → else import */
    public function requestImport(): void
    {
        abort_unless(! $this->entryOnly, 403);
        $this->guardAccess();
        $this->clearMessages();
        $this->validateImportFile();

        $rows = $this->parseUploadedFile();

        if ($rows === null) {
            return;
        }

        if ($rows === []) {
            $this->errorMessage = 'No umrah rows found in this file.';

            return;
        }

        $this->report_month = $this->mainMonthFromRows($rows) ?? $this->report_month;

        try {
            $existing = UmrahSaleEntry::query()->forMonth($this->report_month)->count();
        } catch (\Throwable $e) {
            report($e);
            $this->errorMessage = 'Database table missing. Run: php artisan migrate';

            return;
        }

        if ($existing > 0) {
            $label = $this->monthLabel();
            $this->replaceConfirmTitle = 'Replace month data?';
            $this->replaceConfirmMessage = "Umrah sales already exist for {$label} ({$existing} row(s)). Replace with ".count($rows).' row(s)?';
            $this->showReplaceConfirm = true;

            return;
        }

        $this->saveRows($rows, false);
    }

    public function cancelReplaceConfirm(): void
    {
        $this->showReplaceConfirm = false;
        $this->replaceConfirmMessage = '';
    }

    public function importSheetReplacing(): void
    {
        $this->showReplaceConfirm = false;
        $this->replaceConfirmMessage = '';

        $rows = $this->parseUploadedFile();

        if ($rows === null || $rows === []) {
            if ($rows === []) {
                $this->errorMessage = 'No umrah rows found in this file.';
            }

            return;
        }

        $this->saveRows($rows, true);
    }

    /**
     * Save one row from the form.
     * Same formulas as Umrah Ledger Excel:
     * Cost/Person = sum of per-person costs
     * Line totals = per person × pax
     * Total Amount = sum of line totals
     * Remaining = Total Amount − Received
     * Profit = max(Received − costs without agent profit, 0)
     * Loss   = max(costs without agent profit − Received, 0)
     */
    public function saveEntry(): void
    {
        $this->guardAccess();
        $this->clearMessages();

        $this->validate([
            'sale_date' => ['required', 'date'],
            'booking_id' => ['nullable', 'string', 'max:80'],
            'passenger_name' => ['required', 'string', 'max:191'],
            'passport_no' => ['nullable', 'string', 'max:80'],
            'total_pax' => ['required', 'integer', 'min:1'],
            'airline' => ['nullable', 'string', 'max:120'],
            'air_ticket_pp' => ['nullable', 'numeric'],
            'visa_cost_pp' => ['nullable', 'numeric'],
            'makkah_hotel_pp' => ['nullable', 'numeric'],
            'madinah_hotel_pp' => ['nullable', 'numeric'],
            'ziarat_pp' => ['nullable', 'numeric'],
            'transport_pp' => ['nullable', 'numeric'],
            'other_expense_pp' => ['nullable', 'numeric'],
            'agent_profit_pp' => ['nullable', 'numeric'],
            'received' => ['required', 'numeric'],
        ]);

        $row = $this->buildRowFromForm();
        $month = substr($row['sale_date'], 0, 7);

        if ($this->editingId) {
            $entry = UmrahSaleEntry::find($this->editingId);
            abort_unless($this->canChange($entry), 403);
            $entry->update(array_merge($row, [
                'report_month' => $month,
            ]));
            $this->successMessage = 'Umrah sale entry updated.';
        } else {
            UmrahSaleEntry::create(array_merge($row, [
                'report_month' => $month,
                'original_filename' => 'manual-entry',
                'user_id' => auth()->id(),
            ]));
            $this->successMessage = 'Umrah sale entry saved.';
        }

        $this->report_month = $month;
        $this->resetEntryForm();
    }

    public function startEdit(int $id): void
    {
        $entry = UmrahSaleEntry::find($id);
        abort_unless($this->canChange($entry), 403);

        $this->editingId = $entry->id;
        $this->sale_date = optional($entry->sale_date)->toDateString() ?: now()->toDateString();
        $this->booking_id = (string) ($entry->booking_id ?? '');
        $this->passenger_name = (string) $entry->passenger_name;
        $this->passport_no = (string) ($entry->passport_no ?? '');
        $this->total_pax = (string) ($entry->total_pax ?: 1);
        $this->airline = (string) ($entry->airline ?? '');
        $this->air_ticket_pp = (string) $entry->air_ticket_pp;
        $this->visa_cost_pp = (string) $entry->visa_cost_pp;
        $this->makkah_hotel_pp = (string) $entry->makkah_hotel_pp;
        $this->madinah_hotel_pp = (string) $entry->madinah_hotel_pp;
        $this->ziarat_pp = (string) $entry->ziarat_pp;
        $this->transport_pp = (string) $entry->transport_pp;
        $this->other_expense_pp = (string) $entry->other_expense_pp;
        $this->agent_profit_pp = (string) $entry->agent_profit_pp;
        $this->received = (string) $entry->received;
        $this->successMessage = null;
        $this->errorMessage = null;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->resetEntryForm();
    }

    /** @return array<string, mixed> */
    private function buildRowFromForm(): array
    {
        $pax = max(1, (int) $this->total_pax);

        $air = $this->money($this->air_ticket_pp);
        $visa = $this->money($this->visa_cost_pp);
        $makkah = $this->money($this->makkah_hotel_pp);
        $madinah = $this->money($this->madinah_hotel_pp);
        $ziarat = $this->money($this->ziarat_pp);
        $transport = $this->money($this->transport_pp);
        $other = $this->money($this->other_expense_pp);
        $agent = $this->money($this->agent_profit_pp);
        $received = $this->money($this->received);

        // Excel: Cost Per Person = SUM(Air, Visa…Agent Profit)
        $payable = round($air + $visa + $makkah + $madinah + $ziarat + $transport + $other + $agent, 2);

        // Excel: each TOTAL = per person × Total Pax
        $airTotal = round($air * $pax, 2);
        $visaTotal = round($visa * $pax, 2);
        $makkahTotal = round($makkah * $pax, 2);
        $madinahTotal = round($madinah * $pax, 2);
        $ziaratTotal = round($ziarat * $pax, 2);
        $transportTotal = round($transport * $pax, 2);
        $otherTotal = round($other * $pax, 2);
        $agentTotal = round($agent * $pax, 2);

        // Excel: Total Amount = SUM of all line totals
        $totalAmount = round(
            $airTotal + $visaTotal + $makkahTotal + $madinahTotal + $ziaratTotal + $transportTotal + $otherTotal + $agentTotal,
            2
        );

        // Excel: Remaining = Total Amount − Received
        $remaining = round($totalAmount - $received, 2);

        // Excel: costs without agent profit = SUM(Air…Other totals)
        $costWithoutAgent = round($totalAmount - $agentTotal, 2);

        // Excel: Profit = MAX(Received − costWithoutAgent, 0)
        // Excel: Loss   = MAX(costWithoutAgent − Received, 0)
        $profit = round(max($received - $costWithoutAgent, 0), 2);
        $loss = round(max($costWithoutAgent - $received, 0), 2);

        return [
            'sale_date' => $this->sale_date,
            'booking_id' => $this->blankToNull($this->booking_id),
            'passenger_name' => trim($this->passenger_name),
            'passport_no' => $this->blankToNull($this->passport_no),
            'airline' => $this->blankToNull($this->airline),
            'total_pax' => $pax,
            'air_ticket_pp' => $air,
            'visa_cost_pp' => $visa,
            'makkah_hotel_pp' => $makkah,
            'madinah_hotel_pp' => $madinah,
            'ziarat_pp' => $ziarat,
            'transport_pp' => $transport,
            'other_expense_pp' => $other,
            'agent_profit_pp' => $agent,
            'payable' => $payable,
            'total_amount' => $totalAmount,
            'received' => $received,
            'remaining_amount' => $remaining,
            'profit' => $profit,
            'loss' => $loss,
            'air_ticket_total' => $airTotal,
            'visa_total' => $visaTotal,
            'makkah_hotel_total' => $makkahTotal,
            'madinah_hotel_total' => $madinahTotal,
            'ziarat_total' => $ziaratTotal,
            'transport_total' => $transportTotal,
            'other_expense_total' => $otherTotal,
            'agent_profit_total' => $agentTotal,
        ];
    }

    private function resetEntryForm(): void
    {
        $this->editingId = null;
        $this->sale_date = now()->toDateString();
        $this->booking_id = '';
        $this->passenger_name = '';
        $this->passport_no = '';
        $this->total_pax = '1';
        $this->airline = '';
        $this->air_ticket_pp = '0';
        $this->visa_cost_pp = '0';
        $this->makkah_hotel_pp = '0';
        $this->madinah_hotel_pp = '0';
        $this->ziarat_pp = '0';
        $this->transport_pp = '0';
        $this->other_expense_pp = '0';
        $this->agent_profit_pp = '0';
        $this->received = '0';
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

    public function deleteEntry(int $id): void
    {
        $entry = UmrahSaleEntry::find($id);
        abort_unless($this->canChange($entry), 403);

        if ($this->editingId === $id) {
            $this->resetEntryForm();
        }

        if ($entry && $entry->delete()) {
            $this->successMessage = 'Deleted successfully.';
        }
    }

    protected function performPendingDelete(int $id): void
    {
        $this->deleteEntry($id);
    }

    public function render()
    {
        $canView = $this->canAccess();
        $month = $this->report_month ?: now()->format('Y-m');

        $entries = UmrahSaleEntry::query()->forMonth($month);

        if ($this->entryOnly) {
            $entries->where('user_id', auth()->id());
        }

        return view('livewire.admin.accounts.umrah-sale-report', [
            'denied' => ! $canView,
            'entries' => $canView
                ? $entries->orderBy('sale_date')->orderBy('id')->get()
                : collect(),
            'totals' => $canView
                ? UmrahSaleEntry::totalsForMonth($month)
                : [
                    'entries' => 0,
                    'payable' => 0,
                    'total_amount' => 0,
                    'received' => 0,
                    'remaining' => 0,
                    'profit' => 0,
                    'loss' => 0,
                    'agent_profit' => 0,
                ],
            'currency' => config('payment_status.currency', 'PKR'),
        ]);
    }

    private function guardAccess(): void
    {
        abort_unless($this->canAccess(), 403);
    }

    private function clearMessages(): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;
    }

    private function excelFileRules(): array
    {
        return [
            'required',
            'max:20480',
            function (string $attribute, mixed $value, \Closure $fail): void {
                $ok = $value instanceof TemporaryUploadedFile || $value instanceof UploadedFile;

                if (! $ok) {
                    $fail('Please choose the DIG Umrah Accounts Ledger file.');

                    return;
                }

                $ext = strtolower($value->getClientOriginalExtension());

                if (! in_array($ext, ['xlsx', 'xls'], true)) {
                    $fail('Upload the ledger as .xlsx or .xls.');
                }
            },
        ];
    }

    private function excelFileMessages(): array
    {
        return [
            'excelFile.required' => 'Please choose the DIG Umrah Accounts Ledger file.',
            'excelFile.max' => 'File is too large (max 20 MB).',
        ];
    }

    private function validateImportFile(): void
    {
        $this->validate([
            'excelFile' => $this->excelFileRules(),
            'report_month' => ['required', 'date_format:Y-m'],
        ], $this->excelFileMessages());
    }

    /** @return array<int, array>|null null = read error */
    private function parseUploadedFile(): ?array
    {
        $tmpCopy = null;

        try {
            $path = $this->filePath($tmpCopy);

            return app(UmrahSaleSheetImporter::class)->parse($path);
        } catch (\Throwable $e) {
            report($e);
            $this->errorMessage = 'Could not read this file. Use the DIG Umrah Accounts Ledger (.xlsx / .xls).';

            return null;
        } finally {
            if ($tmpCopy && is_file($tmpCopy)) {
                @unlink($tmpCopy);
            }
        }
    }

    private function saveRows(array $rows, bool $replace): void
    {
        abort_unless(! $this->entryOnly, 403);
        $this->guardAccess();

        $month = $this->mainMonthFromRows($rows) ?? $this->report_month;
        $this->report_month = $month;

        $filename = $this->excelFile->getClientOriginalName();
        $userId = auth()->id();

        try {
            DB::transaction(function () use ($rows, $filename, $userId, $month, $replace) {
                if ($replace) {
                    UmrahSaleEntry::query()->forMonth($month)->delete();
                }

                foreach ($rows as $row) {
                    UmrahSaleEntry::create(array_merge($row, [
                        'report_month' => $month,
                        'original_filename' => $filename,
                        'user_id' => $userId,
                    ]));
                }
            });

            $this->excelFile = null;
            $count = count($rows);
            $label = $this->monthLabel();
            $this->successMessage = $replace
                ? "Replaced {$label} with {$count} row(s)."
                : "Imported {$count} row(s) into {$label}.";
        } catch (\Throwable $e) {
            report($e);
            $this->errorMessage = 'File was read, but saving failed. Please try again.';
        }
    }

    private function mainMonthFromRows(array $rows): ?string
    {
        $counts = [];

        foreach ($rows as $row) {
            $month = substr((string) ($row['sale_date'] ?? ''), 0, 7);

            if (preg_match('/^\d{4}-\d{2}$/', $month)) {
                $counts[$month] = ($counts[$month] ?? 0) + 1;
            }
        }

        if ($counts === []) {
            return null;
        }

        arsort($counts);

        return array_key_first($counts);
    }

    private function filePath(?string &$tmpCopy): string
    {
        $path = $this->excelFile->getRealPath();
        $ext = strtolower($this->excelFile->getClientOriginalExtension() ?: '');

        if ($ext === '' || str_ends_with(strtolower($path), '.'.$ext)) {
            return $path;
        }

        $tmpCopy = sys_get_temp_dir().DIRECTORY_SEPARATOR.'umrah_import_'.uniqid().'.'.$ext;
        copy($path, $tmpCopy);

        return $tmpCopy;
    }
}
