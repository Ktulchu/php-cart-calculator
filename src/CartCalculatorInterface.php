<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator;

interface CartCalculatorInterface
{
    public function calculate(CartRequestInterface $request): CartResultInterface;
}
