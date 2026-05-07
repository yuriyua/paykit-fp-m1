<?php

namespace Paykit\Driver;

use Paykit\Common\PrinterCommandMapping;
use Paykit\Common\TremolZFPProtocolHelper;
use Paykit\Driver\PrinterTransportInterface;

abstract class AbstractTremolZFP
{
    protected int $seq = 0x20;

    public function __construct(
        protected PrinterTransportInterface $transport
    ) {
    }

    /**
     * Головний метод відправки команди
     */
    protected function sendCommand(int $cmd, string $payload = ''): array
    {
        $frame = TremolZFPProtocolHelper::wrapFrame($this->seq, $cmd, $payload);

        $responseRaw = $this->transport->transmit($frame);

        $this->incrementSeq();

        $parsed = TremolZFPProtocolHelper::parseFrame($responseRaw);

        $statusByte = ord($parsed['data'][0]);
        $status = new \Paykit\Common\FpM1PrinterStatus($statusByte);

        if (!$status->isLastCommandOk()) {
            $cmdName = TremolZFPProtocolHelper::getCommandName($cmd);
            $reason = "Operation not allowed in current state";

            if ($status->isPaperOut()) {
                $reason = "printer is out of paper";
            } elseif ($status->isCoverOpen()) {
                $reason = "printer cover is open";
            } elseif ($cmd === TremolZFPProtocolHelper::CMD_REGISTER_SALE && !$status->isFiscalReceiptOpen()) {
                $reason = "we cannot add item because receipt is closed";
            } elseif ($cmd === TremolZFPProtocolHelper::CMD_OPEN_FISCAL_RECEIPT && $status->isFiscalReceiptOpen()) {
                $reason = "cannot open receipt because it is already open";
            } elseif ($cmd === TremolZFPProtocolHelper::CMD_CLOSE_FISCAL_RECEIPT && !$status->isFiscalReceiptOpen()) {
                $reason = "cannot close receipt because it is already closed";
            }
            throw new \RuntimeException("Printer error: Command '{$cmdName}' failed. Reason: {$reason}.");
        }

        return $parsed;
    }

    private function incrementSeq(): void
    {
        $this->seq++;
        if ($this->seq > 0x7F)
            $this->seq = 0x20;
    }

    /**
     * Automatically dispatches a command based on method attributes
     */
    protected function execute(string $methodName, array $args): bool
    {
        $reflection = new \ReflectionMethod($this, $methodName);
        $attributes = $reflection->getAttributes(PrinterCommandMapping::class);

        if (empty($attributes)) {
            throw new \RuntimeException("Method $methodName is not mapped to any command.");
        }

        $mapping = $attributes[0]->newInstance();

        if ($mapping->requiresReceipt) {
            $status = $this->getStatus();
            if (!$status->isFiscalReceiptOpen()) {
                throw new \RuntimeException("Action forbidden: Receipt must be OPEN.");
            }
        }

        $formattedArgs = array_map(function ($arg) {
            if (is_float($arg))
                return sprintf("%.2f", $arg);
            return (string) $arg;
        }, $args);

        $payload = implode($mapping->delimiter, $formattedArgs);
        $this->sendCommand($mapping->commandCode, $payload);

        return true;
    }
}
