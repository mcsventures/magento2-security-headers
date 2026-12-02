<?php
declare(strict_types=1);

namespace Mconnect\SecurityHeaders\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class CrossOriginOpenerPolicy implements OptionSourceInterface
{
    public const VALUES = [
        'same-origin-allow-popups',
        'same-origin',
        'unsafe-none',
    ];

    /**
     * @return array
     */
    public function toOptionArray()
    {
        $options = [];
        foreach (self::VALUES as $value) {
            $options[] = ['value' => $value, 'label' => $value];
        }
        return $options;
    }
}
