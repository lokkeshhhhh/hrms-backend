<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Controller;
use App\Models\Responses;
use App\Support\PrivateMedia;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ApplicationAttachmentController extends Controller
{
    public function __invoke(Responses $application, string $attachment): StreamedResponse
    {
        return match ($attachment) {
            'resume' => PrivateMedia::download('files/resumes', $application->resume),
            'portfolio' => PrivateMedia::download('files/portfolio', $application->portfolio),
            default => abort(404),
        };
    }
}
