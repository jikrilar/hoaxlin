<?php

namespace App\Services\Models;

use App\Models\ModelVersion;
use Illuminate\Support\Carbon;

/**
 * Single read model for a model version's release date.
 *
 * Release dates live in `model_versions.released_at`; this class never calls the
 * BERT service, so public pages stay independent of the classifier runtime.
 * Results are memoized for the request scope; a new request re-reads the row.
 */
final class ModelReleaseInfo
{
    /** @var array<string, array{version: string, released_at: ?Carbon, released_at_label: ?string}|null> */
    private array $versions = [];

    private bool $activeLoaded = false;

    /** @var array{version: string, released_at: ?Carbon, released_at_label: ?string}|null */
    private ?array $active = null;

    /**
     * @return array{version: string, released_at: ?Carbon, released_at_label: ?string}|null
     */
    public function active(): ?array
    {
        if ($this->activeLoaded) {
            return $this->active;
        }

        $this->activeLoaded = true;

        return $this->active = $this->present(ModelVersion::currentActive());
    }

    /**
     * @return array{version: string, released_at: ?Carbon, released_at_label: ?string}|null
     */
    public function forVersion(string $versionName): ?array
    {
        $name = trim($versionName);

        if (array_key_exists($name, $this->versions)) {
            return $this->versions[$name];
        }

        $version = $name === ''
            ? null
            : ModelVersion::query()->where('version_name', $name)->first();

        return $this->versions[$name] = $this->present($version);
    }

    /**
     * @return array{version: string, released_at: ?Carbon, released_at_label: ?string}|null
     */
    private function present(?ModelVersion $version): ?array
    {
        if ($version === null) {
            return null;
        }

        $releasedAt = $version->released_at;

        return [
            'version' => (string) $version->version_name,
            'released_at' => $releasedAt,
            'released_at_label' => $releasedAt?->copy()->locale('id')->translatedFormat('j F Y'),
        ];
    }
}
