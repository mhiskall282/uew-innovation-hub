<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Mail\TemplatedMail;
use App\Models\Organization;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Accounts the Hub Director creates get an invitation e-mail to set up their own sign-in. */
class AccountInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_staff_account_gets_an_invitation_with_its_role_and_no_password(): void
    {
        Mail::fake();
        $this->signInAs(Role::SuperAdmin, ['name' => 'Hub Director']);

        $this->post(route('workspace.users.store'), [
            'name' => 'Ama Owusu', 'email' => 'Ama.Owusu@uew.edu.gh', 'role' => Role::Officer->value, 'department' => 'Innovation',
        ])->assertRedirect(route('workspace.users.index'))->assertSessionHas('status');

        $user = User::where('email', 'ama.owusu@uew.edu.gh')->sole();
        Mail::assertSent(TemplatedMail::class, function (TemplatedMail $mail) use ($user) {
            $rendered = $mail->rendered();

            return $mail->templateKey === 'account_invitation'
                && $mail->hasTo($user->email)
                && $mail->values['role'] === Role::Officer->label()
                && $mail->values['invited_by'] === 'Hub Director'
                && str_contains((string) $mail->actionUrl, '/password/reset/')
                && str_contains($rendered['subject'], 'account')
                && ! str_contains(json_encode($rendered), 'password":');
        });
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.invitation_sent']);
        // The set-password link lasts 72 hours, not the 10 minutes of a reset.
        $code = VerificationCode::where('user_id', $user->id)->sole();
        $this->assertTrue($code->expires_at->greaterThan(now()->addHours(71)));
    }

    public function test_the_director_may_still_set_a_temporary_password(): void
    {
        Mail::fake();
        $this->signInAs(Role::SuperAdmin);

        $this->post(route('workspace.users.store'), [
            'name' => 'Kofi Boateng', 'email' => 'kofi@uew.edu.gh', 'role' => Role::Viewer->value,
            'password' => 'Temporary-Pass-42', 'password_confirmation' => 'Temporary-Pass-42',
        ])->assertSessionHas('status', fn (string $s) => str_contains($s, 'asked to change it'));

        $this->assertTrue(User::where('email', 'kofi@uew.edu.gh')->sole()->must_change_password);
        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $m) => $m->templateKey === 'account_invitation');
    }

    public function test_using_the_invitation_sets_the_password_and_the_first_sign_in_opens_account_settings(): void
    {
        Mail::fake();
        $this->signInAs(Role::SuperAdmin);
        $this->post(route('workspace.users.store'), ['name' => 'Esi Darko', 'email' => 'esi@uew.edu.gh', 'role' => Role::Reviewer->value]);
        $link = null;
        Mail::assertSent(TemplatedMail::class, function (TemplatedMail $m) use (&$link) {
            $link = $m->actionUrl;

            return $m->hasTo('esi@uew.edu.gh');
        });
        auth()->logout();

        // The e-mail's button: a confirmation page, then choosing the password.
        $this->get($link)->assertOk();
        $this->post($link, ['password' => 'Brand-New-Pass-77', 'password_confirmation' => 'Brand-New-Pass-77'])->assertSessionHasNoErrors();
        auth()->logout();

        $this->post(route('login.store'), ['email' => 'esi@uew.edu.gh', 'password' => 'Brand-New-Pass-77'])
            ->assertRedirect(route('workspace.profile.edit'))
            ->assertSessionHas('status', fn (string $s) => str_contains($s, 'Welcome, Esi'));
        $this->assertFalse(User::where('email', 'esi@uew.edu.gh')->sole()->must_change_password);
    }

    public function test_partners_first_sign_in_opens_the_organisation_page(): void
    {
        $partner = User::factory()->partner(Organization::factory()->create())->create(['password' => 'Partner-Pass-123', 'last_login_at' => null]);

        $this->post(route('login.store'), ['email' => $partner->email, 'password' => 'Partner-Pass-123'])
            ->assertRedirect(route('partner.account'));
    }

    public function test_never_signed_in_staff_get_the_invitation_again_instead_of_a_reset(): void
    {
        Mail::fake();
        $this->signInAs(Role::SuperAdmin);
        $staff = $this->staff(Role::Officer, ['last_login_at' => null]);

        $this->post(route('workspace.users.password-reset', $staff))->assertSessionHas('status', fn (string $s) => str_contains($s, 'invitation'));

        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $m) => $m->templateKey === 'account_invitation' && $m->hasTo($staff->email));
        Mail::assertNotSent(TemplatedMail::class, fn (TemplatedMail $m) => $m->templateKey === 'password_reset_code');
    }

    public function test_the_invitation_template_is_editable_under_email_templates(): void
    {
        $this->signInAs(Role::SuperAdmin);

        $this->get(route('workspace.templates.edit', 'account_invitation'))->assertOk()->assertSee('Account invitation');
    }
}
