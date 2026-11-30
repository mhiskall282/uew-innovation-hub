<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Mail\TemplatedMail;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Every kind of account can change and verify its own e-mail address. */
class EmailChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_change_their_email_after_verifying_the_new_address(): void
    {
        Mail::fake();
        $officer = $this->staff(Role::Officer, ['email' => 'officer@uew.edu.gh', 'password' => 'secret-pass-1']);

        $this->actingAs($officer)->get(route('workspace.profile.edit'))->assertOk()->assertSee('E-mail address')->assertSee('Verified');

        $this->actingAs($officer)->post(route('account.email'), ['email' => 'innovation.officer@uew.edu.gh', 'current_password' => 'secret-pass-1'])
            ->assertRedirect(route('workspace.profile.edit').'#email');
        $code = $this->codeSentTo('innovation.officer@uew.edu.gh', route('workspace.profile.edit'));

        $this->actingAs($officer)->get(route('workspace.profile.edit'))->assertSee('innovation.officer@uew.edu.gh')->assertSee('Confirm and verify new address');
        $this->actingAs($officer)->post(route('account.email.confirm'), ['code' => $code])->assertSessionHasNoErrors();

        $officer->refresh();
        $this->assertSame('innovation.officer@uew.edu.gh', $officer->email);
        $this->assertNotNull($officer->email_verified_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.email_changed', 'user_id' => $officer->id]);
    }

    public function test_partners_change_their_email_from_the_partner_account_page(): void
    {
        Mail::fake();
        $partner = User::factory()->partner(Organization::factory()->create())->create(['password' => 'secret-pass-1']);

        $this->actingAs($partner)->get(route('partner.account'))->assertOk()->assertSee('E-mail address');
        $this->actingAs($partner)->post(route('account.email'), ['email' => 'grants@funder.example', 'current_password' => 'secret-pass-1'])
            ->assertRedirect(route('partner.account').'#email');
        $code = $this->codeSentTo('grants@funder.example', route('partner.account'));

        $this->actingAs($partner)->post(route('account.email.confirm'), ['code' => $code])->assertSessionHasNoErrors();
        $this->assertSame('grants@funder.example', $partner->fresh()->email);
    }

    public function test_a_pending_change_can_be_cancelled_and_its_code_stops_working(): void
    {
        Mail::fake();
        $member = User::factory()->member()->create(['email' => 'ama@example.com', 'password' => 'secret-pass-1']);

        $this->actingAs($member)->post(route('account.email'), ['email' => 'ama.new@example.com', 'current_password' => 'secret-pass-1']);
        $code = $this->codeSentTo('ama.new@example.com', route('portal.profile.edit'));

        $this->actingAs($member)->delete(route('account.email.cancel'))->assertRedirect(route('portal.profile.edit').'#email');
        $this->assertNull($member->fresh()->pending_email);

        $this->actingAs($member)->post(route('account.email.confirm'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertSame('ama@example.com', $member->fresh()->email);
    }

    public function test_the_new_address_must_be_free_and_different(): void
    {
        Mail::fake();
        User::factory()->member()->create(['email' => 'taken@example.com']);
        $member = User::factory()->member()->create(['email' => 'ama@example.com', 'password' => 'secret-pass-1']);

        $this->actingAs($member)->post(route('account.email'), ['email' => 'taken@example.com', 'current_password' => 'secret-pass-1'])->assertSessionHasErrors('email');
        $this->actingAs($member)->post(route('account.email'), ['email' => 'AMA@example.com', 'current_password' => 'secret-pass-1'])->assertSessionHasErrors('email');
        Mail::assertNothingSent();
    }

    public function test_guests_cannot_change_an_email(): void
    {
        $this->post(route('account.email'), ['email' => 'x@example.com'])->assertRedirect(route('login'));
        $this->post(route('account.email.confirm'), ['code' => '123456'])->assertRedirect(route('login'));
    }

    /** The code e-mailed to $address, whose link must open $accountUrl. */
    private function codeSentTo(string $address, string $accountUrl): string
    {
        $code = null;
        Mail::assertSent(TemplatedMail::class, function (TemplatedMail $mail) use ($address, $accountUrl, &$code) {
            if (! $mail->hasTo($address)) {
                return false;
            }
            $this->assertStringStartsWith($accountUrl, (string) $mail->actionUrl);
            $code = $mail->values['code'] ?? null;

            return true;
        });
        $this->assertIsString($code);

        return $code;
    }
}
