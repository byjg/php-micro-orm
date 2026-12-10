<?php
/**
 * Runs bench.php for every ORM and scenario, each in its own process, and prints the median
 * of the runs as a Markdown table.
 * Usage: php -d xdebug.mode=off run.php [rows] [runs]
 */

require __DIR__ . '/vendor/autoload.php';

use Composer\InstalledVersions;

$rows = (int)($argv[1] ?? 10000);
$runs = (int)($argv[2] ?? 5);

$median = function (array $values): float {
    sort($values);
    $n = count($values);
    return $n % 2 ? $values[intdiv($n, 2)] : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
};

$php = escapeshellarg(PHP_BINARY) . ' -d xdebug.mode=off -d opcache.enable_cli=1 -d memory_limit=1G';
$results = [];
foreach (['insert', 'read'] as $scenario) {
    foreach (['microorm', 'eloquent', 'doctrine'] as $orm) {
        $ms = $mb = [];
        for ($i = 0; $i < $runs; $i++) {
            $out = shell_exec("$php " . escapeshellarg(__DIR__ . '/bench.php') . " $orm $scenario $rows");
            $result = json_decode((string)$out, true);
            if (!is_array($result)) {
                fwrite(STDERR, "$orm $scenario failed: $out\n");
                exit(1);
            }
            $ms[] = $result['ms'];
            $mb[] = $result['mb'];
        }
        $results[] = [$scenario, $orm, $median($ms), $median($mb)];
    }
}

$cpu = trim((string)shell_exec("grep -m1 'model name' /proc/cpuinfo 2>/dev/null | cut -d: -f2"));
$version = fn(string $package) => InstalledVersions::getPrettyVersion($package)
    . (str_contains((string)InstalledVersions::getPrettyVersion($package), 'dev') ? ' (' . substr((string)InstalledVersions::getReference($package), 0, 7) . ')' : '');

echo "Date: " . date('Y-m-d') . "\n";
echo "PHP " . PHP_VERSION . " (CLI, OPcache on, Xdebug off), SQLite " . (new PDO('sqlite::memory:'))->query('select sqlite_version()')->fetchColumn() . ", CPU: " . ($cpu ?: 'unknown') . "\n";
echo "byjg/micro-orm " . $version('byjg/micro-orm') . ", illuminate/database " . $version('illuminate/database')
    . ", doctrine/orm " . $version('doctrine/orm') . " (doctrine/dbal " . $version('doctrine/dbal') . ")\n";
echo "$rows rows, median of $runs runs, each in its own process\n\n";
echo "| Scenario | ORM | Time (ms) | Peak memory (MB) |\n";
echo "|----------|-----|----------:|-----------------:|\n";
$names = ['microorm' => 'MicroORM', 'eloquent' => 'Eloquent', 'doctrine' => 'Doctrine'];
foreach ($results as [$scenario, $orm, $ms, $mb]) {
    printf("| %s | %s | %.0f | %.1f |\n", $scenario, $names[$orm], $ms, $mb);
}
