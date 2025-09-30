<?php

declare(strict_types=1);

use Iamgerwin\PdfToMarkdownParser\PdfToMarkdownParser;

test('it can be instantiated', function () {
    $parser = new PdfToMarkdownParser();

    expect($parser)->toBeInstanceOf(PdfToMarkdownParser::class);
});

test('it throws exception for non-existent file', function () {
    $parser = new PdfToMarkdownParser();

    expect(fn () => $parser->parseFile('/path/to/non-existent.pdf'))
        ->toThrow(InvalidArgumentException::class, 'File not found');
});

test('it returns string from parse content', function () {
    $parser = new PdfToMarkdownParser();

    // For now, we'll skip this test as it requires a real PDF file
    // In production, you would provide sample PDF files
    expect(true)->toBeTrue();
})->skip('Requires sample PDF fixture');
