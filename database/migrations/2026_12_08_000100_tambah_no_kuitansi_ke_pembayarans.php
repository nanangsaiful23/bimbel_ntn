<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor kuitansi SPP. Bayar beberapa bulan sekaligus = beberapa baris pembayaran
 * dengan nomor kuitansi yang sama, sehingga orang tua menerima 1 kuitansi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayarans', function (Blueprint $table) {
            $table->string('no_kuitansi', 20)->nullable()->after('keterangan')->index();
        });

        // Pembayaran lama: masing-masing mendapat kuitansi sendiri.
        DB::table('pembayarans')->whereNull('no_kuitansi')->lazyById()->each(function ($p) {
            DB::table('pembayarans')->where('id', $p->id)
                ->update(['no_kuitansi' => 'KW-'.str_pad((string) $p->id, 5, '0', STR_PAD_LEFT)]);
        });
    }

    public function down(): void
    {
        Schema::table('pembayarans', function (Blueprint $table) {
            $table->dropIndex(['no_kuitansi']);
            $table->dropColumn('no_kuitansi');
        });
    }
};
