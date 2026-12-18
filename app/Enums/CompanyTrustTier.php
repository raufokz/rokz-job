<?php

namespace App\Enums;

enum CompanyTrustTier: int
{
    case TIER_0 = 0; // New / unverified
    case TIER_1 = 1; // Domain verified
    case TIER_2 = 2; // Verified company (auto-approve posts)
    case TIER_3 = 3; // Trusted / featured partner
}
