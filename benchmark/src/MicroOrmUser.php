<?php

namespace Bench;

use ByJG\MicroOrm\Attributes\FieldAttribute;
use ByJG\MicroOrm\Attributes\TableAttribute;

#[TableAttribute(tableName: 'bench_user')]
class MicroOrmUser
{
    #[FieldAttribute(primaryKey: true)]
    public ?int $id = null;

    #[FieldAttribute]
    public ?string $name = null;

    #[FieldAttribute]
    public ?string $email = null;

    #[FieldAttribute]
    public ?int $age = null;
}
