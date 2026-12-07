<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kabupaten')) {
            Schema::create('kabupaten', function (Blueprint $table) {
                $table->integer('id', true);
                $table->string('nama')->nullable();
                $table->string('ket')->nullable();
            });
        }

        if (! Schema::hasTable('kecamatan')) {
            Schema::create('kecamatan', function (Blueprint $table) {
                $table->integer('id', true);
                $table->integer('id_kabupaten')->nullable()->default(0);
                $table->string('nama')->nullable();
                $table->string('ket')->nullable();
            });
        }

        if (! Schema::hasTable('desa')) {
            Schema::create('desa', function (Blueprint $table) {
                $table->integer('id', true);
                $table->integer('id_kabupaten')->nullable()->default(0);
                $table->integer('id_kecamatan')->nullable()->default(0);
                $table->string('nama')->nullable();
                $table->string('ket')->nullable();
            });
        }

        if (! Schema::hasTable('kelurahan')) {
            Schema::create('kelurahan', function (Blueprint $table) {
                $table->integer('id', true);
                $table->integer('id_kabupaten')->nullable()->default(0);
                $table->integer('id_kecamatan')->nullable()->default(0);
                $table->string('nama')->nullable();
                $table->string('ket')->nullable();
            });
        }

        if (! Schema::hasTable('pejabat')) {
            Schema::create('pejabat', function (Blueprint $table) {
                $table->integer('id', true);
                $table->string('nip')->nullable();
                $table->string('nama')->nullable();
                $table->text('jabatan')->nullable();
                $table->integer('status')->nullable()->default(1);
            });
        }

        if (! Schema::hasTable('pekerja')) {
            Schema::create('pekerja', function (Blueprint $table) {
                $table->integer('id', true);
                $table->string('nomor')->nullable();
                $table->string('nik', 100)->nullable();
                $table->string('nama')->nullable();
                $table->string('tempat')->nullable();
                $table->string('tl', 50)->nullable();
                $table->string('jk', 100)->nullable();
                $table->string('status')->nullable();
                $table->string('agama', 100)->nullable();
                $table->text('alamat')->nullable();
                $table->integer('id_kabupaten')->nullable()->default(0);
                $table->integer('id_kecamatan')->nullable()->default(0);
                $table->integer('id_kelurahan')->nullable()->default(0);
                $table->integer('id_desa')->nullable()->default(0);
                $table->string('pendidikan')->nullable();
                $table->text('jurusan')->nullable();
                $table->string('tahun_lulus')->nullable();
                $table->text('keterampilan1')->nullable();
                $table->text('keterampilan2')->nullable();
                $table->text('keterampilan3')->nullable();
                $table->text('penempatan')->nullable();
                $table->text('jabatan')->nullable();
                $table->string('telpon')->nullable();
                $table->string('tanggal', 100)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pekerja');
        Schema::dropIfExists('pejabat');
        Schema::dropIfExists('kelurahan');
        Schema::dropIfExists('desa');
        Schema::dropIfExists('kecamatan');
        Schema::dropIfExists('kabupaten');
    }
};
