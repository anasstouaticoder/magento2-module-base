<?php
/**
 * Copyright (c) 2023
 * MIT License
 * Module AnassTouatiCoder_Base
 * Author Anass TOUATI anass1touati@gmail.com
 */
declare(strict_types=1);

namespace AnassTouatiCoder\Base\Block\Adminhtml\Form;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

class ColorPicker extends Field
{
    /**
     * @inheritDoc
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $element->addCustomAttribute('data-hex', 'true');
        $element->addCustomAttribute(
            'data-mage-init',
            $this->_escaper->escapeHtmlAttr('{"AnassTouatiCoder_Base/js/color-picker":{}}')
        );

        return parent::_getElementHtml($element);
    }
}
