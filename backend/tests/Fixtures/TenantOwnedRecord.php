<?php

namespace Tests\Fixtures;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Test-only tenant-owned model, used to test the tenancy mechanism before
 * any domain model exists.
 *
 * Its table is a MySQL TEMPORARY table: creating and dropping it does not
 * cause an implicit commit, so the RefreshDatabase transaction is preserved.
 */
class TenantOwnedRecord extends Model
{
    use BelongsToTenant;

    protected $table = 'tenant_owned_records';

    protected $guarded = [];

    public static function createTable(): void
    {
        Schema::create('tenant_owned_records', function (Blueprint $table) {
            $table->temporary();
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name');
            $table->timestamps();
        });
    }

    public static function dropTable(): void
    {
        DB::statement('DROP TEMPORARY TABLE IF EXISTS tenant_owned_records');
    }
}
