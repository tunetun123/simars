<?php

namespace Tests\Feature;

use App\Livewire\Sigap\Documents;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Sigap\Models\Document;
use Modules\Sigap\Models\DocumentCategory;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SigapDocumentReferenceCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_generates_next_unique_reference_code_when_count_plus_one_already_exists(): void
    {
        $user = User::factory()->create();

        $category = DocumentCategory::create([
            'name' => 'NOTA DINAS ANGGARAN',
            'code' => 'NOTADI-002',
            'created_by' => $user->id,
        ]);

        // Simulasikan kondisi hasil migrasi / penghapusan arsip lama:
        // Jumlah dokumen di kategori ini baru 1, tetapi nomor referensi sudah mencapai 0723.
        // Jika menggunakan count() + 1 maka dokumen berikutnya akan mencoba memakai 0002,
        // atau jika ada 1 dokumen bernomor 0002, maka count() + 1 = 2 akan bentrok dengan 0002!
        Document::create([
            'document_category_id' => $category->id,
            'title' => 'Dokumen Lama Migrasi',
            'reference_code' => 'NOTADI-002-0002',
            'file_path' => 'sigap_documents/old.pdf',
            'file_name' => 'old.pdf',
            'file_size' => 1024,
            'file_mime' => 'application/pdf',
            'uploaded_by' => $user->id,
        ]);

        // Dokumen baru tanpa reference_code (auto-generate) tidak boleh bentrok dengan NOTADI-002-0002
        $newDoc = Document::create([
            'document_category_id' => $category->id,
            'title' => 'Dokumen Baru',
            'file_path' => 'sigap_documents/new.pdf',
            'file_name' => 'new.pdf',
            'file_size' => 2048,
            'file_mime' => 'application/pdf',
            'uploaded_by' => $user->id,
        ]);

        $this->assertSame('NOTADI-002-0003', $newDoc->reference_code);
    }

    public function test_generates_next_unique_category_code_when_count_plus_one_already_exists(): void
    {
        $user = User::factory()->create();

        // Ada 1 kategori dengan kode NOTADI-002 (misal NOTADI-001 sudah dihapus)
        DocumentCategory::create([
            'name' => 'NOTA DINAS ANGGARAN',
            'code' => 'NOTADI-002',
            'created_by' => $user->id,
        ]);

        $newCategory = DocumentCategory::create([
            'name' => 'NOTA DINAS BARU',
            'created_by' => $user->id,
        ]);

        $this->assertSame('NOTADI-003', $newCategory->code);
    }

    public function test_livewire_upload_handles_empty_optional_fields_and_generates_unique_code(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        Permission::firstOrCreate(['name' => 'view sigap documents', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'create sigap documents', 'guard_name' => 'web']);
        $user->givePermissionTo(['view sigap documents', 'create sigap documents']);

        $category = DocumentCategory::create([
            'name' => 'NOTA DINAS ANGGARAN',
            'code' => 'NOTADI-002',
            'created_by' => $user->id,
        ]);

        Document::create([
            'document_category_id' => $category->id,
            'title' => 'Arsip Lama 723',
            'reference_code' => 'NOTADI-002-0723',
            'file_path' => 'sigap_documents/old723.pdf',
            'file_name' => 'old723.pdf',
            'file_size' => 1024,
            'file_mime' => 'application/pdf',
            'uploaded_by' => $user->id,
        ]);

        $file = UploadedFile::fake()->create('permohonan.pdf', 200, 'application/pdf');

        Livewire::actingAs($user)
            ->test(Documents::class)
            ->call('create')
            ->set('title', '2 PERMOHONAN PEMBAYARAN OBAT BAKSOS')
            ->set('document_category_id', $category->id)
            ->set('file', $file)
            ->call('store')
            ->assertHasNoErrors();

        $created = Document::where('title', '2 PERMOHONAN PEMBAYARAN OBAT BAKSOS')->first();
        $this->assertNotNull($created);
        $this->assertSame('NOTADI-002-0724', $created->reference_code);
        $this->assertNull($created->document_date);
        $this->assertNull($created->description);
    }
}
