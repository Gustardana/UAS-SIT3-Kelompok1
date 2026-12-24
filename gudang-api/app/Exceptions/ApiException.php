<?php

namespace App\Exceptions;

use RuntimeException;

class ApiException extends RuntimeException
{
    protected int $httpStatus;
    protected mixed $errors;
    protected mixed $data;

    public function __construct(
        string $message,
        int $httpStatus = 400,
        mixed $errors = null,
        mixed $data = null
    ) {
        parent::__construct($message, $httpStatus);
        $this->httpStatus = $httpStatus;
        $this->errors     = $errors;
        $this->data       = $data;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    public function getErrors(): mixed
    {
        return $this->errors;
    }

    public function getData(): mixed
    {
        return $this->data;
    }
}
