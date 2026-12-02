<?php
declare(strict_types=1);

namespace Mconnect\SecurityHeaders\Model\HeaderProvider;

use Magento\Framework\App\Response\HeaderProvider\HeaderProviderInterface;
use Mconnect\SecurityHeaders\Model\Config;

class XContentTypeOptions implements HeaderProviderInterface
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
        return $this->config->isSetFlag('nosniff/enabled');
    }

    /**
     * @return string
     */
    public function getName()
    {
        return 'X-Content-Type-Options';
    }

    /**
     * @return string
     */
    public function getValue()
    {
        return 'nosniff';
    }
}
