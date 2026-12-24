<?php

use Contao\Backend;
use Contao\DataContainer;
use Contao\DC_Table;
use Contao\System;

$GLOBALS['TL_DCA']['tl_editorial_workflow_log'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'closed' => true,
        'notEditable' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid,ptable' => 'index',
            ],
        ],
    ],
    // List
    'list' => array
    (
        'sorting' => array
        (
            'mode' => DataContainer::MODE_SORTABLE,
            'fields' => array('tstamp', 'id'),
            'panelLayout' => 'search,filter,sort,limit',
            'defaultSearchField' => 'comment'
        ),
        'label' => array
        (
            'fields' => array('id'),
            'format' => '%s',
            'showColumns' => false,
        ),
        'global_operations' => array
        (
            'all' => array
            (
                'label' => &$GLOBALS['TL_LANG']['MSC']['all'],
                'href' => 'act=select',
                'class' => 'header_edit_all',
                'attributes' => 'onclick="Backend.getScrollOffset()" accesskey="e"'
            )
        ),
        'operations' => [
            'show',
            'delete'
        ],
    ),
    'fields' => [
        'id' => [
            'sql' => "int(10) unsigned NOT NULL auto_increment",
        ],
        'tstamp' => [
            'label' => &$GLOBALS['TL_LANG']['tl_editorial_workflow_log']['tstamp'],
            'filter' => true,
            'sorting' => true,
            'flag' => DataContainer::SORT_DAY_DESC,
            'eval' => ['rgxp' => 'dateline'],
            'sql' => "int(10) unsigned NOT NULL default 0",
        ],
        'pid' => [
            'label' => &$GLOBALS['TL_LANG']['tl_editorial_workflow_log']['pid'],
            'sql' => "int(10) unsigned NOT NULL default 0",
        ],
        'ptable' => [
            'label' => &$GLOBALS['TL_LANG']['tl_editorial_workflow_log']['ptable'],
            'sorting' => true,
            'filter' => true,
            'search' => true,
            'sql' => "varchar(64) NOT NULL default ''",
        ],
        'user_id' => [
            'label' => &$GLOBALS['TL_LANG']['tl_editorial_workflow_log']['user_id'],
            'sorting' => true,
            'filter' => true,
            'search' => true,
            'foreignKey' => 'tl_user.username',
            'sql' => "int(10) unsigned NOT NULL default 0",
        ],
        'from_status' => [
            'label' => &$GLOBALS['TL_LANG']['tl_editorial_workflow_log']['from_status'],
            'sorting' => true,
            'filter' => true,
            'search' => true,
            'sql' => "varchar(32) NOT NULL default ''",
        ],
        'to_status' => [
            'label' => &$GLOBALS['TL_LANG']['tl_editorial_workflow_log']['to_status'],
            'sorting' => true,
            'filter' => true,
            'search' => true,
            'sql' => "varchar(32) NOT NULL default ''",
        ],
        'comment' => [
            'label' => &$GLOBALS['TL_LANG']['tl_editorial_workflow_log']['comment'],
            'sorting' => true,
            'filter' => true,
            'search' => true,
            'sql' => "text NULL",
        ],
        'version' => [
            'label' => &$GLOBALS['TL_LANG']['tl_editorial_workflow_log']['version'],
            'sorting' => true,
            'filter' => true,
            'search' => true,
            'sql' => "int(10) unsigned NOT NULL default 0",
        ],
        'ip' => [
            'label' => &$GLOBALS['TL_LANG']['tl_editorial_workflow_log']['ip'],
            'sorting' => true,
            'filter' => true,
            'search' => true,
            'sql' => "varchar(45) NOT NULL default ''",
        ],
    ],
];
