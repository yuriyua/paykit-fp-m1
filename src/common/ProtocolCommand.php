<?php

namespace Paykit\Common;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
class ProtocolCommand
{
    public function __construct(
        public readonly string $name,
        public readonly string $description = ''
    ) {
    }
}
