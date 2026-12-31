<?php

namespace App\Enums;

/** "How did you hear about us?" on the "Connect with us" form. */
enum ReferralSourceEnum: string
{
    case OnlineAdvert = 'online_advert';
    case PrintAdvert = 'print_advert';
    case Facebook = 'facebook';
    case LinkedIn = 'linkedin';
    case SearchEngine = 'search_engine';
    case X = 'x';
    case WordOfMouth = 'word_of_mouth';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::OnlineAdvert => 'Advert – online',
            self::PrintAdvert => 'Advert – print',
            self::Facebook => 'Facebook',
            self::LinkedIn => 'LinkedIn',
            self::SearchEngine => 'Search engine',
            self::X => 'X (Twitter)',
            self::WordOfMouth => 'Word of mouth',
            self::Other => 'Other',
        };
    }
}
