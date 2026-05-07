<?php

require_once __DIR__ . '/vendor/autoload.php';

use Paykit\Driver\FPMoldovaM1;
use Paykit\Driver\TcpTransport;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;
use function Laravel\Prompts\info;
use function Laravel\Prompts\error;

$host = getenv('PRINTER_HOST') ?: 'emulator';
$port = getenv('PRINTER_PORT') ?: 9100;

$transport = new TcpTransport(
    host: $host,
    port: (int) $port,
    timeout: 5
);

$printer = new FPMoldovaM1($transport);

info("Fiscal Printer Interactive Tester - Connected to $host:$port");

while (true) {
    $action = select(
        label: 'What would you like to do?',
        options: [
            'status' => 'Check Printer Status',
            'open' => 'Open Fiscal Receipt',
            'sale' => 'Register Sale (Item)',
            'pay' => 'Add Payment',
            'close' => 'Close & Print Receipt',
            'exit' => 'Exit'
        ]
    );

    if ($action === 'exit')
        break;

    try {
        switch ($action) {
            case 'status':
                $status = $printer->getStatus();
                info("Current Status:");
                echo json_encode($status->toArray(), JSON_PRETTY_PRINT) . "\n";
                break;

            case 'open':
                $op = text('Operator name', default: 'OP1');
                $printer->openFiscalReceipt($op, '0000');
                info("Receipt opened successfully.");
                break;

            case 'sale':
                $name = text('Item name', default: 'Apple');
                $price = (float) text('Price', default: '10.50');
                $printer->registerSale($name, $price);
                info("Item registered.");
                break;

            case 'pay':
                $amount = (float) text('Amount', default: '10.50');
                $printer->addPayment($amount);
                info("Payment accepted.");
                break;

            case 'close':
                $printer->closeFiscalReceipt();
                info("Receipt closed and printed.");
                break;
        }
    } catch (\Exception $e) {
        error("Action failed: " . $e->getMessage());
    }
}
