<?php declare(strict_types = 1);

use Contributte\Console\DI\ConsoleExtension;
use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\ContainerBuilder;
use Contributte\Tester\Utils\Neonkit;
use Nette\DI\Compiler;
use Nette\DI\InvalidConfigurationException;
use Symfony\Component\Console\Application;
use Tester\Assert;
use Tests\Fixtures\FooHelper;
use Tests\Fixtures\FooHelperSet;

require_once __DIR__ . '/../../bootstrap.php';

// Default helperSet
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('console', new ConsoleExtension(true));
		})->build();

	// 4 default helpers
	Assert::count(4, $container->getByType(Application::class)->getHelperSet()->getIterator());
});

// Own helperSet
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('console', new ConsoleExtension(true));
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				console:
					helperSet: Tests\Fixtures\FooHelperSet
			NEON));
		})->build();

	// Our helper set
	Assert::type(FooHelperSet::class, $container->getByType(Application::class)->getHelperSet());
});

// Own helperSet as service
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('console', new ConsoleExtension(true));
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				console:
					helperSet: @Tests\Fixtures\FooHelperSet

				services:
					- Tests\Fixtures\FooHelperSet
			NEON));
		})->build();

	// Our helper set
	Assert::type(FooHelperSet::class, $container->getByType(Application::class)->getHelperSet());
	Assert::same($container->getByType(FooHelperSet::class), $container->getByType(Application::class)->getHelperSet());
});

// Class name and statement create own helperSet, name of service refers to the existing one
Toolkit::test(function (): void {
	$configs = [
		['Tests\Fixtures\FooHelperSet', false],
		['Tests\Fixtures\FooHelperSet()', false],
		['@fooHelperSet', true],
	];

	foreach ($configs as [$helperSet, $existing]) {
		$container = ContainerBuilder::of()
			->withCompiler(function (Compiler $compiler) use ($helperSet): void {
				$compiler->addExtension('console', new ConsoleExtension(true));
				$compiler->addConfig(Neonkit::load(<<<NEON
					console:
						helperSet: {$helperSet}

					services:
						fooHelperSet: Tests\Fixtures\FooHelperSet
				NEON));
			})->build();

		$applicationHelperSet = $container->getByType(Application::class)->getHelperSet();
		Assert::type(FooHelperSet::class, $applicationHelperSet);
		Assert::same($existing, $container->getService('fooHelperSet') === $applicationHelperSet, $helperSet);
	}
});

// Own helper
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(function (Compiler $compiler): void {
			$compiler->addExtension('console', new ConsoleExtension(true));
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				console:
					helpers:
						- Tests\Fixtures\FooHelper
			NEON));
		})->build();

	// 4 default helpers
	// 1 foo helper
	Assert::count(5, $container->getByType(Application::class)->getHelperSet()->getIterator());
});

// Own helper given by class name, statement and existing service
Toolkit::test(function (): void {
	foreach (['Tests\Fixtures\FooHelper' => false, 'Tests\Fixtures\FooHelper()' => false, '@fooHelper' => true] as $helper => $existing) {
		$container = ContainerBuilder::of()
			->withCompiler(function (Compiler $compiler) use ($helper): void {
				$compiler->addExtension('console', new ConsoleExtension(true));
				$compiler->addConfig(Neonkit::load(<<<NEON
					console:
						helpers:
							- {$helper}

					services:
						fooHelper: Tests\Fixtures\FooHelper
				NEON));
			})->build();

		$service = $container->getService('fooHelper');
		assert($service instanceof FooHelper);

		$applicationHelper = $container->getByType(Application::class)->getHelperSet()->get($service->getName());
		Assert::type(FooHelper::class, $applicationHelper);
		Assert::same($existing, $service === $applicationHelper, $helper);
	}
});

// Null helperSet
Toolkit::test(function (): void {
	Assert::exception(function (): void {
		ContainerBuilder::of()
			->withCompiler(function (Compiler $compiler): void {
				$compiler->addExtension('console', new ConsoleExtension(true));
				$compiler->addConfig(Neonkit::load(<<<'NEON'
					console:
						helperSet: null
				NEON));
			})->build();
	}, InvalidConfigurationException::class, "~The item 'console.+helperSet' expects to be string\|Nette\\\\DI\\\\Definitions\\\\Statement, null given\.~");
});

// Own helperSet created by method of service
Toolkit::test(function (): void {
	foreach (['@factory::create', '@factory::create()', '@Tests\Fixtures\FooHelperSetFactory::create'] as $helperSet) {
		$container = ContainerBuilder::of()
			->withCompiler(function (Compiler $compiler) use ($helperSet): void {
				$compiler->addExtension('console', new ConsoleExtension(true));
				$compiler->addConfig(Neonkit::load(<<<NEON
					console:
						helperSet: {$helperSet}

					services:
						factory: Tests\Fixtures\FooHelperSetFactory
				NEON));
			})->build();

		Assert::type(FooHelperSet::class, $container->getByType(Application::class)->getHelperSet(), $helperSet);
	}
});
