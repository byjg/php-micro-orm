<?php

namespace ByJG\MicroOrm;

use ByJG\MicroOrm\Literal\LiteralInterface;

class ORMHelper
{
    /**
     * @param string $sql
     * @param array|null $params
     * @return string
     */
    public static function processLiteral(string $sql, ?array &$params = null): string
    {
        if (empty($params)) {
            return $sql;
        }

        foreach ($params as $field => $param) {
            if ($param instanceof LiteralInterface) {
                $literalValue = $param->getLiteralValue();
                $sql = (string)preg_replace(
                    [
                        "/\[\[$field]]/",
                        "/:$field(\W|$)/"
                    ],
                    [
                        $literalValue,
                        "$literalValue\$1"
                    ],
                    $sql
                );
                unset($params[$field]);
            }
        }

        return $sql;
    }

    /**
     * Add the parameters of one statement to the parameters of others that will run with it.
     * A name already in $mergedParams is renamed to "name{suffix}" in the SQL and in the parameters,
     * so each statement keeps its own value.
     *
     * @param string $sql The SQL of the statement
     * @param array|null $params The parameters of the statement
     * @param array $mergedParams The parameters collected so far; receives the parameters of the statement
     * @param string $suffix Appended to a parameter name that is already used
     * @return string The SQL with the renamed parameters
     */
    public static function mergeParams(string $sql, ?array $params, array &$mergedParams, string $suffix): string
    {
        foreach ($params ?? [] as $key => $value) {
            if (isset($mergedParams[$key])) {
                $uniqueKey = $key . $suffix;
                // Replace ":key" with ":key{suffix}" using a safe regex that avoids partial matches
                $pattern = '/(?<!:):' . preg_quote((string)$key, '/') . '(?![A-Za-z0-9_])/';
                $sql = (string)preg_replace($pattern, ':' . $uniqueKey, $sql);
                $mergedParams[$uniqueKey] = $value;
            } else {
                $mergedParams[$key] = $value;
            }
        }

        return $sql;
    }
}
