<?php
declare(strict_types=1);

namespace Mconnect\SecurityHeaders\Console\Command;

use Magento\Framework\Console\Cli;
use Magento\Framework\HTTP\Client\CurlFactory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/magento mconnect:headers:check <url>
 *
 * Fetches the URL the user typed (one GET request, redirects not followed) and lists which
 * security headers are present.
 */
class CheckCommand extends Command
{
    private const ARG_URL = 'url';

    /**
     * Label => header names to look for (any of them counts).
     */
    private const HEADERS = [
        'Strict-Transport-Security' => ['strict-transport-security'],
        'Content-Security-Policy' => ['content-security-policy', 'content-security-policy-report-only'],
        'X-Frame-Options' => ['x-frame-options'],
        'X-Content-Type-Options' => ['x-content-type-options'],
        'Referrer-Policy' => ['referrer-policy'],
        'Permissions-Policy' => ['permissions-policy'],
        'Cross-Origin-Opener-Policy' => ['cross-origin-opener-policy'],
    ];

    /**
     * @var CurlFactory
     */
    private $curlFactory;

    /**
     * @param CurlFactory $curlFactory
     * @param string|null $name
     */
    public function __construct(CurlFactory $curlFactory, ?string $name = null)
    {
        $this->curlFactory = $curlFactory;
        parent::__construct($name);
    }

    /**
     * @return void
     */
    protected function configure(): void
    {
        $this->setName('mconnect:headers:check');
        $this->setDescription('Fetch a URL and list which security headers it sends');
        $this->addArgument(self::ARG_URL, InputArgument::REQUIRED, 'Full URL, e.g. https://example.com/');
        parent::configure();
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return int
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $url = trim((string)$input->getArgument(self::ARG_URL));
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if (filter_var($url, FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true)) {
            $output->writeln('<error>Give a full http:// or https:// URL.</error>');
            return Cli::RETURN_FAILURE;
        }

        /** @var \Magento\Framework\HTTP\Client\Curl $client */
        $client = $this->curlFactory->create();
        $client->setTimeout(20);
        $client->addHeader('User-Agent', 'Mconnect-SecurityHeaders-Check/1.0');
        try {
            $client->get($url);
        } catch (\Exception $e) {
            $output->writeln('<error>Request failed: ' . $e->getMessage() . '</error>');
            return Cli::RETURN_FAILURE;
        }

        $received = [];
        foreach ($client->getHeaders() as $name => $value) {
            $received[strtolower((string)$name)] = is_array($value) ? implode(', ', $value) : (string)$value;
        }

        $status = (int)$client->getStatus();
        $output->writeln('URL: ' . $url);
        $output->writeln('HTTP status: ' . $status);
        if ($status >= 300 && $status < 400 && isset($received['location'])) {
            $output->writeln('<comment>Redirect to ' . $received['location']
                . ' (not followed). Run the command again with that URL to check the final page.</comment>');
        }

        $rows = [];
        $missing = 0;
        foreach (self::HEADERS as $label => $names) {
            $found = null;
            foreach ($names as $name) {
                if (isset($received[$name])) {
                    $found = $name;
                    break;
                }
            }
            if ($found === null) {
                $missing++;
                $rows[] = [$label, 'missing', ''];
                continue;
            }
            $state = $found === 'content-security-policy-report-only' ? 'present (Report-Only)' : 'present';
            $rows[] = [$label, $state, $this->shorten($received[$found])];
        }
        if ($scheme === 'http' && !isset($received['strict-transport-security'])) {
            $output->writeln('<comment>Browsers ignore Strict-Transport-Security over plain http. Check the https URL.</comment>');
        }

        $table = new Table($output);
        $table->setHeaders(['Header', 'Status', 'Value']);
        $table->setRows($rows);
        $table->render();
        $output->writeln($missing . ' of ' . count(self::HEADERS) . ' missing.');

        return Cli::RETURN_SUCCESS;
    }

    /**
     * @param string $value
     * @return string
     */
    private function shorten(string $value): string
    {
        return strlen($value) > 80 ? substr($value, 0, 77) . '...' : $value;
    }
}
