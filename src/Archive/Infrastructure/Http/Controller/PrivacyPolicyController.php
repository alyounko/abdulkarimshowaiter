<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;

final readonly class PrivacyPolicyController
{
    public function __invoke(ArchiveCatalog $catalog): View
    {
        $policy = $catalog->privacyPolicy();

        abort_if($policy === null, 404);

        return view('pages.privacy', [
            'policy' => $policy,
        ]);
    }
}
