    <?php

    use Illuminate\Database\Migrations\Migration;
    use Illuminate\Database\Schema\Blueprint;
    use Illuminate\Support\Facades\Schema;

    return new class extends Migration
    {
        public function up(): void
        {
            Schema::create('complaints', function (Blueprint $table) {
                $table->id();
                $table->date('complained_on')->index();

                $table->string('customer_name', 150);
                $table->string('customer_phone', 30)->nullable();
                $table->string('reference_number', 100)->nullable(); // No. DO / nota, opsional

                // 'Klaim barang / garansi' atau 'Komplain lain'
                $table->string('type', 50)->index();

                // Produk wajib untuk klaim barang, opsional untuk komplain lain.
                // Nama dan barcode disalin supaya laporan lama tidak berubah kalau master produk diubah.
                $table->foreignId('product_id')->nullable()->constrained('products')->restrictOnDelete();
                $table->string('product_barcode', 50)->nullable();
                $table->string('product_name', 150)->nullable();

                // Pilihan disimpan sebagai teks biasa (bukan enum), seperti "Keterangan" di Retur.
                $table->string('cause', 100)->index();
                $table->string('cause_other', 255)->nullable();

                // 'tindak_lanjut' = belum beres (tampil di atas untuk serah terima shift), 'selesai' = sudah beres
                $table->string('status', 20)->default('tindak_lanjut')->index();
                $table->string('result', 100)->nullable()->index();
                $table->unsignedBigInteger('loss_amount')->nullable(); // nilai barang diganti / kompensasi

                // Khusus klaim barang
                $table->boolean('in_warranty')->nullable();
                $table->string('warranty_card', 30)->nullable();
                $table->boolean('within_7_days')->default(false);

                // Barang diganti baru padahal tidak ada hak garansi atau kartu wajib tapi tidak dibawa
                $table->boolean('is_exception')->default(false)->index();
                $table->string('exception_reason', 255)->nullable();
                $table->string('approved_by', 150)->nullable();

                // Saat "Perlu tindak lanjut": apa yang ditunggu (catatan serah terima)
                $table->text('note')->nullable();

                $table->date('resolved_on')->nullable();
                $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('resolved_by_name', 150)->nullable();

                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('created_by_name', 150);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        public function down(): void
        {
            Schema::dropIfExists('complaints');
        }
    };