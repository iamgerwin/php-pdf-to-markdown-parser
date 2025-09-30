<?php

declare(strict_types=1);

namespace Iamgerwin\PdfToMarkdownParser\Extractors;

class DiagramExtractor
{
    /**
     * Extract diagrams from text
     *
     * @return array<string>
     */
    public function extract(string $text): array
    {
        $diagrams = [];

        // Try to detect different diagram types
        $diagrams = array_merge($diagrams, $this->extractFlowcharts($text));
        $diagrams = array_merge($diagrams, $this->extractSequenceDiagrams($text));
        $diagrams = array_merge($diagrams, $this->extractERDiagrams($text));
        $diagrams = array_merge($diagrams, $this->extractGanttCharts($text));
        $diagrams = array_merge($diagrams, $this->extractClassDiagrams($text));
        $diagrams = array_merge($diagrams, $this->extractStateDiagrams($text));
        $diagrams = array_merge($diagrams, $this->extractPieCharts($text));

        return $diagrams;
    }

    /**
     * Extract flowchart diagrams
     *
     * @return array<string>
     */
    private function extractFlowcharts(string $text): array
    {
        $diagrams = [];

        // Look for flowchart keywords and patterns
        if (preg_match('/\b(flowchart|flow\s+chart|process\s+flow)\b/i', $text)) {
            // Try to extract structured flowchart data
            $lines = explode("\n", $text);
            $flowLines = [];
            $collecting = false;

            foreach ($lines as $line) {
                $trimmed = trim($line);

                // Look for arrow patterns
                if (preg_match('/(->|→|=>|⇒|↓|↑)/', $trimmed)) {
                    $collecting = true;
                    $flowLines[] = $this->convertToMermaidFlowchart($trimmed);
                } elseif ($collecting && empty($trimmed)) {
                    // End of flowchart
                    if (! empty($flowLines)) {
                        $diagrams[] = $this->wrapMermaid('flowchart TD', $flowLines);
                        $flowLines = [];
                    }
                    $collecting = false;
                }
            }

            if (! empty($flowLines)) {
                $diagrams[] = $this->wrapMermaid('flowchart TD', $flowLines);
            }
        }

        return $diagrams;
    }

    /**
     * Extract sequence diagrams
     *
     * @return array<string>
     */
    private function extractSequenceDiagrams(string $text): array
    {
        $diagrams = [];

        // Look for sequence diagram patterns
        if (preg_match('/\b(sequence\s+diagram|interaction\s+diagram)\b/i', $text)) {
            $lines = explode("\n", $text);
            $seqLines = [];

            foreach ($lines as $line) {
                $trimmed = trim($line);

                // Look for actor-to-actor communication patterns
                if (preg_match('/(\w+)\s*[-:]+>?\s*(\w+)\s*:?\s*(.*)/', $trimmed, $matches)) {
                    $from = $matches[1];
                    $to = $matches[2];
                    $message = $matches[3];
                    $seqLines[] = "    {$from}->>{$to}: {$message}";
                }
            }

            if (! empty($seqLines)) {
                $diagrams[] = $this->wrapMermaid('sequenceDiagram', $seqLines);
            }
        }

        return $diagrams;
    }

    /**
     * Extract ERD diagrams (dbdiagram.io format)
     *
     * @return array<string>
     */
    private function extractERDiagrams(string $text): array
    {
        $diagrams = [];

        // Look for entity-relationship patterns
        if (preg_match('/\b(entity|relationship|ERD|ER\s+diagram|database\s+schema)\b/i', $text)) {
            $lines = explode("\n", $text);
            $erdLines = [];
            $currentTable = null;

            foreach ($lines as $line) {
                $trimmed = trim($line);

                // Table definition
                if (preg_match('/^Table\s+(\w+)/i', $trimmed, $matches)) {
                    if ($currentTable) {
                        $erdLines[] = '}';
                    }
                    $currentTable = $matches[1];
                    $erdLines[] = "Table {$currentTable} {";
                } elseif ($currentTable && preg_match('/^(\w+)\s+(\w+)/', $trimmed, $matches)) {
                    // Field definition
                    $fieldName = $matches[1];
                    $fieldType = $matches[2];
                    $erdLines[] = "  {$fieldName} {$fieldType}";
                } elseif (preg_match('/(one-to-many|many-to-one|one-to-one|many-to-many)/i', $trimmed)) {
                    // Relationship
                    if ($currentTable) {
                        $erdLines[] = '}';
                        $currentTable = null;
                    }
                    $erdLines[] = '';
                    $erdLines[] = '// ' . $trimmed;
                }
            }

            if ($currentTable) {
                $erdLines[] = '}';
            }

            if (! empty($erdLines)) {
                $diagrams[] = "```dbdiagram\n" . implode("\n", $erdLines) . "\n```";
            }
        }

        return $diagrams;
    }

