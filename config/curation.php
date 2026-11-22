<?php

/**
 * Data Kurasi limits and training-readiness thresholds.
 *
 * `max_csv_bytes` falls back to the training CSV limit so one environment knob
 * governs "how big a CSV may be". The row limit exists because a small file can
 * still hold hundreds of thousands of rows, and the dry-run preview holds them
 * in memory before anything is written.
 *
 * `minimum_per_class` and `imbalance_ratio` are PLACEHOLDERS from the plan's
 * Appendix E-5, not statistical recommendations. They drive a warning in the
 * panel, never a hard block and never a training decision.
 */
return [
    'max_csv_bytes' => (int) env('CURATION_MAX_CSV_BYTES', (int) env('BERT_MAX_TRAIN_CSV_BYTES', 26214400)),
    'max_rows' => (int) env('CURATION_MAX_IMPORT_ROWS', 2000),
    'max_text_length' => (int) env('CURATION_MAX_TEXT_LENGTH', 20000),
    'max_rejections_reported' => (int) env('CURATION_MAX_REJECTIONS_REPORTED', 20),

    // E-5 placeholders: 50 rows per class, warn above a 70:30 split.
    'minimum_per_class' => (int) env('CURATION_MINIMUM_PER_CLASS', 50),
    'imbalance_ratio' => (float) env('CURATION_IMBALANCE_RATIO', 0.7),
];
