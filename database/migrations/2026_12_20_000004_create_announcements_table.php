<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('message');
            $table->enum('type', ['info', 'success', 'warning'])->default('info');
            $table->string('target_role', 32)->default('all'); // all, siswa, wali_kelas, bk, guru, admin
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Pesan awal mengenai rencana penerbitan sertifikat akhir periode KAIH
        DB::table('announcements')->insert([
            'title'       => 'Info Sertifikat Akhir Periode KAIH',
            'message'     => 'Pada setiap akhir periode pemantauan akan diterbitkan Sertifikat KAIH Muhijunior. Fitur desain & unduh sertifikat dijadwalkan hadir pada pembaruan awal Januari mendatang. Terus konsisten mencatat setiap hari!',
            'type'        => 'info',
            'target_role' => 'all',
            'is_active'   => true,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
