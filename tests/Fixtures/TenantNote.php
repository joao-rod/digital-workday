<?php

namespace Tests\Fixtures;

use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class TenantNote extends Model
{
    use BelongsToOrganization;

    protected $guarded = [];

    public static function createTable(): void
    {
        Schema::create('tenant_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained();
            $table->string('body');
            $table->timestamps();
        });
    }
}
