<?php

namespace App\Shared\Exceptions;

class InvalidStateTransitionException extends DomainException
{
    public function __construct(string $entity, string $from, string $to)
    {
        parent::__construct("Transisi status {$entity} dari '{$from}' ke '{$to}' tidak diizinkan.");
    }
}
