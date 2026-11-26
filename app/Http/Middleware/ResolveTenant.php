<?php

namespace App\Http\Middleware;

use App\Models\College;
use App\Models\CollegeDomain;
use App\Models\TenantDatabase;
use App\Services\Tenancy\TenantConnectionManager;
use App\Services\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class ResolveTenant
{
    public function __construct(
        private TenantConnectionManager $connections
    ) {}

    public function handle(Request $request, Closure $next)
    {
        $hostname = strtolower(rtrim($request->getHost(), '.'));

        $domain = CollegeDomain::query()
            ->where('hostname', $hostname)
            ->whereNotNull('verified_at')
            ->first();

        if (! $domain) {
            abort(404, 'College domain not registered.');
        }

        $college = College::query()
            ->whereKey($domain->college_id)
            ->whereIn('status', ['active', 'read_only'])
            ->first();

        if (! $college) {
            abort(403, 'College account is unavailable.');
        }

        if ($college->status === 'read_only'
            && ! $request->isMethodSafe()
            && ! $request->is('logout')) {
            abort(403, 'College account is currently in read-only mode.');
        }

        $database = TenantDatabase::query()
            ->where('college_id', $college->id)
            ->where('status', 'ready')
            ->first();

        if (! $database || ! $database->encrypted_credentials) {
            abort(503, 'College database is unavailable.');
        }

        $credentials = json_decode(
            Crypt::decryptString($database->encrypted_credentials),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $context = app(TenantContext::class);
        app()->instance(TenantContext::class, $context);

        try {
            $this->connections->connect($credentials);

            $identity = DB::connection('tenant')
                ->table('tenant_meta')
                ->where('id', 1)
                ->first();

            if (! $identity ||
                ! hash_equals(
                    (string) $college->tenant_uuid,
                    (string) $identity->tenant_uuid
                )) {
                abort(503, 'Tenant database identity verification failed.');
            }

            $context->set($college);
            $request->attributes->set('tenant', $college);
            $request->attributes->set('tenant_uuid', $college->tenant_uuid);

            return $next($request);
        } finally {
            $context->clear();
            $this->connections->disconnect();
        }
    }
}
