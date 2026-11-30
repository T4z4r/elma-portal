<?php

namespace App\Http\Controllers;

use App\Models\ReferenceChargeBracket;
use Illuminate\Http\Request;

class ChargeScheduleController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['service' => ['nullable', 'in:ALL,GEPG,LUKU']]);
        $service = $filters['service'] ?? 'ALL';

        $brackets = ReferenceChargeBracket::query()
            ->when($service !== 'ALL', fn ($query) => $query->where('service', $service))
            ->orderBy('service')
            ->orderBy('minimum_amount')
            ->get()
            ->groupBy('service');

        return view('charges.schedule', compact('brackets', 'service'));
    }
}
