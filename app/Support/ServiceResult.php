<?php
declare(strict_types=1);

namespace App\Support;

/**
 * Thin result object for Service → API boundary (ok / message / http / data).
 * Compatible with PHP 8.0 (no readonly).
 *
 * When $flat is true and $data is an array, keys are merged at the top level
 * (e.g. create returns ok + id + inquiry; stage 409 returns ok + openSteps + message).
 */
final class ServiceResult
{
    /** @var mixed */
    public $data;

    public function __construct(
        public bool $ok,
        public string $message = '',
        public int $http = 200,
        $data = null,
        public bool $flat = false,
    ) {
        $this->data = $data;
    }

    /** @param mixed $data */
    public static function success($data = null, string $message = '', int $http = 200): self
    {
        return new self(true, $message, $http, $data, false);
    }

    /** Success with top-level payload keys. */
    public static function successFlat(array $payload, string $message = '', int $http = 200): self
    {
        return new self(true, $message, $http, $payload, true);
    }

    /** @param mixed $data */
    public static function fail(string $message, int $http = 400, $data = null): self
    {
        return new self(false, $message, $http, $data, false);
    }

    /** Failure with extra top-level keys (e.g. openSteps on 409). */
    public static function failFlat(string $message, int $http, array $payload = []): self
    {
        return new self(false, $message, $http, $payload, true);
    }

    /** Holidays API uses `error` instead of `message`. */
    public static function failError(string $error, int $http = 400): self
    {
        return new self(false, '', $http, ['error' => $error], true);
    }

    /** Shape expected by existing json_response callers. */
    public function toArray(): array
    {
        $out = ['ok' => $this->ok];
        if ($this->message !== '') {
            $out['message'] = $this->message;
        }
        if ($this->flat && is_array($this->data)) {
            return array_merge($out, $this->data);
        }
        if ($this->data !== null) {
            $out['data'] = $this->data;
        }
        return $out;
    }
}