    /**
     * Extract Gantt charts
     *
     * @return array<string>
     */
    private function extractGanttCharts(string $text): array
    {
        $diagrams = [];

        if (preg_match('/\b(gantt\s+chart|project\s+timeline|schedule)\b/i', $text)) {
            $lines = explode("\n", $text);
            $ganttLines = ['    title Project Schedule', '    dateFormat  YYYY-MM-DD'];

            foreach ($lines as $line) {
                $trimmed = trim($line);

                // Task pattern
                if (preg_match('/^(\w[\w\s]+):\s*(\d{4}-\d{2}-\d{2})\s*to\s*(\d{4}-\d{2}-\d{2})/', $trimmed, $matches)) {
                    $task = $matches[1];
                    $start = $matches[2];
                    $end = $matches[3];
                    $ganttLines[] = '    section Tasks';
                    $ganttLines[] = "    {$task}: {$start}, {$end}";
                }
            }

            if (count($ganttLines) > 2) {
                $diagrams[] = $this->wrapMermaid('gantt', $ganttLines);
            }
        }

        return $diagrams;
    }

    /**
     * Extract class diagrams
     *
     * @return array<string>
     */
    private function extractClassDiagrams(string $text): array
    {
        $diagrams = [];

        if (preg_match('/\b(class\s+diagram|UML|object\s+model)\b/i', $text)) {
            $lines = explode("\n", $text);
            $classLines = [];

            foreach ($lines as $line) {
                $trimmed = trim($line);

                // Class definition
                if (preg_match('/^class\s+(\w+)/i', $trimmed, $matches)) {
                    $className = $matches[1];
                    $classLines[] = "    class {$className} {";
                    $classLines[] = '    }';
                }
            }

            if (! empty($classLines)) {
                $diagrams[] = $this->wrapMermaid('classDiagram', $classLines);
            }
        }

        return $diagrams;
    }

    /**
     * Extract state diagrams
     *
     * @return array<string>
     */
    private function extractStateDiagrams(string $text): array
    {
        $diagrams = [];

        if (preg_match('/\b(state\s+diagram|state\s+machine|workflow)\b/i', $text)) {
            $lines = explode("\n", $text);
            $stateLines = [];

            foreach ($lines as $line) {
                $trimmed = trim($line);

                // State transition pattern
                if (preg_match('/(\w+)\s*[-:]+>?\s*(\w+)/', $trimmed, $matches)) {
                    $from = $matches[1];
                    $to = $matches[2];
                    $stateLines[] = "    {$from} --> {$to}";
                }
            }

            if (! empty($stateLines)) {
                $diagrams[] = $this->wrapMermaid('stateDiagram-v2', $stateLines);
            }
        }

        return $diagrams;
    }

    /**
     * Extract pie charts
     *
     * @return array<string>
     */
    private function extractPieCharts(string $text): array
    {
        $diagrams = [];

        if (preg_match('/\b(pie\s+chart|distribution|percentage)\b/i', $text)) {
            $lines = explode("\n", $text);
            $pieLines = [];

            foreach ($lines as $line) {
                $trimmed = trim($line);

                // Percentage pattern
                if (preg_match('/^([\w\s]+):\s*(\d+)%?/', $trimmed, $matches)) {
                    $label = trim($matches[1]);
                    $value = $matches[2];
                    $pieLines[] = "    \"{$label}\" : {$value}";
                }
            }

            if (! empty($pieLines)) {
                $diagrams[] = $this->wrapMermaid('pie title Distribution', $pieLines);
            }
        }

        return $diagrams;
    }

    /**
     * Convert text to Mermaid flowchart syntax
     */
    private function convertToMermaidFlowchart(string $line): string
    {
        // Simple conversion - replace arrows with Mermaid syntax
        $line = str_replace(['→', '=>', '⇒'], '-->', $line);
        $line = str_replace('->', '-->', $line);

        return '    ' . $line;
    }

    /**
     * Wrap Mermaid diagram with code fence
     *
     * @param  array<string>  $lines
     */
    private function wrapMermaid(string $type, array $lines): string
    {
        return "```mermaid\n{$type}\n" . implode("\n", $lines) . "\n```";
    }
}
