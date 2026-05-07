<?php

namespace Paykit\Driver;

use Paykit\Common\FpM1PrinterStatus;
use Paykit\Common\PrinterCommandMapping;
use Paykit\Common\TremolZFPProtocolHelper;

interface FiscalPrinterInterface
{
    /**
     * Retrieves the current status of the printer.
     */
    #[PrinterCommandMapping(TremolZFPProtocolHelper::CMD_GET_STATUS)]
    public function getStatus(): FpM1PrinterStatus;

    /**
     * Starts a new fiscal receipt.
     * 
     * @param string $operator Operator name or ID
     * @param string $password Operator password
     */
    #[PrinterCommandMapping(TremolZFPProtocolHelper::CMD_OPEN_FISCAL_RECEIPT)]
    public function openFiscalReceipt(string $operator, string $password): bool;

    /**
     * Registers an item sale in the currently open receipt.
     * 
     * @param string $name Item description
     * @param float $price Unit price
     * @param float $quantity Quantity
     * @param int $taxGroup Tax group index (usually 1-4)
     */
    #[PrinterCommandMapping(TremolZFPProtocolHelper::CMD_REGISTER_SALE)]
    public function registerSale(string $name, float $price, float $quantity = 1.0, int $taxGroup = 1): bool;

    /**
     * Adds a payment to the receipt.
     * 
     * @param float $amount Payment amount
     * @param int $type Payment type (0 = Cash, 1 = Card, etc.)
     */
    #[PrinterCommandMapping(TremolZFPProtocolHelper::CMD_PAYMENT)]
    public function addPayment(float $amount, int $type = 0): bool;

    /**
     * Finalizes and closes the current fiscal receipt.
     */
    #[PrinterCommandMapping(TremolZFPProtocolHelper::CMD_CLOSE_FISCAL_RECEIPT)]
    public function closeFiscalReceipt(): bool;
}
