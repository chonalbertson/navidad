<?php

namespace App\Console\Commands;

use App\Models\FamilyMember;
use App\Models\WishlistItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ClearMemberDirectoryFieldsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:clear-member-fields
                            {--force : Ejecutar sin confirmación interactiva}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Limpia celular, fecha de nacimiento, DNI, bio y lista de deseos de todos los integrantes.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('¿Está seguro de limpiar celular, fecha de nacimiento, DNI y lista de deseos de todos los integrantes?')) {
            $this->warn('Operación cancelada.');

            return self::INVALID;
        }

        $stats = DB::transaction(function (): array {
            $payload = [
                'phone' => null,
                'birth_date' => null,
                'bio' => null,
            ];

            if (Schema::hasColumn('family_members', 'dni')) {
                $payload['dni'] = null;
            }

            $updatedMembers = FamilyMember::withTrashed()->update($payload);
            $deletedWishlistItems = WishlistItem::query()->delete();

            return [
                'members' => $updatedMembers,
                'wishlist_items' => $deletedWishlistItems,
            ];
        });

        $this->info("Campos limpiados en {$stats['members']} integrante(s) y {$stats['wishlist_items']} deseo(s) eliminado(s).");

        return self::SUCCESS;
    }
}
