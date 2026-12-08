<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('schedules')->select('id')->chunkById(500, function (Collection $schedules) {
            $firstTaskIds = DB::table('tasks')
                ->whereIn('schedule_id', $schedules->pluck('id'))
                ->orderBy('sequence_id')->orderBy('id')->get(['id', 'schedule_id'])
                ->unique('schedule_id')->pluck('id');

            DB::table('tasks')->whereIn('id', $firstTaskIds)->update(['time_offset' => 0]);
        });
    }

    public function down(): void {}
};
