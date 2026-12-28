<?php declare(strict_types = 1);

use Contributte\Console\Application;
use Contributte\Console\DI\ConsoleExtension;
use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\ContainerBuilder;
use Contributte\Tester\Utils\Neonkit;
use Nette\DI\Compiler;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\CommandNotFoundException;
use Tester\Assert;
use Tests\Fixtures\NoNameCommand;

require_once __DIR__ . '/../../bootstrap.php';

// console.command
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('console', new ConsoleExtension(true));
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				console:
				services:
					foo:
						class: Tests\Fixtures\FooCommand
						tags: [console.command: app:foo]
					bar:
						class: Tests\Fixtures\BarCommand
						tags: [console.command: {name: app:bar}]
			NEON
			));
		})->build();

	$application = $container->getByType(Application::class);
	assert($application instanceof Application);

	Assert::count(2, $container->findByType(Command::class));
	Assert::same(['help', 'list', '_complete', 'completion', 'app:foo', 'app:bar'], array_keys($application->all()));
});

// try to set command other name
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('console', new ConsoleExtension(true));
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				console:
				services:
					foo:
						class: Tests\Fixtures\FooCommand
						tags: [console.command: fake]
			NEON
			));
		})->build();

	$application = $container->getByType(Application::class);
	assert($application instanceof Application);

	Assert::exception(
		fn () => $application->all(),
		CommandNotFoundException::class,
		'The "fake" command cannot be found because it is registered under multiple names. Make sure you don\'t set a different name via constructor or "setName()".'
	);
});

// command without own name is named by the tag
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('console', new ConsoleExtension(true));
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				console:
				services:
					foo:
						class: Tests\Fixtures\NoNameCommand
						tags: [console.command: app:foo]
					bar:
						class: Tests\Fixtures\NoNameCommand
						tags: [console.command: {name: app:bar}]
			NEON
			));
		})->build();

	$application = $container->getByType(Application::class);
	assert($application instanceof Application);

	Assert::same(['help', 'list', '_complete', 'completion', 'app:foo', 'app:bar'], array_keys($application->all()));
	Assert::same($container->getService('foo'), $application->get('app:foo'));
	Assert::same('app:foo', $application->get('app:foo')->getName());
	Assert::same('app:bar', $application->get('app:bar')->getName());
});

// own name of command is not changed by the tag
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('console', new ConsoleExtension(true));
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				console:
				services:
					constructor:
						create: Tests\Fixtures\NoNameCommand('app:constructor')
						tags: [console.command: app:constructor]
					setup:
						create: Tests\Fixtures\NoNameCommand
						setup: [setName('app:setup')]
						tags: [console.command: {name: app:setup}]
					other:
						create: Tests\Fixtures\NoNameCommand('app:other')
						tags: [console.command: fake]
			NEON
			));
		})->build();

	$application = $container->getByType(Application::class);
	assert($application instanceof Application);

	Assert::same('app:constructor', $application->get('app:constructor')->getName());
	Assert::same('app:setup', $application->get('app:setup')->getName());
	Assert::same('app:other', $container->getService('other')->getName());
	Assert::exception(
		fn () => $application->get('fake'),
		CommandNotFoundException::class,
		'The "fake" command cannot be found because it is registered under multiple names.%A%'
	);
});

// name from attribute is used when the tag is without name
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('console', new ConsoleExtension(true));
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				console:
				services:
					foo:
						create: Tests\Fixtures\FooCommand
						tags: [console.command: '']
					bar:
						create: Tests\Fixtures\BarCommand
						tags: [console.command: {description: Bar}]
			NEON
			));
		})->build();

	$application = $container->getByType(Application::class);
	assert($application instanceof Application);

	Assert::same($container->getService('foo'), $application->get('app:foo'));
	Assert::same($container->getService('bar'), $application->get('app:bar'));
});

// tagged alias is still the same command
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('console', new ConsoleExtension(true));
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				console:
				services:
					foo:
						create: Tests\Fixtures\NoNameCommand
						tags: [console.command: app:foo]
					alias:
						create: @foo
						tags: [console.command: app:foo]
			NEON
			));
		})->build();

	$application = $container->getByType(Application::class);
	assert($application instanceof Application);

	Assert::same($container->getService('foo'), $container->getService('alias'));
	Assert::same($container->getService('foo'), $application->get('app:foo'));
});

// imported command is named by the application itself
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('console', new ConsoleExtension(true));
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				console:
				services:
					foo:
						type: Tests\Fixtures\NoNameCommand
						imported: true
						tags: [console.command: app:foo]
			NEON
			));
		})->build();

	$command = new NoNameCommand('app:foo');
	$container->addService('foo', $command);

	Assert::same($command, $container->getByType(Application::class)->get('app:foo'));
});
