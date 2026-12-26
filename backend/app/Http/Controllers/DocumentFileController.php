<?php

namespace App\Http\Controllers;

use App\Documents\DocumentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class DocumentFileController
{
    private const EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function __invoke(Request $r, string $scope, int $space, int $id, int $file)
    {
        $document = DocumentAccess::find($scope, $space, $id);
        $attachment = DB::table('document_deadline_files')
            ->where('document_deadline_id', $document->id)
            ->where('id', $file)
            ->first() ?? abort(404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($attachment->path), 404);

        $headers = [
            'Content-Type' => $attachment->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];
        $path = $disk->path($attachment->path);
        $extension = self::EXTENSIONS[$attachment->mime] ?? abort(404);
        $filename = 'giay-to-'.$document->id.'.'.$extension;

        return $r->boolean('download')
            ? response()->download($path, $filename, $headers)
            : response()->file($path, $headers);
    }
}
