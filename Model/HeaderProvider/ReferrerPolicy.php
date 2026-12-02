<?php
declare(strict_types=1);

namespace Mconnect\SecurityHeaders\Model\HeaderProvider;

use Magento\Framework\App\Response\HeaderProvider\HeaderProviderInterface;
use Mconnect\SecurityHeaders\Model\Config;
use Mconnect\SecurityHeaders\Model\Config\Source\ReferrerPolicy as Source;

class ReferrerPolicy implements HeaderProviderInterface
{
    /**
     * @var Config
     */
    private $config;

    /**
     * @param Config $config
     */
    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * @return bool
     */
    public function canApply()
    {
        return $this->config->isSetFlag('referrer/enabled')
            && in_array($this->config->getValue('referrer/value'), Source::VALUES, true);
    }

    /**
     * @return string
     */
    public function getName()
    {
        return 'Referrer-Policy';
    }

    /**
     * @return string
     */
    public function getValue()
    {
        return $this->config->getValue('referrer/value');
    }
}
