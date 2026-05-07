<?php

namespace Paykit\Common;

/**
 * Helper class for the Tremol ZFP fiscal printer protocol.
 * 
 * Provides low-level methods for frame wrapping and BCC (Block Check Character) 
 * calculation according to the Tremol/Datecs protocol specification.
 */
class TremolZFPProtocolHelper
{
    /**
     * Frame Constants
     */
    #[ProtocolCommand(name: 'STX', description: 'Start of Text - marks the beginning of a frame')]
    public const STX = 0x02;
    #[ProtocolCommand(name: 'ETX', description: 'End of Text - marks the end of the data section')]
    public const ETX = 0x03;

    /**
     * Protocol Command Codes
     */
    #[ProtocolCommand(name: 'Get Status', description: 'Request device status byte')]
    public const CMD_GET_STATUS = 0x4A;
    #[ProtocolCommand(name: 'Open Fiscal Receipt', description: 'Starts a new fiscal receipt')]
    public const CMD_OPEN_FISCAL_RECEIPT = 0x30;
    #[ProtocolCommand(name: 'Register Sale', description: 'Adds an item to the open receipt')]
    public const CMD_REGISTER_SALE = 0x31;
    #[ProtocolCommand(name: 'Payment', description: 'Performs payment and closes receipt payload')]
    public const CMD_PAYMENT = 0x35;
    #[ProtocolCommand(name: 'Close Fiscal Receipt', description: 'Finalizes and prints the receipt')]
    public const CMD_CLOSE_FISCAL_RECEIPT = 0x38;

    /**
     * Calculate BCC (Bitwise Cyclic Checksum)
     * 
     * @param string $bytes Bytes string for calculation
     * @return int BCC result (single byte)
     */
    public static function calculateBcc(string $bytes): int
    {
        // Написано вручну, без AI
        $bcc = 0;
        $length = strlen($bytes);

        for ($i = 0; $i < $length; $i++) {
            // Перетворення символу (байту) в числове значення (ASCII) для подальшого побітового додавання (XOR)
            $bcc ^= ord($bytes[$i]);
        }

        return $bcc;
    }

    /**
     * Wrap command and payload into a protocol-compliant frame
     *
     * @param int $seq Sequence number (0x20 - 0x7F)
     * @param int $cmd Command code
     * @param string $payload Command-specific data
     * @return string Complete binary frame
     */
    public static function wrapFrame(int $seq, int $cmd, string $payload = ''): string
    {
        if (strlen($payload) > 506) {
            throw new \InvalidArgumentException("Payload too large");
        }

        // 1. Конвертуємо преамбулу STX у бінарний байт
        $stx = chr(self::STX);
        // 2. Конвертуємо SEQ у бінарний байт
        $seqByte = chr($seq);
        // 3. Рахуємо довжину CMD (1 байт) + PAYLOAD
        $length = 1 + strlen($payload) + 1;
        // 4. Перетворюємо у бінарні дані довжиною 2 байти
        $lenBytes = pack('v', $length);
        // 5. Конвертуємо CMD у бінарний байт
        $cmdByte = chr($cmd);
        // 6. Конвертуємо ETX у бінарний байт
        $etx = chr(self::ETX);
        // 7. Збираємо частину, від якої рахується BCC (SEQ + LEN + CMD + DATA + ETX)
        $bytesForBcc = $seqByte . $lenBytes . $cmdByte . $payload . $etx;
        // 8. Розраховуємо BCC
        $bccValue = self::calculateBcc($bytesForBcc);
        // 9. Конвертуємо BCC у бінарний байт
        $bccByte = chr($bccValue);
        // 10. Збираємо повний пакет
        return $stx . $bytesForBcc . $bccByte;
    }

    /**
     * Resolves the human-readable name of a command by its hex code.
     * Uses Reflection to read data from ProtocolCommand attributes.
     * 
     * @param int $cmdCode Hexadecimal command code
     * @return string Human-readable name or hex code if unknown
     */
    public static function getCommandName(int $cmdCode): string
    {
        $reflection = new \ReflectionClass(self::class);

        foreach ($reflection->getReflectionConstants() as $constant) {
            if ($constant->getValue() === $cmdCode) {
                $attributes = $constant->getAttributes(ProtocolCommand::class);

                if (!empty($attributes)) {
                    $attrInstance = $attributes[0]->newInstance();
                    return $attrInstance->name;
                }
            }
        }
        return "Unknown (0x" . strtoupper(dechex($cmdCode)) . ")";
    }

    /**
     * Formats a binary string into a space-separated hex string.
     * Example: "\x02\x4A" -> "02 4A"
     * 
     * @param string $bytes Binary data
     * @return string Hex representation
     */
    public static function formatHex(string $bytes): string
    {
        // bin2hex перетворить байти в рядок типу "024a"
        // chunk_split розділить його по 2 символи
        // trim прибере зайвий пропуск в кінці
        return strtoupper(trim(chunk_split(bin2hex($bytes), 2, ' ')));
    }

    /**
     * Parses a raw binary frame received from the printer.
     * 
     * @param string $frame The raw binary string
     * @return array{seq: int, cmd: int, data: string}
     * @throws \RuntimeException if frame is invalid or BCC mismatch
     */
    public static function parseFrame(string $frame): array
    {
        $length = strlen($frame);

        // 1. Валідація мінімальної довжини
        if ($length < 7) {
            throw new \RuntimeException("Frame too short: received only $length bytes");
        }

        // 2. Валідація STX
        if (ord($frame[0]) !== self::STX) {
            throw new \RuntimeException(sprintf("Invalid STX: expected %02X, got %02X", self::STX, ord($frame[0])));
        }

        // 3. Витягуємо SEQ та LEN
        $seq = ord($frame[1]);
        $payloadLen = unpack('v', substr($frame, 2, 2))[1];

        // 4. Валідація ETX на очікуваній позиції (3 + LEN)
        // LEN = CMD(1) + DATA(n) + ETX(1). 
        // Позиція CMD = 4. Отже, позиція ETX = 4 + (LEN - 1) = 3 + LEN.
        $etxPos = 3 + $payloadLen;

        if ($length <= $etxPos || ord($frame[$etxPos]) !== self::ETX) {
            throw new \RuntimeException("Invalid ETX position or frame integrity compromised");
        }

        // 5. Перевірка BCC (рахується від SEQ до ETX включно)
        $bytesForBcc = substr($frame, 1, $etxPos);
        $calculatedBcc = self::calculateBcc($bytesForBcc);
        $receivedBcc = ord($frame[$etxPos + 1]);

        if ($calculatedBcc !== $receivedBcc) {
            throw new \RuntimeException(sprintf(
                "BCC Mismatch! Calculated: %02X, Received: %02X. Frame Dump: %s",
                $calculatedBcc,
                $receivedBcc,
                self::formatHex($frame)
            ));
        }

        // 6. Витягуємо CMD та DATA
        $cmd = ord($frame[4]);
        // DATA = LEN - 1 (CMD) - 1 (ETX)
        $data = substr($frame, 5, $payloadLen - 2);

        return [
            'seq' => $seq,
            'cmd' => $cmd,
            'data' => $data
        ];
    }
}
