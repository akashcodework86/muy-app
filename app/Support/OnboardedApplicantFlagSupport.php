<?php

namespace App\Support;

use App\Models\MarketLinkageSubmission;
use App\Models\ServiceCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Yes/No flags for the onboarded applicant list.
 *
 * Business registration is Yes when the CFA says the enterprise is registered,
 * or an approved service rolls up to the business_registration deliverable.
 * Market linkage is Yes when an approved market-link service case or an
 * approved market-linkage submission exists for that applicant.
 */
final class OnboardedApplicantFlagSupport
{
    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    public static function attach(Collection $rows, string $linkColumn): Collection
    {
        if ($rows->isEmpty()) {
            return $rows;
        }

        $ids = $rows
            ->pluck('application_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $legacyToRowId = self::legacyIdsOnRows($rows);
        $registered = self::registeredIds($ids, $linkColumn, $legacyToRowId);
        $linked = self::marketLinkedIds($ids, $linkColumn, $legacyToRowId);

        return $rows->map(function (array $row) use ($registered, $linked): array {
            $id = (int) ($row['application_id'] ?? 0);
            $row['business_registration'] = (self::declaredRegistered($row) || isset($registered[$id])) ? 'Yes' : 'No';
            $row['market_linkage'] = isset($linked[$id]) ? 'Yes' : 'No';

            return $row;
        });
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function declaredRegistered(array $row): bool
    {
        $candidates = [
            $row['is_registered'] ?? null,
            $row['detail_values']['is_registered'] ?? null,
        ];

        $payload = json_decode((string) ($row['full_details_json'] ?? ''), true);
        if (is_array($payload)) {
            $candidates[] = $payload['is_registered'] ?? null;
            $details = $payload['rbi_applicant_details'] ?? null;
            if (is_array($details)) {
                $candidates[] = $details['is_registered'] ?? null;
            }
        }

        foreach ($candidates as $value) {
            if (self::isYes($value)) {
                return true;
            }
        }

        return false;
    }

    private static function isYes(mixed $value): bool
    {
        $text = mb_strtolower(trim((string) $value));

        return in_array($text, ['yes', 'y', '1', 'true'], true);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<int, int> legacy application id => row application id
     */
    private static function legacyIdsOnRows(Collection $rows): array
    {
        $map = [];
        foreach ($rows as $row) {
            $rowId = (int) ($row['application_id'] ?? 0);
            if ($rowId < 1) {
                continue;
            }
            $payload = json_decode((string) ($row['full_details_json'] ?? ''), true);
            $legacyId = is_array($payload) ? (int) ($payload['legacy_application_id'] ?? 0) : 0;
            if ($legacyId > 0) {
                $map[$legacyId] = $rowId;
            }
        }

        return $map;
    }

    /**
     * @param  list<int>  $ids
     * @param  array<int, int>  $legacyToRowId
     * @return array<int, true>
     */
    private static function registeredIds(array $ids, string $linkColumn, array $legacyToRowId): array
    {
        if (! Schema::hasTable('service_cases') || ! Schema::hasTable('services') || ! Schema::hasTable('deliverables')) {
            return [];
        }

        $found = [];
        if ($ids !== []) {
            $matched = DB::table('service_cases as sc')
                ->join('services as s', 's.id', '=', 'sc.service_id')
                ->join('deliverables as d', 'd.id', '=', 's.deliverable_id')
                ->where('d.code', 'business_registration')
                ->where('sc.status', ServiceCase::STATUS_APPROVED)
                ->whereIn('sc.'.$linkColumn, $ids)
                ->pluck('sc.'.$linkColumn);
            foreach ($matched as $id) {
                $found[(int) $id] = true;
            }
        }

        if ($linkColumn === 'cfa_submission_id' && $legacyToRowId !== []) {
            $matched = DB::table('service_cases as sc')
                ->join('services as s', 's.id', '=', 'sc.service_id')
                ->join('deliverables as d', 'd.id', '=', 's.deliverable_id')
                ->where('d.code', 'business_registration')
                ->where('sc.status', ServiceCase::STATUS_APPROVED)
                ->whereIn('sc.legacy_application_id', array_keys($legacyToRowId))
                ->pluck('sc.legacy_application_id');
            foreach ($matched as $legacyId) {
                $rowId = $legacyToRowId[(int) $legacyId] ?? 0;
                if ($rowId > 0) {
                    $found[$rowId] = true;
                }
            }
        }

        return $found;
    }

    /**
     * @param  list<int>  $ids
     * @param  array<int, int>  $legacyToRowId
     * @return array<int, true>
     */
    private static function marketLinkedIds(array $ids, string $linkColumn, array $legacyToRowId): array
    {
        $found = [];
        $serviceIds = MarketLinkageUnifiedListingSupport::marketLinkServiceIds();

        if ($serviceIds !== [] && $ids !== [] && Schema::hasTable('service_cases')) {
            $matched = DB::table('service_cases')
                ->where('status', ServiceCase::STATUS_APPROVED)
                ->whereIn('service_id', $serviceIds)
                ->whereIn($linkColumn, $ids)
                ->pluck($linkColumn);
            foreach ($matched as $id) {
                $found[(int) $id] = true;
            }
        }

        if ($linkColumn === 'cfa_submission_id' && $legacyToRowId !== [] && $serviceIds !== [] && Schema::hasTable('service_cases')) {
            $matched = DB::table('service_cases')
                ->where('status', ServiceCase::STATUS_APPROVED)
                ->whereIn('service_id', $serviceIds)
                ->whereIn('legacy_application_id', array_keys($legacyToRowId))
                ->pluck('legacy_application_id');
            foreach ($matched as $legacyId) {
                $rowId = $legacyToRowId[(int) $legacyId] ?? 0;
                if ($rowId > 0) {
                    $found[$rowId] = true;
                }
            }
        }

        if (! Schema::hasTable('market_linkage_submissions')) {
            return $found;
        }

        $submissionColumn = $linkColumn === 'legacy_application_id' ? 'legacy_application_id' : 'cfa_submission_id';
        if ($ids !== [] && Schema::hasColumn('market_linkage_submissions', $submissionColumn)) {
            $query = DB::table('market_linkage_submissions')->whereIn($submissionColumn, $ids);
            if (MarketLinkageSubmission::supportsWorkflow()) {
                $query->where('status', ServiceCase::STATUS_APPROVED);
            }
            foreach ($query->pluck($submissionColumn) as $id) {
                $found[(int) $id] = true;
            }
        }

        if ($linkColumn === 'cfa_submission_id' && $legacyToRowId !== [] && Schema::hasColumn('market_linkage_submissions', 'legacy_application_id')) {
            $query = DB::table('market_linkage_submissions')->whereIn('legacy_application_id', array_keys($legacyToRowId));
            if (MarketLinkageSubmission::supportsWorkflow()) {
                $query->where('status', ServiceCase::STATUS_APPROVED);
            }
            foreach ($query->pluck('legacy_application_id') as $legacyId) {
                $rowId = $legacyToRowId[(int) $legacyId] ?? 0;
                if ($rowId > 0) {
                    $found[$rowId] = true;
                }
            }
        }

        return $found;
    }
}
