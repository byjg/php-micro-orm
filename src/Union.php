<?php

namespace ByJG\MicroOrm;

use ByJG\AnyDataset\Core\GenericIterator;
use ByJG\AnyDataset\Db\DatabaseExecutor;
use ByJG\AnyDataset\Db\Interfaces\DbDriverInterface;
use ByJG\AnyDataset\Db\SqlStatement;
use ByJG\MicroOrm\Exception\InvalidArgumentException;
use ByJG\MicroOrm\Interface\QueryBuilderInterface;
use Override;

class Union implements QueryBuilderInterface
{
    protected array $queryList = [];

    protected Query $queryAggregation;

    public function __construct()
    {
        $this->queryAggregation = Query::getInstance()->table("__TMP__");
    }

    public static function getInstance(): Union
    {
        return new Union();
    }

    /**
     * @param Query|QueryBasic $query
     * @return Union
     * @throws InvalidArgumentException
     * @throws \ByJG\Serializer\Exception\InvalidArgumentException
     */
    public function addQuery(Query|QueryBasic $query): Union
    {
        if (get_class($query) === Query::class) {
            $query = $query->getQueryBasic();
        }

        $this->queryList[] = $query;
        return $this;
    }

    /**
     * Example:
     *     $query->orderBy(['price desc']);
     *
     * @param array $fields
     * @return $this
     */
    public function orderBy(array $fields): Union
    {
        $this->queryAggregation->orderBy($fields);

        return $this;
    }

    public function groupBy(array $fields): Union
    {
        $this->queryAggregation->groupBy($fields);

        return $this;
    }

    /**
     * @param int $start Zero-based offset of the first row
     * @param int $limit Number of rows to return (not an end position)
     * @return $this
     * @throws InvalidArgumentException
     */
    public function limit(int $start, int $limit): Union
    {
        $this->queryAggregation->limit($start, $limit);
        return $this;
    }

    /**
     * @param int $top
     * @return $this
     * @throws InvalidArgumentException
     */
    public function top(int $top): Union
    {
        $this->queryAggregation->top($top);
        return $this;
    }

    /**
     * @throws InvalidArgumentException
     */
    #[Override]
    public function build(?DbDriverInterface $dbDriver = null): SqlStatement
    {
        $unionQuery = [];
        $params = [];
        foreach ($this->queryList as $i => $query) {
            $build = $query->build($dbDriver);
            $unionQuery[] = ORMHelper::mergeParams($build->getSql(), $build->getParams(), $params, '__u' . $i);
        }

        $unionQuery = implode(" UNION ", $unionQuery);

        $build = $this->queryAggregation->build($dbDriver);

        $pos = strpos($build->getSql(), "__TMP__");
        if ($pos !== false) {
            $unionQuery = trim($unionQuery . " " . substr($build->getSql(), $pos + 8));
        }

        return new OrmSqlStatement($unionQuery, $params);
    }


    #[Override]
    public function buildAndGetIterator(DatabaseExecutor $executor, ?CacheQueryResult $cache = null): GenericIterator
    {
        $sqlStatement = $this->build($executor->getDriver());
        if (!empty($cache)) {
            $sqlStatement = $sqlStatement->withCache($cache->getCache(), $cache->getCacheKey(), $cache->getTtlInSeconds());
        }
        return $executor->getIterator($sqlStatement);
    }
}