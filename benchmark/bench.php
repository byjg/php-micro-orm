<?php
/**
 * One measurement: one ORM, one scenario, in a fresh process and a fresh SQLite file.
 * Usage: php -d xdebug.mode=off bench.php <microorm|eloquent|doctrine> <insert|read> [rows]
 * Prints a JSON line: {"orm":..., "scenario":..., "rows":..., "ms":..., "mb":...}
 * "ms" and "mb" cover only the operation: the ORM is set up before the clock starts.
 */

require __DIR__ . '/vendor/autoload.php';

use Bench\DoctrineUser;
use Bench\EloquentUser;
use Bench\MicroOrmUser;
use ByJG\AnyDataset\Db\DatabaseExecutor;
use ByJG\AnyDataset\Db\Factory;
use ByJG\MicroOrm\Query;
use ByJG\MicroOrm\Repository;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Illuminate\Database\Capsule\Manager as Capsule;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

[$script, $orm, $scenario] = $argv + [null, null, null];
$rows = (int)($argv[3] ?? 10000);
if (!in_array($orm, ['microorm', 'eloquent', 'doctrine']) || !in_array($scenario, ['insert', 'read'])) {
    fwrite(STDERR, "Usage: php bench.php <microorm|eloquent|doctrine> <insert|read> [rows]\n");
    exit(1);
}

// Fresh database: the table, and for "read" the rows, are created with plain PDO
$file = sys_get_temp_dir() . '/microorm-bench-' . getmypid() . '.sqlite';
@unlink($file);
$pdo = new PDO("sqlite:$file");
$pdo->exec('CREATE TABLE bench_user (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(100) NOT NULL, email VARCHAR(100) NOT NULL, age INTEGER NOT NULL)');
if ($scenario === 'read') {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('INSERT INTO bench_user (name, email, age) VALUES (?, ?, ?)');
    for ($i = 0; $i < $rows; $i++) {
        $stmt->execute(["User $i", "user$i@example.com", 20 + $i % 50]);
    }
    $pdo->commit();
}
$pdo = null;

// ORM setup, outside the measurement
switch ($orm) {
    case 'microorm':
        $executor = DatabaseExecutor::using(Factory::getDbInstance("sqlite://$file"));
        $repository = new Repository($executor, MicroOrmUser::class);
        break;
    case 'eloquent':
        $capsule = new Capsule();
        $capsule->addConnection(['driver' => 'sqlite', 'database' => $file]);
        $capsule->setAsGlobal();
        $capsule->bootEloquent();
        break;
    case 'doctrine':
        $config = ORMSetup::createAttributeMetadataConfig([__DIR__ . '/src'], false, null, new ArrayAdapter());
        if (PHP_VERSION_ID >= 80400 && method_exists($config, 'enableNativeLazyObjects')) {
            $config->enableNativeLazyObjects(true);
        }
        $em = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $file], $config), $config);
        break;
}

gc_collect_cycles();
$baseMemory = memory_get_usage();
memory_reset_peak_usage();
$start = hrtime(true);

$check = 0;
if ($scenario === 'insert') {
    // Each row saved as an entity, all in one transaction
    switch ($orm) {
        case 'microorm':
            $executor->beginTransaction();
            for ($i = 0; $i < $rows; $i++) {
                $user = new MicroOrmUser();
                $user->name = "User $i";
                $user->email = "user$i@example.com";
                $user->age = 20 + $i % 50;
                $repository->save($user);
            }
            $executor->commitTransaction();
            break;
        case 'eloquent':
            Capsule::connection()->transaction(function () use ($rows) {
                for ($i = 0; $i < $rows; $i++) {
                    $user = new EloquentUser();
                    $user->name = "User $i";
                    $user->email = "user$i@example.com";
                    $user->age = 20 + $i % 50;
                    $user->save();
                }
            });
            break;
        case 'doctrine':
            // Doctrine's batch-processing pattern: flush and clear every 1000 entities
            $em->wrapInTransaction(function (EntityManager $em) use ($rows) {
                for ($i = 0; $i < $rows; $i++) {
                    $user = new DoctrineUser();
                    $user->name = "User $i";
                    $user->email = "user$i@example.com";
                    $user->age = 20 + $i % 50;
                    $em->persist($user);
                    if (($i + 1) % 1000 === 0) {
                        $em->flush();
                        $em->clear();
                    }
                }
                $em->flush();
                $em->clear();
            });
            break;
    }
    $check = $rows;
} else {
    // All rows loaded as entities, then each one read
    $users = match ($orm) {
        'microorm' => $repository->getByQuery(Query::getInstance()->table('bench_user')),
        'eloquent' => EloquentUser::query()->get(),
        'doctrine' => $em->getRepository(DoctrineUser::class)->findAll(),
    };
    foreach ($users as $user) {
        $check += $user->age > 0 ? 1 : 0;
    }
}

$ms = (hrtime(true) - $start) / 1e6;
$mb = (memory_get_peak_usage() - $baseMemory) / 1048576;

// The database must hold (or have returned) every row
$count = (new PDO("sqlite:$file"))->query('SELECT COUNT(*) FROM bench_user')->fetchColumn();
@unlink($file);
if ($check !== $rows || (int)$count !== $rows) {
    fwrite(STDERR, "$orm $scenario: expected $rows rows, got check=$check count=$count\n");
    exit(1);
}

echo json_encode(['orm' => $orm, 'scenario' => $scenario, 'rows' => $rows, 'ms' => round($ms, 1), 'mb' => round($mb, 1)]), "\n";
