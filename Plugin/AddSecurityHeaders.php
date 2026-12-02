<?php
declare(strict_types=1);

namespace Mconnect\SecurityHeaders\Plugin;

use Magento\Framework\App\Area;
use Magento\Framework\App\Response\HeaderProvider\HeaderProviderInterface;
use Magento\Framework\App\State;
use Magento\Framework\HTTP\PhpEnvironment\Response;
use Mconnect\SecurityHeaders\Model\Config;

/**
 * Adds the configured security headers right before the response is sent.
 *
 * Works like Magento's own HeaderManager plugin, with two differences: a header that is already on the
 * response is left alone, and every name and value is checked before it is set.
 */
class AddSecurityHeaders
{
    /**
     * @var Config
     */
    private $config;

    /**
     * @var State
     */
    private $appState;

    /**
     * @var HeaderProviderInterface[]
     */
    private $providers;

    /**
     * @param Config $config
     * @param State $appState
     * @param HeaderProviderInterface[] $providers
     */
    public function __construct(Config $config, State $appState, array $providers = [])
    {
        $this->config = $config;
        $this->appState = $appState;
        $this->providers = $providers;
    }

    /**
     * @param Response $subject
     * @return void
     */
    public function beforeSendResponse(Response $subject)
    {
        try {
            if (!$this->config->isEnabled() || !$this->isAreaAllowed()) {
                return;
            }
            foreach ($this->providers as $provider) {
                if (!$provider instanceof HeaderProviderInterface || !$provider->canApply()) {
                    continue;
                }
                $name = (string)$provider->getName();
                $value = (string)$provider->getValue();
                if (!$this->isValidName($name) || !$this->isValidValue($value)) {
                    continue;
                }
                if ($subject->getHeaders()->has($name)) {
                    continue;
                }
                $subject->setHeader($name, $value);
            }
        } catch (\Exception $e) {
            // Headers are an extra layer. Never break the response because of them.
            return;
        }
    }

    /**
     * @return bool
     */
    private function isAreaAllowed(): bool
    {
        try {
            $area = $this->appState->getAreaCode();
        } catch (\Exception $e) {
            return false;
        }
        switch ($area) {
            case Area::AREA_FRONTEND:
                return $this->config->isSetFlag('general/frontend');
            case Area::AREA_ADMINHTML:
                return $this->config->isSetFlag('general/adminhtml');
            case Area::AREA_GRAPHQL:
            case Area::AREA_WEBAPI_REST:
            case Area::AREA_WEBAPI_SOAP:
                return true;
            default:
                return false;
        }
    }

    /**
     * RFC 7230 token.
     *
     * @param string $name
     * @return bool
     */
    private function isValidName(string $name): bool
    {
        return preg_match('/^[!#$%&\'*+\-.^_`|~0-9A-Za-z]+$/', $name) === 1;
    }

    /**
     * Printable ASCII only. Rejects CR, LF, NUL and other control characters.
     *
     * @param string $value
     * @return bool
     */
    private function isValidValue(string $value): bool
    {
        return $value !== '' && preg_match('/^[\x20-\x7E]+$/', $value) === 1;
    }
}
