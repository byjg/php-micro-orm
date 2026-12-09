<?php

namespace Tests;

use ByJG\AnyDataset\Db\DatabaseExecutor;
use ByJG\AnyDataset\Db\Factory;
use ByJG\MicroOrm\QueryBasic;
use ByJG\MicroOrm\Union;
use ByJG\Util\Uri;
use PHPUnit\Framework\TestCase;

class UnionTest extends TestCase
{
    public function testAddQuery()
    {
        $union = new Union();
        $union->addQuery(QueryBasic::getInstance()->table("table1")->fields(['name', 'price'])->where('name like :name', ['name' => 'a%']));
        $union->addQuery(QueryBasic::getInstance()->table("table2")->fields(['name', 'price'])->where('price > :price', ['price' => 10]));

        $build = $union->build();

        $this->assertEquals("SELECT  name, price FROM table1 WHERE name like :name UNION SELECT  name, price FROM table2 WHERE price > :price", $build->getSql());
        $this->assertEquals(["name" => 'a%', 'price' => 10], $build->getParams());
    }

    public function testAddQueryWithTop()
    {
        $union = new Union();
        $union->addQuery(QueryBasic::getInstance()->table("table1")->fields(['name', 'price'])->where('name like :name', ['name' => 'a%']));
        $union->addQuery(QueryBasic::getInstance()->table("table2")->fields(['name', 'price'])->where('price > :price', ['price' => 10]));
        $union->top(10);

        $build = $union->build(Factory::getDbInstance(new Uri('sqlite:///tmp/teste.db')));

        $this->assertEquals("SELECT  name, price FROM table1 WHERE name like :name UNION SELECT  name, price FROM table2 WHERE price > :price LIMIT 0, 10", $build->getSql());
        $this->assertEquals(["name" => 'a%', 'price' => 10], $build->getParams());
    }

    public function testAddQueryWithLimitNamedArguments()
    {
        $union = new Union();
        $union->addQuery(QueryBasic::getInstance()->table("table1")->fields(['name', 'price'])->where('name like :name', ['name' => 'a%']));
        $union->addQuery(QueryBasic::getInstance()->table("table2")->fields(['name', 'price'])->where('price > :price', ['price' => 10]));
        $union->limit(start: 20, limit: 10);

        $build = $union->build(Factory::getDbInstance(new Uri('sqlite:///tmp/teste.db')));

        $this->assertEquals("SELECT  name, price FROM table1 WHERE name like :name UNION SELECT  name, price FROM table2 WHERE price > :price LIMIT 20, 10", $build->getSql());
    }

    public function testAddQueryWithOrderBy()
    {
        $union = new Union();
        $union->addQuery(QueryBasic::getInstance()->table("table1")->fields(['name', 'price'])->where('name like :name', ['name' => 'a%']));
        $union->addQuery(QueryBasic::getInstance()->table("table2")->fields(['name', 'price'])->where('price > :price', ['price' => 10]));
        $union->orderBy(['name']);

        $build = $union->build(Factory::getDbInstance(new Uri('sqlite:///tmp/teste.db')));

        $this->assertEquals("SELECT  name, price FROM table1 WHERE name like :name UNION SELECT  name, price FROM table2 WHERE price > :price ORDER BY name", $build->getSql());
        $this->assertEquals(["name" => 'a%', 'price' => 10], $build->getParams());
    }

    public function testAddQueryWithGroupBy()
    {
        $union = new Union();
        $union->addQuery(QueryBasic::getInstance()->table("table1")->fields(['name', 'price'])->where('name like :name', ['name' => 'a%']));
        $union->addQuery(QueryBasic::getInstance()->table("table2")->fields(['name', 'price'])->where('price > :price', ['price' => 10]));
        $union->groupBy(['name']);

        $build = $union->build(Factory::getDbInstance(new Uri('sqlite:///tmp/teste.db')));

        $this->assertEquals("SELECT  name, price FROM table1 WHERE name like :name UNION SELECT  name, price FROM table2 WHERE price > :price GROUP BY name", $build->getSql());
        $this->assertEquals(["name" => 'a%', 'price' => 10], $build->getParams());
    }

    public function testSameParameterNameKeepsEachValue()
    {
        $union = new Union();
        $union->addQuery(QueryBasic::getInstance()->table("table1")->fields(['name', 'price'])->where('price > :price', ['price' => 10]));
        $union->addQuery(QueryBasic::getInstance()->table("table2")->fields(['name', 'price'])->where('price > :price', ['price' => 20]));

        $build = $union->build();

        $this->assertEquals("SELECT  name, price FROM table1 WHERE price > :price UNION SELECT  name, price FROM table2 WHERE price > :price__u1", $build->getSql());
        $this->assertEquals(["price" => 10, 'price__u1' => 20], $build->getParams());
    }

    public function testSameParameterNameReturnsTheRowsOfEachQuery()
    {
        $executor = DatabaseExecutor::using(Factory::getDbInstance(new Uri('sqlite:///tmp/union-params.db')));
        try {
            $executor->execute('create table table1 (name varchar(10), price int)');
            $executor->execute('create table table2 (name varchar(10), price int)');
            $executor->execute("insert into table1 values ('a', 5), ('b', 15)");
            $executor->execute("insert into table2 values ('c', 15), ('d', 25)");

            $union = new Union();
            $union->addQuery(QueryBasic::getInstance()->table("table1")->fields(['name'])->where('price > :price', ['price' => 10]));
            $union->addQuery(QueryBasic::getInstance()->table("table2")->fields(['name'])->where('price > :price', ['price' => 20]));
            $union->orderBy(['name']);

            $this->assertEquals(
                [['name' => 'b'], ['name' => 'd']],
                $union->buildAndGetIterator($executor)->toArray()
            );
        } finally {
            unlink('/tmp/union-params.db');
        }
    }
}
