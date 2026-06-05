<?php

namespace App\Console\Commands;

use App\Models\RefHoliday;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class GetApiHoliday extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'holidays:record';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Get holidays in this year';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        // $response = Http::withHeaders([
        //     // 'X-RapidAPI-Key' => '66c428d005msh24583a2a77cb879p150586jsnff6036225306',
        //     'X-RapidAPI-Key' => '15ae60f58amshd42f4fca5ba3aa3p1f42c7jsn5a2d7cd998e8',
        //     'X-RapidAPI-Host' => 'indonesian-public-holiday.p.rapidapi.com'
        // ])->get('https://indonesian-public-holiday.p.rapidapi.com/', [
        //     'year' => Carbon::now()->year
        // ]);

        $holidays = [
            [
                "date" => "2022-01-01",
                "event" => "New Year's Day "
            ],
            [
                "date" => "2022-02-01",
                "event" => "Chinese New Year "
            ],
            [
                "date" => "2022-02-28",
                "event" => "Isra Mi'raj "
            ],
            [
                "date" => "2022-03-03",
                "event" => "Bali Hindu New Year "
            ],
            [
                "date" => "2022-04-15",
                "event" => "Good Friday "
            ],
            [
                "date" => "2022-04-29",
                "event" => "Lebaran Holiday "
            ],
            [
                "date" => "2022-05-01",
                "event" => "Labour Day "
            ],
            [
                "date" => "2022-05-02",
                "event" => "Hari Raya Idul Fitri "
            ],
            [
                "date" => "2022-05-03",
                "event" => "Lebaran Holiday "
            ],
            [
                "date" => "2022-05-04",
                "event" => "Lebaran Holiday "
            ],
            [
                "date" => "2022-05-16",
                "event" => "Waisak Day "
            ],
            [
                "date" => "2022-05-26",
                "event" => "Ascension Day of Jesus Christ "
            ],
            [
                "date" => "2022-06-01",
                "event" => "Pancasila Day "
            ],
            [
                "date" => "2022-07-10",
                "event" => "Idul Adha "
            ],
            [
                "date" => "2022-07-30",
                "event" => "Islamic New Year "
            ],
            [
                "date" => "2022-08-17",
                "event" => "Independence Day "
            ],
            [
                "date" => "2022-10-08",
                "event" => "Prophet Muhammad's Birthday "
            ],
            [
                "date" => "2022-12-25",
                "event" => "Christmas Day "
            ]
        ];

        $year = Carbon::now()->year;

        $holidays = collect($holidays)->map(function ($item, $key) use ($year) {
            RefHoliday::updateOrCreate(
                ['year' => $year, 'date' => $item['date']],
                ['date' => $item['date'], 'event' => $item['event']]
            );
            $item['year'] = $year;
            return $item;
        });

        // RefHoliday::create


        dd($holidays);
    }
}
