<?php

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\AttributeValue;

class FixBrandsTest extends ShopTestCase
{
    public function test_wrong_brand_tags_are_replaced_by_the_brand_in_the_name(): void
    {
        $attr = Attribute::create(['slug' => 'producator_cazane', 'name' => ['ro' => 'Producător']]);
        $viessmann = AttributeValue::create(['attribute_id' => $attr->id, 'slug' => 'viessmann', 'value' => ['ro' => 'Viessmann']]);

        $eca = $this->product(['name' => ['ro' => 'Centrala pe gaz E.C.A Gelios Plus 24 kW']]);
        $vitodens = $this->product(['name' => ['ro' => 'Centrala Vitodens 050-W 25 kW']]);
        $eca->attributeValues()->attach($viessmann->id);
        $vitodens->attributeValues()->attach($viessmann->id);

        $this->artisan('kazinst:fix-brands')->assertSuccessful();
        $this->artisan('kazinst:fix-brands')->expectsOutputToContain('Fixed 0 products')->assertSuccessful(); // idempotent

        $this->assertSame(['E.C.A'], $eca->fresh()->attributeValues->map(fn ($v) => $v->getTranslation('value', 'ro'))->all());
        $this->assertSame(['Viessmann'], $vitodens->fresh()->attributeValues->map(fn ($v) => $v->getTranslation('value', 'ro'))->all());
    }
}
