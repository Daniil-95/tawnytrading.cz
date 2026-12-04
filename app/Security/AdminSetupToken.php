<?php
declare(strict_types=1);

namespace App\Security;

final class AdminSetupToken
{
	public function __construct(public readonly string $value)
	{
	}
}
