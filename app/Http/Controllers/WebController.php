<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\SiteService;
use App\Support\Rilito;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WebController
{
    protected function shared(): array
    {
        return [
            'siteData' => SiteService::settings(),
            'categories' => app(StoreController::class)->categoriesData(),
            'coupons' => app(StoreController::class)->couponsData(),
        ];
    }

    public function home()
    {
        $products = $this->allProductsList();
        return view('home', array_merge($this->shared(), ['products' => $products]));
    }

    public function products(Request $request)
    {
        $products = $this->allProductsList();
        return view('products', array_merge($this->shared(), ['products' => $products]));
    }

    public function product(string $slug)
    {
        $product = Product::where('slug', $slug)->where('deleted', false)->first();
        if (!$product) {
            abort(404);
        }
        $data = $product->toProductArray();
        $data['reviews'] = $product->reviews()->where('status', 'approved')->orderBy('id', 'desc')->get()
            ->map(fn ($r) => $r->toReviewArray())->values()->all();

        $related = Product::where('category', $product->category)
            ->where('deleted', false)->where('id', '!=', $product->id)->limit(10)->get()
            ->map(fn ($p) => $p->toProductArray());

        return view('product', array_merge($this->shared(), [
            'product' => $data,
            'relatedProducts' => $related,
        ]));
    }

    public function category(string $slug)
    {
        $category = Category::where('slug', $slug)->first();
        if (!$category) {
            abort(404);
        }
        $products = Product::where('category', $slug)->where('deleted', false)->get()
            ->map(fn ($p) => $p->toProductArray());
        return view('category', array_merge($this->shared(), [
            'category' => $category,
            'products' => $products,
        ]));
    }

    public function blog()
    {
        $posts = (array) SiteService::setting('blogPosts', []);
        return view('blog', array_merge($this->shared(), ['posts' => $posts]));
    }

    public function blogPost(string $slug)
    {
        $posts = (array) SiteService::setting('blogPosts', []);
        $post = null;
        foreach ($posts as $p) {
            if (($p['slug'] ?? '') === $slug) {
                $post = $p;
                break;
            }
        }
        if (!$post) {
            abort(404);
        }
        $more = array_filter($posts, fn ($p) => ($p['slug'] ?? '') !== $slug);
        $more = array_slice($more, 0, 3);
        return view('blog-post', array_merge($this->shared(), [
            'post' => $post,
            'more' => $more,
        ]));
    }

    public function pages(string $slug)
    {
        if ($slug === 'faq') {
            $faqs = (array) SiteService::setting('faqs', []);
            return view('pages-faq', array_merge($this->shared(), ['faqs' => $faqs]));
        }
        if (!in_array($slug, Rilito::PAGE_SLUGS)) {
            abort(404);
        }
        $pageContents = (array) SiteService::setting('pageContents', []);
        $content = $pageContents[$slug] ?? null;
        if (!$content) {
            abort(404);
        }
        return view('pages', array_merge($this->shared(), [
            'page' => (object) ['title' => $content['title']],
            'content' => $content,
        ]));
    }

    public function search(Request $request)
    {
        $query = $request->input('q', '');
        $results = $query !== '' ? SiteService::searchProducts($query) : [];
        return view('search', array_merge($this->shared(), [
            'query' => $query,
            'results' => $results,
        ]));
    }

    public function trackOrder()
    {
        return view('track-order', $this->shared());
    }

    public function order(string $id)
    {
        return view('order', array_merge($this->shared(), ['orderId' => $id]));
    }

    public function cart()
    {
        return view('cart', $this->shared());
    }

    public function checkout()
    {
        return view('checkout', $this->shared());
    }

    public function contact()
    {
        return view('contact', $this->shared());
    }

    public function account()
    {
        $customer = Auth::guard('customer')->user();
        if (!$customer) {
            return redirect('/login');
        }
        return view('account', array_merge($this->shared(), [
            'user' => $customer->publicUser(),
        ]));
    }

    public function wishlist()
    {
        return view('wishlist', $this->shared());
    }

    protected function allProductsList(): array
    {
        try {
            return Product::where('deleted', false)->orderBy('id')->get()
                ->map(fn ($p) => $p->toProductArray())->values()->all();
        } catch (\Throwable $e) {
            return [];
        }
    }
}