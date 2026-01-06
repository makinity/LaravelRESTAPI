<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $author = User::factory()->create([
            'name' => 'API Author',
            'email' => 'author@example.com',
            'password' => 'password',
        ]);

        $categories = Category::factory(3)->create();

        Post::factory(10)
            ->for($author)
            ->recycle($categories)
            ->create();
    }
}
