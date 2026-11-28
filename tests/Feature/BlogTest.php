<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Menus;
use App\Livewire\Admin\Pages\Edit;
use App\Models\MenuItem;
use App\Models\Page;
use Database\Seeders\BlogSeeder;
use Livewire\Livewire;

class BlogTest extends ShopTestCase
{
    private function article(string $slug, string $date, array $attrs = []): Page
    {
        return Page::create($attrs + ['slug' => $slug, 'type' => Page::TYPE_POST, 'published_at' => $date,
            'title' => ['ro' => ucfirst($slug), 'ru' => 'Статья '.$slug], 'content' => ['ro' => '<p>Text despre '.$slug.'</p>']]);
    }

    public function test_blog_lists_published_posts_newest_first(): void
    {
        $this->article('reparatii', '2024-07-01');
        $this->article('punere-in-functiune', '2024-07-03');
        $this->article('ciorna', '2024-08-01', ['status' => 'draft']);
        Page::create(['slug' => 'contacte', 'title' => ['ro' => 'Contacte']]);

        $this->get('/blog')->assertOk()
            ->assertSeeInOrder(['Punere-in-functiune', 'Reparatii'])
            ->assertDontSee('Ciorna')->assertDontSee('>Contacte</a></h2>', false)
            ->assertSee('Text despre reparatii');
        $this->get('/ru/blog')->assertOk()->assertSee('Блог')->assertSee('Статья reparatii')->assertSee('/ru/reparatii', false);
        $this->get('/blog?page=5')->assertNotFound();
    }

    public function test_post_page_has_blog_breadcrumb_related_posts_and_article_schema(): void
    {
        $this->article('reparatii', '2024-07-01');
        $this->article('punere-in-functiune', '2024-07-03');

        $this->get('/reparatii')->assertOk()
            ->assertSee(localized_url('blog'), false)
            ->assertSee('"@type":"BlogPosting"', false)
            ->assertSee('Punere-in-functiune');
        $this->get('/sitemap.xml')->assertSee(localized_url('blog'), false);
    }

    public function test_menu_sub_items_render_as_one_dropdown(): void
    {
        $blog = MenuItem::create(['location' => 'main', 'label' => ['ro' => 'Blog'], 'url' => '/blog', 'sort' => 0]);
        MenuItem::create(['location' => 'main', 'parent_id' => $blog->id, 'label' => ['ro' => 'Reparații'], 'url' => '/reparatii', 'sort' => 1]);
        MenuItem::create(['location' => 'main', 'label' => ['ro' => 'Contacte'], 'url' => '/contacte', 'sort' => 2]);

        $tree = MenuItem::tree('main');
        $this->assertSame(['/blog', '/contacte'], $tree->pluck('url')->all());
        $this->assertSame(['/reparatii'], $tree->first()->children->pluck('url')->all());

        $this->get('/')->assertOk()->assertSee('aria-haspopup="true"', false)->assertSee('Reparații');
    }

    public function test_admin_can_nest_menu_items_and_publish_posts(): void
    {
        Livewire::actingAs($this->user(Role::Editor))->test(Menus::class)
            ->set('items', [
                ['id' => null, 'label' => ['ro' => 'Blog', 'ru' => ''], 'url' => '/blog', 'child' => false],
                ['id' => null, 'label' => ['ro' => 'Reparații', 'ru' => ''], 'url' => '/reparatii', 'child' => false],
            ])
            ->call('indent', 1)->call('indent', 0)
            ->call('save')->assertHasNoErrors();

        $blog = MenuItem::where('url', '/blog')->first();
        $this->assertNull($blog->parent_id);
        $this->assertSame($blog->id, MenuItem::where('url', '/reparatii')->value('parent_id'));

        Livewire::actingAs($this->user(Role::Editor))->test(Edit::class)
            ->set('form.title.ro', 'Cum alegi o centrală')
            ->set('form.type', Page::TYPE_POST)
            ->call('save')->assertHasNoErrors();
        $post = Page::where('slug', 'cum-alegi-o-centrala')->first();
        $this->assertTrue($post->isPost());
        $this->assertNotNull($post->published_at);

        Livewire::actingAs($this->user(Role::Editor))->test(Edit::class)
            ->set('form.title.ro', 'Blog')->set('form.slug', 'blog')
            ->call('save')->assertHasErrors('form.slug');
    }

    public function test_seeder_groups_service_articles_under_blog(): void
    {
        foreach (['reduceri', 'kazinst-service', 'punere-in-functiune', 'deservire-tehnica', 'reparatii', 'contacte'] as $i => $slug) {
            Page::create(['slug' => $slug, 'title' => ['ro' => $slug]]);
            MenuItem::create(['location' => 'main', 'label' => ['ro' => $slug], 'url' => '/'.$slug, 'sort' => $i]);
        }

        $this->seed(BlogSeeder::class);
        $this->seed(BlogSeeder::class); // idempotent

        $tree = MenuItem::tree('main');
        $this->assertSame(['/reduceri', '/kazinst-service', '/blog', '/contacte'], $tree->pluck('url')->all());
        $this->assertSame(['/punere-in-functiune', '/deservire-tehnica', '/reparatii'], $tree[2]->children->pluck('url')->all());
        $this->assertSame(3, Page::posts()->count());
    }
}
