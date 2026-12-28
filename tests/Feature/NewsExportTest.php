<?php

namespace Tests\Feature;

use App\Exports\NewsExport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class NewsExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_news_can_be_exported_to_excel(): void
    {
        $csv = Excel::raw(new NewsExport, ExcelType::CSV);

        $this->assertStringContainsString('Date Published', $csv);
        $this->assertStringStartsWith('PK', Excel::raw(new NewsExport, ExcelType::XLSX));
    }
}
