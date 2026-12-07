<?php

namespace Modules\Sigap\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use App\Models\User;

class DocumentCategory extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    protected static function booted()
    {
        static::creating(function ($category) {
            if (empty($category->code)) {
                $category->code = static::generateUniqueCode((string) $category->name);
            }
        });
    }

    public static function generateUniqueCode(string $name): string
    {
        $base = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 6));
        if (strlen($base) < 3) {
            $base = str_pad($base, 3, 'X');
        }

        $prefix = $base . '-';
        $prefixLen = strlen($prefix);

        $existingCodes = static::where('code', 'like', $prefix . '%')
            ->pluck('code');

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

        $nextNumber = max($maxNumber + 1, $existingCodes->count() + 1);

        do {
            $candidate = $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $nextNumber++;
        } while (static::where('code', $candidate)->exists());

        return $candidate;
    }
}
