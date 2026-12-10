<?php

declare(strict_types=1);

/*
 * Prints the source files that one mutation testing shard mutates, one per line. Each file goes to exactly one shard.
 * The slowest files are placed first, each on the shard with the least time so far, so that shards take similar time.
 * mutation-times.json holds the seconds per file measured on CI (see mutation-times.php). A file it doesn't list is
 * estimated from its size, at the measured files' average seconds per byte.
 */

$shard = $argv[1] ?? '';
$count = $argv[2] ?? '';
if (!ctype_digit($shard) || !ctype_digit($count) || (int) $count < 1 || (int) $shard < 1 || (int) $shard > (int) $count) {
    throw new InvalidArgumentException('Usage: mutation-shard.php SHARD COUNT, where 1 <= SHARD <= COUNT');
}

/** @var array<string, float> $measured */
$measured = json_decode((string) file_get_contents(__DIR__ . '/mutation-times.json'), true, flags: JSON_THROW_ON_ERROR);
$sizes = [];
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('src', FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    if ($file instanceof SplFileInfo && $file->getExtension() === 'php') {
        $sizes[$file->getPathname()] = $file->getSize();
    }
}
$known = array_intersect_key($sizes, $measured);
$secondsPerByte = array_sum(array_intersect_key($measured, $known)) / max(1, array_sum($known));
$times = [];
foreach ($sizes as $path => $size) {
    $times[$path] = $measured[$path] ?? $size * $secondsPerByte;
}
uksort($times, static fn(string $a, string $b): int => [$times[$b], $a] <=> [$times[$a], $b]);
$loads = array_fill(1, (int) $count, 0.0);
$assigned = [];
foreach ($times as $path => $time) {
    $lightest = array_keys($loads, min($loads), true)[0];
    $loads[$lightest] += $time;
    if ($lightest === (int) $shard) {
        $assigned[] = $path;
    }
}
sort($assigned);
echo implode("\n", $assigned), "\n";
