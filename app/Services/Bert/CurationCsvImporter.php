<?php

namespace App\Services\Bert;

use App\Models\AdminLog;
use App\Models\Dataset;
use App\Support\CurationTextNormalizer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Imports a `text,label[,source]` CSV into the Data Kurasi catalog (T4.2).
 *
 * Two-phase on purpose: `preview()` is a dry run that writes nothing and is what
 * the admin confirms; `import()` re-parses the same file from scratch instead of
 * trusting anything the browser sent back. A tampered preview cannot inject rows.
 *
 * Differences from `BertCsvValidator` (training export), both deliberate:
 * - `meragukan` is accepted here, because the catalog may keep it as a curation
 *   note. Only the training export filters it out.
 * - A bad row is reported and skipped instead of aborting the whole file, so one
 *   typo does not discard 500 good rows.
 *
 * Bounded, therefore synchronous: the row cap in `config/curation.php` keeps the
 * work small enough to finish inside the request, so no queue or progress channel
 * is needed (and the app has no database notification table to report one with).
 */
final class CurationCsvImporter
{
    public const AUDIT_ACTION = 'curation_imported';

    private const REQUIRED_HEADERS = ['text', 'label'];

    private const UTF8_ERROR = 'Berkas harus menggunakan encoding UTF-8 yang valid.';

    /**
     * Dry run. Never writes a row and never logs.
     *
     * @return array{accepted: int, duplicates: int, rejected: int, by_label: array<string, int>, rejections: list<string>}
     */
    public function preview(UploadedFile $file): array
    {
        $parsed = $this->parse($file);

        return [
            'accepted' => count($parsed['rows']),
            'duplicates' => $parsed['duplicates'],
            'rejected' => $parsed['rejected'],
            'by_label' => $this->countByLabel($parsed['rows']),
            'rejections' => $parsed['rejections'],
        ];
    }

