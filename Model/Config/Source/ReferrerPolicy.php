<?php
declare(strict_types=1);

namespace Mconnect\SecurityHeaders\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class ReferrerPolicy implements OptionSourceInterface
{
    public const VALUES = [
        'no-referrer',
        'no-referrer-when-downgrade',
        'origin',
        'origin-when-cross-origin',
        'same-origin',
        'strict-origin',
        'strict-origin-when-cross-origin',
        'unsafe-url',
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
