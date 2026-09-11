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

    public function brands()
    {
        return view('admin.brands', ['pageTitle' => 'Brands']);
    }

    public function blogPosts()
    {
        return view('admin.blog-posts', ['pageTitle' => 'Blog Posts']);
    }

    public function blogPostForm()
    {
        return view('admin.blog-post-form', ['pageTitle' => 'Manage Blog Post']);
    }

    public function blogCategories()
    {
        return view('admin.blog-categories', ['pageTitle' => 'Blog Categories']);
    }

    public function faqCategories()
    {
        return view('admin.faq-categories', ['pageTitle' => 'FAQ Categories']);
    }

    public function faqs()
    {
        return view('admin.faqs', ['pageTitle' => 'FAQs']);
    }

    public function testimonials()
    {
        return view('admin.testimonials', ['pageTitle' => 'Testimonials']);
    }

    public function newsletter()
    {
        return view('admin.newsletter', ['pageTitle' => 'Newsletter Subscribers']);
    }

    public function simpleSliders()
    {
        return view('admin.simple-sliders', ['pageTitle' => 'Simple Sliders']);
    }

    public function flashSales()
    {
        return view('admin.flash-sales', ['pageTitle' => 'Flash Sales']);
    }

    public function productLabels()
    {
        return view('admin.product-labels', ['pageTitle' => 'Product Labels']);
    }

    public function orderReturns()
    {
        return view('admin.order-returns', ['pageTitle' => 'Order Returns']);
    }

    public function shipments()
    {
        return view('admin.shipments', ['pageTitle' => 'Shipments']);
    }

    public function invoices()
    {
        return view('admin.invoices', ['pageTitle' => 'Invoices']);
    }

    public function invoiceForm()
    {
        return view('admin.invoice-form', ['pageTitle' => 'Manage Invoice']);
    }

    public function pagesManager()
    {
        return view('admin.pages-manager', ['pageTitle' => 'Pages']);
    }

    public function pageForm()
    {
        return view('admin.page-form', ['pageTitle' => 'Manage Page']);
    }

    public function countries()
    {
        return view('admin.countries', ['pageTitle' => 'Countries']);
    }

    public function states()
    {
        return view('admin.states', ['pageTitle' => 'States']);
    }

    public function cities()
    {
        return view('admin.cities', ['pageTitle' => 'Cities']);
    }

    public function media()
    {
        return view('admin.media', ['pageTitle' => 'Media Library']);
    }

    public function menus()
    {
        return view('admin.menus', ['pageTitle' => 'Menus']);
    }

    public function ads()
    {
        return view('admin.ads', ['pageTitle' => 'Ads']);
    }

    public function discounts()
    {
        return view('admin.discounts', ['pageTitle' => 'Discounts']);
    }

    public function paymentTransactions()
    {
        return view('admin.payment-transactions', ['pageTitle' => 'Payment Transactions']);
    }

    public function customFields()
    {
        return view('admin.custom-fields', ['pageTitle' => 'Custom Fields']);
    }

    public function widgets()
    {
        return view('admin.widgets', ['pageTitle' => 'Widgets']);
    }

    public function reports()
    {
        return view('admin.reports', ['pageTitle' => 'Sales Reports']);
    }

    public function attributes()
    {
        return view('admin.attributes', ['pageTitle' => 'Attributes']);
    }

    public function collections()
    {
        return view('admin.collections', ['pageTitle' => 'Collections']);
    }

    public function languages()
    {
        return view('admin.languages', ['pageTitle' => 'Languages']);
    }

    public function settings()
    {
        return view('admin.settings', ['pageTitle' => 'Settings']);
    }

    public function admins()
    {
        return view('admin.admins', ['pageTitle' => 'Administrators']);
    }

    public function adminProfile()
    {
        return view('admin.admin-profile', ['pageTitle' => 'Admin Profile']);
    }

    public function blogTags()
    {
        return view('admin.blog-tags', ['pageTitle' => 'Blog Tags']);
    }

    public function incompleteOrders()
    {
        return view('admin.incomplete-orders');
    }

    public function customers()
    {
        return view('admin.customers');
    }

    public function contacts()
    {
        return view('admin.contacts');
    }

    public function contactsCustomFields()
    {
        return view('admin.contacts-custom-fields');
    }

    public function specGroups()
    {
        return view('admin.spec-groups');
    }

    public function specAttributes()
    {
        return view('admin.spec-attributes');
    }

    public function specTables()
    {
        return view('admin.spec-tables');
    }

    public function productOptions()
    {
        return view('admin.product-options');
    }

    public function productPrices()
    {
        return view('admin.product-prices');
    }

    public function productInventory()
    {
        return view('admin.product-inventory');
    }

    public function productTags()
    {
        return view('admin.product-tags');
    }

    public function liveChat()
    {
        return view('admin.live-chat');
    }

    public function steadfasts()
    {
        return view('admin.steadfasts');
    }

    public function smsGateways()
    {
        return view('admin.sms-gateways');
    }

    public function smsLogs()
    {
        return view('admin.sms-logs');
    }

    public function themes()
    {
        return view('admin.themes');
    }

    public function customCss()
    {
        return view('admin.custom-css');
    }

    public function customJs()
    {
        return view('admin.custom-js');
    }

    public function customHtml()
    {
        return view('admin.custom-html');
    }

    public function robotsTxt()
    {
        return view('admin.robots-txt');
    }

    public function themeOptions()
    {
        return view('admin.theme-options');
    }

    public function barcodeGenerator()
    {
        return view('admin.barcode-generator');
    }

    public function barcodeTemplates()
    {
        return view('admin.barcode-templates');
    }

    public function qrBarcodeGenerator()
    {
        return view('admin.qr-barcode-generator');
    }

    public function pluginsInstalled()
    {
        return view('admin.plugins-installed');
    }

    public function pluginsNew()
    {
        return view('admin.plugins-new');
    }

    public function toolsDataSync()
    {
        return view('admin.tools-data-sync');
    }

    public function whatsappButton()
    {
        return view('admin.whatsapp-button');
    }

    public function locationImport()
    {
        return view('admin.location-import');
    }

    public function locationExport()
    {
        return view('admin.location-export');
    }

    public function paymentMethods()
    {
        return view('admin.payment-methods');
    }
}
