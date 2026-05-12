<?php

namespace App\Traits;

trait SanitizesUtf8
{
    /**
     * Sanitize a string to ensure valid UTF-8 encoding
     * Removes or replaces malformed UTF-8 characters for safe database storage and JSON serialization
     * 
     * @param string|null $value The value to sanitize
     * @return string|null The sanitized value or null if input was null
     */
    private function sanitizeUtf8(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        // Convert to UTF-8 and remove invalid characters
        // This handles malformed UTF-8 sequences from external sources like Chatwoot
        $sanitized = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        
        // Additional check: if still not valid UTF-8, use iconv as fallback
        if (!mb_check_encoding($sanitized, 'UTF-8')) {
            $sanitized = iconv('UTF-8', 'UTF-8//IGNORE', $value);
        }
        
        return $sanitized;
    }
}

