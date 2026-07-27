<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Models\Contact;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ContactController extends Controller
{
    /**
     * Render the Contact Us page view.
     */
    public function create(): View
    {
        return view('contact.index');
    }

    /**
     * Store incoming contact form submission.
     */
    public function store(StoreContactRequest $request): RedirectResponse
    {
        Contact::create($request->validated());

        return back()->with('success', 'Thank you for reaching out! Our team will get back to you shortly.');
    }
}
