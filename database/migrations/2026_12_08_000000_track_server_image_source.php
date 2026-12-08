<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('servers', function (Blueprint $table) {
            $table->boolean('image_is_custom')->default(true);
        });

        // Older unmatched images have no reliable provenance, so retain their restriction.
        DB::table('servers')->join('eggs', 'eggs.id', '=', 'servers.egg_id')
            ->select('servers.id', 'servers.image', 'eggs.docker_images')
            ->chunkById(500, function ($servers) {
                $ids = $servers->filter(fn ($server) => in_array(
                    $server->image,
                    array_values(json_decode($server->docker_images, true) ?? []),
                    true,
                ))->pluck('id');

                DB::table('servers')->whereIn('id', $ids)->update(['image_is_custom' => false]);
            }, 'servers.id', 'id');
    }

    public function down(): void
    {
        Schema::table('servers', function (Blueprint $table) {
            $table->dropColumn('image_is_custom');
        });
    }
};
