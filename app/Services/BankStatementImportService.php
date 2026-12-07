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
                    ]);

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
            str_contains($header, 'amount') || str_contains($header, 'credit') => 'amount',
            str_contains($header, 'date') => 'transaction_date',
            str_contains($header, 'sender') || str_contains($header, 'payer') => 'sender_name',
            str_contains($header, 'narration') || str_contains($header, 'description') || str_contains($header, 'detail') => 'narration',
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
        $amount = $assoc['amount'] ?? null;
        $date = $assoc['transaction_date'] ?? null;

        if ($reference === '' || $amount === null || $date === null) {
            return null;
        }

        return [
            'transaction_reference' => $reference,
            'amount' => number_format((float) str_replace(',', '', (string) $amount), 2, '.', ''),
            'transaction_date' => date('Y-m-d', strtotime((string) $date)),
            'sender_name' => $assoc['sender_name'] ?? null,
            'narration' => $assoc['narration'] ?? null,
        ];
    }
}