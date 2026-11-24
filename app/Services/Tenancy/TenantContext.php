<?php

namespace App\Services\Tenancy;

use App\Models\College;
use LogicException;

class TenantContext
{
    private ?College $college = null;

    public function set(College $college): void
    {
        $this->college = $college;
    }

    public function college(): College
    {
        return $this->college
            ?? throw new LogicException('No tenant is active.');
    }

    public function uuid(): string
    {
        return $this->college()->tenant_uuid;
    }

    public function clear(): void
    {
        $this->college = null;
    }
}
