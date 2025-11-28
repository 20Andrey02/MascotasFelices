<?php

namespace App\Livewire;

use App\Models\Product;
use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Brand;
use App\Models\Category;
use App\Helpers\CartManagement;
use Livewire\Attributes\Url;
use Livewire\Attributes\Title;
use App\Livewire\Partials\Navbar;
use Jantinnerezo\LivewireAlert\LivewireAlert;

#[Title('Products - My Page')]
class ProductsPage extends Component
{
    use WithPagination;

    use LivewireAlert;

    // url-backed properties
    #[Url(as: 'selected_categories')]
    public array $selected_categories = [];

    #[Url(as: 'selected_brands')]
    public array $selected_brands = [];

    #[Url]
    public $featured = [];

    #[Url]
    public $on_sale = [];

    #[Url]
    public $price_range = 5000;

    #[Url]
    public $sort = 'latest';

    public function addToCart($product_id)
    {    
        $total_count = CartManagement::addItemToCart($product_id);
        $this->dispatch('update-cart-count', $total_count)->to(Navbar::class);

        $this->alert('success', 'Product added to the cart successfully!', [
            'position' => 'bottom-end',
            'timer' => 3000,
            'toast' => true,
        ]);
    }

    // mount: asegurarnos de inicializar correctamente desde la query string
    public function mount()
    {
        // request()->query(...) puede devolver string, array o null.
        // Forzamos a array para evitar problemas con whereIn() y empty().
        $this->selected_categories = (array) request()->query('selected_categories', $this->selected_categories);
        $this->selected_brands = (array) request()->query('selected_brands', $this->selected_brands);

        // Si vienen como string (ej: "1"), convertimos a array con el valor.
        if (!is_array($this->selected_categories)) {
            $this->selected_categories = [$this->selected_categories];
        }
        if (!is_array($this->selected_brands)) {
            $this->selected_brands = [$this->selected_brands];
        }
    }

    // Resetea la paginación cuando cambian los filtros para evitar páginas inexistentes
    public function updatedSelectedCategories()
    {
        $this->resetPage();
    }

    public function updatedSelectedBrands()
    {
        $this->resetPage();
    }

    public function updatedPriceRange()
    {
        $this->resetPage();
    }

    public function render()
    {
        $productQuery = Product::query()->where('is_active', 1);

        if (!empty($this->selected_categories)) {
            // filtramos asegurándonos que todos los elementos válidos sean ints
            $categories = array_values(array_filter($this->selected_categories, fn($v) => $v !== null && $v !== ''));
            $productQuery->whereIn('category_id', $categories);
        }

        if (!empty($this->selected_brands)) {
            $brands = array_values(array_filter($this->selected_brands, fn($v) => $v !== null && $v !== ''));
            $productQuery->whereIn('brand_id', $brands);
        }

        if (!empty($this->featured)) {
            $productQuery->where('is_featured', 1);
        }

        if (!empty($this->on_sale)) {
            $productQuery->where('on_sale', 1);
        }

        if (!empty($this->price_range)) {
            $productQuery->whereBetween('price', [0, $this->price_range]);
        }

        if ($this->sort === 'latest') {
            $productQuery->orderBy('created_at', 'desc');
        } elseif ($this->sort === 'price') {
            $productQuery->orderBy('price', 'asc');
        }

        return view('livewire.products-page', [
            'products' => $productQuery->paginate(10),
            'brands' => Brand::where('is_active', 1)->get(['id','name','slug']),
            'categories' => Category::where('is_active', 1)->get(['id','name','slug']),
        ]);
    }
}
