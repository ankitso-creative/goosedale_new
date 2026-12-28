<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['tbl_admin', 'tbl_booking_places', 'tbl_cheese_board_checkout', 'tbl_confirmation_mail', 'tbl_drinks_orders', 'tbl_email_logs', 'tbl_forget_password', 'tbl_mails', 'tbl_manu_choices', 'tbl_media', 'tbl_media_images', 'tbl_order', 'tbl_order_menu', 'tbl_pages', 'tbl_session_order', 'tbl_settings', 'tbl_users'] as $name) {
            if (Schema::hasTable($name)) {
                throw new RuntimeException('Legacy table already exists; review schema before applying this migration.');
            }
        }
        Schema::create('tbl_admin', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->string('name', 255);
            $table->string('email', 255);
            $table->string('password', 255);
            $table->string('ip_address', 255);
            $table->integer('created_on');
            $table->integer('updated_on');
        });
        Schema::create('tbl_booking_places', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->integer('table_booking_date');
            $table->integer('table_of_ten');
            $table->integer('table_of_twelve');
            $table->integer('numbers_of_table');
            $table->decimal('price', 10, 2);
            $table->integer('discount');
            $table->integer('category');
            $table->string('attachment', 255);
            $table->integer('status');
            $table->integer('sold');
            $table->integer('created_on');
            $table->integer('updated_on');
        });
        Schema::create('tbl_cheese_board_checkout', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->bigIncrements('id');
            $table->char('token', 64);
            $table->integer('user_id');
            $table->integer('booking_id');
            $table->integer('quantity');
            $table->integer('amount_pence');
            $table->mediumText('payload');
            $table->string('stripe_session', 255)->nullable();
            $table->string('payment_intent', 255)->nullable();
            $table->integer('menu_id')->nullable();
            $table->integer('created_on');
            $table->unique(['token'], 'token');
        });
        Schema::create('tbl_confirmation_mail', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->string('email', 255);
            $table->integer('status');
            $table->integer('created_on');
            $table->integer('updated_on');
        });
        Schema::create('tbl_drinks_orders', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->integer('user_id');
            $table->integer('event_date');
            $table->string('company_name', 255)->nullable();
            $table->string('booking_contact', 255);
            $table->string('contact_email', 255);
            $table->string('contact_mobile', 50);
            $table->integer('total_guests')->default(0);
            $table->longText('order_details');
            $table->decimal('grand_total', 10, 2)->default(0.00);
            $table->decimal('drinks_amount_total', 10, 2)->default(0.00);
            $table->decimal('drinks_amount_paid', 10, 2)->default(0.00);
            $table->string('drinks_order_pdf', 255)->nullable();
            $table->string('payment_status', 30)->default('SUCCESS');
            $table->string('transaction_id', 255)->nullable();
            $table->integer('paid_on')->nullable();
            $table->integer('created_on');
            $table->integer('updated_on');
            $table->index(['user_id'], 'user_id');
        });
        Schema::create('tbl_email_logs', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->longText('description');
            $table->string('email_to', 255);
            $table->string('subject', 255);
            $table->string('action', 255);
            $table->string('role', 255);
            $table->integer('created_on');
            $table->integer('updated_on');
        });
        Schema::create('tbl_forget_password', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->integer('user_id');
            $table->string('unique_key', 255);
            $table->integer('type');
        });
        Schema::create('tbl_mails', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->string('title', 255);
            $table->string('subject', 255);
            $table->longText('description');
            $table->string('slug', 255);
            $table->string('who_receive', 255);
            $table->string('other', 255);
            $table->integer('created_on');
            $table->integer('updated_on');
        });
        Schema::create('tbl_manu_choices', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->string('menu_name', 255);
            $table->integer('category');
            $table->integer('event_type');
            $table->integer('status');
            $table->integer('created_on');
            $table->integer('updated_on');
        });
        Schema::create('tbl_media', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->string('mime_types', 255);
            $table->string('name', 255);
            $table->integer('created_on');
        });
        Schema::create('tbl_media_images', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->string('title', 255);
            $table->string('attachment', 255);
            $table->integer('created_on');
            $table->integer('updated_on');
        });
        Schema::create('tbl_order', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->integer('user_id');
            $table->integer('tickets');
            $table->string('deposit_amount', 255);
            $table->string('discount', 255)->default('0');
            $table->string('pending_amount', 255);
            $table->string('cheese_board', 255)->default('0');
            $table->string('total_amount', 255);
            $table->integer('table_booking_date');
            $table->longText('table_details');
            $table->longText('request');
            $table->text('comments')->nullable();
            $table->string('transaction_id', 255);
            $table->string('payment_status', 255);
            $table->integer('confirmation_email_is_sent');
            $table->string('ticket_qr_code', 255);
            $table->string('ticket_pdf', 255);
            $table->integer('menu_added');
            $table->integer('payment_method');
            $table->string('payment_paid_status', 255);
            $table->string('second_payment_status', 255);
            $table->integer('created_on');
            $table->integer('updated_on');
        });
        Schema::create('tbl_order_menu', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->integer('user_id');
            $table->string('name', 255);
            $table->string('email', 255);
            $table->string('phone', 255);
            $table->integer('number_of_guest');
            $table->integer('date');
            $table->longText('food_details');
            $table->longText('drinks');
            $table->longText('name_list');
            $table->longText('description');
            $table->string('menu_order_pdf', 255);
            $table->string('added_by', 255);
            $table->integer('created_on');
            $table->integer('updated_on');
        });
        Schema::create('tbl_pages', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->string('title', 255);
            $table->longText('description');
            $table->string('slug', 255);
            $table->integer('created_on');
        });
        Schema::create('tbl_session_order', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->integer('user_id');
            $table->integer('order_id');
            $table->string('tickets', 255);
            $table->string('deposit_amount', 255);
            $table->string('discount', 255);
            $table->string('pending_amount', 255);
            $table->string('total_amount', 255);
            $table->integer('table_booking_date');
            $table->longText('table_details');
            $table->longText('request');
            $table->string('transaction_id', 255);
            $table->string('payment_method', 255);
            $table->string('payment_status', 255);
            $table->string('payment_paid_status', 255);
            $table->string('payment_type', 255);
        });
        Schema::create('tbl_settings', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->string('type', 255);
            $table->longText('value');
        });
        Schema::create('tbl_users', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->integer('id', autoIncrement: true);
            $table->string('first_name', 255);
            $table->string('last_name', 255);
            $table->string('name', 255);
            $table->string('email', 255);
            $table->longText('password');
            $table->string('phone', 255);
            $table->longText('address_one');
            $table->longText('address_two')->nullable();
            $table->string('post_code', 255);
            $table->string('city', 255);
            $table->string('state', 255)->nullable();
            $table->string('country', 255);
            $table->string('mobile', 255)->nullable();
            $table->integer('status');
            $table->integer('created_on');
            $table->integer('updated_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_users');
        Schema::dropIfExists('tbl_settings');
        Schema::dropIfExists('tbl_session_order');
        Schema::dropIfExists('tbl_pages');
        Schema::dropIfExists('tbl_order_menu');
        Schema::dropIfExists('tbl_order');
        Schema::dropIfExists('tbl_media_images');
        Schema::dropIfExists('tbl_media');
        Schema::dropIfExists('tbl_manu_choices');
        Schema::dropIfExists('tbl_mails');
        Schema::dropIfExists('tbl_forget_password');
        Schema::dropIfExists('tbl_email_logs');
        Schema::dropIfExists('tbl_drinks_orders');
        Schema::dropIfExists('tbl_confirmation_mail');
        Schema::dropIfExists('tbl_cheese_board_checkout');
        Schema::dropIfExists('tbl_booking_places');
        Schema::dropIfExists('tbl_admin');
    }
};
