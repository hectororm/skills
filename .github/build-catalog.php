<?php

declare(strict_types=1);

// Writes skills/index.json, the catalog that OpenCode reads over HTTP.
// OpenCode refreshes its cache when "version" changes, so the version is a digest of the files.

$root = __DIR__ . '/../skills';
$skills = [];

foreach (glob("$root/*/SKILL.md") as $entry) {
    $directory = dirname($entry);
    $files = ['SKILL.md'];
    foreach (glob("$directory/references/*.md") as $reference) {
        $files[] = 'references/' . basename($reference);
    }

    $digest = hash_init('sha256');
    foreach ($files as $file) {
        hash_update($digest, $file . "\0" . file_get_contents("$directory/$file") . "\0");
    }

    $skills[] = [
        'name' => basename($directory),
        'version' => substr(hash_final($digest), 0, 12),
        'files' => $files,
    ];
}

file_put_contents(
    "$root/index.json",
    json_encode(['skills' => $skills], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n",
);
printf("Wrote %d skill(s) to skills/index.json.\n", count($skills));
