<?php

require_once __DIR__ . '/vendor/autoload.php';

use Paykit\Common\FpM1PrinterStatus;
use Paykit\Common\TremolZFPProtocolHelper;

$socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
socket_set_option($socket, SOL_SOCKET, SO_REUSEADDR, 1);
socket_bind($socket, getenv('EMULATOR_HOST'), getenv('EMULATOR_PORT'));
socket_listen($socket);
echo "FP-Moldova M1 Emulator started on port " . getenv('EMULATOR_PORT') . "...\n";

$isReceiptOpen = false;

while (true) {
    $client = socket_accept($socket);

    while ($data = socket_read($client, 1024)) {
        $seq = ord($data[1]);
        $cmd = ord($data[4]);
        $lastCommandOk = true;

        switch ($cmd) {
            case TremolZFPProtocolHelper::CMD_OPEN_FISCAL_RECEIPT:
                if ($isReceiptOpen) {
                    $lastCommandOk = false;
                    echo "EMULATOR ERROR: Receipt already OPEN\n";
                } else {
                    $isReceiptOpen = true;
                    echo "EMULATOR: Receipt OPENED\n";
                }
                break;
            case TremolZFPProtocolHelper::CMD_CLOSE_FISCAL_RECEIPT:
                if (!$isReceiptOpen) {
                    $lastCommandOk = false;
                    echo "EMULATOR ERROR: Receipt already CLOSED\n";
                } else {
                    $isReceiptOpen = false;
                    echo "EMULATOR: Receipt CLOSED\n";
                }
                break;

            case TremolZFPProtocolHelper::CMD_REGISTER_SALE:
            case TremolZFPProtocolHelper::CMD_PAYMENT:
                if (!$isReceiptOpen) {
                    $lastCommandOk = false; // Помилка: не можна продавати без чека
                    echo "EMULATOR ERROR: Command not allowed, receipt is CLOSED\n";
                }
                break;


            // case TremolZFPProtocolHelper::CMD_GET_STATUS:
            //     // Just reporting status, no state change
            //     break;
            // case TremolZFPProtocolHelper::CMD_REGISTER_SALE:
            // case TremolZFPProtocolHelper::CMD_PAYMENT:
            //     if (!$isReceiptOpen) {
            //         echo "EMULATOR ERROR: Command not allowed, receipt is CLOSED\n";
            //         // Тут можна було б імітувати байт статусу з помилкою (скинути біт LAST_CMD_OK)
            //     }
            //     echo "EMULATOR: Processed " . TremolZFPProtocolHelper::getCommandName($cmd) . "\n";
            //     break;
            default:
                echo "EMULATOR: Processed " . TremolZFPProtocolHelper::getCommandName($cmd) . "\n";
        }

        $statusByte = chr(getPrinterStatus($isReceiptOpen, $lastCommandOk));
        $response = TremolZFPProtocolHelper::wrapFrame($seq, $cmd, $statusByte);
        socket_write($client, $response);
    }
}

/**
 * Generates status byte based on ENV and current state
 */
function getPrinterStatus(bool $isReceiptOpen, bool $ok = true): int
{
    return FpM1PrinterStatus::compose(
        ok: $ok,
        paperOut: filter_var(getenv('PRINTER_PAPER_OUT'), FILTER_VALIDATE_BOOLEAN),
        coverOpen: filter_var(getenv('PRINTER_COVER_OPEN'), FILTER_VALIDATE_BOOLEAN),
        fiscalLow: filter_var(getenv('PRINTER_FISCAL_MEM_LOW'), FILTER_VALIDATE_BOOLEAN),
        fiscalFull: filter_var(getenv('PRINTER_FISCAL_MEM_FULL'), FILTER_VALIDATE_BOOLEAN),
        receiptOpen: $isReceiptOpen,
        nonFiscalOpen: false
    );
}
