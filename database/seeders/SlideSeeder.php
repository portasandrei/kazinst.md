<?php

namespace Database\Seeders;

use App\Models\Slide;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * The three header slides of the original kazinst.md home page.
 * Images ship in public/images/slides and are copied into the media root so they get WebP thumbnails.
 */
class SlideSeeder extends Seeder
{
    public function run(): void
    {
        $slides = [
            [
                'file' => 'slide-1.png', 'link' => '/categorie/podele-calde',
                'title' => ['ro' => 'Montaj podea caldă', 'ru' => 'Монтаж тёплого пола'],
                'subtitle' => ['ro' => 'Proiectăm și instalăm sisteme de încălzire în pardoseală, la cheie.', 'ru' => 'Проектируем и монтируем системы тёплого пола под ключ.'],
                'button_label' => ['ro' => 'Vezi produsele', 'ru' => 'Смотреть товары'],
                'image_alt' => ['ro' => 'Instalator Kazinst montând podea caldă', 'ru' => 'Мастер Kazinst монтирует тёплый пол'],
            ],
            [
                'file' => 'slide-2.png', 'link' => '/categorie/conditionere',
                'title' => ['ro' => 'Condiționere pentru casă și birou', 'ru' => 'Кондиционеры для дома и офиса'],
                'subtitle' => ['ro' => 'Răcire și încălzire eficientă, cu montaj profesional.', 'ru' => 'Эффективное охлаждение и обогрев с профессиональным монтажом.'],
                'button_label' => ['ro' => 'Alege un condiționer', 'ru' => 'Выбрать кондиционер'],
                'image_alt' => ['ro' => 'Condiționer Gree într-un living modern', 'ru' => 'Кондиционер Gree в современной гостиной'],
            ],
            [
                'file' => 'slide-3.png', 'link' => '/categorie/centrale',
                'title' => ['ro' => 'Centrale termice pe gaz', 'ru' => 'Газовые котлы'],
                'subtitle' => ['ro' => 'Beretta, Viessmann, Bosch și alte mărci, cu punere în funcțiune.', 'ru' => 'Beretta, Viessmann, Bosch и другие бренды, с вводом в эксплуатацию.'],
                'button_label' => ['ro' => 'Vezi centralele', 'ru' => 'Смотреть котлы'],
                'image_alt' => ['ro' => 'Centrală termică murală într-o baie', 'ru' => 'Настенный котёл в ванной комнате'],
            ],
        ];

        $target = storage_path('app/public/media/slides');
        File::ensureDirectoryExists($target);

        foreach ($slides as $i => $data) {
            $file = array_shift($data);
            $source = public_path('images/slides/'.$file);
            if (File::exists($source) && ! File::exists("{$target}/{$file}")) {
                File::copy($source, "{$target}/{$file}");
            }
            Slide::updateOrCreate(['image' => 'slides/'.$file], $data + ['sort' => $i, 'is_active' => true]);
        }
    }
}
