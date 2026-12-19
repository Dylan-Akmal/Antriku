<?php

namespace Database\Seeders;

use App\Models\Counter;
use App\Models\CounterReservation;
use App\Models\Location;
use App\Models\LocationHour;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Data demo: 1 pemilik, 4 staf, 6 pelanggan, 3 tempat, dan riwayat antrean 4 minggu.
 * Jalankan pada database kosong: php artisan migrate:fresh --seed
 */
class DemoDataSeeder extends Seeder
{
    private const HISTORY_DAYS = 28;

    private const GUEST_NAMES = [
        'Ahmad', 'Siti', 'Budi', 'Rina', 'Yoga', 'Intan',
        'Hendra', 'Wulan', 'Dimas', 'Ayu', 'Fikri', 'Lestari',
    ];

    private const POSITIVE_COMMENTS = [
        'Pelayanan cepat dan ramah',
        'Antreannya jelas, tidak perlu menunggu lama di lokasi',
        'Notifikasinya membantu sekali',
        'Petugasnya sabar menjelaskan',
        'Tempatnya bersih dan nyaman',
        'Nomor dipanggil sesuai perkiraan',
    ];

    private const CRITICAL_COMMENTS = [
        'Agak lama menunggu di jam siang',
        'Perkiraan waktunya meleset cukup jauh',
        'Ruang tunggunya penuh saat jam ramai',
    ];

    /** @var array<int, int> */
    private array $customerIds = [];

    private CarbonImmutable $now;

    public function run(): void
    {
        if (User::where('email', 'owner@antriku.test')->exists()) {
            $this->command?->warn('Data demo sudah ada. Jalankan: php artisan migrate:fresh --seed');

            return;
        }

        mt_srand(20261219);
        $this->now = CarbonImmutable::instance(now());

        $owner = User::create([
            'name' => 'Rina Kartika',
            'email' => 'owner@antriku.test',
            'phone' => '081200000001',
            'role' => User::ROLE_OWNER,
            'password' => 'rahasia456',
        ]);

        $staff = collect([
            ['name' => 'Bima Saputra', 'email' => 'bima@antriku.test'],
            ['name' => 'Sari Lestari', 'email' => 'sari@antriku.test'],
            ['name' => 'Dewi Anggraini', 'email' => 'dewi@antriku.test'],
            ['name' => 'Raka Pradana', 'email' => 'raka@antriku.test'],
        ])->mapWithKeys(fn (array $data, int $i) => [
            $data['email'] => User::create($data + [
                'phone' => '08121000000'.($i + 1),
                'role' => User::ROLE_STAFF,
                'password' => 'rahasia123',
            ]),
        ]);

        $this->customerIds = collect([
            ['name' => 'Leeah', 'email' => 'leeah@antriku.test'],
            ['name' => 'Rizky Maulana', 'email' => 'rizky@antriku.test'],
            ['name' => 'Nadia Putri', 'email' => 'nadia@antriku.test'],
            ['name' => 'Fajar Nugraha', 'email' => 'fajar@antriku.test'],
            ['name' => 'Putri Ramadhani', 'email' => 'putri@antriku.test'],
            ['name' => 'Galih Permana', 'email' => 'galih@antriku.test'],
        ])->map(fn (array $data) => User::create($data + [
            'role' => User::ROLE_CUSTOMER,
            'password' => 'rahasia123',
        ])->id)->all();

        foreach ($this->blueprints() as $blueprint) {
            $location = Location::create($blueprint['location'] + [
                'owner_id' => $owner->id,
                'slug' => Location::uniqueSlug($blueprint['location']['name']),
            ]);

            $location->hours()->createMany($blueprint['hours']);
            $location->staff()->attach(
                $staff->only($blueprint['staff'])->pluck('id')->all(),
                ['created_at' => $this->now]
            );

            $services = collect($blueprint['services'])->values()->map(fn (array $data, int $i) => [
                'model' => Service::create([
                    'location_id' => $location->id,
                    'name' => $data['name'],
                    'prefix' => $data['prefix'],
                    'default_service_minutes' => $data['minutes'],
                    'sort_order' => $i + 1,
                ]),
                'daily' => $data['daily'],
            ]);

            $counterIdsByPrefix = [];

            foreach ($blueprint['counters'] as $name => $prefixes) {
                $counter = Counter::create(['location_id' => $location->id, 'name' => $name]);

                $counter->services()->attach($services
                    ->filter(fn (array $service) => in_array($service['model']->prefix, $prefixes, true))
                    ->map(fn (array $service) => $service['model']->id)
                    ->values()
                    ->all());

                foreach ($prefixes as $prefix) {
                    $counterIdsByPrefix[$prefix][] = $counter->id;
                }
            }

            $this->seedTickets($location->load('hours'), $services, $counterIdsByPrefix);
        }

        $this->seedReservation($staff['bima@antriku.test']);

        $this->command?->info('Data demo dibuat: '.Ticket::count().' tiket di '.Location::count().' tempat.');
    }

