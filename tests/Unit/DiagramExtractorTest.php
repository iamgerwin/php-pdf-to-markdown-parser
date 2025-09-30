<?php

declare(strict_types=1);

use Iamgerwin\PdfToMarkdownParser\Extractors\DiagramExtractor;

beforeEach(function () {
    $this->extractor = new DiagramExtractor();
});

test('it extracts flowcharts', function () {
    $text = "Flowchart:\nStart -> Process -> End";

    $result = $this->extractor->extract($text);

    expect($result)->not->toBeEmpty();
    expect($result[0])->toContain('```mermaid');
    expect($result[0])->toContain('flowchart');
});

test('it extracts sequence diagrams', function () {
    $text = "Sequence Diagram:\nUser -> System: Request\nSystem -> Database: Query";

    $result = $this->extractor->extract($text);

    expect($result)->not->toBeEmpty();
    expect($result[0])->toContain('sequenceDiagram');
});

test('it extracts ERD diagrams', function () {
    $text = "Entity Relationship Diagram:\nTable users\nid int\nname varchar";

    $result = $this->extractor->extract($text);

    expect($result)->not->toBeEmpty();
    expect($result[0])->toContain('dbdiagram');
});

test('it extracts pie charts', function () {
    $text = "Pie Chart:\nCategory A: 40\nCategory B: 60";

    $result = $this->extractor->extract($text);

    expect($result)->not->toBeEmpty();
    expect($result[0])->toContain('pie');
});

test('it returns empty array when no diagrams found', function () {
    $text = 'Just some regular text without any diagrams.';

    $result = $this->extractor->extract($text);

    expect($result)->toBeEmpty();
});
