<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demands', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('demand_type_id')->constrained('demand_types')->restrictOnDelete();
            $table->foreignId('status_id')->constrained('statuses')->restrictOnDelete();
            $table->foreignId('priority_id')->nullable()->constrained('priorities')->restrictOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('assignees')->restrictOnDelete();
            $table->string('requester')->nullable();
            $table->date('due_date')->nullable();
            $table->string('jira_status')->nullable();
            $table->foreignId('import_batch_id')->nullable()->constrained('import_batches')->restrictOnDelete();
            $table->unsignedInteger('source_line')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['demand_type_id', 'title', 'status_id']);
            $table->index('status_id');
            $table->index('assignee_id');
            $table->index('due_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demands');
    }
};
