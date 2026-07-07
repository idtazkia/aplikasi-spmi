<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Workflow template: definisi alur approval reusable
        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('kode')->unique();
            $table->string('target_type')->index(); // model class yang di-approve: RevisiStandarRequest, RtmKeputusan, dll
            $table->text('deskripsi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });

        // Step definition: tahap-tahap dalam workflow
        Schema::create('approval_workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_workflow_id')->constrained('approval_workflows')->cascadeOnDelete();
            $table->unsignedInteger('urutan');
            $table->string('nama_step'); // e.g. "Review Kepala LPM", "Persetujuan Rektor"
            $table->string('role_required')->nullable(); // spatie role name
            $table->foreignId('approver_user_id')->nullable()->constrained('users')->nullOnDelete(); // specific user override
            $table->enum('tipe', ['review', 'approval', 'signoff'])->default('approval');
            $table->boolean('parallel')->default(false); // future: multiple approver paralel
            $table->boolean('skippable')->default(false);
            $table->unsignedSmallInteger('sla_hari')->nullable(); // target hari
            $table->timestamps();

            $table->unique(['approval_workflow_id', 'urutan'], 'apv_step_workflow_urutan_uq');
        });

        // Request: instance request approval untuk satu target
        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_workflow_id')->constrained('approval_workflows')->cascadeOnDelete();
            $table->string('target_type'); // polymorphic
            $table->unsignedBigInteger('target_id');
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->enum('status', ['draft', 'in_review', 'approved', 'rejected', 'cancelled'])->default('draft');
            $table->unsignedSmallInteger('current_step_urutan')->default(1);
            $table->foreignId('submitted_by')->constrained('users');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['target_type', 'target_id'], 'apv_req_target_idx');
            $table->index(['status', 'current_step_urutan'], 'apv_req_status_step_idx');
        });

        // Actions: log keputusan per step
        Schema::create('approval_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_request_id')->constrained('approval_requests')->cascadeOnDelete();
            $table->foreignId('approval_workflow_step_id')->constrained('approval_workflow_steps')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan');
            $table->foreignId('actor_id')->constrained('users');
            $table->enum('keputusan', ['approve', 'reject', 'request_revision', 'delegate']);
            $table->text('komentar')->nullable();
            $table->foreignId('delegate_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acted_at');
            $table->timestamps();

            $table->index(['approval_request_id', 'urutan'], 'apv_action_request_urutan_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_actions');
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('approval_workflow_steps');
        Schema::dropIfExists('approval_workflows');
    }
};
