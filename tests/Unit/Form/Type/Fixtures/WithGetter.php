<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Unit\Form\Type\Fixtures;

final readonly class WithGetter
{
    public function __construct(
        private mixed $id,
    ) {}

    public function getId(): mixed
    {
        return $this->id;
    }
}
