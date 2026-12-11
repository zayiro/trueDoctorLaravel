<?php

namespace Tests\Unit\Scheduling;

use App\Services\Scheduling\SlotOverlapChecker;
use PHPUnit\Framework\TestCase;

class ScheduleTimeTest extends TestCase
{
    public function test_normaliza_las_horas(): void
    {
        $this->assertSame('09:00:00', SlotOverlapChecker::normalizeTime('09:00'));
        $this->assertSame('09:00:00', SlotOverlapChecker::normalizeTime('09:00:00'));
        $this->assertNull(SlotOverlapChecker::normalizeTime(null));
        $this->assertNull(SlotOverlapChecker::normalizeTime('hola'));
    }

    public function test_bloques_pegados_no_se_cruzan(): void
    {
        $this->assertFalse(SlotOverlapChecker::intervalsOverlap('08:00:00', '12:00:00', '12:00:00', '16:00:00'));
        $this->assertTrue(SlotOverlapChecker::intervalsOverlap('08:00:00', '12:00:01', '12:00:00', '16:00:00'));
    }
}
