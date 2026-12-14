<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_doctor_can_download_their_pdf_exports(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        foreach ([
            'admin.export.dokter.pdf' => 'data-dokter.pdf',
            'admin.export.pasien.pdf' => 'data-pasien.pdf',
            'admin.export.obat.pdf' => 'data-obat.pdf',
        ] as $route => $filename) {
            $response = $this->actingAs($admin)->get(route($route));
            $response
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf')
                ->assertHeader('content-disposition', 'attachment; filename='.$filename);
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }

        $dokter = User::factory()->create(['role' => 'dokter']);
        foreach ([
            'dokter.export.jadwal.pdf',
            'dokter.export.riwayat.pdf',
        ] as $route) {
            $response = $this->actingAs($dokter)->get(route($route));

            $response->assertOk()
                ->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
    }

    public function test_pdf_export_routes_keep_their_role_restrictions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $dokter = User::factory()->create(['role' => 'dokter']);

        $this->actingAs($admin)
            ->get(route('dokter.export.jadwal.pdf'))
            ->assertForbidden();

        $this->actingAs($dokter)
            ->get(route('admin.export.obat.pdf'))
            ->assertForbidden();
    }
}
