<?php

namespace Paykit\Common;

/**
 * Represents the status byte of the FP-Moldova M1 printer.
 * Decodes bitmask values according to the protocol specification.
 */
class FpM1PrinterStatus
{
    private const BIT_PAPER_OUT = 0x01; // Bit 0
    private const BIT_COVER_OPEN = 0x02; // Bit 1
    private const BIT_FISCAL_MEM_LOW = 0x04; // Bit 2
    private const BIT_FISCAL_MEM_FULL = 0x08; // Bit 3
    private const BIT_RECEIPT_OPEN = 0x10; // Bit 4
    private const BIT_NON_FISCAL_OPEN = 0x20; // Bit 5
    private const BIT_OK = 0x40; // Bit 6
    private const BIT_RESERVED = 0x80; // Bit 7

    public function __construct(
        private readonly int $statusByte
    ) {
    }

    /**
     * Returns true if the last command was executed successfully.
     */
    public function isLastCommandOk(): bool
    {
        return ($this->statusByte & self::BIT_OK) !== 0;
    }

    /**
     * Returns true if the printer is out of paper.
     */
    public function isPaperOut(): bool
    {
        return ($this->statusByte & self::BIT_PAPER_OUT) !== 0;
    }

    /**
     * Returns true if the printer cover is open.
     */
    public function isCoverOpen(): bool
    {
        return ($this->statusByte & self::BIT_COVER_OPEN) !== 0;
    }

    /**
     * Returns true if the Electronic Journal (EJ) is low on space.
     */
    public function isFiscalMemoryLow(): bool
    {
        return ($this->statusByte & self::BIT_FISCAL_MEM_LOW) !== 0;
    }

    /**
     * Returns true if the Electronic Journal (EJ) is full.
     */
    public function isFiscalMemoryFull(): bool
    {
        return ($this->statusByte & self::BIT_FISCAL_MEM_FULL) !== 0;
    }

    public function isFiscalReceiptOpen(): bool
    {
        return ($this->statusByte & self::BIT_RECEIPT_OPEN) !== 0;
    }

    public function isNonFiscalReceiptOpen(): bool
    {
        return ($this->statusByte & self::BIT_NON_FISCAL_OPEN) !== 0;
    }

    /**
     * Formats the status into a human-readable array.
     */
    public function toArray(): array
    {
        return [
            'ok' => $this->isLastCommandOk(),
            'paper_out' => $this->isPaperOut(),
            'cover_open' => $this->isCoverOpen(),
            'fiscal_mem_low' => $this->isFiscalMemoryLow(),
            'fiscal_mem_full' => $this->isFiscalMemoryFull(),
            'fiscal_receipt_open' => $this->isFiscalReceiptOpen(),
            'non_fiscal_open' => $this->isNonFiscalReceiptOpen(),
        ];
    }

    /**
     * Creates a status byte from individual status flags.
     *
     * @param bool $ok True if the last command executed successfully
     * @param bool $paperOut True if the printer is out of paper
     * @param bool $coverOpen True if the printer cover is open
     * @param bool $fiscalLow True if the fiscal memory is low
     * @param bool $fiscalFull True if the fiscal memory is full
     * @param bool $receiptOpen True if a fiscal receipt is open
     * @param bool $nonFiscalOpen True if a non-fiscal receipt is open
     * @return int The combined status byte
     */
    public static function compose(
        bool $ok = true,
        bool $paperOut = false,
        bool $coverOpen = false,
        bool $fiscalLow = false,
        bool $fiscalFull = false,
        bool $receiptOpen = false,
        bool $nonFiscalOpen = false
    ): int {
        $byte = self::BIT_RESERVED;

        if ($ok)
            $byte |= self::BIT_OK;
        if ($paperOut)
            $byte |= self::BIT_PAPER_OUT;
        if ($coverOpen)
            $byte |= self::BIT_COVER_OPEN;
        if ($fiscalLow)
            $byte |= self::BIT_FISCAL_MEM_LOW;
        if ($fiscalFull)
            $byte |= self::BIT_FISCAL_MEM_FULL;
        if ($receiptOpen)
            $byte |= self::BIT_RECEIPT_OPEN;
        if ($nonFiscalOpen)
            $byte |= self::BIT_NON_FISCAL_OPEN;

        return $byte;
    }
}
