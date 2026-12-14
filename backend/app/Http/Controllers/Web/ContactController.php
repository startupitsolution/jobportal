<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ContactEnquiry;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function show()
    {
        return view('website.contact');
    }

    public function submit(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'subject' => 'nullable|string|max:200',
            'message' => 'required|string|max:5000',
        ]);

        ContactEnquiry::create($data + ['status' => 'new']);

        return back()->with('success', 'Message sent! Our team will get back to you within 24 hours.');
    }

    public function newsletter(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:255']);

        NewsletterSubscriber::firstOrCreate(['email' => $data['email']], ['is_active' => true]);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => 'Subscribed successfully!'])
            : back()->with('success', 'Subscribed to our newsletter!');
    }
}
