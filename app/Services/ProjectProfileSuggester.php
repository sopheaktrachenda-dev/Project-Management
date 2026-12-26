<?php

namespace App\Services;

use App\Enums\Criticality;
use App\Enums\ProjectProfile;

class ProjectProfileSuggester
{
    public function suggest(
        int $teamSize,
        int $durationWeeks,
        bool $hasExternalCustomer,
        bool $hasContract,
        Criticality $criticality,
    ): ProjectProfile {
        if ($hasExternalCustomer || $hasContract || $criticality === Criticality::High) {
            return ProjectProfile::Formal;
        }

        if ($teamSize <= 3 && $durationWeeks <= 6) {
            return ProjectProfile::Lite;
        }

        return ProjectProfile::Standard;
    }

    public function explain(
        int $teamSize,
        int $durationWeeks,
        bool $hasExternalCustomer,
        bool $hasContract,
        Criticality $criticality,
    ): string {
        $reasons = [];
        if ($hasExternalCustomer) {
            $reasons[] = 'has an external customer';
        }
        if ($hasContract) {
            $reasons[] = 'is under a contract';
        }
        if ($criticality === Criticality::High) {
            $reasons[] = 'has high criticality';
        }

        if ($reasons !== []) {
            return 'Suggested Formal because the project '.implode(', ', $reasons).'.';
        }

        if ($teamSize <= 3 && $durationWeeks <= 6) {
            return 'Suggested Lite because the team has 3 or fewer members and duration is 6 weeks or less.';
        }

        return 'Suggested Standard because it exceeds Lite size/duration without requiring Formal governance.';
    }
}
