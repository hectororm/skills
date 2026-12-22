<?php

declare(strict_types=1);

$root = __DIR__ . '/../skills/hectororm';
$entry = "$root/SKILL.md";
$references = glob("$root/references/*.md");
$index = file_get_contents($entry);

foreach ($references as $file) {
    $name = basename($file);
    if (!str_contains($index, "](references/$name)")) {
        throw new RuntimeException("SKILL.md does not link to $name");
    }
}

$examples = 0;
foreach ([$entry, ...$references] as $file) {
    $text = file_get_contents($file);
    preg_match_all('~\]\(([^:)#]+\.md)\)|`([\w-]+\.md)`~', $text, $links, PREG_SET_ORDER);
    foreach ($links as $link) {
        $target = $link[1] ?: $link[2];
        if (!is_file(dirname($file) . '/' . $target)) {
            throw new RuntimeException("$file: missing reference $target");
        }
    }

    // Examples omit the PHP opening tag and assume the consuming project's namespace.
    preg_match_all('/^ *```php\R(.*?)^ *```\h*$/ms', $text, $blocks, PREG_OFFSET_CAPTURE);
    if (count($blocks[1]) !== substr_count($text, '```php')) {
        throw new RuntimeException("$file: unclosed PHP example");
    }
    foreach ($blocks[1] as [$code, $offset]) {
        try {
            PhpToken::tokenize("<?php namespace Example;\n" . $code, TOKEN_PARSE);
        } catch (ParseError $error) {
            $line = substr_count($text, "\n", 0, $offset) + $error->getLine() - 1;
            throw new RuntimeException("$file:$line: " . $error->getMessage());
        }
        ++$examples;
    }
}

printf("Checked %d references and %d PHP examples.\n", count($references), $examples);
