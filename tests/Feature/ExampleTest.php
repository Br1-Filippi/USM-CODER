<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_shows_login_to_guests(): void
    {
        $this->get('/')->assertOk()->assertSee('Iniciar sesión');
    }

    public function test_root_sends_logged_in_users_to_landing(): void
    {
        $this->actingAs(new User)
            ->get('/')
            ->assertRedirect(route('landing'));
    }
}
