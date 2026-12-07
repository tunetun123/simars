<?php

namespace Modules\Sigap\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Storage;
use App\Models\User;

class Document extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
        ];
    }

    public function category()
    {
        return $this->belongsTo(DocumentCategory::class, 'document_category_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    protected static function booted()
    {
        static::creating(function ($document) {
            if (empty($document->reference_code)) {
                $document->reference_code = static::generateUniqueReferenceCode((int) $document->document_category_id);
            }
        });

        static::deleted(function ($document) {
            if ($document->file_path && Storage::disk('local')->exists($document->file_path)) {
                Storage::disk('local')->delete($document->file_path);
            }
        });
    }

    public static function generateUniqueReferenceCode(int $categoryId): ?string
    {
        $category = DocumentCategory::find($categoryId);
        if (! $category || empty($category->code)) {
            return null;
        }

        $prefix = $category->code . '-';
        $prefixLen = strlen($prefix);

        $existingCodes = static::where('reference_code', 'like', $prefix . '%')
            ->pluck('reference_code');

        $maxNumber = 0;
        foreach ($existingCodes as $code) {
            $suffix = substr((string) $code, $prefixLen);
            if ($suffix !== '' && ctype_digit($suffix)) {
                $num = (int) $suffix;
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $countPlusOne = static::where('document_category_id', $categoryId)->count() + 1;
        $nextNumber = max($maxNumber + 1, $countPlusOne);

        do {
            $candidate = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $nextNumber++;
        } while (static::where('reference_code', $candidate)->exists());

        return $candidate;
    }
}
