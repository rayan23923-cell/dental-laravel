<?php

namespace Tests\Feature;

use App\Models\LicenseAdmin;
use App\Models\LicenseUniversity;
use App\Models\OfflineLicense;
use App\Support\OfflineLicensing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The tab-host clinic server (2026-12-12): it activates with a code from this portal and checks in with
 * `latest`; a code stopped or released here makes that check-in answer 403, which stops the server.
 */
class ClinicHostLicensingTest extends TestCase
{
    use RefreshDatabase;

    private const MACHINE = 'ABCD-1234-ABCD-1234';

    public function test_the_portal_makes_clinic_host_codes(): void
    {
        $this->actingAs(LicenseAdmin::create(['name' => 'Owner', 'username' => 'owner', 'password' => 'secret-password-1']), 'license');
        $this->post('/licensing/universities', ['name' => 'عيادة النور', 'max_devices' => 1])->assertSessionHasNoErrors();
        $university = LicenseUniversity::firstOrFail();

        $this->post("/licensing/universities/{$university->id}/codes", ['count' => 1, 'product' => 'clinichost'])->assertSessionHasNoErrors();

        $this->assertSame(1, OfflineLicense::where('product', 'clinichost')->count());
        $this->get("/licensing/universities/{$university->id}?product=clinichost")->assertOk()
            ->assertSee('تاب هوست (سيرفر العيادة)');
        $this->get('/licensing')->assertOk()->assertSee('تاب هوست');
    }

    public function test_a_clinic_host_code_activates_and_is_stopped_from_the_portal(): void
    {
        $university = LicenseUniversity::create(['name' => 'عيادة النور', 'max_devices' => 1]);
        $code = OfflineLicense::create(['code' => 'AAAA-BBBB-CCCC-DDDD', 'product' => 'clinichost', 'university' => $university->name, 'university_id' => $university->id]);

        // Another system's activation refuses it.
        $this->postJson('/api/v1/offline/activate', ['code' => $code->code, 'machine_id' => self::MACHINE])->assertStatus(422);

        $license = $this->postJson('/api/v1/offline/activate', ['code' => $code->code, 'machine_id' => self::MACHINE, 'machine_name' => 'Clinic PC', 'product' => 'clinichost', 'build' => 112])
            ->assertOk()->json('license');
        $this->assertSame('clinichost', OfflineLicensing::verify($license)['product']);

        $check = '/api/v1/offline/latest?code='.$code->code.'&machine='.self::MACHINE.'&build=113';
        $this->getJson($check)->assertOk()->assertJson(['build' => 0, 'product' => 'clinichost']);
        $this->assertSame(113, $code->fresh()->installed_build);

        // Stopped in the portal: the server's next check-in is refused.
        $code->forceFill(['revoked_at' => now()])->save();
        $this->getJson($check)->assertStatus(403);

        // Started again.
        $code->forceFill(['revoked_at' => null])->save();
        $this->getJson($check)->assertOk();

        // Released from this computer: refused here until activated again.
        $code->forceFill(['machine_id' => null])->save();
        $this->getJson($check)->assertStatus(403);
    }
}
