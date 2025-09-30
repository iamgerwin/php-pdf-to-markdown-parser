<?php

declare(strict_types=1);

namespace Iamgerwin\PdfToMarkdownParser;

use Iamgerwin\PdfToMarkdownParser\Extractors\DiagramExtractor;
use Iamgerwin\PdfToMarkdownParser\Extractors\TableExtractor;
use Iamgerwin\PdfToMarkdownParser\Extractors\TextExtractor;
use Smalot\PdfParser\Parser as PdfParser;

class PdfToMarkdownParser
{
    private TextExtractor $textExtractor;

    private TableExtractor $tableExtractor;

    private DiagramExtractor $diagramExtractor;

    private PdfParser $parser;

    public function __construct()
    {
        $this->parser = new PdfParser();
        $this->textExtractor = new TextExtractor();
        $this->tableExtractor = new TableExtractor();
        $this->diagramExtractor = new DiagramExtractor();
    }

    /**
     * Parse PDF file and convert to Markdown
     */
    public function parseFile(string $filePath): string
    {
        if (! file_exists($filePath)) {
            throw new \InvalidArgumentException("File not found: {$filePath}");
        }

        $pdf = $this->parser->parseFile($filePath);

        return $this->convertToMarkdown($pdf);
    }

    /**
     * Parse PDF content and convert to Markdown
     */
    public function parseContent(string $content): string
    {
        $pdf = $this->parser->parseContent($content);

        return $this->convertToMarkdown($pdf);
    }

    /**
     * Convert parsed PDF to Markdown
     */
    private function convertToMarkdown(\Smalot\PdfParser\Document $pdf): string
    {
        $pages = $pdf->getPages();
        $markdown = [];

        foreach ($pages as $page) {
            $text = $page->getText();

            // Extract tables first
            $tables = $this->tableExtractor->extract($text);

            // Extract diagrams
            $diagrams = $this->diagramExtractor->extract($text);

            // Process text with styling
            $processedText = $this->textExtractor->extract($text, $page);

            // Combine all elements
            $pageMarkdown = $this->combineElements($processedText, $tables, $diagrams);

            $markdown[] = $pageMarkdown;
        }

        return implode("\n\n---\n\n", $markdown);
    }

    /**
     * Combine text, tables, and diagrams into final markdown
     *
     * @param  array<string>  $tables
     * @param  array<string>  $diagrams
     */
    private function combineElements(string $text, array $tables, array $diagrams): string
    {
        $result = $text;

        // Insert tables
        foreach ($tables as $table) {
            $result .= "\n\n" . $table;
        }

        // Insert diagrams
        foreach ($diagrams as $diagram) {
            $result .= "\n\n" . $diagram;
        }

        return trim($result);
    }
}
