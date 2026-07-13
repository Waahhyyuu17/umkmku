<?php

namespace App\Console\Commands;

use App\Models\DiningTable;
use Illuminate\Console\Command;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Menghasilkan file QR (SVG) untuk tiap meja, siap dicetak & ditempel.
 * Jalankan:  php artisan qr:tables
 * Hasil ada di: storage/app/qrcodes/meja-1.svg dst.
 *
 * Butuh paket: composer require simplesoftwareio/simple-qrcode
 */
class GenerateTableQrCodes extends Command
{
    protected $signature = 'qr:tables';
    protected $description = 'Membuat QR code untuk setiap meja';

    public function handle(): int
    {
        $dir = storage_path('app/qrcodes');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $tables = DiningTable::where('is_active', true)->orderBy('number')->get();

        if ($tables->isEmpty()) {
            $this->warn('Belum ada meja. Jalankan "php artisan db:seed" dulu.');
            return self::FAILURE;
        }

        foreach ($tables as $table) {
            $url = route('menu.show', $table->token);
            $svg = QrCode::format('svg')->size(400)->margin(1)->generate($url);
            $path = "{$dir}/meja-{$table->number}.svg";
            file_put_contents($path, $svg);
            $this->line("Meja {$table->number}  ->  {$url}");
        }

        $this->info("Selesai. {$tables->count()} QR tersimpan di storage/app/qrcodes/");
        return self::SUCCESS;
    }
}
