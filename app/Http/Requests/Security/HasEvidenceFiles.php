<?php

declare(strict_types=1);

namespace App\Http\Requests\Security;

use Illuminate\Http\UploadedFile;

/**
 * Mengambil file bukti (`evidence[]`) dari request.
 */
trait HasEvidenceFiles
{
    /**
     * @return list<UploadedFile>
     */
    public function evidenceFiles(): array
    {
        $files = $this->file('evidence');

        return is_array($files) ? array_values($files) : [];
    }

    protected function optionalText(string $key): ?string
    {
        $value = $this->string($key)->trim()->toString();

        return $value === '' ? null : $value;
    }
}
