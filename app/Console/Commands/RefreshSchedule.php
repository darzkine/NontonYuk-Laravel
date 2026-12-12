<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\AdminController;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the demo schedule aligned with "today" in Asia/Jakarta.
 * Reuses AdminController::findOverlap() so cross-midnight checks stay in one place.
 */
class RefreshSchedule extends Command
{
    protected $signature = 'nontonyuk:schedule {--days=3 : How many days ahead to guarantee}';
    protected $description = 'Adds today/tomorrow showtimes and removes past ones without bookings.';

    private const TEMPLATE = [
        ['Agak Laen 2: Misi Medan', 'CP-Studio 1', 0, '14:30', 45000],
        ['Agak Laen 2: Misi Medan', 'CP-Studio 1', 0, '19:15', 50000],
        ['Dune: Part Two', 'CP-Premiere 1', 0, '16:00', 100000],
        ['Dune: Part Two', 'CP-Premiere 1', 0, '20:00', 100000],
        ['Avengers: Secret Wars', 'CGV-Regular 1', 0, '13:00', 40000],
        ['Avengers: Secret Wars', 'CGV-Regular 1', 0, '18:45', 40000],
        ['Pengabdi Setan 3: Komuni', 'SUN-MacroXE', 0, '16:30', 50000],
        ['Pengabdi Setan 3: Komuni', 'SUN-MacroXE', 0, '21:00', 55000],
        ['Agak Laen 2: Misi Medan', 'CGV-Regular 1', 1, '15:00', 40000],
        ['Avengers: Secret Wars', 'CGV-Regular 1', 1, '18:45', 40000],
        ['Avengers: Secret Wars', 'CP-Studio 1', 1, '14:00', 45000],
        ['Agak Laen 2: Misi Medan', 'CP-Studio 1', 1, '19:15', 50000],
        ['Pengabdi Setan 3: Komuni', 'SUN-MacroXE', 1, '20:00', 55000],
        ['Dune: Part Two', 'CP-Premiere 1', 1, '16:00', 100000],
        ['Dune: Part Two', 'CP-Premiere 1', 2, '18:00', 100000],
        ['Agak Laen 2: Misi Medan', 'SUN-MacroXE', 2, '19:00', 55000],
        ['Pengabdi Setan 3: Komuni', 'CGV-Regular 1', 2, '20:30', 40000],
    ];

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $today = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $admin = new AdminController();

        $removed = DB::delete(
            'DELETE FROM public.showtimes sh
             WHERE sh.show_date < ?
               AND NOT EXISTS (SELECT 1 FROM public.bookings b WHERE b.showtime_id = sh.showtime_id)',
            [$today->format('Y-m-d')]
        );

        $this->warn('Jadwal lampau tanpa transaksi dihapus: '.$removed);

        $movies = DB::table('movies')->select('id', 'title', 'duration_minutes')->get()->keyBy('title');
        $studios = DB::table('studios')->pluck('studio_id', 'studio_name')->map(fn ($v) => (int) $v)->all();
        $created = 0;

        foreach (self::TEMPLATE as [$movieTitle, $studioName, $offset, $time, $price]) {
            if ($offset >= $days || ! isset($movies[$movieTitle], $studios[$studioName])) {
                continue;
            }

            $movie = $movies[$movieTitle];
            $studioId = $studios[$studioName];
            $date = $today->modify('+'.$offset.' day')->format('Y-m-d');

            $exists = DB::table('showtimes')
                ->where('studio_id', $studioId)
                ->where('show_date', $date)
                ->where('start_time', $time.':00')
                ->exists();

            if ($exists) {
                continue;
            }

            if ($admin->findOverlap($studioId, $date, $time.':00', (int) $movie->duration_minutes) !== null) {
                $this->line("  dilewati (bentrok): {$movieTitle} {$date} {$time}");
                continue;
            }

            DB::table('showtimes')->insert([
                'movie_id' => (int) $movie->id,
                'studio_id' => $studioId,
                'show_date' => $date,
                'start_time' => $time.':00',
                'ticket_price' => $price,
            ]);

            $created++;
        }

        $this->info('Jadwal baru ditambahkan: '.$created);
        $range = DB::selectOne('SELECT min(show_date) AS first_date, max(show_date) AS last_date, count(*) AS total FROM public.showtimes');
        $this->line("Rentang jadwal sekarang: {$range->first_date} -> {$range->last_date} ({$range->total} jadwal)");

        return self::SUCCESS;
    }
}
