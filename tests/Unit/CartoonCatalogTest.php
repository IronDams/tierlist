<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Service\CartoonCatalogSeeder;
use PHPUnit\Framework\TestCase;

final class CartoonCatalogTest extends TestCase
{
    public function testCatalogHasExactlyTwentyFiveUniqueProvisionalEntries(): void
    {
        $catalog = CartoonCatalogSeeder::catalogData();

        self::assertCount(25, $catalog);
        self::assertCount(25, array_unique(array_column($catalog, 'slug')));

        foreach ($catalog as $item) {
            self::assertGreaterThanOrEqual(1990, $item['year']);
            self::assertLessThanOrEqual(2009, $item['year']);
        }

        $slugs = array_column($catalog, 'slug');
        foreach ([
            'tom-sawyer',
            'les-schtroumpfs',
            'inspecteur-gadget',
            'les-bisounours',
            'les-gummi',
            'il-etait-une-fois-la-vie',
            'la-bande-a-picsou',
            'tortues-ninja',
            'winnie-l-ourson',
            'tic-et-tac',
            'super-baloo',
        ] as $retired) {
            self::assertNotContains($retired, $slugs);
        }

        self::assertContains('beyblade', $slugs);
    }
}
