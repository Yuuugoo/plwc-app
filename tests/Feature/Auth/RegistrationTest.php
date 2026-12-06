<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_account_requests_are_pending_and_not_signed_in(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'request_note' => 'Youth group',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('register.pending'));

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame(User::STATUS_PENDING, $user->status);
        $this->assertSame('Youth group', $user->request_note);
        $this->assertCount(0, $user->roles);
    }

    public function test_sign_up_form_cannot_approve_itself(): void
    {
        $this->post('/register', [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'status' => 'approved',
            'approved_at' => now()->toDateTimeString(),
        ]);

        $this->assertSame(User::STATUS_PENDING, User::where('email', 'sneaky@example.com')->value('status'));
    }
}
