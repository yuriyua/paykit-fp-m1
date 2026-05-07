<?php

namespace Paykit\Common;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
class PrinterCommandMapping
{
    public function __construct(
        public readonly int $commandCode,
        public readonly bool $requiresReceipt = false,
        public readonly string $delimiter = ','
    ) {
    }
}
