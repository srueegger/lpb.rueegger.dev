<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Read-only access to configuration values loaded from .env.
 */
final class Config
{
    /** @param array<string, string> $values */
    public function __construct(private readonly array $values)
    {
    }

    public static function fromEnvironment(): self
    {
        $values = [];
        foreach ($_ENV as $key => $value) {
            if (is_string($value)) {
                $values[$key] = $value;
            }
        }
        return new self($values);
    }

    public function get(string $key, string $default = ''): string
    {
        $value = $this->values[$key] ?? '';
        return $value === '' ? $default : $value;
    }

    public function require(string $key): string
    {
        $value = $this->get($key);
        if ($value === '') {
            throw new \RuntimeException("Missing configuration value: {$key}");
        }
        return $value;
    }

    public function int(string $key, int $default): int
    {
        $value = $this->get($key);
        return ctype_digit($value) ? (int) $value : $default;
    }

    public function bool(string $key): bool
    {
        return in_array(strtolower($this->get($key)), ['1', 'true', 'yes', 'on'], true);
    }

    /** @return list<string> */
    public function list(string $key): array
    {
        $parts = array_map('trim', explode(',', $this->get($key)));
        return array_values(array_filter($parts, static fn (string $p): bool => $p !== ''));
    }

    public function isLocal(): bool
    {
        return $this->get('APP_ENV', 'production') === 'local';
    }

    public function defaultGalaxy(): int
    {
        return $this->int('DEFAULT_GALAXY', 1);
    }
}
