<?php

namespace Wexample\SymfonyRemoteSec\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Wexample\SymfonyHelpers\DependencyInjection\AbstractWexampleSymfonyExtension;
use Wexample\SymfonyRemote\DependencyInjection\WexampleSymfonyRemoteExtension;
use Wexample\SymfonyRemote\Helper\ClientOptionsConfigHelper;
use Wexample\SymfonyRemoteSec\Service\SecClient;

class WexampleSymfonyRemoteSecExtension extends AbstractWexampleSymfonyExtension
{
    /**
     * Half of what the SEC allows, ten requests a second: whoever goes over is
     * refused until ten minutes later. The app says otherwise under
     * `wexample_symfony_remote.rate_limits.sec`.
     */
    public function prepend(ContainerBuilder $container): void
    {
        parent::prepend($container);

        WexampleSymfonyRemoteExtension::prependRateLimits($container, [
            SecClient::KEY => ['policy' => 'fixed_window', 'limit' => 5, 'interval' => '1 second'],
        ]);
    }

    public function load(
        array $configs,
        ContainerBuilder $container
    ): void {
        $config = $this->processConfiguration(new Configuration(), $configs);

        $this->loadConfig(
            __DIR__,
            $container
        );

        $container->getDefinition(SecClient::class)
            ->setArgument('$userAgent', $config['user_agent'])
            ->setArgument('$url', $config['url'])
            ->setArgument('$options', ClientOptionsConfigHelper::createDefinition($config['options']))
            ->setArgument('$rateLimiter', WexampleSymfonyRemoteExtension::getRateLimiterReference(SecClient::KEY));
    }
}
