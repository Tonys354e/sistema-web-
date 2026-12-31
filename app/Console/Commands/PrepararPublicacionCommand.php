<?php

namespace App\Console\Commands;

use App\Models\Usuario;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Carga los datos ficticios una sola vez; en los reinicios siguientes no toca nada. */
class PrepararPublicacionCommand extends Command
{
    protected $signature = 'publicacion:preparar';

    protected $description = 'Carga los datos ficticios de la publicación de prueba si la base está vacía';

    public function handle(): int
    {
        if (! app()->environment('demo', 'testing')) {
            $this->error('Solo para la publicación de prueba.');

            return self::FAILURE;
        }

        if (Usuario::query()->exists()) {
            $this->info('La base ya tiene datos: no se modifica.');

            return self::SUCCESS;
        }

        DB::transaction(fn () => $this->laravel->make(DemoSeeder::class)->setContainer($this->laravel)->setCommand($this)->run());
        $this->info('Datos ficticios cargados.');

        return self::SUCCESS;
    }
}
