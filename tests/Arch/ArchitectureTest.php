<?php

/**
 * Aturan batas modul (CLAUDE.md): modul lain hanya memakai Domain/Contracts dan
 * Domain/Events milik modul pemilik; tidak boleh menyentuh Infrastructure atau
 * Eloquent model modul lain.
 */
$modules = collect(glob(dirname(__DIR__, 2).'/Modules/*', GLOB_ONLYDIR))
    ->map(fn (string $path) => basename($path))
    ->values()
    ->all();

arch('modules use strict types')
    ->expect('Modules')
    ->toUseStrictTypes();

arch('modules do not leave debugging helpers behind')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();

arch('value objects are final and readonly')
    ->expect('Modules\SharedKernel\Domain\ValueObjects')
    ->toBeFinal()
    ->toBeReadonly();

arch('domain layer does not depend on infrastructure, http or eloquent')
    ->expect('Modules\*\Domain')
    ->not->toUse([
        'Modules\*\Infrastructure',
        'Modules\*\Http',
        'Illuminate\Database\Eloquent\Model',
        'Illuminate\Http\Request',
    ]);

// Lapisan Application belum ada di modul mana pun pada Fase 0; aturan aktif begitu ada.
if (glob(dirname(__DIR__, 2).'/Modules/*/Application', GLOB_ONLYDIR) !== []) {
    arch('application layer does not depend on http')
        ->expect('Modules\*\Application')
        ->not->toUse('Modules\*\Http');
}

foreach ($modules as $module) {
    foreach ($modules as $other) {
        if ($module === $other) {
            continue;
        }

        arch("module {$module} does not reach into {$other} infrastructure")
            ->expect("Modules\\{$module}")
            ->not->toUse("Modules\\{$other}\\Infrastructure");
    }
}
