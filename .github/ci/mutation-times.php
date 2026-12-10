<?php

declare(strict_types=1);

/*
 * Prints mutation-times.json from the TeamCity output of the CI mutation shards: for each source file, the seconds
 * that its mutants took on one CI thread. Download the "mutation-report-*" artifacts of a run in which every shard
 * finished, for example with `gh run download RUN_ID --pattern 'mutation-report-*'`, then pass their
 * mutation-output.txt files.
 */

if ($argc < 2) {
    throw new InvalidArgumentException('Usage: mutation-times.php MUTATION-OUTPUT...');
}
/** @var array<string, string> $files The source file of each TeamCity node. */
$files = [];
/** @var array<string, int> $milliseconds */
$milliseconds = [];
foreach (array_slice($argv, 1) as $output) {
    $lines = file($output, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        throw new RuntimeException(sprintf('Cannot read %s', $output));
    }
    foreach ($lines as $line) {
        if (preg_match("#^\\#\\#teamcity\\[testSuiteStarted .*nodeId='([^']+)'.*locationHint='file://[^']*?/(src/[^']+)'#", $line, $m) === 1) {
            $files[$m[1]] = $m[2];
        } elseif (preg_match("#^\\#\\#teamcity\\[testStarted .*nodeId='([^']+)' parentNodeId='([^']+)'#", $line, $m) === 1) {
            $files[$m[1]] = $files[$m[2]] ?? throw new RuntimeException(sprintf('Unknown node %s', $m[2]));
        } elseif (preg_match("#^\\#\\#teamcity\\[testFinished .*nodeId='([^']+)' duration='(\\d+)'#", $line, $m) === 1) {
            $file = $files[$m[1]] ?? throw new RuntimeException(sprintf('Unknown node %s', $m[1]));
            $milliseconds[$file] = ($milliseconds[$file] ?? 0) + (int) $m[2];
        }
    }
}
$seconds = array_map(static fn(int $total): float => round($total / 1000, 1), $milliseconds);
ksort($seconds);
echo json_encode($seconds, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR), "\n";
