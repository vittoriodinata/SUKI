<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_frontend_pages_render(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $pages = [
            '/competitions' => 'Find a challenge worth solving.',
            '/winners' => 'Ideas that made an impact.',
            '/organizations' => 'Partners powering possibility.',
            '/about' => 'Competition is better when everyone can belong.',
            '/faqs' => 'Questions, clearly answered.',
        ];

        foreach ($pages as $path => $heading) {
            $this->get($path)
                ->assertOk()
                ->assertSee($heading);
        }
    }
}
