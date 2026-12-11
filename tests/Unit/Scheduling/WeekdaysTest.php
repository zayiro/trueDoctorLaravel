<?php

namespace Tests\Unit\Scheduling;

use App\Support\Weekdays;
use PHPUnit\Framework\TestCase;

class WeekdaysTest extends TestCase
{
    public function test_el_domingo_es_el_dia_7_y_tambien_el_0(): void
    {
        $this->assertSame('Domingo', Weekdays::name(7));
        $this->assertSame('Domingo', Weekdays::name(0));
        $this->assertSame('Lunes', Weekdays::name(1));
    }

    public function test_un_dia_que_no_existe_no_rompe(): void
    {
        $this->assertSame('Desconocido', Weekdays::name(9));
        $this->assertFalse(Weekdays::isValid(9));
        $this->assertTrue(Weekdays::isValid(7));
    }

    public function test_normaliza_el_domingo_y_traduce_a_mysql(): void
    {
        $this->assertSame(7, Weekdays::normalize(0));
        $this->assertSame(1, Weekdays::mysqlDayOfWeek(7));
        $this->assertSame(2, Weekdays::mysqlDayOfWeek(1));
    }

    public function test_hay_siete_nombres_y_siete_iniciales(): void
    {
        $this->assertCount(7, Weekdays::names());
        $this->assertCount(7, Weekdays::initials());
    }
}
