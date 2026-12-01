<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Artifact;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\URL;

final class ArtifactUrl
{
    private const EXPIRATION_WINDOW_SECONDS = 3600;

    private const MIN_TTL_SECONDS = 7200;

    public static function forArtifact(Artifact $artifact): string
    {
        $minExpiry = now()->getTimestamp() + self::MIN_TTL_SECONDS;
        $bucketedExpiry = (intdiv($minExpiry, self::EXPIRATION_WINDOW_SECONDS) + 1) * self::EXPIRATION_WINDOW_SECONDS;

        $relative = URL::temporarySignedRoute(
            'api.v1.artifacts.show',
            CarbonImmutable::createFromTimestamp($bucketedExpiry),
            ['artifact' => $artifact->uuid],
            absolute: false
        );

        return rtrim((string) config('app.url'), '/').$relative;
    }

    public static function mimeFromPath(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'zip' => 'application/zip',
            default => 'image/png',
        };
    }
}
