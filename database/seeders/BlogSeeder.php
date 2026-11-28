<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Turns the service articles into blog posts and groups them in the main menu under one "Blog" item:
 * Reduceri · Parteneri · Blog ▾ (articles) · Contacte. The Kazinst Service page stays reachable from the footer.
 *
 * Safe to re-run; does nothing once the menu has a Blog item.
 */
class BlogSeeder extends Seeder
{
    /** slug => [publication date, cover image (media path) or null] */
    private const POSTS = [
        'punere-in-functiune' => ['2024-07-03', 'slides/slide-3.png'],
        'deservire-tehnica' => ['2024-07-02', null],
        'reparatii' => ['2024-07-01', null],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::POSTS as $slug => [$date, $cover]) {
                $page = Page::where('slug', $slug)->first();
                if ($page && ! $page->isPost()) {
                    $page->forceFill(['type' => Page::TYPE_POST, 'published_at' => $date, 'image' => $page->image ?? $cover])->save();
                }
            }
            // The empty WordPress "Blog" page is replaced by the /blog listing.
            Page::where('slug', 'blog')->where('status', 'draft')->where(fn ($q) => $q->whereNull('content')->orWhere('content', 'like', '%""%'))->delete();

            $this->groupMenu();
        });
    }

    private function groupMenu(): void
    {
        MenuItem::where('location', 'main')->where('url', '/kazinst-service')->get()->each->delete();

        $items = MenuItem::where('location', 'main')->orderBy('sort')->get();
        if ($items->isEmpty() || $items->contains(fn (MenuItem $m) => trim($m->url, '/') === 'blog')) {
            return;
        }

        $posts = $items->filter(fn (MenuItem $m) => array_key_exists(trim($m->url, '/'), self::POSTS))->values();
        $blog = MenuItem::create(['location' => 'main', 'label' => ['ro' => 'Blog', 'ru' => 'Блог'], 'url' => '/blog']);

        // New order: the Blog item goes right before "Contacte" (or last), with the articles under it.
        $top = $items->diff($posts)->values();
        $at = $top->search(fn (MenuItem $m) => trim($m->url, '/') === 'contacte');
        $top->splice($at === false ? $top->count() : $at, 0, [$blog]);

        $sort = 0;
        foreach ($top as $item) {
            $item->update(['parent_id' => null, 'sort' => $sort++]);
            if ($item->is($blog)) {
                $posts->each(function (MenuItem $post) use ($blog, &$sort) {
                    $post->update(['parent_id' => $blog->id, 'sort' => $sort++]);
                });
            }
        }
    }
}
