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

        return back()->with('success', __('شكرًا لتواصلك معنا! سيقوم فريقنا بالرد عليك قريبًا.'));
    }
}
