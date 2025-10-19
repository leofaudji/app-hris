<?php
require_once __DIR__ . '/ReportBuilderInterface.php';

class SlipGajiReportBuilder implements ReportBuilderInterface
{
    private $pdf;
    private $conn;
    private $payroll_id;

    public function __construct(PDF $pdf, mysqli $conn, array $params)
    {
        $this->pdf = $pdf;
        $this->conn = $conn;
        $this->payroll_id = (int)($params['id'] ?? 0);
    }

    public function build(): void
    {
        if ($this->payroll_id === 0) {
            throw new Exception("ID Payroll tidak valid.");
        }

        // 1. Ambil data header payroll
        $stmt_header = $this->conn->prepare("
            SELECT 
                p.*, 
                e.nama_lengkap, e.employee_id_number,
                pos.nama_jabatan,
                pp.nama_periode
            FROM payrolls p
            JOIN employees e ON p.employee_id = e.id
            JOIN payroll_periods pp ON p.period_id = pp.id
            LEFT JOIN positions pos ON e.position_id = pos.id
            WHERE p.id = ?
        ");
        $stmt_header->bind_param('i', $this->payroll_id);
        $stmt_header->execute();
        $header = $stmt_header->get_result()->fetch_assoc();
        $stmt_header->close();

        if (!$header) {
            throw new Exception("Data slip gaji tidak ditemukan.");
        }

        // 2. Ambil rincian komponen gaji
        $stmt_details = $this->conn->prepare("SELECT * FROM payroll_details WHERE payroll_id = ? ORDER BY jenis, nama_komponen");
        $stmt_details->bind_param('i', $this->payroll_id);
        $stmt_details->execute();
        $details = $stmt_details->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_details->close();

        // 3. Mulai render PDF
        $this->pdf->SetTitle('Slip Gaji - ' . $header['nama_lengkap']);
        $this->pdf->report_title = 'SLIP GAJI';
        $this->pdf->report_period = $header['nama_periode'];
        $this->pdf->AddPage('P');

        // Render detail karyawan
        $this->pdf->SetFont('Helvetica', 'B', 10);
        $this->pdf->Cell(30, 7, 'Nama Karyawan', 0, 0);
        $this->pdf->Cell(5, 7, ':', 0, 0, 'C');
        $this->pdf->SetFont('Helvetica', '', 10);
        $this->pdf->Cell(0, 7, $header['nama_lengkap'], 0, 1);

        $this->pdf->SetFont('Helvetica', 'B', 10);
        $this->pdf->Cell(30, 7, 'NIK', 0, 0);
        $this->pdf->Cell(5, 7, ':', 0, 0, 'C');
        $this->pdf->SetFont('Helvetica', '', 10);
        $this->pdf->Cell(0, 7, $header['employee_id_number'], 0, 1);

        $this->pdf->SetFont('Helvetica', 'B', 10);
        $this->pdf->Cell(30, 7, 'Jabatan', 0, 0);
        $this->pdf->Cell(5, 7, ':', 0, 0, 'C');
        $this->pdf->SetFont('Helvetica', '', 10);
        $this->pdf->Cell(0, 7, $header['nama_jabatan'] ?? '-', 0, 1);
        $this->pdf->Ln(5);

        // Pisahkan komponen
        $pendapatan = [['nama' => 'Gaji Pokok', 'jumlah' => $header['gaji_pokok']]];
        $potongan = [];
        foreach ($details as $item) {
            if ($item['jenis'] === 'Tunjangan') {
                $pendapatan[] = ['nama' => $item['nama_komponen'], 'jumlah' => $item['jumlah']];
            } else { // Potongan & Pajak
                $potongan[] = ['nama' => $item['nama_komponen'], 'jumlah' => $item['jumlah']];
            }
        }

        // Render tabel pendapatan dan potongan
        $this->pdf->SetFont('Helvetica', 'B', 11);
        $this->pdf->SetFillColor(240, 240, 240);
        $this->pdf->Cell(95, 8, 'Pendapatan', 1, 0, 'C', true);
        $this->pdf->Cell(95, 8, 'Potongan', 1, 1, 'C', true);

        $this->pdf->SetFont('Helvetica', '', 10);
        $max_rows = max(count($pendapatan), count($potongan));

        for ($i = 0; $i < $max_rows; $i++) {
            // Kolom Pendapatan
            $nama_pendapatan = $pendapatan[$i]['nama'] ?? '';
            $jumlah_pendapatan = isset($pendapatan[$i]) ? format_currency_pdf($pendapatan[$i]['jumlah']) : '';
            $this->pdf->Cell(65, 7, $nama_pendapatan, 'L');
            $this->pdf->Cell(30, 7, $jumlah_pendapatan, 'R', 0, 'R');

            // Kolom Potongan
            $nama_potongan = $potongan[$i]['nama'] ?? '';
            $jumlah_potongan = isset($potongan[$i]) ? format_currency_pdf($potongan[$i]['jumlah']) : '';
            $this->pdf->Cell(65, 7, $nama_potongan, 'L');
            $this->pdf->Cell(30, 7, $jumlah_potongan, 'R', 1, 'R');
        }

        // Render Total
        $this->pdf->SetFont('Helvetica', 'B', 10);
        $this->pdf->SetFillColor(240, 240, 240);
        $this->pdf->Cell(65, 8, 'Total Pendapatan', 'LT', 0, 'R', true);
        $this->pdf->Cell(30, 8, format_currency_pdf($header['gaji_pokok'] + $header['tunjangan']), 'RT', 0, 'R', true);
        $this->pdf->Cell(65, 8, 'Total Potongan', 'LT', 0, 'R', true);
        $this->pdf->Cell(30, 8, format_currency_pdf($header['potongan']), 'RT', 1, 'R', true);

        // Render Gaji Bersih
        $this->pdf->Ln(10);
        $this->pdf->SetFont('Helvetica', 'B', 12);
        $this->pdf->SetFillColor(220, 255, 220);
        $this->pdf->Cell(130, 10, 'Gaji Bersih (Take Home Pay)', 1, 0, 'R', true);
        $this->pdf->Cell(60, 10, format_currency_pdf($header['gaji_bersih']), 1, 1, 'R', true);

        // Render Tanda Tangan
        $this->pdf->signature_date = $header['tanggal_pembayaran'] ?? date('Y-m-d');
        $this->pdf->RenderSignatureBlock();
    }
}