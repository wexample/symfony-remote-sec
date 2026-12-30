<?php

namespace Wexample\SymfonyRemoteSec\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Wexample\SymfonyRemote\Helper\ClientOptionsConfigHelper;
use Wexample\SymfonyRemoteSec\Service\SecClient;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('wexample_symfony_remote_sec');

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('url')->defaultValue(SecClient::DEFAULT_URL)->info('Its data host, not its site: the latter refuses whoever gives no address.')->end()
                // It refuses a package's name; an ordinary one it answers.
                ->scalarNode('user_agent')->defaultValue('generic-research-client')->info('Who asks: the SEC wishes a name and an address to write to, "Company admin@company.com".')->end()
            ->end()
            ->append(ClientOptionsConfigHelper::createNode(timeout: 30, retries: 3, retryDelay: 5));

        return $treeBuilder;
    }
}
