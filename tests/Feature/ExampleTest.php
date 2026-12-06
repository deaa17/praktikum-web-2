<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_login_page_returns_a_successful_response(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_guest_accessing_buku_is_redirected_to_login(): void
    {
        $response = $this->get('/buku');

        $response->assertRedirect('/login');
    }
}
