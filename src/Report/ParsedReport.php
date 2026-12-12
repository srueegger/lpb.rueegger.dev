<?php

declare(strict_types=1);

namespace App\Report;

final class ParsedReport
{
    /**
     * @param array<string, SectionState> $sections keyed by Section value; absent if not in report
     * @param list<ReportValue> $values
     * @param list<string> $warnings
     */
    public function __construct(
        public readonly string $playerName,
        public readonly ?int $galaxy,
        public readonly int $sysX,
        public readonly int $sysY,
        public readonly int $position,
        public readonly \DateTimeImmutable $reportedAt,
        public readonly ?int $defensePercent,
        public readonly ?int $probesLost,
        public readonly ?int $probesSent,
        public readonly ?int $spyTechOwn,
        public readonly ?int $spyTechTarget,
        public readonly array $sections,
        public readonly array $values,
        public readonly array $warnings,
    ) {
    }

    public function sectionState(Section $section): ?SectionState
    {
        return $this->sections[$section->value] ?? null;
    }

    /** @return list<ReportValue> */
    public function valuesFor(Section $section): array
    {
        return array_values(array_filter($this->values, static fn (ReportValue $v): bool => $v->section === $section));
    }

    public function value(Section $section, string $key): ?ReportValue
    {
        foreach ($this->values as $value) {
            if ($value->section === $section && $value->key === $key) {
                return $value;
            }
        }
        return null;
    }

    /** @return list<ReportValue> */
    public function unknownValues(): array
    {
        return array_values(array_filter($this->values, static fn (ReportValue $v): bool => !$v->known));
    }
}
