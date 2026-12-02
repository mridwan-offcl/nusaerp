<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------------- keuangan: bagan akun & jurnal
        Schema::create('accounts', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name', 120);
            $t->string('type', 20); // asset | liability | equity | revenue | expense
            $t->string('category', 40)->nullable(); // sub-kelompok laporan
            $t->boolean('is_cash')->default(false);
            $t->boolean('is_system')->default(false);
            $t->boolean('is_active')->default(true);
            $t->string('description', 255)->nullable();
            $t->timestamps();
        });

        Schema::create('journals', function (Blueprint $t) {
            $t->id();
            $t->string('number', 40)->unique();
            $t->date('date');
            $t->string('description', 255);
            $t->string('source_type', 40)->nullable();
            $t->unsignedBigInteger('source_id')->nullable();
            $t->string('status', 10)->default('posted'); // posted | void
            $t->foreignId('reversal_of')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['date']);
            $t->index(['source_type', 'source_id']);
        });

        Schema::create('journal_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('journal_id')->constrained()->cascadeOnDelete();
            $t->foreignId('account_id')->constrained();
            $t->decimal('debit', 18, 2)->default(0);
            $t->decimal('credit', 18, 2)->default(0);
            $t->string('memo', 255)->nullable();
            $t->index('account_id');
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->string('number', 40)->unique();
            $t->date('date');
            $t->foreignId('expense_account_id')->constrained('accounts');
            $t->foreignId('paid_from_account_id')->constrained('accounts');
            $t->string('payee', 150)->nullable();
            $t->decimal('amount', 16, 2);
            $t->string('description', 255)->nullable();
            $t->string('attachment')->nullable();
            $t->string('status', 10)->default('posted');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('budgets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('account_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('year');
            $t->unsignedTinyInteger('month');
            $t->decimal('amount', 16, 2)->default(0);
            $t->unique(['account_id', 'year', 'month']);
        });

        // ---------------- dokumen (PR, PO, GRN, faktur, penawaran, SO, surat jalan, retur, transfer, opname)
        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->string('type', 30);
            $t->string('number', 40)->unique();
            $t->date('date');
            $t->date('due_date')->nullable();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('warehouse_to_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('documents')->nullOnDelete();
            $t->string('reference', 80)->nullable();
            $t->string('status', 20)->default('pending');
            $t->decimal('subtotal', 18, 2)->default(0);
            $t->decimal('tax_total', 18, 2)->default(0);
            $t->decimal('total', 18, 2)->default(0);
            $t->decimal('paid', 18, 2)->default(0);
            $t->decimal('credited', 18, 2)->default(0);
            $t->text('notes')->nullable();
            $t->string('reject_reason', 255)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->index(['type', 'status']);
            $t->index(['type', 'date']);
        });

        Schema::create('document_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('description', 255)->nullable();
            $t->decimal('quantity', 16, 2)->default(0);
            $t->decimal('qty_done', 16, 2)->default(0);   // diterima / dikirim
            $t->decimal('qty_billed', 16, 2)->default(0); // ditagihkan / difakturkan
            $t->decimal('qty_returned', 16, 2)->default(0);
            $t->decimal('qty_system', 16, 2)->nullable(); // opname
            $t->decimal('unit_price', 16, 2)->default(0);
            $t->decimal('unit_cost', 16, 4)->default(0);
            $t->decimal('discount_pct', 5, 2)->default(0);
            $t->decimal('tax_rate', 5, 2)->default(0);
            $t->decimal('line_total', 18, 2)->default(0); // sebelum pajak
            $t->decimal('tax_amount', 18, 2)->default(0);
            $t->foreignId('source_item_id')->nullable();
            $t->string('notes', 255)->nullable();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->string('number', 40)->unique();
            $t->string('direction', 10); // in (terima dari pelanggan) | out (bayar ke pemasok)
            $t->date('date');
            $t->foreignId('document_id')->constrained('documents');
            $t->foreignId('account_id')->constrained('accounts'); // kas / bank
            $t->decimal('amount', 18, 2);
            $t->string('method', 30)->default('transfer');
            $t->string('reference', 80)->nullable();
            $t->string('notes', 255)->nullable();
            $t->string('status', 10)->default('posted');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        // ---------------- CRM
        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('company', 150)->nullable();
            $t->string('email', 120)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('source', 30)->default('website');
            $t->string('stage', 20)->default('new'); // new|contacted|proposal|negotiation|won|lost
            $t->decimal('value', 16, 2)->default(0);
            $t->unsignedTinyInteger('probability')->default(10);
            $t->date('expected_close')->nullable();
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('lost_reason', 200)->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('crm_activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lead_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('type', 20)->default('call'); // call|meeting|email|task|visit
            $t->string('subject', 200);
            $t->text('notes')->nullable();
            $t->dateTime('due_at')->nullable();
            $t->dateTime('done_at')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        // ---------------- SDM
        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name', 100);
            $t->string('description', 255)->nullable();
            $t->timestamps();
        });

        Schema::create('positions', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('level', 30)->nullable();
            $t->decimal('base_salary', 16, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name', 120);
            $t->string('nik', 30)->nullable();
            $t->string('gender', 1)->default('L');
            $t->string('email', 120)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('address', 300)->nullable();
            $t->date('birth_date')->nullable();
            $t->date('join_date');
            $t->date('end_date')->nullable();
            $t->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('position_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 20)->default('permanent'); // permanent|contract|probation|resigned
            $t->decimal('basic_salary', 16, 2)->default(0);
            $t->decimal('allowance_transport', 16, 2)->default(0);
            $t->decimal('allowance_meal', 16, 2)->default(0);
            $t->decimal('allowance_other', 16, 2)->default(0);
            $t->string('marital_status', 5)->default('TK0'); // TK0, K0, K1..
            $t->string('bank_name', 60)->nullable();
            $t->string('bank_account', 40)->nullable();
            $t->string('photo')->nullable();
            $t->unsignedSmallInteger('leave_quota')->default(12);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->time('check_in')->nullable();
            $t->time('check_out')->nullable();
            $t->string('status', 15)->default('present'); // present|late|leave|sick|permit|absent|off
            $t->unsignedSmallInteger('late_minutes')->default(0);
            $t->unsignedSmallInteger('overtime_minutes')->default(0);
            $t->string('notes', 200)->nullable();
            $t->timestamps();
            $t->unique(['employee_id', 'date']);
        });

        Schema::create('leaves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20)->default('annual'); // annual|sick|permit|maternity|unpaid
            $t->date('from_date');
            $t->date('to_date');
            $t->unsignedSmallInteger('days')->default(1);
            $t->string('reason', 255)->nullable();
            $t->string('status', 15)->default('pending'); // pending|approved|rejected|cancelled
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('review_note', 255)->nullable();
            $t->timestamps();
        });

        Schema::create('payroll_runs', function (Blueprint $t) {
            $t->id();
            $t->string('number', 40)->unique();
            $t->string('period', 7); // YYYY-MM
            $t->date('pay_date');
            $t->string('status', 15)->default('draft'); // draft|approved|paid
            $t->decimal('total_gross', 18, 2)->default(0);
            $t->decimal('total_deduction', 18, 2)->default(0);
            $t->decimal('total_net', 18, 2)->default(0);
            $t->string('notes', 255)->nullable();
            $t->foreignId('paid_from_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->unique('period');
        });

        Schema::create('payslips', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
            $t->foreignId('employee_id')->constrained();
            $t->decimal('basic', 16, 2)->default(0);
            $t->decimal('allowance', 16, 2)->default(0);
            $t->decimal('overtime', 16, 2)->default(0);
            $t->decimal('bonus', 16, 2)->default(0);
            $t->decimal('gross', 16, 2)->default(0);
            $t->decimal('bpjs_health', 16, 2)->default(0);
            $t->decimal('bpjs_labor', 16, 2)->default(0);
            $t->decimal('tax', 16, 2)->default(0);
            $t->decimal('absence_deduction', 16, 2)->default(0);
            $t->decimal('other_deduction', 16, 2)->default(0);
            $t->decimal('deduction', 16, 2)->default(0);
            $t->decimal('net', 16, 2)->default(0);
            $t->unsignedSmallInteger('work_days')->default(0);
            $t->unsignedSmallInteger('absent_days')->default(0);
            $t->string('notes', 255)->nullable();
            $t->timestamps();
            $t->unique(['payroll_run_id', 'employee_id']);
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreign('employee_id')->references('id')->on('employees')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropForeign(['employee_id']));
        foreach (['payslips', 'payroll_runs', 'leaves', 'attendances', 'employees', 'positions', 'departments', 'crm_activities', 'leads', 'payments', 'document_items', 'documents', 'budgets', 'expenses', 'journal_lines', 'journals', 'accounts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