    private function blueprints(): array
    {
        return [
            [
                'location' => [
                    'name' => 'Klinik Sehat Bojongsoang',
                    'category' => 'clinic',
                    'address' => 'Jl. Raya Bojongsoang No. 45',
                    'city' => 'Kabupaten Bandung',
                    'unit_label' => 'Loket',
                ],
                'hours' => LocationHour::defaults(),
                'staff' => ['bima@antriku.test', 'sari@antriku.test'],
                'services' => [
                    ['name' => 'Poli Umum', 'prefix' => 'A', 'minutes' => 12, 'daily' => [22, 36]],
                    ['name' => 'Poli Gigi', 'prefix' => 'B', 'minutes' => 20, 'daily' => [6, 12]],
                    ['name' => 'Farmasi', 'prefix' => 'C', 'minutes' => 5, 'daily' => [18, 30]],
                ],
                'counters' => [
                    'Loket 1' => ['A'],
                    'Loket 2' => ['A', 'B'],
                    'Loket 3' => ['C'],
                ],
            ],
            [
                'location' => [
                    'name' => 'Barber Rapi Dayeuhkolot',
                    'category' => 'barbershop',
                    'address' => 'Jl. Raya Dayeuhkolot No. 12',
                    'city' => 'Kabupaten Bandung',
                    'unit_label' => 'Kursi',
                ],
                'hours' => collect(range(1, 7))->map(fn (int $day) => [
                    'day_of_week' => $day,
                    'open_time' => '10:00',
                    'close_time' => '20:00',
                    'is_closed' => false,
                ])->all(),
                'staff' => ['dewi@antriku.test'],
                'services' => [
                    ['name' => 'Potong Rambut', 'prefix' => 'A', 'minutes' => 25, 'daily' => [12, 22]],
                    ['name' => 'Cukur Jenggot', 'prefix' => 'B', 'minutes' => 10, 'daily' => [4, 10]],
                ],
                'counters' => [
                    'Kursi 1' => ['A', 'B'],
                    'Kursi 2' => ['A', 'B'],
                    'Kursi 3' => ['A'],
                ],
            ],
            [
                'location' => [
                    'name' => 'Layanan Akademik Fakultas Informatika',
                    'category' => 'campus',
                    'address' => 'Jl. Telekomunikasi No. 1, Sukapura',
                    'city' => 'Kabupaten Bandung',
                    'unit_label' => 'Meja',
                ],
                'hours' => collect(range(1, 7))->map(fn (int $day) => [
                    'day_of_week' => $day,
                    'open_time' => $day <= 5 ? '08:00' : null,
                    'close_time' => $day <= 5 ? '15:00' : null,
                    'is_closed' => $day > 5,
                ])->all(),
                'staff' => ['raka@antriku.test'],
                'services' => [
                    ['name' => 'Legalisir Ijazah dan Transkrip', 'prefix' => 'A', 'minutes' => 5, 'daily' => [10, 20]],
                    ['name' => 'Surat Keterangan Aktif', 'prefix' => 'B', 'minutes' => 8, 'daily' => [8, 16]],
                    ['name' => 'Konsultasi Akademik', 'prefix' => 'C', 'minutes' => 15, 'daily' => [4, 9]],
                ],
                'counters' => [
                    'Meja 1' => ['A', 'B'],
                    'Meja 2' => ['C'],
                ],
            ],
        ];
    }

