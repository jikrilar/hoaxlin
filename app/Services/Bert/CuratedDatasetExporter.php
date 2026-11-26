<?php

namespace App\Services\Bert;

use App\Models\Dataset;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Writes verified Data Kurasi rows into a training CSV (T4.5).
 *
 * The file is a snapshot: it is written once and never rewritten, so editing or
 * deleting curation rows afterwards cannot change a version that already exists.
 *
 * Only `Dataset::trainable()` rows are exported — the same contract the readiness
 * summary and the training export rely on. `meragukan` is a curation note, never
 * a training class.
 *
 * The result is validated with `BertCsvValidator`, the very validator the upload
 * path uses, before it is handed back. A file that fails is deleted and the
 * failure is raised as `InvalidArgumentException` so the caller can show the same
 * message shape it shows for a bad upload.
 */
final class CuratedDatasetExporter
{
    public const DISK = 'datasets';

    private const DIRECTORY = 'batches';

    /**
     * @return array{path: string, checksum: string, total_rows: int, label_counts: array<string, int>}
     *
     * @throws InvalidArgumentException when nothing is trainable or the written file is invalid
     */
    public function export(): array
    {
        $rows = Dataset::query()
            ->trainable()
            ->orderBy('id')
            ->get(['text', 'label']);

        if ($rows->isEmpty()) {
            throw new InvalidArgumentException(
                'Belum ada data kurasi yang layak dilatih. Verifikasi baris berlabel valid atau hoax terlebih dahulu.',
            );
        }

        $disk = Storage::disk(self::DISK);
        $contents = $this->render($rows->all());
        $checksum = hash('sha256', $contents);
        $path = self::DIRECTORY.'/curated-'.now()->format('Ymd-His').'-'.substr($checksum, 0, 8).'.csv';

        $disk->put($path, $contents);

        try {
            app(BertCsvValidator::class)->validatePath($disk->path($path));
        } catch (InvalidArgumentException $exception) {
            $disk->delete($path);

            throw new InvalidArgumentException(
                'Berkas CSV dari Data Kurasi tidak lolos validasi: '.$exception->getMessage(),
            );
        }

        return [
            'path' => $path,
            'checksum' => $checksum,
            'total_rows' => $rows->count(),
            'label_counts' => $this->countLabels($rows->all()),
        ];
    }

    /**
     * UTF-8 with a BOM and CRLF, matching the downloadable template so an admin
     * comparing both files sees the same shape.
     *
     * @param  list<Dataset>  $rows
     */
    private function render(array $rows): string
    {
        $stream = fopen('php://temp', 'w+b');

        if ($stream === false) {
            throw new InvalidArgumentException('Berkas CSV Data Kurasi tidak dapat dibuat.');
        }

        try {
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['text', 'label'], ',', '"', '', "\r\n");

            foreach ($rows as $row) {
                fputcsv($stream, [$row->text, $row->label], ',', '"', '', "\r\n");
            }

            rewind($stream);
            $contents = stream_get_contents($stream);

            if ($contents === false) {
                throw new InvalidArgumentException('Berkas CSV Data Kurasi tidak dapat dibuat.');
            }

            return $contents;
        } finally {
            fclose($stream);
        }
    }

    /**
     * @param  list<Dataset>  $rows
     * @return array<string, int>
     */
    private function countLabels(array $rows): array
    {
        $counts = [];

        foreach ($rows as $row) {
            $counts[$row->label] = ($counts[$row->label] ?? 0) + 1;
        }

        ksort($counts);

        return $counts;
    }
}
