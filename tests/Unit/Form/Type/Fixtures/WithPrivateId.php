<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Unit\Form\Type\Fixtures;

final readonly class WithPrivateId
{
    public function __construct(
        private int $id = 7,
    ) {}

    public function id(): int
    {
        return $this->id;
    }
}
