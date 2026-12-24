<?php

namespace App\Listeners;

use App\Support\MasterJfAgencyResolver;

class FlushMasterJfAgencyResolverCache
{
    public function handle(): void
    {
        MasterJfAgencyResolver::clearCache();
    }
}
