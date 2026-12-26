<?php

namespace App\Enums;

enum BusinessPermitStatusEnum: int
{
    case BUSINESS_ESTABLISHMENT = 1;
    case BUSINESS_REGISTRATION_NUMBER = 2;
    case TAX_DOCUMENTATION = 3;

    public function label(): string
    {
        return match ($this) {
            self::BUSINESS_ESTABLISHMENT => __('business.permit_type.business_establishment'),
            self::BUSINESS_REGISTRATION_NUMBER => __('business.permit_type.business_registration_number'),
            self::TAX_DOCUMENTATION => __('business.permit_type.tax_documentation'),
        };
    }

}
