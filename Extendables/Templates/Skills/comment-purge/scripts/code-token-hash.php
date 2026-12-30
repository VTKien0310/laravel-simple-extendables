<?php

/*
 * Prints a hash of each PHP file's code tokens, ignoring comments and whitespace, so that the hash taken before and
 * after a comment purge proves only comments changed.
 *
 * Usage: php code-token-hash.php <file.php> [<file.php> ...]
 *   Prints `<sha256>  <path>` per file. Exits 1 when a file cannot be read.
 */

declare(strict_types=1);

if ($argc < 2) {
    fwrite(STDERR, "usage: php code-token-hash.php <file.php> [<file.php> ...]\n");
    exit(1);
}

$ignored = [T_COMMENT, T_DOC_COMMENT, T_WHITESPACE];
$exitCode = 0;

foreach (array_slice($argv, 1) as $path) {
    $source = is_file($path) ? file_get_contents($path) : false;
    if ($source === false) {
        fwrite(STDERR, "cannot read: {$path}\n");
        $exitCode = 1;

        continue;
    }

    $context = hash_init('sha256');
    foreach (PhpToken::tokenize($source) as $token) {
        if (in_array($token->id, $ignored, true)) {
            continue;
        }
        // Separate tokens so that `ab` + `c` and `a` + `bc` hash differently.
        hash_update($context, $token->id.':'.$token->text."\n");
    }

    echo hash_final($context).'  '.$path."\n";
}

exit($exitCode);
