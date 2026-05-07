<?php

namespace Paykit\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Paykit\Common\TremolZFPProtocolHelper;

class ProtocolTest extends TestCase
{
    /**
     * BCC = 0x20 XOR 0x02 XOR 0x00 XOR 0x4A XOR 0x03 = 0x6B
     */
    public function testCalculateBccFromSpecExample(): void
    {
        $data = chr(0x20) . // SEQ(0x20)
            chr(0x02) . // LEN(0x02 0x00) First byte 
            chr(0x00) . // LEN(0x02 0x00) Second byte 
            chr(0x4A) . // CMD(0x4A)
            chr(0x03); // ETX(0x03)

        $bcc = TremolZFPProtocolHelper::calculateBcc($data);

        $this->assertEquals(0x6B, $bcc, "BCC should be 0x6B as per specification example");
    }

    /**
     * Перевірка повної збірки кадру
     */
    public function testWrapFrame(): void
    {
        $seq = 0x20;
        $cmd = 0x4A;
        $frame = TremolZFPProtocolHelper::wrapFrame($seq, $cmd);

        // Перевіряємо STX (перший байт)
        $this->assertEquals(chr(0x02), $frame[0]);

        // Перевіряємо BCC (останній байт)
        $this->assertEquals(chr(0x6B), $frame[strlen($frame) - 1]);

        // Перевіряємо загальну довжину: STX(1) + SEQ(1) + LEN(2) + CMD(1) + ETX(1) + BCC(1) = 7 байт
        $this->assertEquals(7, strlen($frame));
    }

    public function testBccCalculation()
    {
        // Приклад: SEQ=0x20, CMD=0x4A (GetStatus), ETX=0x03
        // Дані для BCC: 20 03 00 4A 03
        $data = "\x20\x03\x00\x4A\x03";
        $this->assertEquals(0x6A, TremolZFPProtocolHelper::calculateBcc($data));
    }
}
