<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul Cyber Security (Pedoman HS-IT-CS-001): temuan kerentanan + retest, insiden,
 * security clearance release, dan aktivitas rutin. Bukti (evidence) disimpan di disk privat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_findings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained();
            $table->foreignId('reported_by')->constrained('users');
            $table->string('title');
            $table->string('system', 150)->nullable();
            $table->string('severity', 10);
            $table->text('description')->nullable();
            $table->text('business_impact')->nullable();
            $table->text('steps_to_reproduce')->nullable();
            $table->text('recommendation');
            $table->jsonb('evidence_paths')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestampTz('found_at');
            $table->timestampTz('fix_due_at');
            $table->text('blocker')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestampTz('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->unsignedSmallInteger('retest_count')->default(0);
            $table->timestampTz('closed_at')->nullable();
            $table->timestampsTz();

            $table->index(['status', 'created_at']);
            $table->index(['project_id', 'status']);
            $table->index(['reported_by', 'found_at']);
            $table->index('item_id');
        });

        // Append-only: satu baris per retest.
        Schema::create('security_finding_retests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('security_finding_id')->constrained();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->foreignId('retested_by')->constrained('users');
            $table->string('result', 10);
            $table->text('notes');
            $table->jsonb('evidence_paths')->nullable();
            $table->timestampTz('ready_at')->nullable();
            $table->timestampsTz();

            $table->index(['security_finding_id', 'created_at']);
        });

        Schema::create('security_incidents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained();
            $table->foreignId('reported_by')->constrained('users');
            $table->string('title');
            $table->string('severity', 10);
            $table->string('source', 150)->nullable();
            $table->string('affected_systems')->nullable();
            $table->text('description');
            $table->text('impact')->nullable();
            $table->string('status', 20)->default('detected');
            $table->timestampTz('detected_at');
            $table->timestampTz('escalated_at')->nullable();
            $table->timestampTz('contained_at')->nullable();
            $table->timestampTz('recovered_at')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->text('root_cause')->nullable();
            $table->text('prevention')->nullable();
            $table->jsonb('evidence_paths')->nullable();
            $table->timestampsTz();

            $table->index(['status', 'detected_at']);
            $table->index(['reported_by', 'detected_at']);
        });

        // Append-only: riwayat tahap penanganan insiden.
        Schema::create('security_incident_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('security_incident_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->string('status', 20);
            $table->text('note');
            $table->jsonb('evidence_paths')->nullable();
            $table->timestampsTz();

            $table->index(['security_incident_id', 'created_at']);
        });

        Schema::create('security_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained();
            $table->foreignId('requested_by')->constrained('users');
            $table->string('title');
            $table->text('scope')->nullable();
            $table->date('go_live_date');
            $table->boolean('is_risky')->default(true);
            $table->string('status', 20)->default('requested');
            $table->foreignId('reviewer_id')->nullable()->constrained('users');
            $table->timestampTz('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->jsonb('evidence_paths')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestampsTz();

            $table->index(['status', 'go_live_date']);
            $table->index(['project_id', 'go_live_date']);
        });

        Schema::create('security_activities', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 30);
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('project_id')->nullable()->constrained();
            $table->foreignId('assignee_id')->constrained('users');
            $table->foreignId('created_by')->constrained('users');
            $table->date('due_date');
            $table->string('status', 20)->default('scheduled');
            $table->timestampTz('completed_at')->nullable();
            $table->text('result')->nullable();
            $table->jsonb('evidence_paths')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->text('cancel_reason')->nullable();
            $table->timestampsTz();

            $table->index(['assignee_id', 'due_date']);
            $table->index(['type', 'due_date']);
            $table->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_activities');
        Schema::dropIfExists('security_reviews');
        Schema::dropIfExists('security_incident_updates');
        Schema::dropIfExists('security_incidents');
        Schema::dropIfExists('security_finding_retests');
        Schema::dropIfExists('security_findings');
    }
};
