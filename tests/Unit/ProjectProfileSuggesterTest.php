<?php

namespace Tests\Unit;

use App\Enums\Criticality;
use App\Enums\ProjectProfile;
use App\Services\ProjectProfileSuggester;
use PHPUnit\Framework\TestCase;

class ProjectProfileSuggesterTest extends TestCase
{
    public function test_external_customer_suggests_formal(): void
    {
        $suggester = new ProjectProfileSuggester;

        $profile = $suggester->suggest(2, 4, true, false, Criticality::Low);

        $this->assertSame(ProjectProfile::Formal, $profile);
    }

    public function test_contract_suggests_formal(): void
    {
        $suggester = new ProjectProfileSuggester;

        $profile = $suggester->suggest(2, 4, false, true, Criticality::Low);

        $this->assertSame(ProjectProfile::Formal, $profile);
    }

    public function test_high_criticality_suggests_formal(): void
    {
        $suggester = new ProjectProfileSuggester;

        $profile = $suggester->suggest(2, 4, false, false, Criticality::High);

        $this->assertSame(ProjectProfile::Formal, $profile);
    }

    public function test_small_and_short_internal_project_suggests_lite(): void
    {
        $suggester = new ProjectProfileSuggester;

        $profile = $suggester->suggest(3, 6, false, false, Criticality::Medium);

        $this->assertSame(ProjectProfile::Lite, $profile);
    }

    public function test_otherwise_suggests_standard(): void
    {
        $suggester = new ProjectProfileSuggester;

        $this->assertSame(ProjectProfile::Standard, $suggester->suggest(4, 6, false, false, Criticality::Low));
        $this->assertSame(ProjectProfile::Standard, $suggester->suggest(3, 7, false, false, Criticality::Medium));
    }
}
