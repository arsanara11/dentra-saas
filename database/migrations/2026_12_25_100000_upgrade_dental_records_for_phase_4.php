<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dental_records', function (Blueprint $table) {
            if (! Schema::hasColumn('dental_records', 'queue_id')) {
                $table->foreignId('queue_id')
                    ->nullable()
                    ->after('appointment_id')
                    ->constrained('queues')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('dental_records', 'status')) {
                $table->string('status', 20)
                    ->default('completed')
                    ->after('examined_at');
            }

            if (! Schema::hasColumn('dental_records', 'completed_at')) {
                $table->timestamp('completed_at')
                    ->nullable()
                    ->after('status');
            }

            if (! Schema::hasColumn('dental_records', 'updated_by')) {
                $table->foreignId('updated_by')
                    ->nullable()
                    ->after('created_by')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });

        // Index for queue linkage & status filtering
        if (Schema::hasTable('dental_records')) {
            try {
                Schema::table('dental_records', function (Blueprint $table) {
                    $table->index(['tenant_id', 'status'], 'dental_records_tenant_status_idx');
                    $table->index(['tenant_id', 'queue_id'], 'dental_records_tenant_queue_idx');
                });
            } catch (\Throwable) {
                // Safe re-run if indexes already exist.
            }
        }

        if (! Schema::hasTable('dental_record_items')) {
            Schema::create('dental_record_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('dental_record_id')->constrained('dental_records')->cascadeOnDelete();
                $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
                $table->string('name', 150);
                $table->unsignedSmallInteger('quantity')->default(1);
                $table->decimal('unit_price', 14, 2)->default(0);
                $table->string('tooth_number', 10)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'dental_record_id'], 'dri_tenant_record_idx');
            });
        }

        if (! Schema::hasTable('dental_record_revisions')) {
            Schema::create('dental_record_revisions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('dental_record_id')->constrained('dental_records')->cascadeOnDelete();
                $table->foreignId('edited_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reason', 255)->nullable();
                $table->json('before_snapshot');
                $table->json('after_snapshot');
                $table->timestamp('created_at')->useCurrent();

                $table->index(['tenant_id', 'dental_record_id'], 'drr_tenant_record_idx');
            });
        }

        // Backfill existing users' email_verified_at so existing clinic accounts
        // are not locked out when MustVerifyEmail is enforced.
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'email_verified_at')) {
            DB::table('users')
                ->whereNull('email_verified_at')
                ->update(['email_verified_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dental_record_revisions');
        Schema::dropIfExists('dental_record_items');

        Schema::table('dental_records', function (Blueprint $table) {
            if (Schema::hasColumn('dental_records', 'updated_by')) {
                $table->dropConstrainedForeignId('updated_by');
            }
            if (Schema::hasColumn('dental_records', 'completed_at')) {
                $table->dropColumn('completed_at');
            }
            if (Schema::hasColumn('dental_records', 'status')) {
                $table->dropColumn('status');
            }
            if (Schema::hasColumn('dental_records', 'queue_id')) {
                $table->dropConstrainedForeignId('queue_id');
            }
        });
    }
};
