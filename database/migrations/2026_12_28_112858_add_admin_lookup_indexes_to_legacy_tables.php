<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->indexes() as $name => [$tableName, $columns]) {
            Schema::table($tableName, function (Blueprint $table) use ($name, $columns): void {
                $table->index($columns, $name);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->indexes() as $name => [$tableName]) {
            Schema::table($tableName, function (Blueprint $table) use ($name): void {
                $table->dropIndex($name);
            });
        }
    }

    private function indexes(): array
    {
        return [
            'admin_order_event' => ['tbl_order', ['table_booking_date']],
            'admin_order_customer_event' => ['tbl_order', ['user_id', 'table_booking_date']],
            'admin_order_status' => ['tbl_order', ['payment_status']],
            'admin_menu_customer_event' => ['tbl_order_menu', ['user_id', 'date']],
            'admin_cheese_booking' => ['tbl_cheese_board_checkout', ['booking_id']],
            'admin_event_date' => ['tbl_booking_places', ['table_booking_date']],
            'admin_choices_event' => ['tbl_manu_choices', ['event_type', 'category', 'status']],
            'admin_settings_type' => ['tbl_settings', ['type']],
        ];
    }
};