    /**
     * Write the rows the dry run accepted, skipping hashes that already exist.
     *
     * @return array{imported: int, duplicates: int, rejected: int, rejections: list<string>}
     */
    public function import(UploadedFile $file): array
    {
        $parsed = $this->parse($file);
        $defaultSource = 'Impor CSV '.now()->format('d/m/Y');
        $imported = 0;
        $duplicates = $parsed['duplicates'];
        $ids = [];

        DB::transaction(function () use ($parsed, $defaultSource, &$imported, &$duplicates, &$ids): void {
            foreach ($parsed['rows'] as $row) {
                try {
                    $dataset = Dataset::create([
                        'text' => $row['text'],
                        'label' => $row['label'],
                        'source' => $row['source'] ?? $defaultSource,
                        'origin' => 'import',
                        'verified_by' => null,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    // Two admins importing the same file at once: the unique index
                    // is the real guard, and the loser counts as a duplicate.
                    $duplicates++;

                    continue;
                }

                $imported++;
                $ids[] = (int) $dataset->getKey();
            }
        });

        if ($imported > 0) {
            $this->recordAudit($ids, $imported, $duplicates, $parsed['rejected']);
        }

        return [
            'imported' => $imported,
            'duplicates' => $duplicates,
            'rejected' => $parsed['rejected'],
            'rejections' => $parsed['rejections'],
        ];
    }

    /**
     * Parse and validate, collecting per-row rejections instead of aborting.
     *
     * @return array{rows: list<array{text: string, label: string, source: ?string}>, duplicates: int, rejected: int, rejections: list<string>}
     */
    private function parse(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        if (! is_string($path) || $path === '' || ! is_file($path)) {
            throw new InvalidArgumentException('Berkas CSV tidak dapat dibaca.');
        }

        $size = filesize($path);
        if ($size === false || $size === 0) {
            throw new InvalidArgumentException('Berkas CSV kosong.');
        }

        $maxBytes = max(1024, (int) config('curation.max_csv_bytes', 26214400));
        if ($size > $maxBytes) {
            throw new InvalidArgumentException('Ukuran berkas CSV melebihi batas maksimal '.$this->megabytes($maxBytes).'.');
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new InvalidArgumentException('Berkas CSV tidak dapat dibaca.');
        }

        // A binary payload is not a CSV; reject before fgetcsv can "parse" it.
        if (str_contains($contents, "\0")) {
            throw new InvalidArgumentException(self::UTF8_ERROR);
        }

        if (! mb_check_encoding($contents, 'UTF-8')) {
            throw new InvalidArgumentException(self::UTF8_ERROR);
        }

        $handle = fopen('php://temp', 'w+b');
        if ($handle === false) {
            throw new InvalidArgumentException('Berkas CSV tidak dapat dibaca.');
        }

        try {
            fwrite($handle, $contents);
            rewind($handle);

            return $this->parseStream($handle);
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  resource  $handle
     * @return array{rows: list<array{text: string, label: string, source: ?string}>, duplicates: int, rejected: int, rejections: list<string>}
     */
    private function parseStream(mixed $handle): array
    {
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $header = fgetcsv($handle, null, ',', '"', '');
        if ($header === false || $header === [null]) {
            throw new InvalidArgumentException('Berkas CSV harus memiliki baris header dengan kolom `text` dan `label`.');
        }

        $headerMap = [];
        foreach ($header as $index => $column) {
            $key = mb_strtolower(trim((string) ($column ?? '')));
            if ($key !== '' && ! array_key_exists($key, $headerMap)) {
                $headerMap[$key] = $index;
            }
        }

        foreach (self::REQUIRED_HEADERS as $required) {
            if (! array_key_exists($required, $headerMap)) {
                throw new InvalidArgumentException('Header CSV wajib memiliki kolom `text` dan `label`.');
            }
        }

        $textIndex = $headerMap['text'];
        $labelIndex = $headerMap['label'];
        $sourceIndex = $headerMap['source'] ?? null;

        $maxRows = max(1, (int) config('curation.max_rows', 2000));
        $maxTextLength = max(1, (int) config('curation.max_text_length', 20000));
        $maxRejections = max(1, (int) config('curation.max_rejections_reported', 20));

        /** @var array<string, array{text: string, label: string, source: ?string}> $rows */
        $rows = [];
        $rejections = [];
        $rejected = 0;
        $duplicates = 0;
        $dataRows = 0;
        $rowNumber = 1;

        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $rowNumber++;

            $text = trim((string) ($row[$textIndex] ?? ''));
            $rawLabel = trim((string) ($row[$labelIndex] ?? ''));
            $source = $sourceIndex === null ? null : trim((string) ($row[$sourceIndex] ?? ''));
            $source = ($source === null || $source === '') ? null : mb_substr($source, 0, 255);

            if ($text === '' && $rawLabel === '') {
                continue;
            }

            $dataRows++;
            if ($dataRows > $maxRows) {
                throw new InvalidArgumentException("Berkas CSV melebihi batas maksimal {$maxRows} baris data.");
            }

            $reason = $this->rejectionReason($text, $rawLabel, $maxTextLength);

            if ($reason !== null) {
                $rejected++;
                if (count($rejections) < $maxRejections) {
                    $rejections[] = "Baris {$rowNumber}: {$reason}";
                }

                continue;
            }

            $hash = CurationTextNormalizer::hash($text);

            if (isset($rows[$hash])) {
                // Same text twice in one file: one row wins, the rest are skipped.
                $duplicates++;

                continue;
            }

            $rows[$hash] = [
                'text' => $text,
                'label' => (string) CsvLabelNormalizer::normalize($rawLabel),
                'source' => $source,
            ];
        }

        $existing = $rows === []
            ? []
            : Dataset::query()
                ->whereIn('content_hash', array_keys($rows))
                ->pluck('content_hash')
                ->flip();

        $accepted = [];

        foreach ($rows as $hash => $row) {
            if ($existing->has($hash)) {
                $duplicates++;

                continue;
            }

            $accepted[] = $row;
        }

        if ($accepted === [] && $rejected === 0 && $duplicates === 0) {
            throw new InvalidArgumentException('Berkas CSV tidak memiliki baris data yang dapat diimpor.');
        }

        return ['rows' => $accepted, 'duplicates' => $duplicates, 'rejected' => $rejected, 'rejections' => $rejections];
    }

    private function rejectionReason(string $text, string $rawLabel, int $maxTextLength): ?string
    {
        if ($text === '') {
            return 'kolom `text` tidak boleh kosong.';
        }

        if (mb_strlen($text) > $maxTextLength) {
            return "teks terlalu panjang (maksimal {$maxTextLength} karakter).";
        }

        if ($rawLabel === '') {
            return 'kolom `label` tidak boleh kosong.';
        }

        if (CsvLabelNormalizer::normalize($rawLabel) === null) {
            // The raw cell is echoed back: it is at most a short label token, and the
            // admin needs to see it to fix the file. Text is never echoed.
            return "label `{$this->sanitizeLabel($rawLabel)}` tidak dikenali; gunakan `valid`, `hoax`, atau `meragukan`.";
        }

        return null;
    }

    private function sanitizeLabel(string $rawLabel): string
    {
        $clean = preg_replace('/[^\p{L}\p{N}_\-:.]/u', '', $rawLabel) ?? '';

        return mb_substr($clean, 0, 40);
    }

    /**
     * @param  list<array{text: string, label: string, source: ?string}>  $rows
     * @return array<string, int>
     */
    private function countByLabel(array $rows): array
    {
        $counts = [];
        foreach ($rows as $row) {
            $counts[$row['label']] = ($counts[$row['label']] ?? 0) + 1;
        }

        ksort($counts);

        return $counts;
    }

    /**
     * Allowlist only: counts and dataset IDs. Row text, sources, and the uploaded
     * file name never reach the log.
     *
     * @param  list<int>  $ids
     */
    private function recordAudit(array $ids, int $imported, int $duplicates, int $rejected): void
    {
        $admin = auth()->user();

        if ($admin === null || ! $admin->is_admin) {
            return;
        }

        AdminLog::create([
            'admin_id' => $admin->getKey(),
            'action' => self::AUDIT_ACTION,
            'target_table' => 'datasets',
            'target_id' => $ids[0] ?? null,
            'metadata' => [
                'imported' => $imported,
                'duplicates' => $duplicates,
                'rejected' => $rejected,
                'dataset_ids' => array_values($ids),
            ],
        ]);
    }

    private function megabytes(int $bytes): string
    {
        return $bytes % 1048576 === 0
            ? (string) ($bytes / 1048576).' MB'
            : number_format($bytes / 1048576, 1, '.', '').' MB';
    }
}
