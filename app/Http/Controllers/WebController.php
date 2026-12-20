<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Page;
use App\Models\Product;
use App\Services\PaymentService;
use App\Services\SiteService;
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
        if (! $product) {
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
        if (! $category) {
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
        $posts = BlogPost::where('status', 'published')->orderByDesc('published_at')->get()
            ->map(fn ($p) => [
                'slug' => $p->slug,
                'title' => $p->title,
                'excerpt' => $p->excerpt,
                'content' => $p->content,
                'image' => $p->image ?? 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=800&q=80',
                'author' => $p->author ?? 'Rilito Style Desk',
                'category' => $p->category?->name ?? 'Journal',
                'date' => $p->published_at?->format('M d, Y') ?? $p->created_at->format('M d, Y'),
                'readTime' => '4 min read',
            ])->values()->all();

        return view('blog', array_merge($this->shared(), ['posts' => $posts]));
    }

    public function blogPost(string $slug)
    {
        $p = BlogPost::where('slug', $slug)->where('status', 'published')->first();
        if (! $p) {
            abort(404);
        }
        $post = [
            'slug' => $p->slug,
            'title' => $p->title,
            'excerpt' => $p->excerpt,
            'content' => $p->content,
            'image' => $p->image ?? 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=800&q=80',
            'author' => $p->author ?? 'Rilito Style Desk',
            'category' => $p->category?->name ?? 'Journal',
            'date' => $p->published_at?->format('M d, Y') ?? $p->created_at->format('M d, Y'),
            'readTime' => '4 min read',
        ];
        $more = BlogPost::where('slug', '!=', $slug)->where('status', 'published')
            ->orderByDesc('published_at')->limit(3)->get()
            ->map(fn ($r) => [
                'slug' => $r->slug,
                'title' => $r->title,
                'excerpt' => $r->excerpt,
                'image' => $r->image ?? 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=800&q=80',
                'author' => $r->author ?? 'Rilito Style Desk',
                'category' => $r->category?->name ?? 'Journal',
                'date' => $r->published_at?->format('M d, Y') ?? $r->created_at->format('M d, Y'),
            ])->values()->all();

        return view('blog-post', array_merge($this->shared(), [
            'post' => $post,
            'more' => $more,
        ]));
    }

    public function pages(string $slug)
    {
        if ($slug === 'faq') {
            $categories = FaqCategory::where('active', true)->orderBy('sort_order')->get();
            $faqs = Faq::where('active', true)->orderBy('sort_order')->get()
                ->map(fn ($f) => [
                    'question' => $f->question,
                    'answer' => $f->answer,
                    'category' => $f->category?->name ?? 'General',
                ])->values()->all();

            return view('pages-faq', array_merge($this->shared(), ['faqs' => $faqs]));
        }
        $page = Page::where('slug', $slug)->where('status', 'published')->first();
        if (! $page) {
            abort(404);
        }

        return view('pages', array_merge($this->shared(), [
            'page' => $page,
            'content' => ['title' => $page->title, 'body' => $page->content],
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
        return view('order', array_merge($this->shared(), [
            'orderId' => $id,
            'paymentMethods' => PaymentService::methods(),
        ]));
    }

    public function cart()
    {
        return view('cart', $this->shared());
    }

    public function checkout()
    {
        return view('checkout', array_merge($this->shared(), [
            'paymentMethods' => PaymentService::methods(),
        ]));
    }

    public function contact()
    {
        return view('contact', $this->shared());
    }

    public function account()
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer) {
            return redirect('/login');
        }

        return view('account', array_merge($this->shared(), [
            'user' => json_decode(json_encode($customer), true) ?: [],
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
