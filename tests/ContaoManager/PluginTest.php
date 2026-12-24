<?php

declare(strict_types=1);

/*
 * This file is part of Editorial Workflow.
 *
 * (c) Eckhard Becker <info@diversworld.eu>
 * @license GPL-3.0-or-later
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/diversworld/contao-editorial-workflow
 */

namespace Diversworld\ContaoEditorialWorkflow\Tests\ContaoManager;

use Contao\CoreBundle\ContaoCoreBundle;
use Contao\ManagerPlugin\Bundle\Config\BundleConfig;
use Contao\ManagerPlugin\Bundle\Parser\DelegatingParser;
use Contao\TestCase\ContaoTestCase;
use Diversworld\ContaoEditorialWorkflow\ContaoManager\Plugin;
use Diversworld\ContaoEditorialWorkflow\DiversworldContaoEditorialWorkflow;

class PluginTest extends ContaoTestCase
{
    /**
     * Test Contao manager plugin class instantiation.
     */
    public function testInstantiation(): void
    {
        $this->assertInstanceOf(Plugin::class, new Plugin());
    }

    /**
     * Test returns the bundles.
     */
    public function testGetBundles(): void
    {
        $plugin = new Plugin();

        /** @var array $bundles */
        $bundles = $plugin->getBundles(new DelegatingParser());

        $expectedLoadAfter = [
            ContaoCoreBundle::class,
            \Contao\NewsBundle\ContaoNewsBundle::class,
            \Contao\CalendarBundle\ContaoCalendarBundle::class,
            \Contao\FaqBundle\ContaoFaqBundle::class,
            \Contao\NewsletterBundle\ContaoNewsletterBundle::class,
        ];

        if (class_exists(\Terminal42\NotificationCenterBundle\Terminal42NotificationCenterBundle::class)) {
            $expectedLoadAfter[] = \Terminal42\NotificationCenterBundle\Terminal42NotificationCenterBundle::class;
        }

        $this->assertCount(1, $bundles);
        $this->assertInstanceOf(BundleConfig::class, $bundles[0]);
        $this->assertSame(DiversworldContaoEditorialWorkflow::class, $bundles[0]->getName());
        $this->assertEqualsCanonicalizing($expectedLoadAfter, $bundles[0]->getLoadAfter());
    }
}
