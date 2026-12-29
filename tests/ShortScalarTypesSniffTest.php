<?php

// Runs the sniff against the fixture and checks the reported lines and the autofix output.

$fixture = __DIR__ . '/ShortScalarTypesSniffTest.inc';
$expected = [5, 6, 7, 10, 11, 13, 14];

function run(string $bin, string $args): string
{
    exec(escapeshellarg(dirname(__DIR__) . '/bin/' . $bin) . ' --standard=ShortTypes ' . $args . ' 2>&1', $output);
    return implode("\n", $output);
}

$report = json_decode(run('phpcs', '--report=json -q ' . escapeshellarg($fixture)), true);
$lines = array_column($report['files'][realpath($fixture)]['messages'] ?? [], 'line');

$copy = sys_get_temp_dir() . '/short_types_' . getmypid() . '.php';
copy($fixture, $copy);
run('phpcbf', escapeshellarg($copy));
$fixed = file_get_contents($copy);
unlink($copy);

$failures = [];
if ($lines !== $expected) {
    $failures[] = 'Expected errors on lines ' . implode(', ', $expected) . ', got ' . implode(', ', $lines);
}
if (preg_match('/\b(boolean|integer)\b/i', $fixed)) {
    $failures[] = 'Autofix left a long scalar type name';
}

if ($failures !== []) {
    fwrite(STDERR, implode("\n", $failures) . "\n");
    exit(1);
}

echo 'OK: ' . count($expected) . " errors reported and fixed\n";
