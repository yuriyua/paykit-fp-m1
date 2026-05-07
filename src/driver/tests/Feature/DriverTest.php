<?php

namespace Paykit\Tests\Feature;

use PHPUnit\Framework\TestCase;
use Paykit\Driver\FPMoldovaM1;
use Paykit\Common\TremolZFPProtocolHelper;
use Paykit\Driver\PrinterTransportInterface;

class DriverTest extends TestCase
{
    public function testValidationBeforeNetworkCall()
    {
        $transportMock = $this->createMock(PrinterTransportInterface::class);
        $fakeResponse = TremolZFPProtocolHelper::wrapFrame(0x20, 0x4A, chr(0x40));
        $transportMock->method('transmit')->willReturn($fakeResponse);

        $printer = new FPMoldovaM1($transportMock);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Action forbidden: Receipt must be OPEN");

        $printer->registerSale("Apple", 10.50);
    }
}
