<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class HttpException extends RuntimeException
{
    public function __construct(
        public readonly int $statusCode,
        string $message,
        public readonly array $errors = []
    ) {
        parent::__construct($message, $statusCode);
    }
}

final class ValidationException extends HttpException
{
    public function __construct(array $errors, string $message = 'Validation failed.')
    {
        parent::__construct(422, $message, $errors);
    }
}

final class AuthenticationException extends HttpException
{
    public function __construct(string $message = 'Authentication required.')
    {
        parent::__construct(401, $message);
    }
}

final class AuthorizationException extends HttpException
{
    public function __construct(string $message = 'You do not have permission to perform this action.')
    {
        parent::__construct(403, $message);
    }
}

final class RateLimitException extends HttpException
{
    public function __construct(string $message = 'Too many attempts. Please try again later.')
    {
        parent::__construct(429, $message);
    }
}

final class NotFoundException extends HttpException
{
    public function __construct(string $message = 'Resource not found.')
    {
        parent::__construct(404, $message);
    }
}
