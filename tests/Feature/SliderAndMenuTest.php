<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\Slides;
use App\Models\Slide;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

class SliderAndMenuTest extends ShopTestCase
{
    private function slide(array $attrs = []): Slide
    {
        return Slide::create($attrs + ['image' => 'slides/a.png', 'title' => ['ro' => 'Centrale pe gaz', 'ru' => 'Газовые котлы'], 'link' => '/categorie/centrale', 'button_label' => ['ro' => 'Vezi']]);
    }

    public function test_home_shows_active_slides_in_order_and_locale(): void
    {
        $this->slide(['sort' => 2, 'title' => ['ro' => 'Al doilea']]);
        $this->slide(['sort' => 1]);
        $this->slide(['sort' => 0, 'title' => ['ro' => 'Ascuns'], 'is_active' => false]);

        $this->get('/')->assertOk()->assertSeeInOrder(['Centrale pe gaz', 'Al doilea'])->assertDontSee('Ascuns');
        $this->get('/ru')->assertOk()->assertSee('Газовые котлы')->assertSee('/ru/categorie/centrale', false);
    }

    public function test_slider_admin_is_role_protected_and_saves(): void
    {
        $this->actingAs($this->user(Role::Editor))->get('/admin/slider')->assertOk();
        $this->actingAs($this->user(Role::Manager))->get('/admin/slider')->assertOk();

        $first = $this->slide(['sort' => 0]);
        $second = $this->slide(['sort' => 1, 'title' => ['ro' => 'B']]);

        Livewire::actingAs($this->user(Role::Editor))->test(Slides::class)
            ->call('move', $second->id, -1)
            ->call('edit', $first->id)
            ->set('title.ru', 'Новый заголовок')
            ->set('link', 'javascript:alert(1)')
            ->call('save')->assertHasErrors('link')
            ->set('link', '/categorie/boilere')
            ->call('save')->assertHasNoErrors()
            ->call('toggle', $second->id);

        $this->assertSame([$second->id, $first->id], Slide::orderBy('sort')->pluck('id')->all());
        $this->assertSame('Новый заголовок', $first->fresh()->getTranslation('title', 'ru'));
        $this->assertFalse($second->fresh()->is_active);
    }

    public function test_all_categories_page_and_menu_link(): void
    {
        $root = $this->category('centrale');
        $this->product([], $this->category('centrale-electrice', $root));

        $this->get('/categorii')->assertOk()->assertSee('Centrale-electrice')->assertSee('BreadcrumbList', false);
        $this->get('/ru/categorii')->assertOk();
        $this->get('/')->assertSee(localized_url('categorii'), false);
    }

    public function test_russian_pages_use_russian_city_and_currency(): void
    {
        $this->product([], $this->category());

        $this->get('/ru')->assertOk()->assertSee('Кишинев')->assertSee('лей')->assertDontSee('Luni–Vineri');
        $this->get('/')->assertOk()->assertSee('Chișinău')->assertSee('lei');
    }

    public function test_uploaded_slide_images_are_cropped_to_the_slider_proportions(): void
    {
        $editor = $this->user(Role::Editor);

        foreach ([[1600, 900], [900, 1600], [1200, 696]] as [$w, $h]) {
            $c = Livewire::actingAs($editor)->test(Slides::class)->call('create')
                ->set('upload', UploadedFile::fake()->image("foto-{$w}x{$h}.jpg", $w, $h));
            $path = $c->get('image');

            [$ow, $oh] = getimagesize(storage_path('app/public/media/'.$path));
            $this->assertStringEndsWith('.webp', $path);
            $this->assertEqualsWithDelta(1200 / 696, $ow / $oh, 0.01, "{$w}x{$h} became {$ow}x{$oh}");
            @unlink(storage_path('app/public/media/'.$path));
        }
    }
}
