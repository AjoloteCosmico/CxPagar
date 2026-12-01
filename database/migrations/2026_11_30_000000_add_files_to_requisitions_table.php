<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('requisitions', function (Blueprint $table) {
            foreach (['file1', 'file2', 'file3', 'file4', 'file5'] as $column) {
                if (!Schema::hasColumn('requisitions', $column)) {
                    $table->string($column)->nullable();
                }
            }
        });
    }

    public function down()
    {
        Schema::table('requisitions', function (Blueprint $table) {
            foreach (['file1', 'file2', 'file3', 'file4', 'file5'] as $column) {
                if (Schema::hasColumn('requisitions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
