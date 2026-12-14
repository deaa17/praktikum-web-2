<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_redirects_to_buku(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/buku');
    }

    public function test_login_view_uses_lowercase_auth_directory(): void
    {
        $viewsDirs = scandir(resource_path('views'));

        $this->assertTrue(in_array('auth', $viewsDirs, true));
        $this->assertFileExists(resource_path('views/auth/login.blade.php'));
    }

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
