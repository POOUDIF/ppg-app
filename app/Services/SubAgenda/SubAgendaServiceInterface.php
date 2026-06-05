<?php

namespace App\Services\SubAgenda;

use App\Models\DEmpSubAgenda;
use App\Models\DEmployeeAgenda;
use Illuminate\Http\Request;

interface SubAgendaServiceInterface
{
    public function store(Request $request, DEmployeeAgenda $agenda): DEmpSubAgenda;

    public function update(Request $request, DEmpSubAgenda $subAgenda): DEmpSubAgenda;
}
