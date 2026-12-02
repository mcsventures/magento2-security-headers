<?php
declare(strict_types=1);

namespace Mconnect\SecurityHeaders\Model\HeaderProvider;

use Magento\Framework\App\Response\HeaderProvider\HeaderProviderInterface;
use Mconnect\SecurityHeaders\Model\Config;

class PermissionsPolicy implements HeaderProviderInterface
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
        return $this->config->isSetFlag('permissions/enabled')
            && $this->config->getValue('permissions/value') !== '';
    }

    /**
     * @return string
     */
    public function getName()
    {
        return 'Permissions-Policy';
    }

    /**
     * @return string
     */
    public function getValue()
    {
        return $this->config->getValue('permissions/value');
    }
}
