<?php

namespace App\Services;

class EnvWriter
{
    /**
     * Update or append key-value pairs in the .env file safely.
     *
     * @param array<string, string|int|bool|null> $values
     */
    public static function update(array $values): void
    {
        $envPath = base_path('.env');

        if (! file_exists($envPath) && file_exists(base_path('.env.example'))) {
            copy(base_path('.env.example'), $envPath);
        }

        $content = file_exists($envPath) ? file_get_contents($envPath) : '';

        foreach ($values as $key => $rawValue) {
            $value = self::formatValue($rawValue);
            $pattern = "/^#?\s*{$key}=.*$/m";

            if (preg_match($pattern, $content)) {
                $content = preg_replace($pattern, "{$key}={$value}", $content, 1);
            } else {
                $content = rtrim($content) . PHP_EOL . "{$key}={$value}" . PHP_EOL;
            }
        }

        file_put_contents($envPath, $content);
    }

    protected static function formatValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        $string = (string) ($value ?? '');

        if ($string === '') {
            return '';
        }

        if (preg_match('/[\s#"\'\\\\]/', $string)) {
            return '"' . str_replace('"', '\\"', $string) . '"';
        }

        return $string;
    }
}

