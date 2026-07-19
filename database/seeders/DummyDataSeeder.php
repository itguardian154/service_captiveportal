<?php

namespace Database\Seeders;

use App\Models\BandwidthLog;
use App\Models\SessionLog;
use App\Models\Ticket;
use App\Models\Visitor;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        $today = Carbon::today();

        // ── 1. Visitors ───────────────────────────────────────────────────────
        $names = [
            'Budi Santoso','Siti Rahayu','Ahmad Fauzi','Dewi Lestari',
            'Rizky Pratama','Nur Aisyah','Hendra Wijaya','Rina Marlina',
            'Agus Setiawan','Maya Putri','Doni Kusuma','Lina Susanti',
            'Fajar Nugroho','Indah Permata','Yoga Pratama','Sri Wahyuni',
        ];
        $devices  = ['Android','iPhone','Laptop','Tablet','Android','iPhone'];
        $statuses = ['Online','Online','Online','Idle','Offline'];

        $visitors = [];
        foreach ($names as $i => $name) {
            $connectedAt = $today->copy()->addHours(rand(7, 20))->addMinutes(rand(0, 59));
            $status      = $statuses[$i % count($statuses)];
            $discAt      = $status === 'Offline'
                ? $connectedAt->copy()->addMinutes(rand(5, 200))
                : null;

            $visitors[] = Visitor::create([
                'name'             => $name,
                'device'           => $devices[$i % count($devices)],
                'ip_address'       => '192.168.' . rand(1, 3) . '.' . rand(2, 254),
                'mac_address'      => strtoupper(implode(':', str_split(substr(md5($name), 0, 12), 2))),
                'status'           => $status,
                'connected_at'     => $connectedAt,
                'disconnected_at'  => $discAt,
            ]);
        }

        $this->command->info(count($visitors) . ' visitors seeded.');

        // ── 2. Tickets ────────────────────────────────────────────────────────
        foreach ($visitors as $i => $visitor) {
            $status = ($i % 10 === 0) ? 'bypass' : 'valid';
            Ticket::create([
                'visitor_id'        => $visitor->id,
                'code'              => strtoupper(Str::random(8)),
                'validation_method' => $status === 'bypass' ? 'Admin' : 'OTP',
                'status'            => $status,
                'used_at'           => $visitor->connected_at,
                'expires_at'        => $visitor->connected_at?->copy()->addHours(8),
            ]);
        }

        $this->command->info('Tickets seeded.');

        // ── 3. Bandwidth Logs — 24 jam ────────────────────────────────────────
        $usersByHour = [
            0=>120,  1=>95,   2=>80,   3=>60,   4=>55,   5=>70,
            6=>210,  7=>450,  8=>680,  9=>1050, 10=>1420,11=>1700,
            12=>1850,13=>2000,14=>2100,15=>2050,16=>1980,17=>1800,
            18=>1650,19=>1300,20=>980, 21=>650, 22=>430, 23=>250,
        ];

        foreach ($usersByHour as $hour => $users) {
            BandwidthLog::create([
                'log_date'       => $today->toDateString(),
                'log_hour'       => $hour,
                'download_bytes' => $users * rand(280000, 350000),
                'upload_bytes'   => $users * rand(120000, 160000),
                'active_users'   => $users,
            ]);
        }

        $this->command->info('Bandwidth logs seeded (24 jam).');

        // ── 4. Session Logs ───────────────────────────────────────────────────
        foreach ($visitors as $i => $visitor) {
            $start  = $visitor->connected_at ?? $today->copy()->addHours(rand(8, 18));
            $durSec = rand(120, 12600);
            $end    = $visitor->status === 'Offline'
                ? $start->copy()->addSeconds($durSec)
                : null;

            SessionLog::create([
                'visitor_id'       => $visitor->id,
                'started_at'       => $start,
                'ended_at'         => $end,
                'duration_seconds' => $end ? $durSec : null,
                'is_bounce'        => $durSec < 180,
                'is_repeat'        => $i % 3 === 0,
            ]);
        }

        $this->command->info('Session logs seeded.');
    }
}