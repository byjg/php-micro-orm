<?php

namespace Bench;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'bench_user')]
class DoctrineUser
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    public ?int $id = null;

    #[ORM\Column(type: 'string', length: 100)]
    public ?string $name = null;

    #[ORM\Column(type: 'string', length: 100)]
    public ?string $email = null;

    #[ORM\Column(type: 'integer')]
    public ?int $age = null;
}
