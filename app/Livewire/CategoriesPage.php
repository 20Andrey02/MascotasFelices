<?php

namespace App\Livewire;
use App\Models\Category;
use Spatie\LaravelData\Attributes\Title;
use Livewire\Component;

#[Title('Categories - My Page')]
class CategoriesPage extends Component
{
    public function render()
    {
        $categories = Category::where('is_active', 1)->get();
        return view('livewire.categories-page',[
            'categories' => $categories,
        ]);
    }
}
