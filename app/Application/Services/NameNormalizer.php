<?php

namespace App\Application\Services;

final class NameNormalizer
{
    /**
     * Normalize name by trimming and removing extra spaces
     * Example: "  احمد   محمود  " -> "احمد محمود"
     */
    public function normalize(string $name): string
    {
        // Trim whitespace
        $normalized = trim($name);
        
        // Replace multiple spaces with single space
        $normalized = preg_replace('/\s+/', ' ', $normalized);
        
        return $normalized;
    }
}

