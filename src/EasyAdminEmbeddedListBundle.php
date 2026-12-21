<?php

declare(strict_types=1);

namespace Janalis\EasyAdminEmbeddedList;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * Embedded lists in EasyAdmin forms: a related entity's own CRUD index, fetched into the form as a fragment.
 *
 * Every option is exposed as an `easyadmin_embedded_list.<path>` container parameter
 * (e.g. `easyadmin_embedded_list.fragment.header`) that the service definitions in `config/services.php` read.
 */
final class EasyAdminEmbeddedListBundle extends AbstractBundle
{
    public const string ALIAS = 'easyadmin_embedded_list';

    protected string $extensionAlias = self::ALIAS;

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition
            ->rootNode()
            ->children()
            ->arrayNode('fragment')
            ->info('The request a list makes for itself, and what its response leaves out.')
            ->addDefaultsIfNotSet()
            ->children()
            ->scalarNode('header')
            ->info('Request header, sent with the value 1, that marks a request for a list fragment.')
            ->defaultValue('X-EA-Fragment')
            ->cannotBeEmpty()
            ->end()
            ->scalarNode('layout')
            ->info('Layout a fragment renders in place of the dashboard layout: only its `main` block.')
            ->defaultValue('@EasyAdminEmbeddedList/layout.html.twig')
            ->cannotBeEmpty()
            ->end()
            ->booleanNode('filters')
            ->info('Whether a list keeps its filters. Their modal holds a form, which cannot nest in the edit form.')
            ->defaultFalse()
            ->end()
            ->booleanNode('batch_actions')
            ->info(
                'Whether a list keeps its batch actions. Their modal holds a form, which cannot nest in the edit form.',
            )
            ->defaultFalse()
            ->end()
            ->end()
            ->end()
            ->arrayNode('field')
            ->info('Defaults of EmbeddedListField.')
            ->addDefaultsIfNotSet()
            ->children()
            ->scalarNode('template')
            ->info('Template of the field on index and detail pages: the size of the collection.')
            ->defaultValue('@EasyAdminEmbeddedList/crud/field/embedded_list.html.twig')
            ->cannotBeEmpty()
            ->end()
            ->scalarNode('columns')
            ->info('Bootstrap columns of a labelled list in a form; an unlabelled one spans the row.')
            ->defaultValue('col-md-7 col-xxl-6')
            ->cannotBeEmpty()
            ->end()
            ->end()
            ->end()
            ->booleanNode('inline_actions')
            ->info(
                'Whether a confirmed POST action in a list (a delete) runs in place and reloads the list, instead of leaving the page.',
            )
            ->defaultTrue()
            ->end()
            ->arrayNode('session')
            ->info(
                'Saves the session as soon as a fragment GET has loaded the user, so the lists of a page do not wait on its lock.',
            )
            ->canBeDisabled()
            ->children()
            ->arrayNode('stateless_csrf_token_ids')
            ->info('CSRF token ids a list mints that are checked by origin instead of being stored in the session.')
            ->scalarPrototype()
            ->end()
            ->defaultValue(['ea-toggle'])
            ->end()
            ->arrayNode('stateless_csrf_token_prefixes')
            ->info(
                'Prefixes of the CSRF token ids a list mints that are checked by origin instead of being stored in the session.',
            )
            ->scalarPrototype()
            ->end()
            // EasyAdmin 5.10.1 and later name a toggle's controller and property in its id: ea-toggle-<fqcn>-<property>.
            ->defaultValue(['ea-toggle-', 'ea-batch-action-'])
            ->end()
            ->end()
            ->end()
            ->end();
    }

    /**
     * @param array<array-key, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $parameters = self::flatten(self::ALIAS, $config);
        foreach (array_keys($parameters) as $name) {
            $configurator->parameters()->set($name, $parameters[$name]);
        }

        $configurator->import(__DIR__ . '/../config/services.php');
        if (true === $parameters[self::ALIAS . '.session.enabled']) {
            $configurator->import(__DIR__ . '/../config/session.php');
        }
    }

    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $configurator->extension('framework', [
            'asset_mapper' => ['paths' => [__DIR__ . '/../assets' => '@janalis/easyadmin-embedded-list']],
        ]);
    }

    /**
     * Every option and every branch of options, by its dotted path: a list is one parameter.
     *
     * @param array<array-key, mixed> $config
     *
     * @return array<string, mixed>
     */
    private static function flatten(string $prefix, array $config): array
    {
        $parameters = [];
        foreach (array_keys($config) as $key) {
            $name = $prefix . '.' . $key;
            $parameters[$name] = $config[$key];
            if (\is_array($config[$key]) && !array_is_list($config[$key])) {
                $parameters += self::flatten($name, $config[$key]);
            }
        }

        return $parameters;
    }
}
