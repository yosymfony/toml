<?php

/*
 * This file is part of the Yosymfony\Toml package.
 *
 * (c) YoSymfony <http://github.com/yosymfony>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Yosymfony\Toml\tests;

use PHPUnit\Framework\TestCase;
use Yosymfony\Toml\KeyStore;
use Yosymfony\Toml\Toml;

class ManyKeysTest extends TestCase
{
    /**
     * Key uniqueness must still hold when there are many keys. The KeyStore
     * used to check uniqueness with in_array() (O(n) per lookup, O(n^2) for n
     * keys); it now uses a set lookup, so this both stays correct and avoids
     * the quadratic blow-up.
     */
    public function testManyKeysStillEnforceUniqueness()
    {
        $store = new KeyStore();

        for ($i = 0; $i < 2000; ++$i) {
            $this->assertTrue($store->isValidKey("k$i"));
            $store->addKey("k$i");
        }

        // Every previously added key is now rejected as a duplicate.
        $this->assertFalse($store->isValidKey('k0'));
        $this->assertFalse($store->isValidKey('k1999'));

        // A brand new key is still accepted.
        $this->assertTrue($store->isValidKey('k2000'));
    }

    public function testParsingManyTablesPreservesData()
    {
        $toml = '';
        for ($i = 0; $i < 1000; ++$i) {
            $toml .= "[t$i]\nvalue = $i\n";
        }

        $result = Toml::parse($toml);

        $this->assertCount(1000, $result);
        $this->assertSame(0, $result['t0']['value']);
        $this->assertSame(999, $result['t999']['value']);
    }

    public function testDuplicateTableIsStillRejectedWithManyTables()
    {
        $this->expectException(\Yosymfony\Toml\Exception\ParseException::class);

        $toml = '';
        for ($i = 0; $i < 500; ++$i) {
            $toml .= "[t$i]\nvalue = $i\n";
        }
        // Re-declare an existing table: must still be detected as a duplicate.
        $toml .= "[t0]\nother = 1\n";

        Toml::parse($toml);
    }
}
