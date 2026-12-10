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

// Batas modul: modul lain hanya boleh memakai Domain/Contracts dan Domain/Events milik
// pemilik. Hal internal (Infrastructure, Http, Database, Application, Providers, dan
// bagian Domain selain Contracts/Events) dilarang. SharedKernel adalah kernel bersama
// sehingga boleh dipakai semua modul.
$publicDomainFolders = ['Contracts', 'Events'];
$internalFolders = ['Application', 'Console', 'Database', 'Http', 'Infrastructure', 'Providers'];

/**
 * @return list<string> namespace internal milik $module yang tidak boleh dipakai modul lain
 */
$forbiddenNamespacesOf = function (string $module) use ($publicDomainFolders, $internalFolders): array {
    $root = dirname(__DIR__, 2).'/Modules/'.$module;
    $forbidden = array_map(
        fn (string $folder) => "Modules\\{$module}\\{$folder}",
        array_filter($internalFolders, fn (string $folder) => is_dir("{$root}/{$folder}")),
    );

    foreach (glob("{$root}/Domain/*", GLOB_ONLYDIR) ?: [] as $folder) {
        $name = basename($folder);
        if (! in_array($name, $publicDomainFolders, true)) {
            $forbidden[] = "Modules\\{$module}\\Domain\\{$name}";
        }
    }

    foreach (glob("{$root}/Domain/*.php") ?: [] as $file) {
        $forbidden[] = "Modules\\{$module}\\Domain\\".basename($file, '.php');
    }

    return array_values($forbidden);
};

foreach ($modules as $owner) {
    if ($owner === 'SharedKernel') {
        continue;
    }

    $forbidden = $forbiddenNamespacesOf($owner);

    foreach ($modules as $importer) {
        if ($importer === $owner || $forbidden === []) {
            continue;
        }

        arch("module {$importer} only uses public parts of {$owner}")
            ->expect("Modules\\{$importer}")
            ->not->toUse($forbidden);
    }
}

// Skill clean-code: controller tipis, tanpa query langsung lewat facade DB.
arch('controllers stay thin')
    ->expect('Modules\*\Http\Controllers')
    ->not->toUse('Illuminate\Support\Facades\DB');
