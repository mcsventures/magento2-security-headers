<?php
declare(strict_types=1);

namespace Mconnect\SecurityHeaders\Model\HeaderProvider;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\HeaderProvider\HeaderProviderInterface;
use Mconnect\SecurityHeaders\Model\Config;

/**
 * Strict-Transport-Security, only on HTTPS requests.
 */
class Hsts implements HeaderProviderInterface
{
    /**
     * @var Config
     */
    private $config;

    /**
     * @var HttpRequest
     */
    private $request;

    /**
     * @param Config $config
     * @param HttpRequest $request
     */
    public function __construct(Config $config, HttpRequest $request)
    {
        $this->config = $config;
        $this->request = $request;
    }

    /**
     * @return bool
     */
    public function canApply()
    {
        return $this->config->isSetFlag('hsts/enabled')
            && preg_match('/^\d+$/', $this->config->getValue('hsts/max_age')) === 1
            && $this->request->isSecure();
    }

    /**
     * @return string
     */
    public function getName()
    {
        return 'Strict-Transport-Security';
    }

    /**
     * @return string
     */
    public function getValue()
    {
        $value = 'max-age=' . ltrim($this->config->getValue('hsts/max_age'), '0');
        if ($value === 'max-age=') {
            $value = 'max-age=0';
        }
        if ($this->config->isSetFlag('hsts/include_subdomains')) {
            $value .= '; includeSubDomains';
        }
        if ($this->config->isSetFlag('hsts/preload')) {
            $value .= '; preload';
        }
        return $value;
    }
}
