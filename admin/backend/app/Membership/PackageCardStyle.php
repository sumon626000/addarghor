<?php

namespace App\Membership;

enum PackageCardStyle: string
{
    case Classic = 'classic';
    case Bronze = 'bronze';
    case Silver = 'silver';
    case Gold = 'gold';
    case Emerald = 'emerald';
    case Premium = 'premium';

    public function label(string $locale): string
    {
        if ($locale !== 'bn') {
            return $this->name;
        }

        return match ($this) {
            self::Classic => 'ক্লাসিক',
            self::Bronze => 'ব্রোঞ্জ',
            self::Silver => 'সিলভার',
            self::Gold => 'গোল্ড',
            self::Emerald => 'এমেরাল্ড',
            self::Premium => 'প্রিমিয়াম',
        };
    }
}
