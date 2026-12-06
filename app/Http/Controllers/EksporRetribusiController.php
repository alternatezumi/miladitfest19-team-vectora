<?php

namespace App\Http\Controllers;

use App\Models\TagihanRetribusi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class EksporRetribusiController extends Controller
{
    public function export(Request $request)
    {
        $filterPeriode = $request->string('periode')->toString();
        $filterZona = $request->integer('zona_id') ?: null;

        $query = TagihanRetribusi::query()
            ->with([
                'lapak.zona',
                'petugas:id,nama',
            ])
            ->latest('id');

        if ($filterPeriode !== '') {
            $query->where('periode', $filterPeriode);
        }

        if ($filterZona) {
            $query->whereHas('lapak', function ($lapakQuery) use ($filterZona) {
                $lapakQuery->where('zona_id', $filterZona);
            });
        }

        $tagihan = $query->get();

        $ringkasan = [
            'total' => $tagihan->count(),
            'lunas' => $tagihan->where('status', 'Lunas')->count(),
            'belum_lunas' => $tagihan->where('status', 'Belum Lunas')->count(),
            'nominal_total' => $tagihan->sum('nominal'),
            'nominal_lunas' => $tagihan
                ->where('status', 'Lunas')
                ->sum('nominal'),
        ];

        $pdf = Pdf::loadView(
            'retribusi.ekspor-pdf',
            compact(
                'tagihan',
                'ringkasan',
                'filterPeriode',
                'filterZona'
            )
        );

        return $pdf->download(
            'retribusi-' . ($filterPeriode ?: now()->format('Y-m')) . '.pdf'
        );
    }
}