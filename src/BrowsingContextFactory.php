<?php

declare(strict_types=1);

namespace Sabat24\Browsing;

use Sabat24\Browsing\Infrastructure\BotPrevention\BotPreventionDelayer;
use Sabat24\Browsing\Infrastructure\Chrome\EphemeralChromeExecutor;
use Sabat24\Browsing\Infrastructure\Chrome\LongLivedChromeExecutor;
use Sabat24\Browsing\Infrastructure\Chrome\NamedPersistentChromeExecutor;
use Sabat24\Browsing\Infrastructure\Config\BrowsingSettings;
use Sabat24\Browsing\Infrastructure\Context\HttpBrowsingContext;

final readonly class BrowsingContextFactory implements BrowsingContextFactoryInterface
{
    public function __construct(
        private CookieProvider $defaultCookieProvider,
        private BrowsingSettings $settings,
        private BotPreventionDelayer $delayer,
        private EphemeralChromeExecutor $chromeExecutor,
        private NamedPersistentChromeExecutor $namedPersistentChromeExecutor,
        private LongLivedChromeExecutor $longLivedChromeExecutor,
        private ?IdentityProvider $defaultIdentityProvider = null,
    ) {
    }

    public function open(ContextKey $key, ?OpenOptions $options = null): BrowsingContext
    {
        $options ??= new OpenOptions();

        if ($options->headful && $options->lifecycle !== ChromeLifecycle::LongLived) {
            throw new \InvalidArgumentException(
                'headful is only supported when Chrome lifecycle is long-lived.',
            );
        }

        $defaultTransport = $options->transport ?? Transport::HttpBrowser;
        $cookieProvider = $options->cookies ?? $this->defaultCookieProvider;
        $lifecycle = $options->lifecycle ?? ChromeLifecycle::Ephemeral;

        return new HttpBrowsingContext(
            $key,
            $defaultTransport,
            $cookieProvider,
            $options->headers,
            $options->baseUrl,
            $this->settings,
            $this->delayer,
            $this->chromeExecutor,
            $this->namedPersistentChromeExecutor,
            $this->longLivedChromeExecutor,
            $lifecycle,
            $options->headful,
            $options->identity ?? $this->defaultIdentityProvider,
            $options->userAgent,
        );
    }
}
