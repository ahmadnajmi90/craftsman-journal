<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Lesson 6 practice: the entry list can be filtered by status.
class StatusFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_never_see_drafts_even_when_filtering_for_them(): void
    {
        $draft = Post::factory()->create(['title' => 'Secret plan', 'status' => 'draft']);

        $this->get('/posts?status=draft')->assertOk()->assertDontSee($draft->title)->assertSee('No entries found.');
    }

    public function test_owner_can_filter_their_own_drafts(): void
    {
        $owner = User::factory()->create();
        $draft = Post::factory()->for($owner)->create(['title' => 'My unfinished idea', 'status' => 'draft']);
        $published = Post::factory()->for($owner)->create(['title' => 'My finished idea']);

        $this->actingAs($owner)->get('/posts?status=draft')
            ->assertOk()->assertSee($draft->title)->assertDontSee($published->title);
    }

    public function test_only_draft_or_published_is_accepted(): void
    {
        $this->from('/posts')->get('/posts?status=deleted')
            ->assertRedirect('/posts')->assertSessionHasErrors('status');
    }

    public function test_search_and_status_survive_pagination(): void
    {
        Post::factory()->count(8)->sequence(fn ($sequence) => ['title' => 'Matching entry '.$sequence->index])->create();

        $response = $this->get('/posts?q=Matching&status=published')->assertOk();
        $next = $response->viewData('posts')->nextPageUrl();

        $this->assertStringContainsString('q=Matching', $next);
        $this->assertStringContainsString('status=published', $next);
        $this->get($next)->assertOk()->assertSee('Page 2 of 2');
    }
}
