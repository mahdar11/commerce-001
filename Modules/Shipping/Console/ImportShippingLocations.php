<?php

declare(strict_types=1);

namespace Modules\Shipping\Console;

use Illuminate\Console\Command;
use Modules\Shipping\Infrastructure\Models\ShippingLocation;
use SplFileObject;

/**
 * Impor kecamatan + kode tujuan JNE dari CSV (FSD §6). Baris yang sudah ada (provinsi, kota,
 * kecamatan sama) diperbarui, jadi aman dijalankan ulang saat JNE mengirim data baru.
 */
final class ImportShippingLocations extends Command
{
    protected $signature = 'shipping:import-locations {file : CSV dengan header province,city,district,postal_code,jne_destination_code[,jne_origin_code]}';

    protected $description = 'Impor daftar kecamatan dan kode tujuan JNE dari CSV';

    private const HEADER = ['province', 'city', 'district', 'postal_code', 'jne_destination_code'];

    public function handle(): int
    {
        $path = (string) $this->argument('file');

        if (! is_file($path) || ! is_readable($path)) {
            $this->error("File {$path} tidak ditemukan.");

            return self::FAILURE;
        }

        $file = new SplFileObject($path);
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD);

        $header = null;
        $rows = [];
        $skipped = 0;

        foreach ($file as $index => $cells) {
            if (! is_array($cells) || $cells === [null]) {
                continue;
            }
            $cells = array_values(array_map(fn (mixed $cell) => trim((string) $cell), $cells));

            if ($header === null) {
                $header = array_map(fn (string $cell) => strtolower(ltrim($cell, "\u{FEFF}")), $cells);
                if (array_slice($header, 0, 5) !== self::HEADER) {
                    $this->error('Header harus: '.implode(',', self::HEADER).'[,jne_origin_code]');

                    return self::FAILURE;
                }

                continue;
            }

            $line = (int) $index + 1;
            $row = $this->parse($cells, in_array('jne_origin_code', $header, true));

            if (is_string($row)) {
                $this->warn("Baris {$line} dilewati: {$row}");
                $skipped++;

                continue;
            }

            // Kunci unik yang sama di satu file: baris terakhir yang dipakai.
            $rows[$row['province']."\0".$row['city']."\0".$row['district']] = $row;
        }

        $now = now();
        foreach (array_chunk(array_values($rows), 500) as $chunk) {
            ShippingLocation::query()->upsert(
                array_map(fn (array $row) => [...$row, 'created_at' => $now, 'updated_at' => $now], $chunk),
                ['province', 'city', 'district'],
                ['postal_code', 'jne_origin_code', 'jne_destination_code', 'updated_at'],
            );
        }

        $this->info(count($rows)." lokasi diimpor, {$skipped} baris dilewati.");

        return self::SUCCESS;
    }

    /**
     * Baris valid, atau alasan baris ditolak.
     *
     * @param  list<string>  $cells
     * @return array{province: string, city: string, district: string, postal_code: string|null, jne_origin_code: string|null, jne_destination_code: string}|string
     */
    private function parse(array $cells, bool $hasOrigin): array|string
    {
        [$province, $city, $district, $postal, $destination] = array_pad($cells, 5, '');
        $origin = $hasOrigin ? strtoupper($cells[5] ?? '') : '';
        $destination = strtoupper($destination);

        return match (true) {
            $province === '' || $city === '' || $district === '' => 'provinsi, kota, dan kecamatan wajib diisi.',
            mb_strlen($province) > 64 || mb_strlen($city) > 64 || mb_strlen($district) > 64 => 'nama lebih dari 64 karakter.',
            $postal !== '' && preg_match('/^\d{5}$/', $postal) !== 1 => "kode pos {$postal} harus 5 angka.",
            preg_match('/^[A-Z0-9]{3,16}$/', $destination) !== 1 => "kode tujuan JNE {$destination} tidak valid.",
            $origin !== '' && preg_match('/^[A-Z0-9]{3,16}$/', $origin) !== 1 => "kode asal JNE {$origin} tidak valid.",
            default => [
                'province' => $province,
                'city' => $city,
                'district' => $district,
                'postal_code' => $postal === '' ? null : $postal,
                'jne_origin_code' => $origin === '' ? null : $origin,
                'jne_destination_code' => $destination,
            ],
        };
    }
}
