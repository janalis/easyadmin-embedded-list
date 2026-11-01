<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList\Tests\Unit\Form\Type\Fixtures;

final class WithProperty
{
    public private(set) mixed $id;

    public function __construct(mixed ...$id)
    {
        if ([] !== $id) {
            $this->id = $id[0];
        }
    }
}
