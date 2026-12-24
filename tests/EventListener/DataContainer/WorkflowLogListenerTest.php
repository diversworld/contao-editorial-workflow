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

namespace Diversworld\ContaoEditorialWorkflow\Tests\EventListener\DataContainer;

use Contao\DataContainer;
use Contao\TestCase\ContaoTestCase;
use Diversworld\ContaoEditorialWorkflow\EventListener\DataContainer\WorkflowLogListener;

class WorkflowLogListenerTest extends ContaoTestCase
{
    private WorkflowLogListener $listener;
    private DataContainer $dc;

    protected function setUp(): void
    {
        parent::setUp();

        $this->listener = new WorkflowLogListener();
        $this->dc = $this->createMock(DataContainer::class);

        $GLOBALS['TL_CONFIG']['datimFormat'] = 'd.m.Y H:i';
        $GLOBALS['TL_LANG']['MSC']['workflow_status_ref'] = [
            'draft' => 'Entwurf',
            'review' => 'In Prüfung',
            'approved' => 'Freigegeben',
            'published' => 'Veröffentlicht',
            'rejected' => 'Abgelehnt',
        ];
    }

    public function testOnLabelRendersCorrectMarkup(): void
    {
        $row = [
            'id' => 1,
            'tstamp' => 1700000000,
            'ptable' => 'tl_page',
            'user_id' => 0,
            'from_status' => 'draft',
            'to_status' => 'review',
            'comment' => '',
        ];

        $result = $this->listener->onLabel($row, '', $this->dc, []);
        $html = \is_object($result) && property_exists($result, 'htmlLabel') ? $result->htmlLabel : (string) $result;

        if (class_exists('Contao\CoreBundle\DataContainer\RecordLabel')) {
            $this->assertInstanceOf('Contao\CoreBundle\DataContainer\RecordLabel', $result);
            $this->assertNotNull($result->htmlLabel);
        }

        $this->assertStringNotContainsString('tl_content_left', $html);
        $this->assertStringNotContainsString('style=', $html);
        $this->assertStringContainsString('<span class="tl_gray">[1]</span>', $html);
        $this->assertStringContainsString('<span class="tl_gray">[tl_page]</span>', $html);
        $this->assertStringContainsString('Entwurf &rarr; In Prüfung', $html);
    }

    public function testOnLabelWithComment(): void
    {
        $row = [
            'id' => 5,
            'tstamp' => 1700000000,
            'ptable' => 'tl_article',
            'user_id' => 0,
            'from_status' => 'review',
            'to_status' => 'approved',
            'comment' => 'Bitte freigeben.',
        ];

        $result = $this->listener->onLabel($row, '', $this->dc, []);
        $html = \is_object($result) && property_exists($result, 'htmlLabel') ? $result->htmlLabel : (string) $result;

        if (class_exists('Contao\CoreBundle\DataContainer\RecordLabel')) {
            $this->assertInstanceOf('Contao\CoreBundle\DataContainer\RecordLabel', $result);
            $this->assertNotNull($result->htmlLabel);
        }

        $this->assertStringContainsString('Bitte freigeben.', $html);
        $this->assertStringContainsString('Entwurf' === $row['from_status'] ? 'Entwurf' : 'In Prüfung', $html);
        $this->assertStringContainsString('&rarr; Freigegeben', $html);
    }
}
