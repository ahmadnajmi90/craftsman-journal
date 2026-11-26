<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Lesson 13 practice: regression tests for search visibility and private attachments.
class RegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_never_reveals_someone_elses_draft(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        Post::factory()->for($alice)->create(['title' => 'Garden notes in public']);
        Post::factory()->for($alice)->create(['title' => 'Garden notes in private', 'status' => 'draft']);

        $this->get('/posts?q=Garden')
            ->assertOk()->assertSee('Garden notes in public')->assertDontSee('Garden notes in private');

        // The search must stay inside the visibility group for signed-in users too.
        $this->actingAs($bob)->get('/posts?q=Garden')
            ->assertOk()->assertSee('Garden notes in public')->assertDontSee('Garden notes in private');

        $this->actingAs($alice)->get('/posts?q=Garden')
            ->assertOk()->assertSee('Garden notes in private');
    }

    public function test_only_the_owner_can_download_a_private_attachment(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('attachments/notes.txt', 'Alice private notes');
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $post = Post::factory()->for($alice)->create(['attachment_path' => 'attachments/notes.txt']);

        $this->actingAs($bob)->get("/posts/{$post->id}/attachment")->assertForbidden();

        $download = $this->actingAs($alice)->get("/posts/{$post->id}/attachment");
        $download->assertOk()->assertDownload();
        $this->assertSame('Alice private notes', $download->streamedContent());
    }
}