    /**
     * @param  Collection<int, array{model: Service, daily: array{int, int}}>  $services
     * @param  array<string, array<int, int>>  $counterIdsByPrefix
     */
    private function seedTickets(Location $location, Collection $services, array $counterIdsByPrefix): void
    {
        $tickets = [];
        $dailyCounters = [];

        for ($offset = self::HISTORY_DAYS; $offset >= 0; $offset--) {
            $date = $this->now->startOfDay()->subDays($offset);
            $hour = $location->hours->firstWhere('day_of_week', $date->dayOfWeekIso);

            if (! $hour || $hour->is_closed || ! $hour->open_time || ! $hour->close_time) {
                continue;
            }

            $isToday = $offset === 0;
            $open = $date->setTimeFromTimeString($hour->open_time);
            $close = $date->setTimeFromTimeString($hour->close_time);
            $lastTakeOfDay = $close->subHour();
            $lastTake = $isToday ? $this->now->subMinutes(10)->min($lastTakeOfDay) : $lastTakeOfDay;

            if ($lastTake->lessThanOrEqualTo($open)) {
                continue;
            }

            $fullSpan = max(1, (int) $open->diffInMinutes($lastTakeOfDay));
            $span = (int) $open->diffInMinutes($lastTake);
            $openNow = $isToday && $location->isOpenAt($this->now);

            foreach ($services as $service) {
                $model = $service['model'];
                [$min, $max] = $service['daily'];
                $count = (int) round(mt_rand($min, $max) * $span / $fullSpan);

                // Dua angka acak dirata-rata supaya jam ramai jatuh di tengah hari.
                $slots = [];
                for ($i = 0; $i < $count; $i++) {
                    $slots[] = [(int) round(($this->random() + $this->random()) / 2 * $span), false];
                }

                // Antrean yang masih menunggu hari ini, supaya layar display tidak kosong.
                if ($openNow) {
                    foreach (range(1, mt_rand(3, 6)) as $ignored) {
                        $slots[] = [max(0, $span - mt_rand(0, 15)), true];
                    }
                }

                usort($slots, fn (array $a, array $b) => $a[0] <=> $b[0]);

                foreach ($slots as $index => [$minute, $forceWaiting]) {
                    $tickets[] = $this->ticketRow(
                        $location,
                        $model,
                        $date,
                        $index + 1,
                        $open->addMinutes($minute)->addSeconds(mt_rand(0, 59)),
                        $counterIdsByPrefix[$model->prefix],
                        $isToday,
                        $forceWaiting,
                    );
                }

                if ($slots) {
                    $dailyCounters[] = [
                        'service_id' => $model->id,
                        'queue_date' => $date->toDateString(),
                        'last_number' => count($slots),
                        'regular_streak' => 0,
                        'created_at' => $this->now->toDateTimeString(),
                        'updated_at' => $this->now->toDateTimeString(),
                    ];
                }
            }
        }

        foreach (array_chunk($tickets, 500) as $chunk) {
            DB::table('tickets')->insert($chunk);
        }

        if ($dailyCounters) {
            DB::table('service_daily_counters')->insert($dailyCounters);
        }
    }

