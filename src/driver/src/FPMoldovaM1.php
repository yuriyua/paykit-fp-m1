<?php

namespace Paykit\Driver;

use Paykit\Common\FiscalPrinter;
use Paykit\Common\FpM1PrinterStatus;
use Paykit\Common\PrinterCommandMapping;
use Paykit\Common\TremolZFPProtocolHelper;

#[FiscalPrinter(model: 'M1-Moldova', manufacturer: 'Tremol', protocol: 'ZFP')]
class FPMoldovaM1 extends AbstractTremolZFP implements FiscalPrinterInterface
{
    public function getStatus(): FpM1PrinterStatus
    {
        $response = $this->sendCommand(TremolZFPProtocolHelper::CMD_GET_STATUS);
        return new FpM1PrinterStatus(ord($response['data'][0]));
    }

    #[PrinterCommandMapping(
        commandCode: TremolZFPProtocolHelper::CMD_OPEN_FISCAL_RECEIPT,
        delimiter: ','
    )]
    public function openFiscalReceipt(string $operator, string $password): bool
    {
        return $this->execute(__FUNCTION__, func_get_args());
    }

    #[PrinterCommandMapping(
        commandCode: TremolZFPProtocolHelper::CMD_REGISTER_SALE,
        requiresReceipt: true,
        delimiter: "\t"
    )]
    public function registerSale(string $name, float $price, float $quantity = 1.0, int $taxGroup = 1): bool
    {
        return $this->execute(__FUNCTION__, func_get_args());
    }

    public function addPayment(float $amount, int $type = 0): bool
    {
        $payload = sprintf("%d\t%.2f", $type, $amount);
        $this->sendCommand(TremolZFPProtocolHelper::CMD_PAYMENT, $payload);

        return true;
    }

    public function closeFiscalReceipt(): bool
    {
        $this->sendCommand(TremolZFPProtocolHelper::CMD_CLOSE_FISCAL_RECEIPT);
        return true;
    }
}
