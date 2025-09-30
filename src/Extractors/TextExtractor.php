<?php

declare(strict_types=1);

namespace Iamgerwin\PdfToMarkdownParser\Extractors;

use Smalot\PdfParser\Page;

class TextExtractor
{
    /**
     * Extract text with styling from PDF page
     */
    public function extract(string $text, Page $page): string
    {
        // Clean up text
        $text = $this->cleanText($text);

        // Process styling
        $text = $this->processHeadings($text);
        $text = $this->processBold($text);
        $text = $this->processItalic($text);
        $text = $this->processStrikethrough($text);
        $text = $this->processLists($text);
        $text = $this->processCodeBlocks($text);

        return $text;
    }

    /**
     * Clean up extracted text
     */
    private function cleanText(string $text): string
    {
        // Remove excessive whitespace
        $text = preg_replace('/\h+/', ' ', $text) ?? $text;

        // Normalize line breaks
        $text = preg_replace('/\R{3,}/', "\n\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * Process headings based on font size and weight
     */
    private function processHeadings(string $text): string
    {
        $lines = explode("\n", $text);
        $processed = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if (empty($line)) {
                $processed[] = '';

                continue;
            }

            // Detect potential headings
            // Looking for lines that are shorter, all caps, or start with numbers
            if ($this->isLikelyHeading($line)) {
                $level = $this->determineHeadingLevel($line);
                $processed[] = str_repeat('#', $level) . ' ' . $line;
            } else {
                $processed[] = $line;
            }
        }

        return implode("\n", $processed);
    }

    /**
     * Check if line is likely a heading
     */
    private function isLikelyHeading(string $line): bool
    {
        // Short lines (< 60 chars) in all caps are likely headings
        if (strlen($line) < 60 && $line === strtoupper($line) && preg_match('/[A-Z]/', $line)) {
            return true;
        }

        // Lines ending with colon might be headings
        if (preg_match('/^[A-Z][^.!?]*:$/', $line)) {
            return true;
        }

        // Numbered sections (1., 1.1, etc.)
        if (preg_match('/^(\d+\.)+\s+[A-Z]/', $line)) {
            return true;
        }

        return false;
    }

    /**
     * Determine heading level
     */
    private function determineHeadingLevel(string $line): int
    {
        // Count dots in numbering to determine level
        if (preg_match('/^(\d+\.)+/', $line, $matches)) {
            return min(6, substr_count($matches[0], '.'));
        }

        // All caps is typically h2
        if ($line === strtoupper($line)) {
            return 2;
        }

        return 3;
    }

    /**
     * Process bold text
     */
    private function processBold(string $text): string
    {
        // This is a simplified approach - in reality, we'd need to analyze font properties
        // For now, we'll look for repeated characters or specific patterns
        return $text;
    }

    /**
     * Process italic text
     */
    private function processItalic(string $text): string
    {
        // This is a simplified approach - in reality, we'd need to analyze font properties
        return $text;
    }

    /**
     * Process strikethrough text
     */
    private function processStrikethrough(string $text): string
    {
        // This is a simplified approach
        return $text;
    }

    /**
     * Process lists (bullet points and numbered)
     */
    private function processLists(string $text): string
    {
        $lines = explode("\n", $text);
        $processed = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);

            // Bullet points - handle Unicode and ASCII bullets
            if (preg_match('/^[•\-\*◦▪▫]\s*(.*)$/u', $trimmed, $matches)) {
                $content = trim($matches[1]);
                // Remove the bullet character if it's still in the content
                $content = preg_replace('/^[•\-\*◦▪▫]\s*/', '', $content) ?? $content;
                if (! empty($content)) {
                    $processed[] = '- ' . $content;

                    continue;
                }
            }

            // Numbered lists
            if (preg_match('/^(\d+)[\.\)]\s+(.+)$/', $trimmed, $matches)) {
                $processed[] = $matches[1] . '. ' . $matches[2];

                continue;
            }

            $processed[] = $line;
        }

        return implode("\n", $processed);
    }

    /**
     * Process code blocks
     */
    private function processCodeBlocks(string $text): string
    {
        // Look for indented code blocks or code-like patterns
        $lines = explode("\n", $text);
        $processed = [];
        $inCodeBlock = false;
        $codeLines = [];

        foreach ($lines as $line) {
            // Detect code patterns (high density of special chars, camelCase, etc.)
            if ($this->looksLikeCode($line)) {
                if (! $inCodeBlock) {
                    $inCodeBlock = true;
                    $codeLines[] = '```';
                }
                $codeLines[] = trim($line);
            } else {
                if ($inCodeBlock) {
                    $codeLines[] = '```';
                    $processed = array_merge($processed, $codeLines);
                    $codeLines = [];
                    $inCodeBlock = false;
                }
                $processed[] = $line;
            }
        }

        if ($inCodeBlock) {
            $codeLines[] = '```';
            $processed = array_merge($processed, $codeLines);
        }

        return implode("\n", $processed);
    }

    /**
     * Check if line looks like code
     */
    private function looksLikeCode(string $line): bool
    {
        $trimmed = trim($line);

        // Empty lines don't look like code
        if (empty($trimmed)) {
            return false;
        }

        // High density of special characters
        $specialCharCount = preg_match_all('/[{}()\[\];=<>+\-*\/]/', $trimmed);
        if ($specialCharCount && $specialCharCount > strlen($trimmed) * 0.2) {
            return true;
        }

        // Common code patterns
        if (preg_match('/^(function|class|const|var|let|if|for|while|return|import|export)\s/', $trimmed)) {
            return true;
        }

        return false;
    }
}
