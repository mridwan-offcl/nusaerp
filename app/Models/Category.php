<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected string $logLabelText = 'kategori';

    public const COLORS = ['indigo', 'violet', 'sky', 'emerald', 'amber', 'rose', 'orange', 'teal', 'pink', 'slate'];

    public const ICONS = ['package', 'box', 'boxes', 'shopping-bag', 'laptop', 'wrench', 'shirt', 'utensils', 'coffee', 'pill', 'car', 'home', 'cpu', 'tag', 'cookie', 'hard-hat'];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
