<?php

declare(strict_types=1);

chdir(dirname(__DIR__));

$failures = [];
$patterns = [
    'unfinished marker' => '/\b(?:TODO|FIXME|coming soon|lorem ipsum)\b/i',
    'empty action' => '/onPressed\s*:\s*\(\s*\)\s*\{\s*\}/',
    'debug print' => '/\b(?:print|debugPrint)\s*\(/',
    'placeholder data' => '/\b(?:mock|dummy)\s+(?:data|response|API)\b/i',
];
foreach (['app/lib', 'api/app', 'api/routes'] as $root) {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
    foreach ($files as $file) {
        $path = str_replace('\\', '/', $file->getPathname());
        if (!in_array($file->getExtension(), ['dart', 'php'], true) || str_contains($path, '/l10n/')) {
            continue;
        }

        $checks = $patterns;
        if ($file->getExtension() === 'dart') {
            $checks['hardcoded UI text'] = '/\b(?:Text|TextSpan|Tooltip)\s*\(\s*(?:(?:text|message)\s*:\s*)?[\x22\x27][A-Za-z\x{0980}-\x{09FF}]/u';
            $checks['Bangla outside localization'] = '/[\x{0980}-\x{09FF}]/u';
        }
        foreach ($checks as $label => $pattern) {
            if (preg_match($pattern, file_get_contents($path)) === 1) {
                $failures[] = "$path: $label";
            }
        }
    }
}

try {
    $keys = static function (string $locale): array {
        $content = file_get_contents("app/lib/l10n/app_{$locale}.arb");
        $data = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        $keys = array_filter(array_keys($data), static fn (string $key) => !str_starts_with($key, '@'));
        sort($keys);

        return $keys;
    };
    if ($keys('bn') !== $keys('en')) {
        $failures[] = 'Bangla and English ARB keys differ';
    }
} catch (Throwable $error) {
    $failures[] = 'Could not read ARB keys: '.$error->getMessage();
}

if ($failures !== []) {
    fwrite(STDERR, implode(PHP_EOL, $failures).PHP_EOL);
    exit(1);
}

echo 'scan OK'.PHP_EOL;
