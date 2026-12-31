<?php

namespace App\Services;

use App\Models\DemoDay;
use Illuminate\Validation\ValidationException;

/**
 * Incubatee catalog for MIS 8.4 Demo Days — same search scope as pitch deck (all CFA + legacy applicants).
 */
class DemoDayIncubateeCatalogService
{
    public function __construct(
        private readonly PitchDeckIncubateeCatalogService $pitchDeckCatalog,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function search(string $term, int $limit = 5): array
    {
        return $this->pitchDeckCatalog->search($term, $limit);
    }

    /**
     * @return array{name: string, application_no: ?string, district_id: int}|null
     */
    public function resolveSelection(int $cfaId, int $legacyId, int $legacyPhase1ApplicationId = 0): ?array
    {
        return $this->pitchDeckCatalog->resolveSelection($cfaId, $legacyId, $legacyPhase1ApplicationId);
    }

    /**
     * @param  list<array{cfa_submission_id?: int|string|null, legacy_application_id?: int|string|null, legacy_phase1_application_id?: int|string|null, key?: string|null}>  $entries
     * @return list<array<string, mixed>>
     */
    public function resolveParticipatingEntries(array $entries): array
    {
        $cfaIds = [];
        $legacyIds = [];
        $phase1Ids = [];
        $normalized = [];

        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $ids = $this->idsFromEntry($entry);
            if ($ids === null) {
                throw ValidationException::withMessages([
                    'participating_incubatees' => 'One or more selected incubatees could not be saved. Search and add them again.',
                ]);
            }

            $normalized[] = [$entry, $ids];

            if ($ids['cfa'] > 0) {
                $cfaIds[] = $ids['cfa'];
            } elseif ($ids['legacy'] > 0) {
                $legacyIds[] = $ids['legacy'];
            } elseif ($ids['phase1'] > 0) {
                $phase1Ids[] = $ids['phase1'];
            }
        }

        $profiles = $this->pitchDeckCatalog->profilesByIncubateeIds(
            array_values(array_unique($cfaIds)),
            array_values(array_unique($legacyIds)),
            array_values(array_unique($phase1Ids)),
        );

        $resolved = [];
        $seen = [];
        $uniqueKeys = [];

        foreach ($normalized as [$entry, $ids]) {
            $cfaId = $ids['cfa'];
            $legacyId = $ids['legacy'];
            $phase1Id = $ids['phase1'];
            $selected = ($cfaId > 0 ? 1 : 0) + ($legacyId > 0 ? 1 : 0) + ($phase1Id > 0 ? 1 : 0);

            if ($selected !== 1) {
                throw ValidationException::withMessages([
                    'participating_incubatees' => 'One or more selected incubatees could not be saved. Search and add them again.',
                ]);
            }

            $key = $cfaId > 0
                ? 'cfa:'.$cfaId
                : ($legacyId > 0 ? 'legacy:'.$legacyId : 'phase1:'.$phase1Id);
            $uniqueKeys[$key] = true;
            if (isset($seen[$key])) {
                continue;
            }

            $snapshot = $this->resolveSelection($cfaId, $legacyId, $phase1Id);
            if ($snapshot === null) {
                throw ValidationException::withMessages([
                    'participating_incubatees' => 'One or more selected incubatees could not be saved. Search and add them again.',
                ]);
            }

            $profile = $cfaId > 0
                ? ($profiles['cfa'][$cfaId] ?? null)
                : ($legacyId > 0
                    ? ($profiles['legacy'][$legacyId] ?? null)
                    : ($profiles['phase1'][$phase1Id] ?? null));

            $gender = trim((string) ($entry['gender'] ?? ''));
            if ($gender === '' && is_array($profile)) {
                $gender = trim((string) ($profile['gender'] ?? ''));
            }

            $seen[$key] = true;
            $resolved[] = array_merge($snapshot, [
                'key' => $key,
                'cfa_submission_id' => $cfaId > 0 ? $cfaId : null,
                'legacy_application_id' => $legacyId > 0 ? $legacyId : null,
                'legacy_phase1_application_id' => $phase1Id > 0 ? $phase1Id : null,
                'gender' => $gender !== '' ? $gender : null,
            ]);
        }

        if (count($resolved) !== count($uniqueKeys)) {
            throw ValidationException::withMessages([
                'participating_incubatees' => 'One or more selected incubatees could not be saved. Search and add them again.',
            ]);
        }

        return $resolved;
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array{cfa: int, legacy: int, phase1: int}|null
     */
    private function idsFromEntry(array $entry): ?array
    {
        $cfaId = (int) ($entry['cfa_submission_id'] ?? 0);
        $legacyId = (int) ($entry['legacy_application_id'] ?? 0);
        $phase1Id = (int) ($entry['legacy_phase1_application_id'] ?? 0);

        if ($cfaId < 1 && $legacyId < 1 && $phase1Id < 1) {
            $key = trim((string) ($entry['key'] ?? ''));
            if (str_starts_with($key, 'cfa:')) {
                $cfaId = (int) substr($key, 4);
            } elseif (str_starts_with($key, 'legacy:')) {
                $legacyId = (int) substr($key, 7);
            } elseif (str_starts_with($key, 'phase1:')) {
                $phase1Id = (int) substr($key, 7);
            }
        }

        if ($cfaId < 1 && $legacyId < 1 && $phase1Id < 1) {
            return null;
        }

        return [
            'cfa' => $cfaId,
            'legacy' => $legacyId,
            'phase1' => $phase1Id,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function profileForDemoDay(DemoDay $row): ?array
    {
        $primary = $row->participatingIncubatees()[0] ?? [];
        $cfaId = (int) ($primary['cfa_submission_id'] ?? $row->cfa_submission_id ?? 0);
        $legacyId = (int) ($primary['legacy_application_id'] ?? $row->legacy_application_id ?? 0);
        $phase1Id = (int) ($primary['legacy_phase1_application_id'] ?? 0);

        if ($cfaId < 1 && $legacyId < 1 && $phase1Id < 1) {
            return null;
        }

        $profiles = $this->pitchDeckCatalog->profilesByIncubateeIds(
            $cfaId > 0 ? [$cfaId] : [],
            $legacyId > 0 ? [$legacyId] : [],
            $phase1Id > 0 ? [$phase1Id] : [],
        );

        if ($cfaId > 0 && isset($profiles['cfa'][$cfaId])) {
            return $profiles['cfa'][$cfaId];
        }

        if ($legacyId > 0 && isset($profiles['legacy'][$legacyId])) {
            return $profiles['legacy'][$legacyId];
        }

        if ($phase1Id > 0 && isset($profiles['phase1'][$phase1Id])) {
            return $profiles['phase1'][$phase1Id];
        }

        return null;
    }
}
