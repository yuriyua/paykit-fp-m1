<?php

namespace Paykit\Tests\Fakes;

use Paykit\Driver\PrinterTransportInterface;
use Paykit\Common\TremolZFPProtocolHelper;

class FakePrinterTransport implements PrinterTransportInterface
{
    private bool $isReceiptOpen = false;

    public function transmit(string $data): string
    {
        $parsed = TremolZFPProtocolHelper::parseFrame($data);
        $cmd = $parsed['cmd'];

        // Імітуємо логіку заліза
        $statusByte = 0x40; // Last Command OK
        if ($this->isReceiptOpen) {
            $statusByte |= 0x10; // Біт відкритого чеку
        }

        if ($cmd === TremolZFPProtocolHelper::CMD_OPEN_FISCAL_RECEIPT) {
            $this->isReceiptOpen = true;
        }

        if ($cmd === TremolZFPProtocolHelper::CMD_CLOSE_FISCAL_RECEIPT) {
            $this->isReceiptOpen = false;
        }

        // Повертаємо валідний фрейм відповіді
        return TremolZFPProtocolHelper::wrapFrame($parsed['seq'], $cmd, chr($statusByte));
    }
}
