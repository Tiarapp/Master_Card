<?php

namespace App\Exports;

use App\Models\Mastercard;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\WithEvents;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class MastercardExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithTitle, WithEvents
{
    protected $filters;

    public function __construct($filters = [])
    {
        $this->filters = $filters;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        $query = Mastercard::with('box')->orderBy('created_at', 'desc');

        // Apply search filter if provided
        if (!empty($this->filters['search'])) {
            $search = $this->filters['search'];
            $query = $query->where('namaBarang', 'like', '%' . $search . '%')
                          ->orWhere('kode', 'like', '%' . $search . '%');
        }

        return $query->get();
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            'No',
            'Nama Barang',
            'Nomer MC',
            'Customer',
            'Panjang Dalam Box (cm)',
            'Lebar Dalam Box (cm)',
            'Tinggi Dalam Box (cm)',
        ];
    }

    /**
     * Map the data for each row
     */
    public function map($row): array
    {
        static $no = 1;

        return [
            $no++,
            $row->namaBarang ?? '-',
            $row->revisi == "R0" || $row->revisi == '' ? $row->kode : $row->kode.'-'.$row->revisi ,
            $row->customer ?? '-',
            $row->box?->panjangDalamBox ?? '-',
            $row->box?->lebarDalamBox ?? '-',
            $row->box?->tinggiDalamBox ?? '-',
        ];
    }

    /**
     * Apply styles to the spreadsheet
     */
    public function styles(Worksheet $sheet)
    {
        return [
            // Style the first row as header
            1 => [
                'font' => ['bold' => true, 'size' => 11],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E2EFDA']
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
            ],
            // Center align specific columns
            'A:A' => ['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]],
            'E:G' => ['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]],
        ];
    }

    /**
     * Set column widths
     */
    public function columnWidths(): array
    {
        return [
            'A' => 5,    // No
            'B' => 30,   // Nama Barang
            'C' => 15,   // Nomer MC
            'D' => 20,   // Customer
            'E' => 20,   // Panjang Dalam Box
            'F' => 20,   // Lebar Dalam Box
            'G' => 20,   // Tinggi Dalam Box
        ];
    }

    /**
     * Set sheet title
     */
    public function title(): string
    {
        return 'Data Mastercard';
    }

    /**
     * Handle events
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Get the highest row and column
                $highestRow = $sheet->getHighestRow();
                $highestColumn = $sheet->getHighestColumn();

                // Apply borders to all cells
                $sheet->getStyle('A1:' . $highestColumn . $highestRow)->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '000000']
                        ]
                    ]
                ]);

                // Auto filter for header row
                $sheet->setAutoFilter('A1:' . $highestColumn . '1');

                // Freeze the header row
                $sheet->freezePane('A2');
            }
        ];
    }
}
