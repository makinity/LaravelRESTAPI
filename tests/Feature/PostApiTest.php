<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;

it('lists posts with filters, sorting, pagination, and includes', function () {
    $user = User::factory()->create();
    $laravelCategory = Category::factory()->create([
        'name' => 'Laravel',
        'slug' => 'laravel',
    ]);
    $otherCategory = Category::factory()->create();

    $matchingPost = Post::factory()
        ->for($user)
        ->for($laravelCategory)
        ->create([
            'title' => 'Laravel Testing Tips',
            'body' => 'API resources and filtering.',
            'published_at' => now()->subDay(),
        ]);

    Post::factory()->count(2)->for($user)->for($otherCategory)->create();

    Sanctum::actingAs($user, ['posts:read']);

    $response = getJson("/api/v1/posts?filter[category]={$laravelCategory->slug}&filter[search]=Laravel&sort=-created_at&include=user,category&per_page=10");

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', $matchingPost->slug)
        ->assertJsonPath('data.0.relationships.category.slug', $laravelCategory->slug)
        ->assertJsonPath('data.0.relationships.user.email', $user->email);
});

it('creates a post with a resource response', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create();

    Sanctum::actingAs($user, ['posts:write', 'posts:read']);

    $payload = [
        'title' => 'New API Post',
        'excerpt' => 'Summary of the article',
        'body' => 'This is the body of the article.',
        'category_id' => $category->id,
        'published_at' => now()->toAtomString(),
    ];

    $response = postJson('/api/v1/posts?include=user,category', $payload);

    $response->assertCreated()
        ->assertJsonPath('data.title', $payload['title'])
        ->assertJsonPath('data.relationships.category.id', $category->id)
        ->assertJsonPath('data.relationships.user.email', $user->email);

    $this->assertDatabaseHas('posts', [
        'slug' => Str::slug($payload['title']),
        'category_id' => $category->id,
        'user_id' => $user->id,
    ]);
});

it('bulk inserts posts', function () {
    $user = User::factory()->create();
    $categories = Category::factory()->count(2)->create();

    Sanctum::actingAs($user, ['posts:write']);

    $payload = [
        'posts' => [
            [
                'title' => 'First Bulk Post',
                'excerpt' => 'Bulk excerpt',
                'body' => 'Bulk body',
                'category_id' => $categories[0]->id,
            ],
            [
                'title' => 'Second Bulk Post',
                'body' => 'Another bulk body',
                'category_id' => $categories[1]->id,
                'published_at' => now()->toAtomString(),
            ],
        ],
    ];

    $response = postJson('/api/v1/posts/bulk', $payload);

    $response->assertCreated()
        ->assertJsonCount(2, 'data');

    $this->assertDatabaseHas('posts', [
        'slug' => Str::slug('First Bulk Post'),
        'user_id' => $user->id,
    ]);
});

it('updates and deletes a post', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create();
    $post = Post::factory()->for($user)->for($category)->create();

    Sanctum::actingAs($user, ['posts:write', 'posts:read']);

    $updatePayload = [
        'title' => 'Updated Title',
        'slug' => 'updated-title',
        'excerpt' => 'Updated excerpt',
    ];

    $updateResponse = patchJson("/api/v1/posts/{$post->slug}?include=user,category", $updatePayload);

    $updateResponse->assertOk()
        ->assertJsonPath('data.slug', 'updated-title')
        ->assertJsonPath('data.title', 'Updated Title');

    $this->assertDatabaseHas('posts', [
        'id' => $post->id,
        'slug' => 'updated-title',
        'title' => 'Updated Title',
    ]);

    $deleteResponse = deleteJson('/api/v1/posts/updated-title');

    $deleteResponse->assertNoContent();
    $this->assertDatabaseMissing('posts', ['id' => $post->id]);
});

it('requires read ability to list posts', function () {
    $user = User::factory()->create();

    Sanctum::actingAs($user, ['posts:write']);

    $response = getJson('/api/v1/posts');

    $response->assertForbidden();
});
