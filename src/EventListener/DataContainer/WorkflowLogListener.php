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

namespace Diversworld\ContaoEditorialWorkflow\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\Date;
use Contao\StringUtil;
use Contao\System;

class WorkflowLogListener
{
    #[AsCallback(table: 'tl_editorial_workflow_log', target: 'list.label.label')]
    public function onLabel($row, $label, DataContainer $dc, $args): string
    {
        $statusRef = $GLOBALS['TL_LANG']['MSC']['workflow_status_ref'] ?? [];

        $fromStatus = $row['from_status'] ?: 'draft';
        $toStatus = $row['to_status'] ?? '';

        $fromLabel = $statusRef[$fromStatus] ?? $fromStatus;
        $toLabel = $statusRef[$toStatus] ?? $toStatus;

        $date = Date::parse($GLOBALS['TL_CONFIG']['datimFormat'] ?? 'd.m.Y H:i', (int)($row['tstamp'] ?? 0));
        $user = '';

        if (!empty($row['user_id'])) {
            $userModel = System::importStatic('Contao\UserModel');
            if ($userModel !== null) {
                $userObj = $userModel->findByPk($row['user_id']);
                if ($userObj) {
                    $user = $userObj->username;
                }
            }
        }

        $html = sprintf(
            '<span class="tl_gray">[%s]</span> %s <span class="tl_gray">[%s]</span>%s<br>%s &rarr; %s',
            StringUtil::specialchars((string)($row['id'] ?? '-')),
            StringUtil::specialchars($date),
            StringUtil::specialchars((string)($row['ptable'] ?? '-')),
            $user !== '' ? sprintf(' <span class="tl_gray">%s</span>', StringUtil::specialchars($user)) : '',
            StringUtil::specialchars((string)$fromLabel),
            StringUtil::specialchars((string)$toLabel)
        );

        if (!empty($row['comment'])) {
            $html .= sprintf('<br><span class="tl_gray">%s</span>', nl2br(StringUtil::specialchars((string)$row['comment'])));
        }

        return $html;
    }
}
