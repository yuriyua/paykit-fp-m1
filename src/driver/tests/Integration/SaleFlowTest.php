<?php

namespace Paykit\Tests\Integration;

use Paykit\Driver\FPMoldovaM1;
use PHPUnit\Framework\TestCase;
use Paykit\Tests\Fakes\FakePrinterTransport;

class SaleFlowTest extends TestCase
{
    private FPMoldovaM1 $printer;

    protected function setUp(): void
    {
        $this->printer = new FPMoldovaM1(
            new FakePrinterTransport
        );
    }

    public function testFullFiscalReceiptCycle(): void
    {
        // 1. Переконуємось, що спочатку чек закритий (скидаємо стан, якщо треба)
        $status = $this->printer->getStatus();
        if ($status->isFiscalReceiptOpen()) {
            $this->printer->closeFiscalReceipt();
        }
        $this->assertFalse($this->printer->getStatus()->isFiscalReceiptOpen());

        // 2. Відкриваємо чек
        $result = $this->printer->openFiscalReceipt('TEST_OP', '0000');
        $this->assertTrue($result, 'Failed to open fiscal receipt');

        // Перевіряємо, що статус в Емуляторі змінився
        $this->assertTrue($this->printer->getStatus()->isFiscalReceiptOpen());

        // 3. Реєструємо продаж
        $result = $this->printer->registerSale('Integration Test Item', 10.50, 1.0);
        $this->assertTrue($result, 'Failed to register sale');

        // 4. Проводимо оплату
        $result = $this->printer->addPayment(10.50);
        $this->assertTrue($result, 'Failed to add payment');

        // 5. Закриваємо чек
        $result = $this->printer->closeFiscalReceipt();
        $this->assertTrue($result, 'Failed to close fiscal receipt');

        // 6. Фінальна перевірка — статус чека має бути "закритий"
        $this->assertFalse($this->printer->getStatus()->isFiscalReceiptOpen());
    }
}
