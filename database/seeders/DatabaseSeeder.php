<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Sample accounts are for local learning only. Do not seed them in production.');
        }
        $users = [];
        foreach (['alice' => 'Alice Morgan', 'bob' => 'Bob Chen', 'admin' => 'Course Administrator'] as $key => $name) {
            $user = User::firstOrNew(['email' => $key.'@example.test']);
            $user->forceFill(['name' => $name, 'password' => 'password', 'email_verified_at' => now(), 'is_admin' => $key === 'admin'])->save();
            $users[$key] = $user;
        }
        $entries = [
            ['alice', 'The first working version is a beginning', 'laravel,learning', "Today I turned a blank project into a page that someone else can use. The first version is small, but it answers a real question.\n\nI learned to follow a request through the route, controller, and view. When a page breaks, that path gives me a way to investigate instead of guessing."],
            ['bob', 'A quieter way to debug', 'debugging,craft', "Before changing the code, I wrote down what I expected and what actually happened. One careful breakpoint told me more than a dozen random edits.\n\nNext time I will reduce the failing case, inspect the input, and make one change at a time. Debugging is a skill that grows with deliberate practice."],
            ['alice', 'Why a good schema makes everything easier', 'database,design', "Naming a relationship is an act of design. Each journal entry belongs to an author, and each tag can describe many entries. The database should express those facts.\n\nForeign keys make the rules explicit. A small migration now can prevent confusing data later."],
            ['bob', 'Small commits tell a useful story', 'git,workflow', "A focused commit answers one question: what changed and why? I split today's work into a route change, a view, and a validation rule.\n\nReviewing the diff became easier. If a problem appears later, I can locate and reverse a specific decision without undoing unrelated work."],
            ['alice', 'Validation is part of the interface', 'forms,ux', "A form should help a person recover when their input is incomplete. Clear labels, useful errors, and preserved values matter as much as a successful submission.\n\nThe server validates every request, even when the browser already checked it. Both checks have a purpose."],
            ['bob', 'Build a feature, then prove it works', 'testing,learning', "Today I wrote a feature test that submits an entry and checks the database. I added another test for an invalid body and one for another author's edit URL.\n\nThe tests describe behavior I want to keep. They give me confidence to simplify the implementation tomorrow."],
            ['alice', 'A draft for tomorrow', 'ideas', "This is Alice's private draft. Guests and other authors must not see it in the list or open its detail page.\n\nSign in as Alice to explore draft visibility, then sign in as Bob to verify that the policy refuses access."],
        ];
        foreach ($entries as $index => [$author, $title, $tags, $body]) {
            $post = Post::firstOrNew(['user_id' => $users[$author]->id, 'title' => $title]);
            $post->fill(['body' => $body, 'status' => $index === 6 ? 'draft' : 'published', 'published_at' => $index === 6 ? null : now()->subDays($index), 'created_at' => now()->subDays($index)])->save();
            $post->tags()->sync(collect(explode(',', $tags))->map(fn ($name) => Tag::firstOrCreate(['name' => $name])->id));
        }
    }
}
