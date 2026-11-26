<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Lesson 7 practice: the list shows each author's published count without a query per author.
class AuthorPostCountTest extends TestCase
{
    use RefreshDatabase;

    private function queriesForIndex(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/posts')->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    public function test_the_list_shows_published_counts_per_author(): void
    {
        $author = User::factory()->create();
        Post::factory()->for($author)->count(2)->create();
        Post::factory()->for($author)->create(['status' => 'draft']);

        $this->get('/posts')->assertOk()->assertSee('2 published entries');
    }

    public function test_more_authors_do_not_add_queries(): void
    {
        foreach (User::factory()->count(3)->create() as $author) {
            Post::factory()->for($author)->create();
        }
        $withThreeAuthors = $this->queriesForIndex();

        foreach (User::factory()->count(3)->create() as $author) {
            Post::factory()->for($author)->create();
        }

        $this->assertSame($withThreeAuthors, $this->queriesForIndex());
    }
}
