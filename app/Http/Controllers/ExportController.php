<?php

namespace App\Http\Controllers;

use App\Exports\TableExport;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController extends Controller
{
    public function dokter(): BinaryFileResponse
    {
        return $this->downloadExcel($this->dokterData(), 'data-dokter.xlsx');
    }

    public function dokterPdf(): Response
    {
        return $this->downloadPdf($this->dokterData(), 'Data Dokter', 'data-dokter.pdf');
    }

    public function pasien(): BinaryFileResponse
    {
        return $this->downloadExcel($this->pasienData(), 'data-pasien.xlsx');
    }

    public function pasienPdf(): Response
    {
        return $this->downloadPdf($this->pasienData(), 'Data Pasien', 'data-pasien.pdf');
    }

    public function obat(): BinaryFileResponse
    {
        return $this->downloadExcel($this->obatData(), 'data-obat.xlsx');
    }

    public function obatPdf(): Response
    {
        return $this->downloadPdf($this->obatData(), 'Data Obat', 'data-obat.pdf');
    }

    public function jadwalDokter(): BinaryFileResponse
    {
        return $this->downloadExcel($this->jadwalDokterData(), 'jadwal-saya.xlsx');
    }

    public function jadwalDokterPdf(): Response
    {
        return $this->downloadPdf($this->jadwalDokterData(), 'Jadwal Periksa', 'jadwal-saya.pdf');
    }

    public function riwayatDokter(): BinaryFileResponse
    {
        return $this->downloadExcel($this->riwayatDokterData(), 'riwayat-pasien-dokter.xlsx');
    }

    public function riwayatDokterPdf(): Response
    {
        return $this->downloadPdf($this->riwayatDokterData(), 'Riwayat Pasien', 'riwayat-pasien-dokter.pdf');
    }

    private function dokterData(): array
    {
        $rows = User::query()->where('role', 'dokter')->with('poli')->orderBy('nama')->get()
            ->map(fn (User $dokter) => [
                $dokter->nama,
                $dokter->email,
                $dokter->no_ktp,
                $dokter->no_hp,
                $dokter->poli?->nama_poli,
            ])->all();

        return [
            'headings' => ['Nama Dokter', 'Email', 'No. KTP', 'No. HP', 'Poli'],
            'rows' => $rows,
        ];
    }

    private function pasienData(): array
    {
        $rows = User::query()->where('role', 'pasien')->orderBy('nama')->get()
            ->map(fn (User $pasien) => [
                $pasien->nama,
                $pasien->email,
                $pasien->no_ktp,
                $pasien->no_hp,
                $pasien->alamat,
                $pasien->no_rm,
            ])->all();

        return [
            'headings' => ['Nama Pasien', 'Email', 'No. KTP', 'No. HP', 'Alamat', 'No. Rekam Medis'],
            'rows' => $rows,
        ];
    }

    private function obatData(): array
    {
        $rows = Obat::query()->orderBy('nama_obat')->get()
            ->map(fn (Obat $obat) => [
                $obat->nama_obat,
                $obat->kemasan,
                $obat->stok,
                $obat->harga,
            ])->all();

        return [
            'headings' => ['Nama Obat', 'Kemasan', 'Stok', 'Harga'],
            'rows' => $rows,
        ];
    }

    private function jadwalDokterData(): array
    {
        $rows = JadwalPeriksa::query()
            ->where('id_dokter', auth()->id())
            ->with('dokter.poli')
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get()
            ->map(fn (JadwalPeriksa $jadwal) => [
                $jadwal->hari,
                substr($jadwal->jam_mulai, 0, 5),
                substr($jadwal->jam_selesai, 0, 5),
                $jadwal->status,
                $jadwal->dokter->poli?->nama_poli,
            ])->all();

        return [
            'headings' => ['Hari', 'Jam Mulai', 'Jam Selesai', 'Status', 'Poli'],
            'rows' => $rows,
        ];
    }

    private function riwayatDokterData(): array
    {
        $rows = Periksa::query()
            ->whereHas('daftarPoli.jadwalPeriksa', fn ($query) => $query->where('id_dokter', auth()->id()))
            ->with(['daftarPoli.pasien', 'daftarPoli.jadwalPeriksa.dokter.poli'])
            ->latest('tgl_periksa')
            ->get()
            ->map(fn (Periksa $periksa) => [
                $periksa->daftarPoli->pasien->nama,
                $periksa->daftarPoli->jadwalPeriksa->dokter->poli?->nama_poli,
                $periksa->tgl_periksa?->format('Y-m-d H:i'),
                $periksa->catatan,
                $periksa->biaya_periksa,
            ])->all();

        return [
            'headings' => ['Nama Pasien', 'Poli', 'Tanggal Pemeriksaan', 'Catatan Dokter', 'Biaya'],
            'rows' => $rows,
        ];
    }

    private function downloadExcel(array $data, string $filename): BinaryFileResponse
    {
        return Excel::download(new TableExport($data['headings'], $data['rows']), $filename);
    }

    private function downloadPdf(array $data, string $title, string $filename): Response
    {
        return Pdf::loadView('exports.table', [
            'title' => $title,
            'headings' => $data['headings'],
            'rows' => $data['rows'],
        ])->setPaper('a4', 'landscape')->download($filename);
    }
}
