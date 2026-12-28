<?php
/**
 * For the full copyright and license information, please view the
 * docs/licenses/LICENSE.txt file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Tests\Unit\Adapter\Cache;

use PHPUnit\Framework\TestCase;
use PrestaShop\PrestaShop\Adapter\Cache\CombineCompressCacheConfiguration;
use PrestaShop\PrestaShop\Adapter\Configuration;
use PrestaShop\PrestaShop\Adapter\Tools;
use Symfony\Component\Filesystem\Filesystem;

class CombineCompressCacheConfigurationTest extends TestCase
{
    /**
     * @dataProvider getSmartCacheChanges
     */
    public function testUpdateConfigurationIncreasesTheVersionOfTheChangedCache(
        bool $smartCacheCss,
        bool $smartCacheJs,
        int $expectedCssVersion,
        int $expectedJsVersion
    ): void {
        $values = [
            'PS_CSS_THEME_CACHE' => true,
            'PS_JS_THEME_CACHE' => true,
            'PS_HTACCESS_CACHE_CONTROL' => false,
            'PS_CCCCSS_VERSION' => 3,
            'PS_CCCJS_VERSION' => 7,
        ];

        $configuration = $this->createMock(Configuration::class);
        $configuration->method('get')->willReturnCallback(
            function (string $key) use (&$values) {
                return $values[$key];
            }
        );
        $configuration->method('set')->willReturnCallback(
            function (string $key, $value) use (&$values, $configuration) {
                $values[$key] = $value;

                return $configuration;
            }
        );

        $combineCompressCacheConfiguration = new CombineCompressCacheConfiguration(
            $configuration,
            $this->createMock(Filesystem::class),
            $this->createMock(Tools::class),
            '/themes',
            'hummingbird'
        );

        $errors = $combineCompressCacheConfiguration->updateConfiguration([
            'smart_cache_css' => $smartCacheCss,
            'smart_cache_js' => $smartCacheJs,
            'apache_optimization' => false,
        ]);

        $this->assertSame([], $errors);
        $this->assertSame($smartCacheCss, $values['PS_CSS_THEME_CACHE']);
        $this->assertSame($smartCacheJs, $values['PS_JS_THEME_CACHE']);
        $this->assertSame($expectedCssVersion, $values['PS_CCCCSS_VERSION']);
        $this->assertSame($expectedJsVersion, $values['PS_CCCJS_VERSION']);
    }

    public static function getSmartCacheChanges(): iterable
    {
        yield 'nothing changed' => [true, true, 3, 7];
        yield 'only CSS changed' => [false, true, 4, 7];
        yield 'only JavaScript changed' => [true, false, 3, 8];
        yield 'both changed' => [false, false, 4, 8];
    }
}
