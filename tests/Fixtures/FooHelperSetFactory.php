<?php declare(strict_types = 1);

namespace Tests\Fixtures;

final class FooHelperSetFactory
{

	public function create(): FooHelperSet
	{
		return new FooHelperSet();
	}

}
