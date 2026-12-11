<?php

declare(strict_types=1);

namespace Modules\Audit\Infrastructure\Recording;

use Modules\Audit\Domain\Contracts\AuditTrail;

/**
 * Penampung perubahan selama satu request (scoped). RecordAdminActivity mengosongkannya di awal
 * request admin dan mengambil isinya di akhir.
 *
 * @phpstan-type Change array{subject_type: string, subject_id: string, label: string|null, fields: array<string, array{from: mixed, to: mixed}>}
 */
final class RequestAuditTrail implements AuditTrail
{
    /** Batas agar aksi massal tidak membuat satu catatan raksasa. */
    private const MAX_CHANGES = 200;

    /** @var list<Change> */
    private array $changes = [];

    public function change(string $subjectType, int|string $subjectId, ?string $label, array $fields): void
    {
        $changed = [];
        foreach ($fields as $field => [$from, $to]) {
            if ($from !== $to) {
                $changed[$field] = ['from' => $from, 'to' => $to];
            }
        }
        if ($changed === [] || count($this->changes) >= self::MAX_CHANGES) {
            return;
        }

        $this->changes[] = [
            'subject_type' => $subjectType,
            'subject_id' => (string) $subjectId,
            'label' => $label,
            'fields' => $changed,
        ];
    }

    /** @return list<Change> perubahan yang tercatat, lalu penampung dikosongkan */
    public function pull(): array
    {
        $changes = $this->changes;
        $this->changes = [];

        return $changes;
    }
}
