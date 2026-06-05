<?php

namespace App\Imports;

use App\Models\Branch;
use App\Models\Employee as ModelsEmployee;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Validators\Failure;

class ImportEmployee implements ToCollection, SkipsOnError, SkipsEmptyRows, WithValidation, SkipsOnFailure, WithStartRow
{

    public function prepareForValidation(array $data, $index)
    {
        // dd($data);
        $data['1'] = trim($data['1']);
        $data['2'] = trim($data['2']);
        $data['3'] = trim($data['3']);
        $data['4'] = trim($data['4']);
        $data['5'] = trim($data['5']);
        $data['6'] = trim($data['6']);
        $data['7'] = trim($data['7']);
        $data['8'] = trim($data['8']);
        $data['9'] = trim($data['9']);
        $data['10'] = trim($data['10']);
        $data['11'] = trim($data['11']);
        $data['12'] = trim($data['12']);

        return $data;
    }

    public function collection(Collection $rows)
    {
        // dd($rows);
        // $count = 0;
        foreach ($rows as $row) {
            // if ($count > 0) {
                $row_branch_name = trim($row[1]);
                $branch = Branch::where('branch_name', 'LIKE', "%$row_branch_name%")->first('id');
                $branch_id = ($branch) ? $branch->id : 1;
                ModelsEmployee::updateOrCreate(['nik' => trim($row[5])], [
                    'id_branch' => (int) $branch_id,
                    'firstname' => strtoupper(trim($row[2])),
                    'lastname' => strtoupper(trim($row[3])),
                    'gender' => strtolower(
                        trim($row[4])
                    ),
                    'nik' => trim($row[5]),
                    'address' => strtoupper(trim($row[6])) ?: null,
                    'address_two' => strtoupper(trim($row[7])) ?: null,
                    'email' => strtolower(trim($row[8])) ?: "",
                    'email2' => strtolower(trim($row[9])) ?: "",
                    'mobile' => trim($row[10]),
                    'phone' => trim($row[11]),
                    'phone_two' => trim($row[12]),
                    'hired_at' => $this->formatDate($row[13]),
                    'terminated_at' => ($row[14]) ? $this->formatDate($row[14]) : $row[14],
                ]);
            // }
            // $count++;
        }
    }

    private function formatDate($date)
    {

        // return date('Y-m-d', strtotime($date));
        try {
            return \Carbon\Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($date));
        } catch (\ErrorException $e) {
            return date('Y-m-d', strtotime($date));
        }
    }

    /**
     * @param \Throwable $e
     */
    public function onError(\Throwable $e)
    {
        dd($e);
    }

    public function rules(): array
    {
        return [
            '1' => 'required',
            '2' => 'required|max:100',
            '3' => 'nullable|max:100',
            '4' => 'required',
            '5' => 'required|max:10',
            '6' => 'nullable|max:180',
            '7' => 'nullable|max:180',
            '8' => 'required|email|max:50',
            '9' => 'nullable|email|max:50',
            '10'    => 'nullable|max:25',
            '11'    => 'nullable|max:25',
            '12'    => 'nullable|max:25',
            '13'    => 'nullable',
            '14'    => 'nullable',
        ];
        // return [
        //     '8' => [
        //         'required',
        //         'email',
        //     ],
        //     '9' => [
        //         'email'
        //     ]
        // ];
    }

    public function startRow(): int
    {
        return 2;
    }


    public function onFailure(Failure ...$failures)
    {
        foreach ($failures as $failure) {
            // ddd($failure);
            $column = (int) $failure->attribute() + 1;
            redirect()->back()->with('error', $failure->toArray()[0]);
        }
    }
}
