<?php

declare(strict_types=1);

namespace Paykit\Driver;

/**
 * Interface PrinterTransportInterface
 * 
 * defines the contract for low-level data transmission to the fiscal printer.
 * This abstraction allows the driver to operate over TCP/IP, Serial (RS232), 
 * or Mock/Dry-run transports for testing purposes.
 */
interface PrinterTransportInterface
{
    /**
     * Sends raw binary data to the printer and returns the raw response.
     *
     * @param string $data Raw frame as per protocol specification.
     * @return string The raw response from the printer.
     * 
     * @throws \RuntimeException If a connection error occurs or the operation times out.
     */
    public function transmit(string $data): string;
}
