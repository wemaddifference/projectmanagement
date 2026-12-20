<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_stages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('portal_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->unsignedTinyInteger('probability')->default(0);
            // open | won | lost
            $t->string('type')->default('open');
            $t->unsignedSmallInteger('position')->default(0);
        });

        Schema::create('crm_accounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('portal_id')->constrained()->cascadeOnDelete();
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('name');
            $t->string('industry')->nullable();
            $t->string('website')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('city')->nullable();
            $t->string('country')->nullable();
            $t->unsignedInteger('employees')->nullable();
            $t->decimal('annual_revenue', 14, 2)->nullable();
            $t->text('description')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('crm_contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('portal_id')->constrained()->cascadeOnDelete();
            $t->foreignId('account_id')->nullable()->constrained('crm_accounts')->nullOnDelete();
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('first_name')->nullable();
            $t->string('last_name');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('mobile')->nullable();
            $t->string('job_title')->nullable();
            $t->string('source')->nullable();
            $t->text('description')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('crm_leads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('portal_id')->constrained()->cascadeOnDelete();
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('first_name')->nullable();
            $t->string('last_name');
            $t->string('company')->nullable();
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('job_title')->nullable();
            $t->string('source')->nullable();
            // new | contacted | qualified | unqualified | converted
            $t->string('status')->default('new');
            // hot | warm | cold
            $t->string('rating')->nullable();
            $t->decimal('estimated_value', 12, 2)->nullable();
            $t->text('description')->nullable();
            $t->timestamp('converted_at')->nullable();
            $t->foreignId('converted_contact_id')->nullable();
            $t->foreignId('converted_account_id')->nullable();
            $t->foreignId('converted_deal_id')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['portal_id', 'status']);
        });

        Schema::create('crm_deals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('portal_id')->constrained()->cascadeOnDelete();
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('account_id')->nullable()->constrained('crm_accounts')->nullOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
            $t->foreignId('stage_id')->nullable()->constrained('crm_stages')->nullOnDelete();
            $t->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $t->string('name');
            $t->decimal('amount', 14, 2)->default(0);
            $t->date('expected_close_date')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->string('source')->nullable();
            $t->string('lost_reason')->nullable();
            $t->text('description')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['portal_id', 'stage_id']);
        });

        Schema::create('crm_activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('portal_id')->constrained()->cascadeOnDelete();
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->nullableMorphs('related');
            // task | call | meeting | email | note
            $t->string('type')->default('task');
            $t->string('subject');
            $t->text('description')->nullable();
            $t->dateTime('due_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->index(['portal_id', 'owner_id']);
        });
    }

    public function down(): void
    {
        foreach (['crm_activities', 'crm_deals', 'crm_leads', 'crm_contacts', 'crm_accounts', 'crm_stages'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
