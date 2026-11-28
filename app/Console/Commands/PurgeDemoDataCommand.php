<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Family;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PurgeDemoDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:purge-demo-data
                            {--slug=familia-valentin-sulca : Slug de la familia de demostración a eliminar}
                            {--keep-admin : Conservar el usuario administrador inicial pero desvincularlo de la familia demo}
                            {--force : Ejecutar sin confirmación interactiva}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Elimina limpiamente los datos de demostración de la Familia Valentín Sulca antes de pasar a producción.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $slug = (string) $this->option('slug');
        $keepAdmin = (bool) $this->option('keep-admin');
        $force = (bool) $this->option('force');

        /** @var Family|null $family */
        $family = Family::withTrashed()->where('slug', $slug)->first();

        if ($family === null) {
            $this->info("No se encontró ninguna familia de demostración con el slug [{$slug}].");

            return self::SUCCESS;
        }

        if (! $force && ! $this->confirm("¿Está seguro de eliminar permanentemente la familia de demostración [{$family->name}] y todos sus eventos, sorteos y códigos?")) {
            $this->warn('Operación cancelada.');

            return self::INVALID;
        }

        DB::transaction(function () use ($family, $keepAdmin): void {
            $familyId = $family->id;

            // Desvincular usuarios que tengan esta familia como activa
            User::query()
                ->where('current_family_id', $familyId)
                ->update(['current_family_id' => null]);

            // Limpiar registros de auditoría asociados a la familia demo
            AuditLog::query()->where('family_id', $familyId)->delete();

            // Eliminar archivos privados del disco local de la familia demo
            $privateDir = "families/{$familyId}";
            if (Storage::disk('local')->exists($privateDir)) {
                Storage::disk('local')->deleteDirectory($privateDir);
            }

            // Eliminar permanentemente la familia (las claves foráneas en cascada eliminan integrantes, relaciones, eventos, sorteos y deseos)
            $family->forceDelete();

            if (! $keepAdmin) {
                User::query()
                    ->where('email', 'admin@valentinsulca.pe')
                    ->whereDoesntHave('families')
                    ->delete();
            }
        });

        $this->info("Los datos de demostración de [{$family->name}] han sido eliminados exitosamente.");

        return self::SUCCESS;
    }
}
