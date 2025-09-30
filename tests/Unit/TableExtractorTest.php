<?php

declare(strict_types=1);

use Iamgerwin\PdfToMarkdownParser\Extractors\TableExtractor;

beforeEach(function () {
    $this->extractor = new TableExtractor();
});

test('it extracts pipe-separated tables', function () {
    $text = "| Name | Age |\n| John | 25 |\n| Jane | 30 |";

    $result = $this->extractor->extract($text);

    expect($result)->toHaveCount(1);
    expect($result[0])
        ->toContain('| Name | Age |')
        ->toContain('| --- | --- |')
        ->toContain('| John | 25 |')
        ->toContain('| Jane | 30 |');
});

test('it extracts tab-separated tables', function () {
    $text = "Name\tAge\nJohn\t25\nJane\t30";

    $result = $this->extractor->extract($text);

    expect($result)->toHaveCount(1);
    expect($result[0])->toContain('| Name | Age |');
});

test('it extracts space-separated tables', function () {
    $text = "Name    Age\nJohn    25\nJane    30";

    $result = $this->extractor->extract($text);

    expect($result)->toHaveCount(1);
});

test('it returns empty array when no tables found', function () {
    $text = 'Just some regular text without any tables.';

    $result = $this->extractor->extract($text);

    expect($result)->toBeEmpty();
});
