<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Api;

use RuntimeException;

/** Een aanroep naar Core is mislukt: geen verbinding, een fout van Core of een onleesbaar antwoord. */
final class ApiException extends RuntimeException
{
    public const NOT_CONFIGURED = 'not_configured';
    public const TRANSPORT = 'transport';
    public const CORE_ERROR = 'core_error';
    public const INVALID_RESPONSE = 'invalid_response';

    public function __construct(
        string $message,
        public readonly string $kind,
        public readonly string $service = '',
        public readonly string $method = '',
    ) {
        parent::__construct($message);
    }

    /** Core zegt dat de sessie niet (meer) geldig is of geen rechten heeft. */
    public function isSessionError(): bool
    {
        return $this->kind === self::CORE_ERROR;
    }
}
