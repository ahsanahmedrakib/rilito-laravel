<?php

namespace App\Http\Controllers;

use App\Support\Rilito;

class AdminPageController
{
    public function index()
    {
        return view('admin.dashboard', [
            'pageTitle' => 'Dashboard',
            'orderStatusSteps' => Rilito::ORDER_STATUS_STEPS,
        ]);
    }

    public function products()
    {
        return view('admin.products', ['pageTitle' => 'Products']);
    }

    public function productForm()
    {
        return view('admin.product-form', ['pageTitle' => 'Manage Product']);
    }

    public function categories()
    {
        return view('admin.categories', ['pageTitle' => 'Categories']);
    }

    public function orders()
    {
        return view('admin.orders', [
            'pageTitle' => 'Orders',
            'orderStatusSteps' => Rilito::ORDER_STATUS_STEPS,
        ]);
    }

    public function trackOrder()
    {
        return view('admin.track-order', [
            'pageTitle' => 'Track Order',
            'orderStatusSteps' => Rilito::ORDER_STATUS_STEPS,
        ]);
    }

    public function coupons()
    {
        return view('admin.coupons', ['pageTitle' => 'Coupons']);
    }

    public function couponForm()
    {
        return view('admin.coupon-form', ['pageTitle' => 'Manage Coupon']);
    }

    public function users()
    {
        return view('admin.users', ['pageTitle' => 'Customers']);
    }

    public function reviews()
    {
        return view('admin.reviews', ['pageTitle' => 'Reviews']);
    }

    public function contact()
    {
        return view('admin.contact', ['pageTitle' => 'Contact Queries']);
    }

    public function deletedData()
    {
        return view('admin.deleted-data', ['pageTitle' => 'Deleted Items']);
    }

    public function inventory()
    {
        return view('admin.inventory', ['pageTitle' => 'Inventory']);
    }

    public function heroSlides()
    {
        return view('admin.hero-slides', ['pageTitle' => 'Hero Slides']);
    }

    public function heroSlideForm()
    {
        return view('admin.hero-slide-form', ['pageTitle' => 'Manage Hero Slide']);
    }

    public function marquee()
    {
        return view('admin.marquee', ['pageTitle' => 'Marquee']);
    }

    public function payment()
    {
        return view('admin.payment', ['pageTitle' => 'Payment & Shipping']);
    }

    public function content()
    {
        return view('admin.content', ['pageTitle' => 'Content Manager']);
    }
}
