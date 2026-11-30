<?php

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\AttributeValue;

class FixSpecTablesTest extends ShopTestCase
{
    private function table(array $rows): string
    {
        return '<p>Intro.</p><table><tbody>'.collect($rows)->map(fn ($v, $k) => "<tr><td>{$k}</td><td>{$v}</td></tr>")->implode('').'</tbody></table>';
    }

    public function test_copied_short_description_specs_are_removed_and_the_matching_table_kept(): void
    {
        $other = $this->product(['description' => ['ro' => $this->table(['Puterea nominală' => '30 kW', 'Zona încălzită' => '300 m2', 'Randament' => '90 %', 'Greutate' => '30 kg'])]]);
        $city = $this->product([
            'name' => ['ro' => 'Centrala termica Beretta City 24 kW'],
            'short_description' => ['ro' => '<p>Puterea nominală 25 kW<br />Zona încălzită 250 m2<br />Randament 91,2 %<br />Greutate 30 kg</p>'],
            'description' => ['ro' => $this->table(['Puterea nominală' => '24 kW', 'Zona încălzită' => '240 m2', 'Randament' => '91,4 %', 'Greutate' => '30 kg'])],
        ]);

        $this->artisan('kazinst:fix-spec-tables')->assertSuccessful();
        $this->artisan('kazinst:fix-spec-tables')->expectsOutputToContain('Fixed 0 products')->assertSuccessful();

        $city->refresh();
        $this->assertSame('', (string) $city->getTranslation('short_description', 'ro', false));
        $this->assertStringContainsString('24 kW', $city->getTranslation('description', 'ro'));
        $this->assertStringNotContainsString('25 kW', $city->getTranslation('description', 'ro'));
        $this->assertNotNull($other->fresh());
    }

    public function test_short_description_wins_when_only_it_matches_the_product(): void
    {
        $this->product(['description' => ['ro' => $this->table(['Puterea nominală' => '1', 'Tip centrală' => 'x', 'Randament' => '1', 'Greutate' => '1'])]]);
        $ciao = $this->product([
            'name' => ['ro' => 'Centrala in condensare Beretta Ciao X 25C'],
            'short_description' => ['ro' => $this->table(['Puterea nominală' => '24 kW', 'Tip centrală' => 'În condensare', 'Randament' => '108,4 %', 'Greutate' => '38 kg'])],
            'description' => ['ro' => $this->table(['Puterea nominală' => '25 kW', 'Tip centrală' => 'Tradițional gaze', 'Randament' => '91,2 %', 'Greutate' => '30 kg'])],
        ]);
        // short description that is a table plus intro text is not "only specs": make it pure specs
        $ciao->setTranslation('short_description', 'ro', str_replace('<p>Intro.</p>', '', $ciao->getTranslation('short_description', 'ro')))->save();

        $this->artisan('kazinst:fix-spec-tables')->assertSuccessful();

        $ciao->refresh();
        $this->assertSame('', (string) $ciao->getTranslation('short_description', 'ro', false));
        $this->assertStringContainsString('În condensare', $ciao->getTranslation('description', 'ro'));
        $this->assertStringContainsString('<p>Intro.</p>', $ciao->getTranslation('description', 'ro'));
    }

    public function test_boiler_type_tag_follows_the_spec_table(): void
    {
        $attr = Attribute::create(['slug' => 'tip_cazan', 'name' => ['ro' => 'Tipul cazan']]);
        $classic = AttributeValue::create(['attribute_id' => $attr->id, 'slug' => 'clasic', 'value' => ['ro' => 'Clasic']]);
        $condensing = AttributeValue::create(['attribute_id' => $attr->id, 'slug' => 'in-condensare', 'value' => ['ro' => 'In condensare']]);
        $p = $this->product(['description' => ['ro' => $this->table(['Tip centrală' => 'Tradițional gaze', 'Randament' => '91 %'])]]);
        $p->attributeValues()->attach($condensing->id);

        $this->artisan('kazinst:fix-spec-tables')->assertSuccessful();

        $this->assertSame([$classic->id], $p->fresh()->attributeValues->pluck('id')->all());
    }
}
