<?php

declare(strict_types=1);

namespace Iamgerwin\PdfToMarkdownParser\Extractors;

class TableExtractor
{
    /**
     * Extract tables from text
     *
     * @return array<string>
     */
    public function extract(string $text): array
    {
        $tables = [];
        $lines = explode("\n", $text);

        $currentTable = [];
        $inTable = false;

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if ($this->isTableRow($trimmed)) {
                if (! $inTable) {
                    $inTable = true;
                    $currentTable = [];
                }
                $currentTable[] = $trimmed;
            } else {
                if ($inTable && count($currentTable) >= 2) {
                    // We have a complete table
                    $tables[] = $this->formatTable($currentTable);
                }
                $inTable = false;
                $currentTable = [];
            }
        }

        // Check if we have a table at the end
        if ($inTable && count($currentTable) >= 2) {
            $tables[] = $this->formatTable($currentTable);
        }

        return $tables;
    }

    /**
     * Check if line is a table row
     */
    private function isTableRow(string $line): bool
    {
        if (empty($line)) {
            return false;
        }

        // Look for common table separators
        $separators = ['|', '\t', '  '];

        foreach ($separators as $separator) {
            if ($separator === '|') {
                // Pipe-separated table
                if (substr_count($line, '|') >= 2) {
                    return true;
                }
            } elseif ($separator === '\t') {
                // Tab-separated
                if (substr_count($line, "\t") >= 1) {
                    return true;
                }
            } else {
                // Multiple spaces (at least 2 consecutive spaces, appearing multiple times)
                $matchCount = preg_match_all('/\s{2,}/', $line, $matches);
                if ($matchCount !== false && $matchCount >= 1) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Format table rows into Markdown table
     *
     * @param  array<string>  $rows
     */
    private function formatTable(array $rows): string
    {
        if (empty($rows)) {
            return '';
        }

        // Detect separator type
        $separator = $this->detectSeparator($rows[0]);

        // Parse rows into cells
        $parsedRows = [];
        foreach ($rows as $row) {
            $parsedRows[] = $this->parseRow($row, $separator);
        }

        // Determine column count
        $columnCount = max(array_map('count', $parsedRows));

        // Normalize all rows to have the same column count
        $parsedRows = array_map(function ($row) use ($columnCount) {
            return array_pad($row, $columnCount, '');
        }, $parsedRows);

        // Build Markdown table
        $markdown = [];

        // Header row
        $markdown[] = '| ' . implode(' | ', array_map('trim', $parsedRows[0])) . ' |';

        // Separator row
        $markdown[] = '| ' . implode(' | ', array_fill(0, $columnCount, '---')) . ' |';

        // Data rows
        for ($i = 1; $i < count($parsedRows); $i++) {
            $markdown[] = '| ' . implode(' | ', array_map('trim', $parsedRows[$i])) . ' |';
        }

        return implode("\n", $markdown);
    }

    /**
     * Detect the separator used in table
     */
    private function detectSeparator(string $row): string
    {
        if (substr_count($row, '|') >= 2) {
            return '|';
        }

        if (substr_count($row, "\t") >= 1) {
            return "\t";
        }

        return '  '; // Multiple spaces
    }

    /**
     * Parse a row into cells
     *
     * @return array<string>
     */
    private function parseRow(string $row, string $separator): array
    {
        if ($separator === '|') {
            // Remove leading/trailing pipes
            $row = trim($row, '|');

            return array_map('trim', explode('|', $row));
        }

        if ($separator === "\t") {
            return array_map('trim', explode("\t", $row));
        }

        // Multiple spaces - split on 2+ spaces
        return array_map('trim', preg_split('/\s{2,}/', $row) ?: []);
    }
}
