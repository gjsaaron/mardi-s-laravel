<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\PaymentProof;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReceiptController extends Controller
{
    public function show(PaymentProof $proof): StreamedResponse
    {
        $filename = basename((string) $proof->file_path);
        if ($filename === '' || ! Storage::disk('receipts')->exists($filename)) {
            abort(404, 'Receipt image not found.');
        }

        $mime = Storage::disk('receipts')->mimeType($filename) ?: 'application/octet-stream';

        return Storage::disk('receipts')->response($filename, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
