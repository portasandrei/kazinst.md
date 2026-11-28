<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Hand-written page content: Russian versions of the service pages (on WordPress their "RU" fields held
 * the Romanian text) and a partner logo grid that replaces images hotlinked from another site.
 * Run after `kazinst:import` (the import copies the WordPress fields again).
 */
class PageContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $slug => $content) {
            Page::where('slug', $slug)->first()?->setTranslation('content', 'ru', $content)->save();
        }

        Page::where('slug', 'parteneri')->first()?->setTranslations('content', [
            'ro' => '<h2>Partenerii noștri</h2><p>Lucrăm direct cu producătorii și distribuitorii oficiali, de aceea oferim garanție și piese de schimb originale.</p>'.$this->partnerLogos(),
            'ru' => '<h2>Наши партнёры</h2><p>Мы работаем напрямую с производителями и официальными дистрибьюторами, поэтому даём гарантию и используем оригинальные запчасти.</p>'.$this->partnerLogos(),
        ])->save();
    }

    private function partnerLogos(): string
    {
        $logos = ['beretta-logo.webp' => 'Beretta', 'ferolli-logo.webp' => 'Ferroli', 'bosch-logo.png' => 'Bosch', 'immergas-logo.webp' => 'Immergas',
            'buderus-logo.png' => 'Buderus', 'baxi-logo.png' => 'BAXI', 'vaillant-logo.png' => 'Vaillant', 'thermona-logo.png' => 'Thermona'];

        return '<figure>'.collect($logos)->map(fn ($alt, $file) => '<img src="/storage/media/2026/05/'.$file.'" alt="'.$alt.'" />')->implode('').'</figure>';
    }

    /** @return array<string, string> slug => HTML */
    private function pages(): array
    {
        $contact = '<h3>Для получения дополнительной информации об обслуживании котлов — свяжитесь с нами</h3>';

        return [
            'contacte' => <<<'HTML'
<h2>Контакты</h2>
<h2>мун. Кишинев, ул. Лунка Бычулуй 26/1<br />Пн–Пт: 08:00–18:00<br />Сб: 08:00–14:00<br />Вс: выходной</h2>
<h2>+373 22 866 877<br />+373 61 000 536<br />+373 61 000 537</h2>
<h2><b>Facebook</b><br /><b>Instagram</b><br />info@kazinst.md</h2>
<img src="/storage/media/2024/06/Screenshot-2024-06-02-at-22-42-01-Contributions-by-Kazinst-1.png" alt="Kazinst" />
HTML,

            'reparatii' => <<<HTML
<p><strong>РЕМОНТ</strong></p>
<p>Ремонт котла — это комплекс работ и операций по устранению выявленных несоответствий и неисправностей, чтобы вернуть котёл к номинальным рабочим параметрам в соответствии с техническими требованиями и руководствами по ремонту производителя.</p>
<p><strong>Мы используем только оригинальные запчасти!</strong> Оригинальные запчасти разработаны специально для этого оборудования и гарантируют надёжную и правильную работу. Качество каждой детали проверяют наши специалисты с соблюдением стандартов соответствия и требований безопасности. Детали поставляются в оригинальной упаковке с логотипом, кодом и изображением детали.</p>
{$contact}
HTML,

            'deservire-tehnica' => <<<HTML
<p><img src="/storage/media/2024/05/webpc-passthru-2-594x594.webp" alt="Техническое обслуживание котла" /></p>
<p><strong>ТЕХНИЧЕСКОЕ ОБСЛУЖИВАНИЕ КОТЛА</strong></p>
<p>Ревизия котла — это комплекс операций, который поддерживает его рабочие параметры и безопасную работу в соответствии с руководствами по обслуживанию производителя. Она включает очистку основных узлов котла и предупреждает возможные поломки. Ревизию котла рекомендуется проводить ежегодно.</p>
<p><strong>Что даёт регулярная ревизия:</strong></p>
<ul>
<li>Продлевает срок службы котла</li>
<li>Предупреждает появление неисправностей</li>
<li>Сохраняет расход природного газа в пределах, заявленных производителем</li>
<li>Обеспечивает безопасную работу котла</li>
</ul>
<p><strong>Что входит в техническое обслуживание:</strong></p>
<ul>
<li>Проверка работы котла на отопление и ГВС до снятия крышек</li>
<li>Снятие передней панели и визуальный осмотр узлов котла</li>
<li>Очистка электродов розжига / ионизации, горелки и газовых форсунок, а также первичного теплообменника</li>
<li>Отсечение котла от системы (где возможно) и слив для восстановления давления воздуха в расширительном баке</li>
<li>Проверка калибровки датчика давления</li>
<li>Восстановление давления в котле / системе и удаление воздуха</li>
<li>Проверка работы котла на отопление и горячее водоснабжение</li>
<li>Проверка давления газа в рабочем режиме</li>
<li>Анализ дымовых газов при ревизии с выдачей разрешения на эксплуатацию (AF)</li>
</ul>
<p><strong>По результатам этих работ выдаётся разрешение на эксплуатацию (AF).</strong></p>
{$contact}
HTML,

            'punere-in-functiune' => <<<HTML
<p><strong>ВВОД В ЭКСПЛУАТАЦИЮ (PIF)</strong></p>
<p><strong>Что такое ввод в эксплуатацию?</strong></p>
<p>Ввод в эксплуатацию — это сервисный выезд при первом запуске котла.</p>
<p>Цель — проверить, что котёл соответствует требованиям безопасной работы по действующим правилам и техническим нормам, и настроить его под помещение, которое он обслуживает.</p>
<p>Разрешение (допуск) на эксплуатацию — это проверка и подтверждение результатов измерений и испытаний, выполненных при первом запуске котла или при его периодических технических проверках. Оно подтверждает, что котёл работает безопасно и в соответствии с действующими правилами и техническими нормами.</p>
<p><strong>Гарантия на котёл действует при условии его ввода в эксплуатацию (PIF) и получения допуска к эксплуатации (AF).</strong></p>
{$contact}
HTML,

            'kazinst-service' => <<<'HTML'
<img src="/storage/media/2024/07/Screenshot-2024-06-02-at-22-42-01-Contributions-by-Kazinst-1-1-1024x522.png" alt="Kazinst" />
<h2>Kazinst.md — компания из Кишинева, которая продаёт и обслуживает оборудование для отопления и охлаждения: котлы, бойлеры, насосы, кондиционеры и горелки. Мы предлагаем широкий выбор продукции известных брендов — Viessmann, Vaillant, De Dietrich, Ariston и других. Kazinst выполняет полный цикл работ по монтажу, обслуживанию и ремонту силами опытных инженеров. Мы используем только оригинальные запчасти, чтобы гарантировать качество и надёжность наших услуг.</h2>
HTML,

            'reduceri' => '<h2>Скидки</h2>',
        ];
    }
}
