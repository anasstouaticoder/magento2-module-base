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

class Toggle extends Field
{
    /**
     * Render element value as a toggle switch
     *
     * @param  AbstractElement $element
     * @return string
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $id = $element->getHtmlId();
        $name = $element->getName();
        $disabled = $element->getDisabled() ? ' disabled="disabled"' : '';
        $checked = $element->getValue() ? ' checked="checked"' : '';

        return '<div class="admin__field-control toggle-switch">'
            . '<input type="hidden" name="' . $name . '" value="0"' . $disabled . ' />'
            . '<div class="switch"><input type="checkbox" id="' . $id . '" name="' . $name . '"'
            . ' class="admin__control-checkbox" value="1"' . $checked . $disabled . ' />'
            . '<label class="switch-label" for="' . $id . '"></label></div></div>';
    }
}
