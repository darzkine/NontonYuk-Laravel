<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\AdminController;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_web_pages_and_security_headers_work(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        $this->get('/booking/1')->assertStatus(200);
        $this->get('/my-tickets')->assertStatus(200);
        $this->get('/admin')->assertStatus(200);
    }

    public function test_unknown_api_endpoint_returns_json_envelope_404(): void
    {
        $this->get('/api/unknown-route')
            ->assertStatus(404)
            ->assertJson([
                'status' => false,
                'message' => 'Endpoint API tidak ditemukan.',
            ]);
    }

    public function test_malformed_json_and_unauthenticated_guard_return_json_envelopes(): void
    {
        $this->call('POST', '/api/login', [], [], [], ['CONTENT_TYPE' => 'application/json'], '{bad_json')
            ->assertStatus(400)
            ->assertJson(['status' => false]);

        $this->get('/api/me')
            ->assertStatus(401)
            ->assertJson(['status' => false]);
    }

    public function test_media_path_validator_blocks_traversal_and_unsafe_urls(): void
    {
        $this->assertTrue(AdminController::isSafeMediaPath('/posters/dune2.jpg'));
        $this->assertTrue(AdminController::isSafeMediaPath('/backdrops/dune2_bg.jpg'));
        $this->assertTrue(AdminController::isSafeMediaPath('https://image.tmdb.org/t/p/w500/x.jpg'));

        $this->assertFalse(AdminController::isSafeMediaPath('../../.env'));
        $this->assertFalse(AdminController::isSafeMediaPath('javascript:alert(1)'));
        $this->assertFalse(AdminController::isSafeMediaPath('http://tracker.example.com/p.jpg'));
    }
}
