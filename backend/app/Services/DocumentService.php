<?php

namespace App\Services;

use App\Models\CandidateDocument;
use App\Models\CompanyDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentService
{
    /**
     * Store a candidate document (private disk).
     */
    public function storeCandidateDocument(User $user, UploadedFile $file, string $type = 'other'): CandidateDocument
    {
        $profile = $user->candidateProfile()->firstOrCreate(['profile_visibility' => 'registered']);

        $path = $file->store("candidates/{$user->id}/documents", 'private');

        return $profile->documents()->create([
            'title' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'type' => $type,
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'is_primary' => false,
        ]);
    }

    /**
     * Store a company verification/branding document.
     */
    public function storeCompanyDocument(int $companyId, UploadedFile $file, string $type, string $title): CompanyDocument
    {
        $path = $file->store("companies/{$companyId}/documents", 'private');

        return CompanyDocument::create([
            'company_id' => $companyId,
            'title' => $title,
            'type' => $type,
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
        ]);
    }

    /**
     * Public-facing upload (logos, banners, blog images).
     */
    public function storePublic(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, 'public');
    }

    /**
     * Authorised download of a private file.
     */
    public function downloadPrivate(string $path, string $downloadName)
    {
        abort_unless(Storage::disk('private')->exists($path), 404);
        return Storage::disk('private')->download($path, $downloadName);
    }

    public function privatePathExists(string $path): bool
    {
        return Storage::disk('private')->exists($path);
    }

    public function deletePrivate(string $path): void
    {
        Storage::disk('private')->delete($path);
    }

    public function deletePublic(?string $path): void
    {
        if ($path) Storage::disk('public')->delete($path);
    }
}
