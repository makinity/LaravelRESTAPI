<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkStorePostRequest;
use App\Http\Requests\PostIndexRequest;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PostController extends Controller
{
    public function index(PostIndexRequest $request)
    {
        $includes = $this->requestedIncludes($request);

        $query = Post::query()->with($includes);

        $filters = $request->validated('filter') ?? [];
        $this->applyFilters($query, $filters);

        $sort = $request->validated('sort') ?? '-published_at,-created_at';
        $this->applySorting($query, $sort);

        $perPage = $request->validated('per_page') ?? 15;

        $posts = $query->paginate($perPage)->appends($request->query());

        return PostResource::collection($posts);
    }

    public function show(Request $request, Post $post)
    {
        $post->load($this->requestedIncludes($request));

        return new PostResource($post);
    }

    public function store(StorePostRequest $request)
    {
        $payload = $request->validated();

        $payload['slug'] = $this->generateUniqueSlug($payload['slug'] ?? $payload['title']);
        $payload['user_id'] = $request->user()->id;

        $post = Post::create($payload);

        $post->load($this->requestedIncludes($request));

        return (new PostResource($post))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdatePostRequest $request, Post $post)
    {
        $payload = $request->validated();

        if (array_key_exists('slug', $payload)) {
            $payload['slug'] = $this->generateUniqueSlug(
                $payload['slug'] ?? $post->slug,
                $post->id
            );
        }

        $post->fill($payload)->save();

        $post->load($this->requestedIncludes($request));

        return new PostResource($post);
    }

    public function destroy(Post $post)
    {
        $post->delete();

        return response()->json(null, 204);
    }

    public function bulkStore(BulkStorePostRequest $request)
    {
        $postsData = collect($request->validated('posts'));

        $ids = DB::transaction(function () use ($postsData, $request) {
            return $postsData->map(function (array $postData) use ($request) {
                $postData['slug'] = $this->generateUniqueSlug($postData['slug'] ?? $postData['title']);
                $postData['user_id'] = $request->user()->id;

                return Post::create($postData)->id;
            });
        });

        $posts = Post::query()
            ->whereIn('id', $ids)
            ->with($this->requestedIncludes($request))
            ->get()
            ->sortBy(fn ($post) => $ids->search($post->id))
            ->values();

        return PostResource::collection($posts)
            ->response()
            ->setStatusCode(201);
    }

    private function requestedIncludes(Request $request): array
    {
        $allowed = ['user', 'category'];

        $includes = collect(explode(',', (string) $request->input('include')))
            ->map(fn ($include) => trim($include))
            ->filter()
            ->unique()
            ->intersect($allowed)
            ->values()
            ->all();

        return $includes;
    }

    private function applyFilters($query, array $filters): void
    {
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', '%'.$search.'%')
                    ->orWhere('body', 'like', '%'.$search.'%');
            });
        }

        if (! empty($filters['category'])) {
            $category = $filters['category'];
            $query->whereHas('category', function ($builder) use ($category) {
                $builder->where('slug', $category)
                    ->orWhere('id', $category);
            });
        }

        if (! empty($filters['user'])) {
            $query->where('user_id', $filters['user']);
        }
    }

    private function applySorting($query, string $sort): void
    {
        $allowed = ['title', 'published_at', 'created_at'];

        $sorts = collect(explode(',', $sort))
            ->map(fn ($value) => trim($value))
            ->filter();

        $sorts->filter(function ($sortColumn) use ($allowed) {
            return in_array(ltrim($sortColumn, '-'), $allowed, true);
        })->whenEmpty(function ($collection) {
            return collect(['-published_at', '-created_at']);
        })->each(function ($sortColumn) use ($query) {
            $direction = str_starts_with($sortColumn, '-') ? 'desc' : 'asc';
            $column = ltrim($sortColumn, '-');

            $query->orderBy($column, $direction);
        });
    }

    private function generateUniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: Str::random(8);
        $slug = $base;
        $counter = 1;

        while (
            Post::where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
