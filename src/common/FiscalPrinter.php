<?php
namespace Paykit\Common;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
class FiscalPrinter
{
    public function __construct(
        public readonly string $model,
        public readonly string $manufacturer = 'Tremol',
        public readonly string $protocol = 'ZFP'
    ) {
    }
}
