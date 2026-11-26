<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BeginnerPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_published_entry_is_visible_on_the_journal_page(): void
    {
        Post::factory()->create([
            'title' => 'A visible entry from my first test',
            'status' => 'published',
        ]);

        $this->get('/posts')
            ->assertOk()
            ->assertSee('A visible entry from my first test');
    }
}
