<?php

declare(strict_types=1);

namespace Paykit\Driver;

use Paykit\Driver\PrinterTransportInterface;

/**
 * Modern PHP 8.2 Readonly class for TCP transport
 */
readonly class TcpTransport implements PrinterTransportInterface
{
    public function __construct(
        private string $host,
        private int $port = 9100,
        private int $timeout = 5,
    ) {
    }

    public function transmit(string $data): string
    {
        $socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        socket_set_option($socket, SOL_SOCKET, SO_SNDTIMEO, ['sec' => $this->timeout, 'usec' => 0]);
        socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, ['sec' => $this->timeout, 'usec' => 0]);

        if (!@socket_connect($socket, $this->host, $this->port)) {
            throw new \RuntimeException("Could not connect to printer at {$this->host}:{$this->port}");
        }

        socket_write($socket, $data, strlen($data));

        $response = socket_read($socket, 1024);
        socket_close($socket);

        return $response;
    }
}
