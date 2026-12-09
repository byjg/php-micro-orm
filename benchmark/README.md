# MicroORM benchmark

Compares MicroORM with Laravel Eloquent and Doctrine ORM on the same table, for the figures in
[MicroORM vs Other ORMs](../docs/comparison-with-other-orms.md). It is not part of the package and
has its own `composer.json`, so the package does not depend on Eloquent or Doctrine.

## What it measures

A table `bench_user` (`id`, `name`, `email`, `age`) in a fresh SQLite file, and two scenarios,
each ORM through its usual API:

| Scenario | MicroORM                     | Eloquent                 | Doctrine                                                  |
|----------|------------------------------|--------------------------|-----------------------------------------------------------|
| `insert` | `Repository::save()` per row | `Model::save()` per row  | `persist()` per row, `flush()` + `clear()` every 1000 rows |
| `read`   | `Repository::getByQuery()`   | `Model::query()->get()`  | `EntityRepository::findAll()`                             |

Each insert runs in one transaction. The read loads every row as an entity and reads each one.

- Time and peak memory cover only the operation: the ORM is set up before the clock starts.
- Each ORM and scenario runs in its own process, with a fresh database, five times; the result is
  the median.
- Every run checks that all rows were written or returned.
- SQLite keeps the database out of the measurement, so the difference is the ORM's own work. With
  a database server, the network round trip of each statement adds the same cost to all three.

## Running it

```bash
cd benchmark
composer install
php -d xdebug.mode=off run.php          # 10000 rows, 5 runs
php -d xdebug.mode=off run.php 50000 3  # rows, runs
```

`bench.php <microorm|eloquent|doctrine> <insert|read> [rows]` runs a single measurement.
Turn Xdebug off: it slows every function call and would dominate the numbers.

## Results

Date: 2026-12-09
PHP 8.5.13 (CLI, OPcache on, Xdebug off), SQLite 3.54.1, CPU: AMD Ryzen 5 7640HS
byjg/micro-orm 7.0.x-dev (7.0 branch, 2026-12-09), illuminate/database v12.76.0, doctrine/orm 3.8.0 (doctrine/dbal 4.6.0)
10000 rows, median of 5 runs, each in its own process

| Scenario | ORM      | Time (ms) | Peak memory (MB) |
|----------|----------|----------:|-----------------:|
| insert   | MicroORM |       234 |              0.4 |
| insert   | Eloquent |       265 |              1.9 |
| insert   | Doctrine |       116 |              3.2 |
| read     | MicroORM |        22 |              2.5 |
| read     | Eloquent |        48 |             12.9 |
| read     | Doctrine |        45 |             12.1 |

A second run on the same machine was within 2% of these.
