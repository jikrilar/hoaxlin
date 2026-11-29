<?php

namespace App\Console\Commands;

use App\Models\AdminLog;
use App\Models\ModelVersion;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class SetModelReleaseDate extends Command
{
    protected $signature = 'model-versions:set-release-date
                            {version : Exact version name, for example v1.0.0}
                            {date : Release date in YYYY-MM-DD form}
                            {--dry-run : Report the change without writing it}
                            {--force : Replace a release date that is already set}
                            {--admin= : Admin id or email that owns the audit entry when no admin is logged in}';

    protected $description = 'Fill the write-once release date of a model version';

    public function handle(): int
    {
        $versionName = (string) $this->argument('version');
        $rawDate = (string) $this->argument('date');

        $date = $this->parseDate($rawDate);
        if ($date === null) {
            $this->error('Tanggal harus berupa tanggal kalender yang valid dalam format YYYY-MM-DD.');

            return self::FAILURE;
        }

        $version = ModelVersion::query()->where('version_name', $versionName)->first();
        if ($version === null) {
            $this->error("Versi model {$versionName} tidak ditemukan.");

            return self::FAILURE;
        }

        $current = $version->released_at;

        if ($current !== null && ! $this->option('force')) {
            $this->error(
                "Versi {$versionName} sudah punya tanggal rilis ({$current->format('Y-m-d')}). Gunakan --force untuk menggantinya.",
            );

            return self::FAILURE;
        }

        $target = $date->format('Y-m-d');

        if ($this->option('dry-run')) {
            $this->info(
                $current === null
                    ? "Dry run: {$versionName} akan diberi tanggal rilis {$target}."
                    : "Dry run: {$versionName} akan diubah dari {$current->format('Y-m-d')} menjadi {$target}.",
            );

            return self::SUCCESS;
        }

        $admin = $this->resolveAdmin();
        if ($admin === null) {
            // AdminLog requires an attributable admin; never write an ownerless row.
            $this->error('Sertakan --admin=<id|email> milik akun admin agar audit log dapat dicatat.');

            return self::FAILURE;
        }

        if ($current === null) {
            $version->forceFill(['released_at' => $date])->save();
        } else {
            // Explicit, audited correction of an existing date.
            $version->forceReleaseDate($date);
        }

        AdminLog::create([
            'admin_id' => $admin->getKey(),
            'action' => 'model-versions.set-release-date',
            'target_table' => $version->getTable(),
            'target_id' => $version->getKey(),
            // Allowlist only: identity and the new date. No free text.
            'metadata' => [
                'version_name' => $version->version_name,
                'released_at' => $target,
            ],
        ]);

        $this->info("Tanggal rilis {$versionName} disetel ke {$target}.");

        return self::SUCCESS;
    }

    private function resolveAdmin(): ?User
    {
        $actor = Auth::user();
        if ($actor instanceof User && $actor->is_admin) {
            return $actor;
        }

        $option = $this->option('admin');
        if (is_int($option)) {
            return User::query()->find($option)?->is_admin
                ? User::query()->find($option)
                : null;
        }

        if (! is_string($option) || trim($option) === '') {
            return null;
        }

        $option = trim($option);

        $admin = ctype_digit($option)
            ? User::query()->find((int) $option)
            : User::query()->where('email', $option)->first();

        return $admin?->is_admin ? $admin : null;
    }

    private function parseDate(string $value): ?Carbon
    {
        if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value) !== 1) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $value, config('app.timezone'));

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }
}
