<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\PatientRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The printed payments report (2026-11-25, by request): oldest first, a
 * serial number from 1 beside the id, every row of the period. The lines
 * for missing ids between the rows were removed on 2026-12-15, by request.
 */
class PaymentsReportOrderAndGapsTest extends TestCase
{
    use RefreshDatabase;

    private function registration(string $name): PatientRegistration
    {
        $id = DB::table('patients_simple')->insertGetId([
            'name' => $name, 'phone' => '0770', 'screening_status' => 'pending', 'created_at' => now(),
        ]);

        return PatientRegistration::findOrFail($id);
    }

    public function test_report_is_oldest_first_numbered_with_no_missing_id_lines(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));

        $ali = $this->registration('Ali');
        $sara = $this->registration('Sara');
        $omar = $this->registration('Omar');
        Payment::create(['patient_registration_id' => $ali->id, 'amount' => 3000, 'paid_at' => now()->subHours(3), 'type' => 'lab']);
        Payment::create(['patient_registration_id' => $sara->id, 'amount' => 5000, 'paid_at' => now()->subHours(2), 'type' => 'service']);
        Payment::create(['patient_registration_id' => $omar->id, 'amount' => 3000, 'paid_at' => now()->subHours(2), 'type' => 'lab']);
        Payment::create(['patient_registration_id' => $sara->id, 'amount' => 3000, 'paid_at' => now()->subHour(), 'type' => 'lab']);

        $html = $this->get('/payments/report?source=lab')->assertOk()->getContent();

        // Oldest first: Ali, then Sara's registration payment (listed in the
        // lab report too, 2026-12-15), then Omar, then Sara's lab payment.
        $this->assertLessThan(strpos($html, 'Sara'), strpos($html, 'Ali'));
        $this->assertLessThan(strpos($html, 'Omar'), strpos($html, 'Sara'));
        $this->assertStringContainsString('<th class="w-n">ت</th>', $html);
        // Three lab payments counted, the registration one listed in its place
        // but outside every total (2026-12-15, by request).
        $this->assertStringContainsString('المدفوعات (3)', $html);
        $this->assertStringContainsString('+ 1 دفعة تسجيل مريض', $html);
        $this->assertStringContainsString('class="other-row"', $html);
        $this->assertMatchesRegularExpression('/المجموع<\/th><th class="w-net">9,000/u', $html);
        $this->assertStringNotContainsString('ناقص', $html);
    }

    public function test_ticket_report_lists_lab_rows_but_counts_tickets_only(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));

        $ali = $this->registration('Ali');
        $sara = $this->registration('Sara');
        Payment::create(['patient_registration_id' => $ali->id, 'amount' => 5000, 'paid_at' => now()->subHours(3), 'type' => 'service']);
        Payment::create(['patient_registration_id' => $ali->id, 'amount' => 3000, 'paid_at' => now()->subHours(2), 'type' => 'lab']);
        Payment::create(['patient_registration_id' => $sara->id, 'amount' => 5000, 'paid_at' => now()->subHour(), 'type' => 'service']);

        $html = $this->get('/payments/report?source=registration')->assertOk()->getContent();

        $this->assertStringContainsString('المدفوعات (2)', $html);
        $this->assertStringContainsString('+ 1 دفعة مختبر', $html);
        $this->assertSame(1, substr_count($html, 'class="other-row"'));
        $this->assertMatchesRegularExpression('/المجموع<\/th><th class="w-net">10,000/u', $html);
    }
}
