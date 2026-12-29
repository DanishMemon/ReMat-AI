<?php

namespace App\Http\Controllers;

use App\Models\BusinessProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BusinessProfileController extends Controller
{
    private const BUSINESS_TYPES = [
        'Manufacturer',
        'Recycler',
        'Wholesaler',
        'Retailer',
        'Distributor',
        'Construction',
        'Textile',
        'Agriculture',
        'Other',
    ];

    private const CITIES = [
        'Abbottabad',
        'Attock',
        'Bahawalpur',
        'Bannu',
        'Chakwal',
        'Chiniot',
        'Dera Ghazi Khan',
        'Dera Ismail Khan',
        'Faisalabad',
        'Ghotki',
        'Gujranwala',
        'Gujrat',
        'Gwadar',
        'Hyderabad',
        'Islamabad',
        'Jacobabad',
        'Jhang',
        'Jhelum',
        'Karachi',
        'Kasur',
        'Khairpur',
        'Khanewal',
        'Kohat',
        'Lahore',
        'Larkana',
        'Mardan',
        'Mingora',
        'Mirpur',
        'Multan',
        'Muzaffarabad',
        'Nawabshah',
        'Nowshera',
        'Okara',
        'Peshawar',
        'Quetta',
        'Rahim Yar Khan',
        'Rawalpindi',
        'Sahiwal',
        'Sargodha',
        'Sheikhupura',
        'Shikarpur',
        'Sialkot',
        'Sukkur',
        'Tando Adam',
        'Thatta',
        'Turbat',
        'Vehari',
        'Wah Cantt',
    ];

    public function edit(Request $request): Response
    {
        return Inertia::render('BusinessProfile/Edit', [
            'profile' => $request->user()->businessProfile,
        ]);
    }

    public function show(Request $request, BusinessProfile $businessProfile): Response
    {
        $businessProfile->load('user:id,email');

        return Inertia::render('BusinessProfile/Show', [
            'profile' => [
                'id' => $businessProfile->id,
                'business_name' => $businessProfile->business_name,
                'business_type' => $businessProfile->business_type,
                'description' => $businessProfile->description,
                'phone' => $businessProfile->phone,
                'email' => $businessProfile->user?->email,
                'address' => $businessProfile->address,
                'city' => $businessProfile->city,
                'country_code' => $businessProfile->country_code,
                'is_own' => (int) $request->user()?->businessProfile?->id === (int) $businessProfile->id,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],

            'business_type' => [
                'nullable',
                'string',
                Rule::in(self::BUSINESS_TYPES),
            ],

            'description' => ['nullable', 'string', 'max:5000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],

            'city' => [
                'required',
                'string',
                Rule::in(self::CITIES),
            ],
        ]);

        $user->businessProfile()->updateOrCreate(
            ['user_id' => $user->id],
            $validated
        );

        return redirect()
            ->route('business-profile.edit')
            ->with('success', 'Business profile saved successfully.');
    }
}