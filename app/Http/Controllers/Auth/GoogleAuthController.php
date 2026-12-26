<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\SocialProvider;
use Override;

final class GoogleAuthController extends SocialAuthController
{
    #[Override]
    protected function provider(): SocialProvider
    {
        return SocialProvider::GOOGLE;
    }
}
