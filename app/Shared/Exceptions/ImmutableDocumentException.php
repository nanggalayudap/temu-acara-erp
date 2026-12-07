<?php

namespace App\Shared\Exceptions;

class ImmutableDocumentException extends DomainException
{
    public function __construct(string $documentType, string $reason = 'Dokumen bersifat final dan tidak dapat diubah.')
    {
        parent::__construct("{$documentType}: {$reason}");
    }
}
