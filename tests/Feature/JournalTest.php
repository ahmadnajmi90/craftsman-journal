<?php

namespace Tests\Feature;

use App\Jobs\SendJournalSummary;
use App\Mail\JournalSummary;
use App\Models\Post;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JournalTest extends TestCase
{
    use RefreshDatabase;

    private function valid(array $overrides = []): array
    {
        return array_merge(['title' => 'A useful lesson', 'body' => 'A complete journal entry with enough detail to pass validation.', 'status' => 'published', 'tags' => 'laravel, testing'], $overrides);
    }

    public function test_guests_see_published_entries_but_not_drafts(): void
    {
        $published = Post::factory()->create();
        $draft = Post::factory()->create(['status' => 'draft']);
        $this->get('/')->assertRedirect('/posts');
        $this->get('/posts')->assertOk()->assertSee($published->title)->assertDontSee($draft->title);
        $this->get('/posts/'.$published->id)->assertOk()->assertSee($published->title)->assertDontSee('Edit entry')->assertDontSee('Download private attachment');
        $this->get('/posts/'.$draft->id)->assertForbidden();
    }

    public function test_owner_can_render_create_edit_and_private_detail_pages(): void
    {
        $post = Post::factory()->create(['status' => 'draft', 'attachment_path' => 'attachments/notes.txt', 'body' => '<script>alert("escaped")</script> A private learning note.']);
        $this->actingAs($post->user);
        $this->get('/posts/create')->assertOk()->assertSee('Create entry');
        $this->get('/posts/'.$post->id.'/edit')->assertOk()->assertSee($post->title);
        $this->get('/posts/'.$post->id)->assertOk()->assertSee('Private draft')->assertSee('Edit entry')->assertSee('Download private attachment')->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert("escaped")</script>', false);
    }

    public function test_authentication_and_recovery_forms_render(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
        $this->get('/reset-password/test-token?email=learner@example.test')->assertOk();
        $this->actingAs(User::factory()->unverified()->create())->get(route('verification.notice'))->assertOk()->assertSee('Send another link');
    }

    public function test_guests_must_sign_in_to_write(): void
    {
        $this->get('/posts/create')->assertRedirect('/login');
        $this->post('/posts', $this->valid())->assertRedirect('/login');
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_authenticated_create_generates_slug_and_uses_the_current_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner)->post('/posts', $this->valid(['user_id' => $other->id, 'slug' => 'client-controlled']))->assertRedirect();
        $post = Post::firstOrFail();
        $this->assertEquals($owner->id, $post->user_id);
        $this->assertNotEquals('client-controlled', $post->slug);
        $this->assertCount(2, $post->tags);
        $this->assertNotNull($post->published_at);
    }

    public function test_invalid_body_does_not_create_a_post(): void
    {
        $this->actingAs(User::factory()->create())->post('/posts', $this->valid(['body' => 'Too short']))->assertSessionHasErrors('body');
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_another_author_cannot_read_a_draft_edit_delete_or_download(): void
    {
        $post = Post::factory()->create(['status' => 'draft', 'attachment_path' => 'attachments/private.txt']);
        $this->actingAs(User::factory()->create());
        $this->get('/posts/'.$post->id)->assertForbidden();
        $this->get('/posts/'.$post->id.'/edit')->assertForbidden();
        $this->put('/posts/'.$post->id, $this->valid())->assertForbidden();
        $this->delete('/posts/'.$post->id)->assertForbidden();
        $this->get('/posts/'.$post->id.'/attachment')->assertForbidden();
        $this->assertModelExists($post);
    }

    public function test_owner_updates_content_without_changing_the_slug(): void
    {
        $post = Post::factory()->create();
        $slug = $post->slug;
        $this->actingAs($post->user)->put('/posts/'.$post->id, $this->valid(['title' => 'A revised title', 'tags' => 'design']))->assertRedirect('/posts/'.$post->id);
        $this->assertEquals('A revised title', $post->fresh()->title);
        $this->assertEquals($slug, $post->fresh()->slug);
        $this->assertEquals(['design'], $post->fresh()->tags->pluck('name')->all());
    }

    public function test_admin_can_edit_another_authors_entry(): void
    {
        $post = Post::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/posts/'.$post->id.'/edit')->assertOk();
        $this->put('/posts/'.$post->id, $this->valid())->assertRedirect();
        $this->assertEquals($post->user_id, $post->fresh()->user_id);
    }

    public function test_uploads_use_separate_disks_and_private_download_requires_ownership(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $owner = User::factory()->create();
        $this->actingAs($owner)->post('/posts', $this->valid(['cover' => UploadedFile::fake()->image('cover.png'), 'attachment' => UploadedFile::fake()->createWithContent('notes.txt', 'Private course notes.')]))->assertRedirect();
        $post = Post::firstOrFail();
        Storage::disk('public')->assertExists($post->cover_path);
        Storage::disk('local')->assertExists($post->attachment_path);
        $this->get('/posts/'.$post->id.'/attachment')->assertOk()->assertDownload();
        $this->actingAs(User::factory()->create())->get('/posts/'.$post->id.'/attachment')->assertForbidden();
    }

    public function test_replacing_and_deleting_files_cleans_up_old_storage(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Storage::disk('public')->put('covers/old.png', 'old');
        Storage::disk('local')->put('attachments/old.txt', 'private');
        $post = Post::factory()->create(['cover_path' => 'covers/old.png', 'attachment_path' => 'attachments/old.txt']);
        $this->actingAs($post->user)->put('/posts/'.$post->id, $this->valid(['cover' => UploadedFile::fake()->image('new.png')]))->assertRedirect();
        Storage::disk('public')->assertMissing('covers/old.png');
        $newCover = $post->fresh()->cover_path;
        $this->delete('/posts/'.$post->id)->assertRedirect('/posts');
        Storage::disk('public')->assertMissing($newCover);
        Storage::disk('local')->assertMissing('attachments/old.txt');
        $this->assertModelMissing($post);
    }

    public function test_disallowed_upload_type_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())->post('/posts', $this->valid(['cover' => UploadedFile::fake()->create('script.php', 10, 'text/plain')]))->assertSessionHasErrors('cover');
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_login_and_post_logout_work_and_bad_credentials_are_rejected(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/posts');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/posts');
        $this->assertGuest();
    }

    public function test_registration_cannot_grant_administrator_privileges(): void
    {
        Notification::fake();
        $this->post('/register', ['name' => 'Learner', 'email' => 'learner@example.test', 'password' => 'password', 'password_confirmation' => 'password', 'is_admin' => true])->assertRedirect('/posts');
        $user = User::where('email', 'learner@example.test')->firstOrFail();
        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check('password', $user->password));
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_password_reset_changes_the_password(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
        $token = Password::createToken($user);
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertRedirect('/login');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_api_is_authenticated_owner_scoped_and_hides_private_paths(): void
    {
        $this->getJson('/api/posts')->assertUnauthorized();
        $owner = User::factory()->create();
        $own = Post::factory()->for($owner)->create(['attachment_path' => 'attachments/secret.txt']);
        $other = Post::factory()->create();
        Sanctum::actingAs($owner, ['posts:read', 'posts:write']);
        $this->getJson('/api/posts')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $own->id)->assertJsonMissingPath('data.0.attachment_path');
        $this->getJson('/api/posts/'.$other->id)->assertForbidden();
        $this->postJson('/api/posts', $this->valid(['body' => 'short']))->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->postJson('/api/posts', $this->valid())->assertCreated()->assertJsonPath('data.title', 'A useful lesson');
    }

    public function test_read_only_api_token_cannot_write(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['posts:read']);
        $this->getJson('/api/posts')->assertOk();
        $this->postJson('/api/posts', $this->valid())->assertForbidden();
    }

    public function test_admin_api_token_is_owner_scoped_too(): void
    {
        $draft = Post::factory()->create(['status' => 'draft']);
        Sanctum::actingAs(User::factory()->create(['is_admin' => true]), ['posts:read', 'posts:write']);
        $this->getJson('/api/posts/'.$draft->id)->assertForbidden();
        $this->patchJson('/api/posts/'.$draft->id, $this->valid())->assertForbidden();
        $this->deleteJson('/api/posts/'.$draft->id)->assertForbidden();
        $this->assertModelExists($draft);
    }

    public function test_api_token_can_be_created_used_and_revoked(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/tokens', ['email' => 'missing@example.test', 'password' => 'wrong', 'device_name' => 'test'])->assertUnauthorized();
        $response = $this->postJson('/api/tokens', ['email' => $user->email, 'password' => 'password', 'device_name' => 'test'])->assertCreated();
        $token = $response->json('token');
        $this->withToken($token)->getJson('/api/posts')->assertOk();
        $this->deleteJson('/api/tokens/current')->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_queued_summary_sends_only_to_the_selected_user(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        Post::factory()->for($user)->count(2)->create();
        (new SendJournalSummary($user->id))->handle();
        Mail::assertSent(JournalSummary::class, fn ($mail) => $mail->hasTo($user->email));
        Mail::assertSentCount(1);
    }

    public function test_forwarded_https_is_honoured_only_from_a_trusted_proxy(): void
    {
        $stylesheetUrl = function (): string {
            $html = $this->withHeaders(['X-Forwarded-Proto' => 'https'])->get('/login')->assertOk()->getContent();
            $this->assertSame(1, preg_match('/href="([^"]+journal\.css)"/', $html, $match));

            return $match[1];
        };

        $this->assertStringStartsWith('http://', $stylesheetUrl());

        config(['trustedproxy.proxies' => '*']);
        $this->assertStringStartsWith('https://', $stylesheetUrl());
    }
}
