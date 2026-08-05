<?php

namespace App\Filament\Admin\Widgets;

use Filament\Widgets\Widget;

class CommunityPromoWidget extends Widget
{
    protected static string $view = 'filament.widgets.community-promo-widget';

    protected static ?int $sort = -3;

    public static function canView(): bool
    {
        return auth()->user()->hasRole('admin');
    }
}
