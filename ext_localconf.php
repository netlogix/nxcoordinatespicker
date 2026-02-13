<?php

declare(strict_types=1);

use Netlogix\Nxcoordinatespicker\Form\Element\CoordinatesPickerElement;

defined('TYPO3') || die();

$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][CoordinatesPickerElement::class] = [
    'nodeName' => 'coordinatesPickerElement',
    'priority' => 40,
    'class' => CoordinatesPickerElement::class,
];
