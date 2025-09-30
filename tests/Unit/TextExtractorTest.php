<?php

declare(strict_types=1);

use Iamgerwin\PdfToMarkdownParser\Extractors\TextExtractor;
use Smalot\PdfParser\Page;

beforeEach(function () {
    $this->extractor = new TextExtractor();
});

test('it extracts clean text', function () {
    $text = "Hello    World\n\n\n\nTest";
    $page = Mockery::mock(Page::class);

    $result = $this->extractor->extract($text, $page);

    expect($result)->toContain('Hello World');
});

test('it converts all caps short lines to headings', function () {
    $text = "INTRODUCTION\n\nThis is some content.";
    $page = Mockery::mock(Page::class);

    $result = $this->extractor->extract($text, $page);

    expect($result)->toContain('## INTRODUCTION');
});

test('it processes bullet lists', function () {
    $text = "• First item\n• Second item\n* Third item";
    $page = Mockery::mock(Page::class);

    $result = $this->extractor->extract($text, $page);

    expect($result)
        ->toContain('- First item')
        ->toContain('- Second item')
        ->toContain('- Third item');
});

test('it processes numbered lists', function () {
    $text = "1. First item\n2. Second item\n3) Third item";
    $page = Mockery::mock(Page::class);

    $result = $this->extractor->extract($text, $page);

    expect($result)
        ->toContain('1. First item')
        ->toContain('2. Second item')
        ->toContain('3. Third item');
});
