<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PurchaseOrderExport implements
FromCollection,
WithHeadings,
WithMapping,
ShouldAutoSize,
WithStyles
{

    protected $periode;
    protected $search;

    public function __construct($periode, $search = '')
    {
        $this->periode = $periode;
        $this->search = $search;
    }
    public function collection()
    {
        return DB::connection('fbteknik')
        ->table('TOPTK as PO')
        ->join('TDetOPTK as DPO', 'DPO.NoOP', '=', 'PO.NoOP')
        ->leftJoin('TBarang as B', 'B.KodeBrg', '=', 'DPO.KodeBrg')
        ->leftJoin('TDetOPBTK as DOPBTK', function ($join) {
            $join->on('DOPBTK.NoBukti', '=', 'DPO.NoOPB')
                ->on('DOPBTK.KodeBrg', '=', 'DPO.KodeBrg');
        })
        ->leftJoin('TOPBTK as OB', 'OB.NoBukti', '=', 'DPO.NoOPB')
        ->leftJoinSub(
            DB::connection('fbteknik')->table('TDetBBMTK as DBBM')
                ->join('TBBMTK as BBM', 'BBM.NoBukti', '=', 'DBBM.NoBukti')
                ->select(
                    'DBBM.NoOP',
                    'DBBM.KodeBrg'
                )
                ->selectRaw('MIN(BBM."TglMasuk") AS "TglMasukBBM"')
                ->groupBy(
                    'DBBM.NoOP',
                    'DBBM.KodeBrg'
                ),
            'BBM',
            function ($join) {
                $join->on('BBM.NoOP', '=', 'DPO.NoOP')
                    ->on('BBM.KodeBrg', '=', 'DPO.KodeBrg');
            }
        )
        ->where('PO.Periode', $this->periode)
        ->when($this->search !== '', function ($query) {
            $query->where(function ($query) {
                $query->where('PO.NoOP', 'like', '%' . $this->search . '%')
                    ->orWhere('PO.NamaSupp', 'like', '%' . $this->search . '%');
            });
        })
        ->select([
            'PO.NoOP',
            'PO.TglPesan',
            'PO.NamaSupp',
            'PO.Periode',
            'B.SatuanS',
            'DPO.KodeBrg',
            'DPO.QtyS',
            'DPO.HargaRp',
            'BBM.TglMasukBBM',
            'DOPBTK.NoBukti',
            'DOPBTK.CetakSbg',
            'OB.TglMasuk'
        ])

        ->selectRaw("
            CASE
                WHEN BBM.\"TglMasukBBM\" IS NULL THEN 'Belum BBM'
                ELSE 'Ada BBM'
            END AS STATUS_BBM
        ")
        ->orderBy('PO.TglPesan', 'asc')
        ->orderBy('PO.NoOP', 'asc')
        ->get();
    }

    public function headings(): array
    {
        return [
            'Tanggal OPB',
            'Tanggal PO',
            'No PO',
            'Nama Supplier',
            'Nama Item',
            'Satuan',
            'Quantity',
            'Harga',
            'Tanggal Kedatangan',
            'Status BBM'
        ];
    }

    public function map($row): array
    {
        return [
            $row->TglMasuk,
            $row->TglPesan,
            trim($row->NoOP),
            trim($row->NamaSupp ?? ''),
            trim($row->CetakSbg ?? ''),
            trim($row->SatuanS ?? ''),
            $row->QtyS,
            $row->HargaRp,
            $row->TglMasukBBM,
            trim($row->STATUS_BBM),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => '4472C4'],
                ],
            ],
        ];
    }
}
