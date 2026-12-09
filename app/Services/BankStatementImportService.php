<?php

namespace App\Services;

use App\Models\BankStatement;
use App\Models\BankStatementTransaction;
use App\Models\Payment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class BankStatementImportService
{
    public function import(int $businessId, UploadedFile $file, ?int $userId = null): BankStatement
    {
        $path = $file->store('bank-statements/'.$businessId, 'local');

        $statement = BankStatement::query()->create([
            'business_id' => $businessId,
            'original_filename' => $file->getClientOriginalName(),
            'storage_path' => $path,
            'status' => 'pending',
            'uploaded_by' => $userId,
        ]);

        try {
            $rows = $this->readRows(Storage::disk('local')->path($path));
            $statement->rows_total = count($rows);

            $imported = 0;
            $skipped = 0;

            DB::transaction(function () use ($rows, $businessId, $statement, &$imported, &$skipped) {
                foreach ($rows as $row) {
                    $reference = $row['transaction_reference'] ?? null;
                    if (! $reference) {
                        $skipped++;

                        continue;
                    }

                    $duplicate = BankStatementTransaction::query()
                        ->where('business_id', $businessId)
                        ->where('transaction_reference', $reference)
                        ->exists();

                    if ($duplicate) {
                        BankStatementTransaction::query()->create([
                            'bank_statement_id' => $statement->id,
                            'business_id' => $businessId,
                            'transaction_reference' => $reference,
                            'amount' => $row['amount'],
                            'transaction_date' => $row['transaction_date'],
                            'sender_name' => $row['sender_name'] ?? null,
                            'narration' => $row['narration'] ?? null,
                            'is_duplicate' => true,
                            'row_kind' => $row['row_kind'] ?? 'customer_credit',
                        ]);
                        $skipped++;

                        continue;
                    }

                    $txn = BankStatementTransaction::query()->create([
                        'bank_statement_id' => $statement->id,
                        'business_id' => $businessId,
                        'transaction_reference' => $reference,
                        'amount' => $row['amount'],
                        'transaction_date' => $row['transaction_date'],
                        'sender_name' => $row['sender_name'] ?? null,
                        'narration' => $row['narration'] ?? null,
                        'row_kind' => $row['row_kind'] ?? 'customer_credit',
                    ]);

                    if (($row['row_kind'] ?? 'customer_credit') === 'bank_credit') {
                        $imported++;

                        continue;
                    }

                    $paymentExists = Payment::query()
                        ->where('business_id', $businessId)
                        ->where('transaction_reference', $reference)
                        ->exists();

                    if (! $paymentExists) {
                        Payment::query()->create([
                            'business_id' => $businessId,
                            'transaction_reference' => $reference,
                            'amount' => $row['amount'],
                            'date_received' => $row['transaction_date'],
                            'sender_name_raw' => $row['sender_name'] ?? null,
                            'narration_text' => $row['narration'] ?? null,
                            'method' => 'bank_transfer',
                            'status' => 'unallocated',
                            'entry_type' => 'customer_payment',
                            'bank_statement_transaction_id' => $txn->id,
                        ]);
                    }

                    $imported++;
                }
            });

            $statement->update([
                'rows_imported' => $imported,
                'rows_skipped' => $skipped,
                'status' => $imported > 0 ? 'processed' : 'failed',
                'error_summary' => $imported === 0 ? 'No new transactions were imported.' : null,
            ]);
        } catch (\Throwable $e) {
            $statement->update([
                'status' => 'failed',
                'error_summary' => $e->getMessage(),
            ]);
        }

        return $statement->fresh();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function readRows(string $absolutePath): array
    {
        $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        $matrix = match ($extension) {
            'csv', 'txt' => array_map('str_getcsv', file($absolutePath) ?: []),
            default => Excel::toArray([], $absolutePath)[0] ?? [],
        };

        if ($matrix === []) {
            return [];
        }

        $headers = array_map(fn ($h) => $this->normalizeHeader((string) $h), array_shift($matrix));
        $rows = [];

        foreach ($matrix as $line) {
            if ($line === null || $line === [] || $line === ['']) {
                continue;
            }
            $assoc = [];
            foreach ($headers as $idx => $header) {
                $assoc[$header] = $line[$idx] ?? null;
            }
            $parsed = $this->mapRow($assoc);
            if ($parsed) {
                $rows[] = $parsed;
            }
        }

        return $rows;
    }

    private function normalizeHeader(string $header): string
    {
        $header = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $header) ?? '', '_'));

        return match (true) {
            str_contains($header, 'transaction') && str_contains($header, 'id') => 'transaction_reference',
            str_contains($header, 'reference') => 'transaction_reference',
            $header === 'credit' || str_contains($header, 'credit_amount') => 'credit',
            $header === 'debit' || str_contains($header, 'debit_amount') => 'debit',
            str_contains($header, 'amount') => 'amount',
            str_contains($header, 'date') => 'transaction_date',
            str_contains($header, 'sender') || str_contains($header, 'payer') => 'sender_name',
            str_contains($header, 'narration') || str_contains($header, 'description') || str_contains($header, 'detail') => 'narration',
            str_contains($header, 'type') => 'txn_type',
            default => $header,
        };
    }

    /**
     * @param  array<string, mixed>  $assoc
     * @return array<string, mixed>|null
     */
    private function mapRow(array $assoc): ?array
    {
        $reference = trim((string) ($assoc['transaction_reference'] ?? ''));
        $date = $assoc['transaction_date'] ?? null;

        $credit = $assoc['credit'] ?? null;
        $debit = $assoc['debit'] ?? null;
        $amount = $assoc['amount'] ?? null;

        if ($credit !== null && (float) str_replace(',', '', (string) $credit) > 0) {
            $amount = $credit;
        } elseif ($amount === null && $debit !== null) {
            $amount = $debit;
        }

        if ($reference === '' || $amount === null || $date === null) {
            return null;
        }

        $numeric = (float) str_replace(',', '', (string) $amount);
        if ($numeric <= 0) {
            return null;
        }

        $narration = (string) ($assoc['narration'] ?? '');
        $sender = (string) ($assoc['sender_name'] ?? '');
        $rowKind = $this->classifyRowKind($narration, $sender, $assoc['txn_type'] ?? null);

        return [
            'transaction_reference' => $reference,
            'amount' => number_format($numeric, 2, '.', ''),
            'transaction_date' => date('Y-m-d', strtotime((string) $date)),
            'sender_name' => $sender !== '' ? $sender : null,
            'narration' => $narration !== '' ? $narration : null,
            'row_kind' => $rowKind,
        ];
    }

    private function classifyRowKind(string $narration, string $sender, mixed $txnType): string
    {
        $blob = mb_strtolower($narration.' '.$sender.' '.(string) $txnType);
        $bankPatterns = [
            'bank interest', 'interest credit', 'salary', 'payroll', 'reversal', 'chargeback',
            'internal transfer', 'fx gain', 'loan disbursement', 'government grant',
        ];

        foreach ($bankPatterns as $pattern) {
            if (str_contains($blob, $pattern)) {
                return 'bank_credit';
            }
        }

        if ($sender === '' && preg_match('/\b(interest|salary|reversal|refund from bank)\b/i', $narration)) {
            return 'bank_credit';
        }

        return 'customer_credit';
    }
}