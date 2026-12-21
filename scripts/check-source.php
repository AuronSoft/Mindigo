<?php

// Parse first-party PHP and YAML without booting Laravel or accessing a database.
require dirname(__DIR__).'/vendor/autoload.php';

use Symfony\Component\Yaml\Yaml;

chdir(dirname(__DIR__));
exec('git ls-files --cached --others --exclude-standard -z', $output, $status);
if ($status !== 0) {
    fwrite(STDERR, "Cannot enumerate source files.\n");
    exit(1);
}

$failed = false;
$count = 0;
foreach (explode("\0", implode("\n", $output)) as $file) {
    if (! is_file($file) || preg_match('#^(vendor|node_modules|public/vendor|artifacts)/#', $file)) {
        continue;
    }
    try {
        if (str_ends_with($file, '.php') && ! str_ends_with($file, '.blade.php')) {
            token_get_all(file_get_contents($file), TOKEN_PARSE);
            $count++;
        } elseif (preg_match('/\.ya?ml$/', $file)) {
            Yaml::parseFile($file);
            $count++;
        }
    } catch (Throwable $error) {
        fwrite(STDERR, $file.': '.$error->getMessage().PHP_EOL);
        $failed = true;
    }
}
echo "Parsed {$count} PHP/YAML files. Blade templates are checked by application tests and frontend build.\n";
exit($failed ? 1 : 0);
