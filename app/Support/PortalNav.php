<?php

namespace App\Support;

use App\Models\UserAccount;

/** Menu samping portal panitia dari config/portal-nav.php, disaring menurut izin. */
final class PortalNav
{
    /** @return list<array<string, mixed>> */
    public static function for(string $role, ?UserAccount $user): array
    {
        return collect(config("portal-nav.$role", []))
            ->filter(fn (array $item) => $user && app(PermissionMatrix::class)->allows($user, $item['permission'], 'view_only'))
            ->map(fn (array $item) => [...$item, 'label' => __($item['label'])])->values()->all();
    }
}