    private function ticketRow(
        Location $location,
        Service $service,
        CarbonImmutable $date,
        int $number,
        CarbonImmutable $takenAt,
        array $counterIds,
        bool $isToday,
        bool $forceWaiting,
    ): array {
        $roll = mt_rand(1, 100);
        $status = match (true) {
            $roll <= 84 => Ticket::STATUS_DONE,
            $roll <= 91 => Ticket::STATUS_NO_SHOW,
            $roll <= 97 => Ticket::STATUS_CANCELLED,
            default => $isToday ? Ticket::STATUS_CANCELLED : Ticket::STATUS_EXPIRED,
        };

        $calledAt = $takenAt->addMinutes(mt_rand(3, 35))->addSeconds(mt_rand(0, 59));
        $startedAt = $calledAt->addMinutes(mt_rand(1, 3));
        $finishedAt = $startedAt->addSeconds(
            (int) round($service->default_service_minutes * 60 * (0.6 + $this->random() * 0.8))
        );
        $lastCalledAt = $status === Ticket::STATUS_NO_SHOW ? $calledAt->addMinutes(4) : $calledAt;

        $notFinishedYet = $isToday
            && in_array($status, [Ticket::STATUS_DONE, Ticket::STATUS_NO_SHOW], true)
            && $finishedAt->max($lastCalledAt)->greaterThan($this->now);

        if ($forceWaiting || $notFinishedYet) {
            $status = Ticket::STATUS_WAITING;
        }

        $called = in_array($status, [Ticket::STATUS_DONE, Ticket::STATUS_NO_SHOW], true);
        $done = $status === Ticket::STATUS_DONE;
        $noShow = $status === Ticket::STATUS_NO_SHOW;

        // Tiket yang masih menunggu selalu milik tamu, supaya akun pelanggan demo
        // tetap bisa mengambil nomor baru (aturan satu tiket aktif per tempat).
        $isCustomer = $status !== Ticket::STATUS_WAITING && mt_rand(1, 100) <= 35;
        $source = $isCustomer
            ? Ticket::SOURCE_APP
            : (mt_rand(0, 1) ? Ticket::SOURCE_WEB : Ticket::SOURCE_WALK_IN);
        $isPriority = mt_rand(1, 100) <= 7;
        $rated = $done && ! $isToday && $source !== Ticket::SOURCE_WALK_IN && mt_rand(1, 100) <= 40;
        $updatedAt = $done ? $finishedAt : ($called ? $lastCalledAt : $takenAt);
        $rating = $rated ? [5, 5, 5, 5, 4, 4, 4, 3, 2][mt_rand(0, 8)] : null;
        $comments = $rating >= 4 ? self::POSITIVE_COMMENTS : self::CRITICAL_COMMENTS;

        return [
            'location_id' => $location->id,
            'service_id' => $service->id,
            'queue_date' => $date->toDateString(),
            'number' => $number,
            'code' => $service->prefix.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
            'public_token' => Str::random(32),
            'source' => $source,
            'user_id' => $isCustomer ? $this->customerIds[array_rand($this->customerIds)] : null,
            'guest_id' => $source === Ticket::SOURCE_WEB ? (string) Str::uuid() : null,
            'guest_name' => $isCustomer ? null : self::GUEST_NAMES[array_rand(self::GUEST_NAMES)],
            'guest_phone' => null,
            'is_priority' => $isPriority,
            'priority_reason' => $isPriority
                ? Ticket::PRIORITY_REASONS[array_rand(Ticket::PRIORITY_REASONS)]
                : null,
            'status' => $status,
            'counter_id' => $called ? $counterIds[array_rand($counterIds)] : null,
            'call_count' => $done ? 1 : ($noShow ? $service->max_recalls : 0),
            'taken_at' => $takenAt->toDateTimeString(),
            'first_called_at' => $called ? $calledAt->toDateTimeString() : null,
            'last_called_at' => $called ? $lastCalledAt->toDateTimeString() : null,
            'serving_started_at' => $done ? $startedAt->toDateTimeString() : null,
            'finished_at' => $done ? $finishedAt->toDateTimeString() : null,
            'near_notified_at' => null,
            'rating' => $rating,
            'rating_comment' => $rated && mt_rand(0, 1) ? $comments[array_rand($comments)] : null,
            'rated_at' => $rated ? $finishedAt->addMinutes(mt_rand(5, 240))->toDateTimeString() : null,
            'created_at' => $takenAt->toDateTimeString(),
            'updated_at' => $updatedAt->toDateTimeString(),
        ];
    }

    private function seedReservation(User $staff): void
    {
        $klinik = Location::with(['hours', 'counters'])
            ->where('slug', 'klinik-sehat-bojongsoang')
            ->firstOrFail();

        $day = collect(range(1, 7))
            ->map(fn (int $i) => $this->now->startOfDay()->addDays($i))
            ->first(fn (CarbonImmutable $date) => ! ($klinik->hours
                ->firstWhere('day_of_week', $date->dayOfWeekIso)?->is_closed ?? true));

        CounterReservation::create([
            'counter_id' => $klinik->counters->firstWhere('name', 'Loket 2')->id,
            'created_by' => $staff->id,
            'reserved_date' => $day->toDateString(),
            'start_time' => '10:00',
            'end_time' => '10:30',
            'customer_name' => 'Ibu Ratna',
            'customer_phone' => '081398765432',
            'notes' => 'Kontrol pasang behel',
            'status' => CounterReservation::STATUS_BOOKED,
        ]);
    }

    private function random(): float
    {
        return mt_rand() / mt_getrandmax();
    }
}