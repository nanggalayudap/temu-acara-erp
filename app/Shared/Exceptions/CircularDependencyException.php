<?php

namespace App\Shared\Exceptions;

class CircularDependencyException extends DomainException
{
    public function __construct(string $message = 'Dependency task tidak boleh merujuk pada diri sendiri atau membentuk siklus.')
    {
        parent::__construct($message);
    }
}
