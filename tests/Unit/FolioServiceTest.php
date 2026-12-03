<?php

namespace Tests\Unit;

use App\Services\FolioService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FolioServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_generates_the_proposed_folio_format(): void
    {
        Carbon::setTestNow('2026-12-03 10:00:00');

        $folio = (new FolioService())->generar('GTI', 1);

        $this->assertSame('GTI-001/26', $folio);
    }

    public function test_it_continues_legacy_and_current_year_counters_only(): void
    {
        Carbon::setTestNow('2026-12-03 10:00:00');

        $folio = (new FolioService())->generarSiguiente('GTI-ALM', [
            'GTI-ALM-007',
            'GTI-ALM-009/26',
            'GTI-ALM-100/25',
            'GTI-010/26',
        ]);

        $this->assertSame('GTI-ALM-010/26', $folio);
    }
}
