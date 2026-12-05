<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Internal;

use InvalidArgumentException;
use Ktulchu\CartCalculator\Contracts\CartRequestInterface;

/** @internal */
final class PromoCodeDiscount
{
    /** @return array{?float, ?string} Применяемый процент и причина отказа */
    public static function evaluate(
        CartRequestInterface $request,
        ?string $date,
        int $originalInKopecks,
        int $afterPersonalInKopecks,
    ): array {
        $requestedCode = $request->getRequestedPromoCode();
        if ($requestedCode === null) {
            return [null, null];
        }

        $promo = $request->getPromoCode();
        if ($promo === null) {
            return [null, 'unknown_code'];
        }

        $percent = $promo->getPercent();
        $start = $promo->getStartDate();
        $end = $promo->getEndDate();
        $minimum = $promo->getMinimumAmount();
        if (!is_finite($percent) || $percent < 0.0 || $percent > 100.0) {
            throw new InvalidArgumentException('Процент скидки по промокоду должен быть от 0 до 100.');
        }
        if (!PromotionPeriod::isValid($start, $end)) {
            throw new InvalidArgumentException('Некорректный период действия промокода.');
        }
        if ($minimum !== null && (!is_finite($minimum) || $minimum < 0.0)) {
            throw new InvalidArgumentException('Минимальная сумма промокода должна быть конечной и неотрицательной.');
        }

        if (strcasecmp($requestedCode, $promo->getCode()) !== 0) {
            return [null, 'code_mismatch'];
        }
        if ($date === null) {
            throw new InvalidArgumentException('Для промокода требуется момент расчёта.');
        }
        if (!PromotionPeriod::includes($start, $end, $date)) {
            return [null, 'outside_period'];
        }
        if ($minimum !== null && $minimum > 0.0) {
            $base = $promo->usesOriginalTotalForMinimum() ? $originalInKopecks : $afterPersonalInKopecks;
            if (DecimalQuantity::fromFloat($minimum)->exceedsAmountInKopecks($base)) {
                return [null, 'minimum_not_met'];
            }
        }

        return [$percent, null];
    }
}
