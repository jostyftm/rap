<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1\Run;

use App\Http\Controllers\Controller;
use App\Models\Artifact;
use App\Support\ArtifactUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class ArtifactController extends Controller
{
    private const CACHE_CONTROL = 'private, max-age=3600, immutable';

    public function show(Request $request, Artifact $artifact): Response
    {
        $etag = '"'.$artifact->uuid.'"';
        $ifNoneMatch = $request->header('If-None-Match');
        if ($ifNoneMatch !== null && trim((string) $ifNoneMatch) === $etag) {
            return response('', Response::HTTP_NOT_MODIFIED, [
                'ETag' => $etag,
                'Cache-Control' => self::CACHE_CONTROL,
            ]);
        }

        $disk = Storage::disk('s3');

        if (! $disk->exists($artifact->s3_key)) {
            abort(Response::HTTP_NOT_FOUND, 'Artefacto no encontrado.');
        }

        $contents = $disk->get($artifact->s3_key);
        if (! is_string($contents)) {
            abort(Response::HTTP_NOT_FOUND, 'Artefacto no disponible.');
        }

        $mimeType = $artifact->mime_type ?: ArtifactUrl::mimeFromPath($artifact->s3_key);

        return response($contents, Response::HTTP_OK, [
            'Content-Type' => $mimeType,
            'Cache-Control' => self::CACHE_CONTROL,
            'ETag' => $etag,
        ]);
    }
}
