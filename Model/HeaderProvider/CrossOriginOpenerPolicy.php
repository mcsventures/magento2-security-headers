<?php
declare(strict_types=1);

namespace Mconnect\SecurityHeaders\Model\HeaderProvider;

use Magento\Framework\App\Response\HeaderProvider\HeaderProviderInterface;
use Mconnect\SecurityHeaders\Model\Config;
use Mconnect\SecurityHeaders\Model\Config\Source\CrossOriginOpenerPolicy as Source;

class CrossOriginOpenerPolicy implements HeaderProviderInterface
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
        return $this->config->isSetFlag('coop/enabled')
            && in_array($this->config->getValue('coop/value'), Source::VALUES, true);
    }

    /**
     * @return string
     */
    public function getName()
    {
        return 'Cross-Origin-Opener-Policy';
    }

    /**
     * @return string
     */
    public function getValue()
    {
        return $this->config->getValue('coop/value');
    }
}
