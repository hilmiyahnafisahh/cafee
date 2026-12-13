<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function pdf(Request $request, ReportService $reports)
    {
        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        $r = $reports->summary(Carbon::parse($data['from']), Carbon::parse($data['to']));

        return Pdf::loadView('pdf.report', ['r' => $r, 'cafe' => Setting::get('cafe_name', 'Giant Hope Coffee')])
            ->setPaper('a4')
            ->stream("laporan-{$data['from']}-{$data['to']}.pdf");
    }
}
