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

namespace Diversworld\ContaoEditorialWorkflow\Tests\Dashboard;

use Contao\CoreBundle\Csrf\ContaoCsrfTokenManager;
use Contao\TestCase\ContaoTestCase;
use Diversworld\ContaoEditorialWorkflow\Dashboard\ApprovalDashboard;
use Diversworld\ContaoEditorialWorkflow\Workflow\WorkflowManager;
use Diversworld\ContaoEditorialWorkflow\Workflow\WorkflowStatus;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Twig\Environment as TwigEnvironment;

class ApprovalDashboardTest extends ContaoTestCase
{
    private WorkflowManager&MockObject $workflowManager;
    private RequestStack $requestStack;
    private RouterInterface&MockObject $router;
    private ContaoCsrfTokenManager&MockObject $csrfTokenManager;
    private Connection&MockObject $db;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workflowManager = $this->createMock(WorkflowManager::class);
        $this->requestStack = new RequestStack();
        $this->router = $this->createMock(RouterInterface::class);
        $this->csrfTokenManager = $this->createMock(ContaoCsrfTokenManager::class);
        $this->db = $this->createMock(Connection::class);

        $GLOBALS['TL_LANG']['MSC']['editorial_workflow_dashboard'] = [
            'headline' => 'Freizugebende Beiträge',
            'table' => 'Bereich',
            'record' => 'Beitrag',
            'date' => 'Geändert',
            'edit' => 'Bearbeiten',
            'approve' => 'Freigeben',
            'publish' => 'Veröffentlichen',
            'empty' => 'Es liegen keine Beiträge zur Freigabe vor.',
        ];

        $GLOBALS['TL_LANG']['MSC']['totalPages'] = 'Seite %s von %s';
        $GLOBALS['TL_LANG']['MSC']['first'] = '<< Erste';
        $GLOBALS['TL_LANG']['MSC']['previous'] = '< Vorherige';
        $GLOBALS['TL_LANG']['MSC']['next'] = 'Nächste >';
        $GLOBALS['TL_LANG']['MSC']['last'] = 'Letzte >>';
        $GLOBALS['TL_LANG']['MSC']['goToPage'] = 'Gehe zu Seite %s';
        $GLOBALS['TL_LANG']['MSC']['pagination'] = 'Pagination';
    }

    public function testRenderReturnsEmptyStringWithoutPermissions(): void
    {
        $this->workflowManager->method('canReview')->willReturn(false);
        $this->workflowManager->method('canPublish')->willReturn(false);

        $dashboard = $this->createDashboard();

        $this->assertSame('', $dashboard->render(true));
    }

    public function testRenderReturnsEmptyMessageWhenNoRecords(): void
    {
        $this->workflowManager->method('canReview')->willReturn(true);
        $this->workflowManager->method('canPublish')->willReturn(false);
        $this->workflowManager->method('getPendingReviewRecords')->with(0)->willReturn([]);

        $dashboard = $this->createDashboard();
        $html = $dashboard->render(true);

        $this->assertStringContainsString('Es liegen keine Beiträge zur Freigabe vor.', $html);
    }

    public function testRenderWithoutPaginationWhenRecordsWithinLimit(): void
    {
        $this->workflowManager->method('canReview')->willReturn(true);
        $this->workflowManager->method('canPublish')->willReturn(false);

        $records = [];
        for ($i = 1; $i <= 5; ++$i) {
            $records[] = [
                'table' => 'tl_news',
                'id' => $i,
                'status' => WorkflowStatus::STATUS_REVIEW,
                'title' => 'News #' . $i,
                'tstamp' => 1700000000 + $i,
            ];
        }

        $this->workflowManager->method('getPendingReviewRecords')->with(0)->willReturn($records);

        $dashboard = $this->createDashboard();
        $html = $dashboard->render(true);

        $this->assertStringContainsString('Freizugebende Beiträge (5)', $html);
        $this->assertStringContainsString('News #1', $html);
        $this->assertStringContainsString('News #5', $html);
        $this->assertStringNotContainsString('tl_pagination', $html);
    }

    public function testRenderWithPaginationOnStartPage(): void
    {
        $this->workflowManager->method('canReview')->willReturn(true);
        $this->workflowManager->method('canPublish')->willReturn(false);

        $records = [];
        for ($i = 1; $i <= 15; ++$i) {
            $records[] = [
                'table' => 'tl_news',
                'id' => $i,
                'status' => WorkflowStatus::STATUS_REVIEW,
                'title' => 'News #' . $i,
                'tstamp' => 1700000000 + $i,
            ];
        }

        $this->workflowManager->method('getPendingReviewRecords')->with(0)->willReturn($records);

        // Request page 1
        $request = Request::create('/contao?main=be_welcome');
        $this->requestStack->push($request);

        $dashboard = $this->createDashboard();
        $html = $dashboard->render(true);

        $this->assertStringContainsString('Freizugebende Beiträge (15)', $html);
        $this->assertStringContainsString('tl_pagination', $html);
        $this->assertStringContainsString('Seite 1 von 2', $html);
        $this->assertStringContainsString('News #1', $html);
        $this->assertStringContainsString('News #10', $html);
        $this->assertStringNotContainsString('News #11', $html);

        // Request page 2
        $requestPage2 = Request::create('/contao?main=be_welcome&page_ew=2');
        $this->requestStack->pop();
        $this->requestStack->push($requestPage2);

        $htmlPage2 = $dashboard->render(true);
        $this->assertStringContainsString('Seite 2 von 2', $htmlPage2);
        $this->assertStringContainsString('News #11', $htmlPage2);
        $this->assertStringContainsString('News #15', $htmlPage2);
        $this->assertStringNotContainsString('News #10', $htmlPage2);
    }

    public function testRenderWithTwigPagination(): void
    {
        $this->workflowManager->method('canReview')->willReturn(true);
        $this->workflowManager->method('canPublish')->willReturn(false);

        $records = [];
        for ($i = 1; $i <= 12; ++$i) {
            $records[] = [
                'table' => 'tl_news',
                'id' => $i,
                'status' => WorkflowStatus::STATUS_REVIEW,
                'title' => 'News #' . $i,
                'tstamp' => 1700000000 + $i,
            ];
        }

        $this->workflowManager->method('getPendingReviewRecords')->with(0)->willReturn($records);

        $twig = $this->createMock(TwigEnvironment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with('@Contao/backend/component/_pagination.html.twig', $this->anything())
            ->willReturn('<nav class="tl_pagination twig_rendered"></nav>');

        $dashboard = $this->createDashboard(twig: $twig);
        $html = $dashboard->render(true);

        $this->assertStringContainsString('Freizugebende Beiträge (12)', $html);
        $this->assertStringContainsString('twig_rendered', $html);
    }

    private function createDashboard(?TwigEnvironment $twig = null): ApprovalDashboard
    {
        return new ApprovalDashboard(
            $this->workflowManager,
            $this->requestStack,
            $this->router,
            $this->csrfTokenManager,
            $this->db,
            ['tl_news'],
            'csrf_token_name',
            null,
            $twig,
        );
    }
}
