<?php

namespace App\DataObjects;

use App\Support\NewsCategory;
use InvalidArgumentException;

/**
 * An automatically estimated news category.
 *
 * `score` is cosine similarity against the prototype set, and `margin` is the
 * gap to the runner-up. Neither is a probability, classifier confidence, or a
 * statement that the category is correct.
 */
final readonly class CategoryResult
{
    public function __construct(
        public string $category,
        public float $score,
        public float $margin,
        public string $version,
    ) {
        if (trim($category) === '') {
            throw new InvalidArgumentException('Category field [category] must not be empty.');
        }

        if (! is_finite($score) || $score < -1.0 || $score > 1.0) {
            throw new InvalidArgumentException('Category field [score] must be finite and between -1 and 1.');
        }

        if (! is_finite($margin) || $margin < 0.0 || $margin > 2.0) {
            throw new InvalidArgumentException('Category field [margin] must be finite and between 0 and 2.');
        }

        if (trim($version) === '') {
            throw new InvalidArgumentException('Category field [version] must not be empty.');
        }
    }

    /** Display label from the single category source; unknown slugs read as Lainnya. */
    public function label(): string
    {
        return NewsCategory::label($this->category);
    }
}
