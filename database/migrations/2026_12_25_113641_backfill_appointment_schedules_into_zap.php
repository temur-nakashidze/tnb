<?php

use App\Actions\Appointments\SyncAppointmentSchedule;
use App\Models\Appointment;
use App\Support\LocalTime;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Appointment::withTrashed()
            ->orderBy('id')
            ->chunkById(100, function ($appointments): void {
                foreach ($appointments as $appointment) {
                    DB::table('appointments')
                        ->where('id', $appointment->getKey())
                        ->update([
                            'starts_at' => LocalTime::toUtc($appointment->getRawOriginal('starts_at'))->format('Y-m-d H:i:s'),
                            'ends_at' => LocalTime::toUtc($appointment->getRawOriginal('ends_at'))->format('Y-m-d H:i:s'),
                        ]);

                    if ($appointment->status === 'scheduled' && ! $appointment->trashed()) {
                        app(SyncAppointmentSchedule::class)->handle($appointment->refresh());
                    }
                }
            });
    }

    public function down(): void
    {
        DB::table('schedules')
            ->where('schedulable_type', Appointment::class)
            ->delete();

        Appointment::withTrashed()
            ->orderBy('id')
            ->chunkById(100, function ($appointments): void {
                foreach ($appointments as $appointment) {
                    DB::table('appointments')
                        ->where('id', $appointment->getKey())
                        ->update([
                            'starts_at' => LocalTime::toLocal($appointment->getRawOriginal('starts_at'))->format('Y-m-d H:i:s'),
                            'ends_at' => LocalTime::toLocal($appointment->getRawOriginal('ends_at'))->format('Y-m-d H:i:s'),
                        ]);
                }
            });
    }
};
